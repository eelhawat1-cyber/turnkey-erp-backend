<?php

namespace App\Services\Procurement;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\WarehouseStock;
use App\Models\StockTransaction;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class GrnService
{
    // ── Queries ───────────────────────────────────────────────────────────────

    public function list(array $filters = []): LengthAwarePaginator
    {
        $companyId = auth()->user()->company_id;

        $query = GoodsReceipt::with(['purchaseOrder.vendor', 'warehouse', 'receivedBy'])
            ->where('company_id', $companyId);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['purchase_order_id'])) {
            $query->where('purchase_order_id', $filters['purchase_order_id']);
        }
        if (!empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }
        if (!empty($filters['search'])) {
            $query->where('grn_number', 'like', '%' . $filters['search'] . '%');
        }
        if (!empty($filters['date_from'])) {
            $query->whereDate('receipt_date', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('receipt_date', '<=', $filters['date_to']);
        }

        return $query->latest()->paginate(15);
    }

    public function findOrFail(int $id): GoodsReceipt
    {
        $companyId = auth()->user()->company_id;

        $grn = GoodsReceipt::with([
            'purchaseOrder.vendor',
            'warehouse',
            'receivedBy',
            'items.purchaseOrderItem',
            'items.item.uom',
        ])
        ->where('company_id', $companyId)
        ->find($id);

        abort_if(!$grn, 404, 'سند الاستلام غير موجود');

        return $grn;
    }

    // ── Commands ──────────────────────────────────────────────────────────────

    public function create(array $data): GoodsReceipt
    {
        $companyId = auth()->user()->company_id;

        // Validate PO belongs to company and is in a receivable state
        $po = PurchaseOrder::where('company_id', $companyId)
            ->whereIn('status', ['approved', 'partially_received'])
            ->findOrFail($data['purchase_order_id']);

        return DB::transaction(function () use ($po, $data, $companyId) {
            $grn = GoodsReceipt::create([
                'company_id'           => $companyId,
                'purchase_order_id'    => $po->id,
                'warehouse_id'         => $data['warehouse_id'],
                'received_by'          => auth()->id(),
                'receipt_date'         => $data['receipt_date'],
                'delivery_note_number' => $data['delivery_note_number'] ?? null,
                'vehicle_number'       => $data['vehicle_number'] ?? null,
                'notes'                => $data['notes'] ?? null,
                'status'               => 'draft',
            ]);

            foreach ($data['items'] as $item) {
                $poItem = $po->items()->findOrFail($item['purchase_order_item_id']);

                GoodsReceiptItem::create([
                    'goods_receipt_id'       => $grn->id,
                    'purchase_order_item_id' => $poItem->id,
                    'item_id'                => $poItem->item_id,
                    'quantity_received'      => $item['quantity_received'],
                    'unit_cost'              => $poItem->unit_price,
                    'condition'              => $item['condition'] ?? 'good',
                    'notes'                  => $item['notes'] ?? null,
                ]);
            }

            return $this->findOrFail($grn->id);
        });
    }

    public function update(int $id, array $data): GoodsReceipt
    {
        $grn = $this->findOrFail($id);
        abort_if($grn->status !== 'draft', 422, 'لا يمكن تعديل سند استلام مؤكد');

        return DB::transaction(function () use ($grn, $data) {
            $grn->update(array_filter([
                'warehouse_id'         => $data['warehouse_id'] ?? null,
                'receipt_date'         => $data['receipt_date'] ?? null,
                'delivery_note_number' => $data['delivery_note_number'] ?? null,
                'vehicle_number'       => $data['vehicle_number'] ?? null,
                'notes'                => $data['notes'] ?? null,
            ], fn($v) => !is_null($v)));

            if (!empty($data['items'])) {
                $po = $grn->purchaseOrder;
                $grn->items()->delete();

                foreach ($data['items'] as $item) {
                    $poItem = $po->items()->findOrFail($item['purchase_order_item_id']);

                    GoodsReceiptItem::create([
                        'goods_receipt_id'       => $grn->id,
                        'purchase_order_item_id' => $poItem->id,
                        'item_id'                => $poItem->item_id,
                        'quantity_received'      => $item['quantity_received'],
                        'unit_cost'              => $poItem->unit_price,
                        'condition'              => $item['condition'] ?? 'good',
                        'notes'                  => $item['notes'] ?? null,
                    ]);
                }
            }

            return $this->findOrFail($grn->id);
        });
    }

    public function confirm(int $id): GoodsReceipt
    {
        $grn = $this->findOrFail($id);
        abort_if($grn->status !== 'draft', 422, 'السند مؤكد مسبقاً');
        abort_if($grn->items->isEmpty(), 422, 'يجب إضافة بنود للسند قبل التأكيد');

        return DB::transaction(function () use ($grn) {
            $po = $grn->purchaseOrder->load('items');

            foreach ($grn->items as $grnItem) {
                // Skip services (no item_id = no stock movement)
                if (!$grnItem->item_id) {
                    continue;
                }

                // 1. Update PO item received qty
                $poItem = $grnItem->purchaseOrderItem;
                $poItem->increment('quantity_received', $grnItem->quantity_received);

                // 2. Update warehouse stock (weighted average cost)
                $this->updateStock(
                    $grn->company_id,
                    $grnItem->item_id,
                    $grn->warehouse_id,
                    $grnItem->quantity_received,
                    $grnItem->unit_cost,
                    $grn
                );
            }

            // 3. Update PO status
            $po->refresh()->load('items');
            $this->syncPoReceiptStatus($po);

            // 4. Confirm GRN
            $grn->update(['status' => 'confirmed']);

            return $this->findOrFail($grn->id);
        });
    }

    public function cancel(int $id): GoodsReceipt
    {
        $grn = $this->findOrFail($id);
        abort_if($grn->status === 'confirmed', 422, 'لا يمكن إلغاء سند استلام مؤكد');

        $grn->update(['status' => 'cancelled']);

        return $grn->fresh();
    }

    public function delete(int $id): void
    {
        $grn = $this->findOrFail($id);
        abort_if($grn->status !== 'draft', 422, 'لا يمكن حذف إلا السندات في حالة مسودة');
        $grn->delete();
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function updateStock(
        int $companyId,
        int $itemId,
        int $warehouseId,
        float $qty,
        float $unitCost,
        GoodsReceipt $grn
    ): void {
        $stock = WarehouseStock::firstOrCreate(
            ['item_id' => $itemId, 'warehouse_id' => $warehouseId],
            ['company_id' => $companyId, 'quantity' => 0, 'avg_cost' => 0]
        );

        // Weighted average cost
        $oldQty  = (float) $stock->quantity;
        $oldCost = (float) $stock->avg_cost;
        $newQty  = $oldQty + $qty;
        $newAvg  = $newQty > 0
            ? (($oldQty * $oldCost) + ($qty * $unitCost)) / $newQty
            : $unitCost;

        $stock->update([
            'quantity' => round($newQty, 3),
            'avg_cost' => round($newAvg, 4),
        ]);

        // Record ledger entry
        StockTransaction::create([
            'company_id'       => $companyId,
            'item_id'          => $itemId,
            'warehouse_id'     => $warehouseId,
            'transaction_type' => 'grn',
            'reference_id'     => $grn->id,
            'reference_type'   => GoodsReceipt::class,
            'quantity'         => round($qty, 3),
            'unit_cost'        => round($unitCost, 4),
            'total_cost'       => round($qty * $unitCost, 2),
            'balance_qty'      => round($newQty, 3),
            'balance_cost'     => round($newQty * $newAvg, 2),
            'notes'            => "GRN #{$grn->grn_number}",
            'created_by'       => auth()->id(),
        ]);
    }

    private function syncPoReceiptStatus(PurchaseOrder $po): void
    {
        // Only look at material items (those that have item_id)
        $materialItems = $po->items->filter(fn($i) => !is_null($i->item_id));

        if ($materialItems->isEmpty()) {
            // PO has only service lines — mark as received
            $po->update(['status' => 'received']);
            return;
        }

        $fullyReceived = $materialItems->every(
            fn($i) => (float) $i->quantity_received >= (float) $i->quantity
        );

        $anyReceived = $materialItems->some(fn($i) => (float) $i->quantity_received > 0);

        if ($fullyReceived) {
            $po->update(['status' => 'received']);
        } elseif ($anyReceived) {
            $po->update(['status' => 'partially_received']);
        }
    }
}
