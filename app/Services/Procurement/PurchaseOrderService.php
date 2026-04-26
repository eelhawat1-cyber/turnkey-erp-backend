<?php

namespace App\Services\Procurement;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderApproval;
use App\Repositories\Eloquent\PurchaseOrderRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PurchaseOrderService
{
    public function __construct(
        private readonly PurchaseOrderRepository $repo
    ) {}

    public function list(array $filters = []): LengthAwarePaginator
    {
        return $this->repo->paginate(15, $filters);
    }

    public function findOrFail(int $id): PurchaseOrder
    {
        $po = $this->repo->findWithDetails($id);
        abort_if(!$po, 404, 'أمر الشراء غير موجود');
        return $po;
    }

    public function create(array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($data) {
            $po = $this->repo->create([
                'company_id'       => auth()->user()->company_id,
                'vendor_id'        => $data['vendor_id'],
                'project_id'       => $data['project_id'] ?? null,
                'warehouse_id'     => $data['warehouse_id'],
                'requested_by'     => auth()->id(),
                'po_date'          => $data['po_date'],
                'expected_date'    => $data['expected_date'] ?? null,
                'currency'         => $data['currency'] ?? 'SAR',
                'exchange_rate'    => $data['exchange_rate'] ?? 1,
                'payment_terms'    => $data['payment_terms'] ?? null,
                'delivery_terms'   => $data['delivery_terms'] ?? null,
                'notes'            => $data['notes'] ?? null,
                'po_reference'     => $data['po_reference'] ?? null,
                'rfq_id'           => $data['rfq_id'] ?? null,
                'rfq_reference'    => $data['rfq_reference'] ?? null,
                'status'           => 'draft',
                'subtotal'         => 0,
                'tax_amount'       => 0,
                'discount_amount'  => 0,
                'total_amount'     => 0,
            ]);

            $this->syncItems($po, $data['items']);
            $this->recalcTotals($po);

            return $po->fresh(['vendor', 'project', 'warehouse', 'items.item.uom']);
        });
    }

    public function update(int $id, array $data): PurchaseOrder
    {
        $po = $this->findOrFail($id);
        abort_if(in_array($po->status, ['cancelled']), 422, 'لا يمكن تعديل أمر ملغي');

        return DB::transaction(function () use ($po, $data) {
            $this->repo->update($po, array_filter([
                'vendor_id'      => $data['vendor_id'] ?? null,
                'project_id'     => $data['project_id'] ?? null,
                'warehouse_id'   => $data['warehouse_id'] ?? null,
                'po_date'        => $data['po_date'] ?? null,
                'expected_date'  => $data['expected_date'] ?? null,
                'currency'       => $data['currency'] ?? null,
                'exchange_rate'  => $data['exchange_rate'] ?? null,
                'payment_terms'  => $data['payment_terms'] ?? null,
                'delivery_terms' => $data['delivery_terms'] ?? null,
                'notes'          => $data['notes'] ?? null,
                'po_reference'   => $data['po_reference'] ?? null,
                'rfq_id'         => $data['rfq_id'] ?? null,
                'rfq_reference'  => $data['rfq_reference'] ?? null,
            ], fn($v) => !is_null($v)));

            if (!empty($data['items'])) {
                $this->syncItems($po, $data['items']);
                $this->recalcTotals($po);
            }

            return $po->fresh(['vendor', 'project', 'warehouse', 'items.item.uom']);
        });
    }

    public function submit(int $id): PurchaseOrder
    {
        $po = $this->findOrFail($id);
        abort_if(!in_array($po->status, ['draft', 'returned']), 422, 'لا يمكن إرسال هذا الأمر للموافقة');
        abort_if($po->items->isEmpty(), 422, 'يجب إضافة بنود للأمر قبل الإرسال');

        $po->update(['status' => 'pending_approval']);
        $this->createApprovalChain($po);

        return $po->fresh();
    }

    public function approve(int $id, string $notes = null): PurchaseOrder
    {
        $po = $this->findOrFail($id);
        $userId = auth()->id();

        $approval = $po->approvals()
            ->where('approver_id', $userId)
            ->where('status', 'pending')
            ->firstOrFail();

        DB::transaction(function () use ($po, $approval, $notes, $userId) {
            $approval->update([
                'status'      => 'approved',
                'notes'       => $notes,
                'actioned_at' => now(),
            ]);

            $pendingCount = $po->approvals()->where('status', 'pending')->count();

            if ($pendingCount === 0) {
                $po->update(['status' => 'approved', 'approved_by' => $userId, 'approved_at' => now()]);
            }
        });

        return $po->fresh();
    }

    public function reject(int $id, string $reason): PurchaseOrder
    {
        $po = $this->findOrFail($id);
        $userId = auth()->id();

        $approval = $po->approvals()
            ->where('approver_id', $userId)
            ->where('status', 'pending')
            ->firstOrFail();

        DB::transaction(function () use ($po, $approval, $reason) {
            $approval->update([
                'status'      => 'rejected',
                'notes'       => $reason,
                'actioned_at' => now(),
            ]);

            $po->approvals()->where('status', 'pending')->update(['status' => 'cancelled']);
            $po->update(['status' => 'rejected']);
        });

        return $po->fresh();
    }

    public function getPendingForUser(int $userId): \Illuminate\Pagination\LengthAwarePaginator
    {
        return $this->repo->getPendingApprovals($userId);
    }

    public function delete(int $id): void
    {
        $po = $this->findOrFail($id);
        abort_if($po->status !== 'draft', 422, 'لا يمكن حذف إلا الطلبات في حالة مسودة');
        $this->repo->delete($po);
    }

    // ── Private helpers ──────────────────────────────────────────────────────

    private function syncItems(PurchaseOrder $po, array $items): void
    {
        $po->items()->delete();

        foreach ($items as $item) {
            PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'item_id'           => $item['item_id'] ?? null,
                'item_name'         => $item['item_name'] ?? null,
                'unit'              => $item['unit'] ?? null,
                'uom_id'            => $item['uom_id'] ?? null,
                'quantity'          => $item['quantity'],
                'unit_price'        => $item['unit_price'],
                'discount_percent'  => $item['discount_percent'] ?? 0,
                'tax_percent'       => $item['tax_percent'] ?? 15,
                'notes'             => $item['notes'] ?? null,
                'line_total'        => $item['quantity'] * $item['unit_price'] * (1 + ($item['tax_percent'] ?? 15) / 100),
            ]);
        }
    }

    private function recalcTotals(PurchaseOrder $po): void
    {
        $po->loadMissing('items');

        $subtotal = $po->items->sum(fn($i) => $i->quantity * $i->unit_price * (1 - $i->discount_percent / 100));
        $tax      = $po->items->sum(fn($i) => $i->quantity * $i->unit_price * (1 - $i->discount_percent / 100) * ($i->tax_percent / 100));

        $po->update([
            'subtotal'    => round($subtotal, 2),
            'tax_amount'  => round($tax, 2),
            'total_amount' => round($subtotal + $tax, 2),
        ]);
    }

    private function createApprovalChain(PurchaseOrder $po): void
    {
        // Simple two-level: direct manager → finance manager
        // Extend this with a configurable workflow table as needed
        $approvers = $this->resolveApprovers($po);

        foreach ($approvers as $index => $approverId) {
            PurchaseOrderApproval::create([
                'purchase_order_id' => $po->id,
                'approver_id'       => $approverId,
                'step'              => $index + 1,
                'status'            => $index === 0 ? 'pending' : 'waiting',
            ]);
        }
    }

    private function resolveApprovers(PurchaseOrder $po): array
    {
        // Placeholder: return users with the 'approve_po' permission in the company
        return \App\Models\User::whereHas('roles.permissions', fn($q) => $q->where('name', 'approve_po'))
            ->where('company_id', auth()->user()->company_id)
            ->pluck('id')
            ->toArray();
    }
}
