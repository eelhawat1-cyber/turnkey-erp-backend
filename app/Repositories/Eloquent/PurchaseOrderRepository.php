<?php

namespace App\Repositories\Eloquent;

use App\Models\PurchaseOrder;
use Illuminate\Pagination\LengthAwarePaginator;

class PurchaseOrderRepository extends BaseRepository
{
    public function __construct(PurchaseOrder $model)
    {
        parent::__construct($model);
    }

    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = $this->model
            ->with(['vendor', 'project', 'warehouse', 'requestedBy'])
            ->where('company_id', auth()->user()->company_id);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['vendor_id'])) {
            $query->where('vendor_id', $filters['vendor_id']);
        }
        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }
        if (!empty($filters['search'])) {
            $query->where('po_number', 'like', "%{$filters['search']}%");
        }
        if (!empty($filters['date_from'])) {
            $query->whereDate('po_date', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('po_date', '<=', $filters['date_to']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findWithDetails(int $id): ?PurchaseOrder
    {
        return $this->model
            ->with([
                'vendor',
                'project',
                'warehouse',
                'requestedBy',
                'items.item.uom',
                'approvals.approver',
            ])
            ->where('company_id', auth()->user()->company_id)
            ->find($id);
    }

    public function getPendingApprovals(int $userId): LengthAwarePaginator
    {
        return $this->model
            ->with(['vendor', 'project', 'requestedBy'])
            ->whereHas('approvals', fn($q) => $q->where('approver_id', $userId)->where('status', 'pending'))
            ->where('status', 'pending_approval')
            ->latest()
            ->paginate(15);
    }
}
