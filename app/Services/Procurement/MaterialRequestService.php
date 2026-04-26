<?php

namespace App\Services\Procurement;

use App\Models\MaterialRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaterialRequestService
{
    /**
     * Paginated list of Material Requests with optional filters.
     */
    public function list(array $filters): LengthAwarePaginator
    {
        $companyId = auth()->user()->company_id;

        $query = MaterialRequest::with(['project', 'warehouse', 'requestedBy'])
            ->where('company_id', $companyId)
            ->latest();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        if (!empty($filters['search'])) {
            $query->where('mr_number', 'like', '%' . $filters['search'] . '%');
        }

        return $query->paginate(15);
    }

    /**
     * Find a single MR by ID with full relations, or throw 404.
     */
    public function findOrFail(int $id): MaterialRequest
    {
        return MaterialRequest::with([
            'items.item.uom',
            'project',
            'warehouse',
            'requestedBy',
        ])->where('company_id', auth()->user()->company_id)
          ->findOrFail($id);
    }

    /**
     * Create a new Material Request with its items inside a transaction.
     */
    public function create(array $data): MaterialRequest
    {
        return DB::transaction(function () use ($data) {
            $mr = MaterialRequest::create([
                'company_id'    => auth()->user()->company_id,
                'project_id'    => $data['project_id']    ?? null,
                'warehouse_id'  => $data['warehouse_id'],
                'requested_by'  => auth()->id(),
                'required_date' => $data['required_date'] ?? null,
                'status'        => 'draft',
                'notes'         => $data['notes']         ?? null,
            ]);

            $this->syncItems($mr, $data['items']);

            return $this->findOrFail($mr->id);
        });
    }

    /**
     * Update an existing Material Request (only allowed when status is draft).
     */
    public function update(int $id, array $data): MaterialRequest
    {
        $mr = $this->findOrFail($id);

        $this->assertStatus($mr, 'draft', 'لا يمكن تعديل الطلب إلا في حالة المسودة');

        return DB::transaction(function () use ($mr, $data) {
            $mr->update(array_filter([
                'project_id'    => $data['project_id']    ?? $mr->project_id,
                'warehouse_id'  => $data['warehouse_id']  ?? $mr->warehouse_id,
                'required_date' => $data['required_date'] ?? $mr->required_date,
                'notes'         => array_key_exists('notes', $data) ? $data['notes'] : $mr->notes,
            ], fn ($v) => $v !== null));

            if (!empty($data['items'])) {
                $this->syncItems($mr, $data['items']);
            }

            return $this->findOrFail($mr->id);
        });
    }

    /**
     * Submit a draft MR for approval.
     */
    public function submit(int $id): MaterialRequest
    {
        $mr = $this->findOrFail($id);

        $this->assertStatus($mr, 'draft', 'يمكن إرسال الطلبات في حالة المسودة فقط');

        $mr->update(['status' => 'pending_approval']);

        return $this->findOrFail($mr->id);
    }

    /**
     * Approve a pending MR and set quantity_approved = quantity_requested for all items.
     */
    public function approve(int $id): MaterialRequest
    {
        $mr = $this->findOrFail($id);

        $this->assertStatus($mr, 'pending_approval', 'يمكن اعتماد الطلبات في حالة الانتظار فقط');

        DB::transaction(function () use ($mr) {
            $mr->update(['status' => 'approved']);

            $mr->items()->update([
                'quantity_approved' => DB::raw('quantity_requested'),
            ]);
        });

        return $this->findOrFail($mr->id);
    }

    /**
     * Reject a pending MR and store the rejection reason in notes.
     */
    public function reject(int $id, string $reason): MaterialRequest
    {
        $mr = $this->findOrFail($id);

        $this->assertStatus($mr, 'pending_approval', 'يمكن رفض الطلبات في حالة الانتظار فقط');

        $mr->update([
            'status' => 'rejected',
            'notes'  => $reason,
        ]);

        return $this->findOrFail($mr->id);
    }

    /**
     * Soft-delete a draft MR.
     */
    public function delete(int $id): void
    {
        $mr = $this->findOrFail($id);

        $this->assertStatus($mr, 'draft', 'لا يمكن حذف الطلب إلا في حالة المسودة');

        $mr->delete();
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Delete all existing items and insert the new set.
     */
    private function syncItems(MaterialRequest $mr, array $items): void
    {
        $mr->items()->delete();

        $rows = array_map(fn ($item) => [
            'material_request_id' => $mr->id,
            'item_id'             => $item['item_id'],
            'uom_id'              => $item['uom_id'],
            'quantity_requested'  => $item['quantity_requested'],
            'quantity_approved'   => null,
            'quantity_issued'     => null,
            'notes'               => $item['notes'] ?? null,
            'created_at'          => now(),
            'updated_at'          => now(),
        ], $items);

        $mr->items()->insert($rows);
    }

    /**
     * Throw a validation error when the MR is not in the expected status.
     */
    private function assertStatus(MaterialRequest $mr, string $expected, string $message): void
    {
        if ($mr->status !== $expected) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }
}
