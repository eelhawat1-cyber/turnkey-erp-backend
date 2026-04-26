<?php

namespace App\Services\Procurement;

use App\Models\Rfq;
use Illuminate\Support\Facades\DB;

class RfqService
{
    public function list(array $filters)
    {
        $companyId = auth()->user()->company_id;

        $query = Rfq::query()
            ->where('company_id', $companyId)
            ->with(['project:id,name,code', 'vendor:id,name', 'attachments'])
            ->withCount('attachments');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }
        if (!empty($filters['vendor_id'])) {
            $query->where('vendor_id', $filters['vendor_id']);
        }
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('rfq_number', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('po_reference', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('notes', 'like', '%' . $filters['search'] . '%');
            });
        }
        if (!empty($filters['date_from'])) {
            $query->whereDate('issue_date', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('issue_date', '<=', $filters['date_to']);
        }

        return $query->latest()->paginate(15);
    }

    public function findOrFail(int $id): Rfq
    {
        $companyId = auth()->user()->company_id;

        return Rfq::where('company_id', $companyId)
            ->with(['project:id,name,code', 'vendor:id,name', 'attachments', 'createdBy:id,name'])
            ->findOrFail($id);
    }

    public function create(array $data): Rfq
    {
        $rfq = Rfq::create([
            'company_id'   => auth()->user()->company_id,
            'project_id'   => $data['project_id'] ?? null,
            'vendor_id'    => $data['vendor_id'] ?? null,
            'po_reference' => $data['po_reference'] ?? null,
            'created_by'   => auth()->id(),
            'issue_date'   => $data['issue_date'],
            'deadline'     => $data['deadline'] ?? null,
            'notes'        => $data['notes'] ?? null,
            'status'       => 'draft',
        ]);

        return $rfq->load(['project:id,name,code', 'vendor:id,name', 'attachments']);
    }

    public function update(int $id, array $data): Rfq
    {
        $rfq = $this->findOrFail($id);

        $rfq->update(array_filter([
            'project_id'   => array_key_exists('project_id', $data) ? $data['project_id'] : $rfq->project_id,
            'vendor_id'    => array_key_exists('vendor_id', $data) ? $data['vendor_id'] : $rfq->vendor_id,
            'po_reference' => array_key_exists('po_reference', $data) ? $data['po_reference'] : $rfq->po_reference,
            'issue_date'   => $data['issue_date'] ?? $rfq->issue_date,
            'deadline'     => array_key_exists('deadline', $data) ? $data['deadline'] : $rfq->deadline,
            'notes'        => array_key_exists('notes', $data) ? $data['notes'] : $rfq->notes,
        ], fn ($v) => $v !== null));

        // Allow explicit nulls
        foreach (['project_id', 'vendor_id', 'po_reference', 'deadline', 'notes'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] === null) {
                $rfq->$field = null;
            }
        }
        $rfq->save();

        return $this->findOrFail($rfq->id);
    }

    public function delete(int $id): void
    {
        $rfq = $this->findOrFail($id);
        $rfq->delete();
    }
}
