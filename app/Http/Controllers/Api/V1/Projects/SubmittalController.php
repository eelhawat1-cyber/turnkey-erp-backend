<?php

namespace App\Http\Controllers\Api\V1\Projects;

use App\Http\Controllers\Controller;
use App\Models\Submittal;
use App\Models\SubmittalRevision;
use App\Models\SubmittalAttachment;
use App\Models\SubmittalAuditTrail;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SubmittalController extends Controller
{
    use ApiResponse;

    // ── GET /projects/{projectId}/submittals ──────────────────────────────
    public function index(Request $request, int $projectId): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $query = Submittal::with(['revisions.attachments', 'auditTrails'])
            ->where('company_id', $companyId)
            ->where('project_id', $projectId);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('description', 'like', "%$s%")
                  ->orWhere('ref_no', 'like', "%$s%");
            });
        }
        if ($request->filled('family'))  $query->where('family', $request->family);
        if ($request->filled('status'))  $query->where('last_status', $request->status);

        return $this->success($query->orderBy('sn')->get());
    }

    // ── POST /projects/{projectId}/submittals ─────────────────────────────
    public function store(Request $request, int $projectId): JsonResponse
    {
        $request->validate([
            'sn'          => 'nullable|integer',
            'family'      => 'required|string|max:50',
            'ref_no'      => 'nullable|string|max:255',
            'description' => 'required|string',
            'last_status' => 'nullable|string|max:100',
            'submit_date' => 'nullable|date',
        ]);

        $companyId = auth()->user()->company_id;
        $sn = $request->sn ?? (Submittal::where('project_id', $projectId)->max('sn') ?? 0) + 1;

        $submittal = Submittal::create([
            'company_id'  => $companyId,
            'project_id'  => $projectId,
            'sn'          => $sn,
            'family'      => $request->family,
            'ref_no'      => $request->ref_no,
            'description' => $request->description,
            'last_status' => $request->last_status,
            'submit_date' => $request->submit_date,
        ]);

        SubmittalAuditTrail::create([
            'submittal_id' => $submittal->id,
            'action'       => 'Created',
            'by_name'      => auth()->user()->name ?? 'User',
            'occurred_at'  => now(),
        ]);

        return $this->created($submittal->load(['revisions.attachments', 'auditTrails']), 'تم الإنشاء بنجاح');
    }

    // ── PUT /projects/{projectId}/submittals/{id} ─────────────────────────
    public function update(Request $request, int $projectId, int $id): JsonResponse
    {
        $submittal = Submittal::where('company_id', auth()->user()->company_id)
            ->where('project_id', $projectId)->findOrFail($id);

        $request->validate([
            'family'      => 'sometimes|string|max:50',
            'ref_no'      => 'nullable|string|max:255',
            'description' => 'sometimes|string',
            'last_status' => 'nullable|string|max:100',
            'submit_date' => 'nullable|date',
        ]);

        $submittal->update($request->only(['family', 'ref_no', 'description', 'last_status', 'submit_date']));

        SubmittalAuditTrail::create([
            'submittal_id' => $submittal->id,
            'action'       => 'Updated',
            'by_name'      => auth()->user()->name ?? 'User',
            'occurred_at'  => now(),
        ]);

        return $this->success($submittal->fresh()->load(['revisions.attachments', 'auditTrails']));
    }

    // ── DELETE /projects/{projectId}/submittals/{id} ──────────────────────
    public function destroy(int $projectId, int $id): JsonResponse
    {
        $submittal = Submittal::where('company_id', auth()->user()->company_id)
            ->where('project_id', $projectId)->findOrFail($id);

        foreach ($submittal->revisions as $rev) {
            foreach ($rev->attachments as $att) {
                Storage::disk('public')->delete($att->file_path);
            }
        }
        $submittal->delete();

        return $this->success(null, 'تم الحذف بنجاح');
    }

    // ── POST /projects/{projectId}/submittals/{id}/revisions ──────────────
    public function storeRevision(Request $request, int $projectId, int $id): JsonResponse
    {
        $submittal = Submittal::where('company_id', auth()->user()->company_id)
            ->where('project_id', $projectId)->findOrFail($id);

        $request->validate([
            'rev_number'   => 'nullable|string|max:50',
            'send_date'    => 'nullable|date',
            'reply_date'   => 'nullable|date',
            'reply_status' => 'nullable|string|max:100',
            'notes'        => 'nullable|string',
        ]);

        $sortOrder = ($submittal->revisions()->max('sort_order') ?? -1) + 1;

        $revision = SubmittalRevision::create([
            'submittal_id' => $submittal->id,
            'rev_number'   => $request->rev_number ?: "REV.0{$sortOrder}",
            'send_date'    => $request->send_date    ?: null,
            'reply_date'   => $request->reply_date   ?: null,
            'reply_status' => $request->reply_status ?: null,
            'notes'        => $request->notes,
            'sort_order'   => $sortOrder,
        ]);

        if ($request->reply_status) {
            $submittal->update(['last_status' => $request->reply_status]);
        }

        SubmittalAuditTrail::create([
            'submittal_id' => $submittal->id,
            'action'       => "Added {$revision->rev_number}",
            'by_name'      => auth()->user()->name ?? 'User',
            'occurred_at'  => now(),
        ]);

        return $this->created(
            $revision->load('attachments'),
            'تمت الإضافة'
        );
    }

    // ── PUT /projects/{projectId}/submittals/{id}/revisions/{rid} ─────────
    public function updateRevision(Request $request, int $projectId, int $id, int $rid): JsonResponse
    {
        $submittal = Submittal::where('company_id', auth()->user()->company_id)
            ->where('project_id', $projectId)->findOrFail($id);

        $revision = SubmittalRevision::where('submittal_id', $submittal->id)->findOrFail($rid);

        $request->validate([
            'rev_number'   => 'nullable|string|max:50',
            'send_date'    => 'nullable|date',
            'reply_date'   => 'nullable|date',
            'reply_status' => 'nullable|string|max:100',
            'notes'        => 'nullable|string',
        ]);

        $revision->update([
            'rev_number'   => $request->rev_number,
            'send_date'    => $request->send_date    ?: null,
            'reply_date'   => $request->reply_date   ?: null,
            'reply_status' => $request->reply_status ?: null,
            'notes'        => $request->notes,
        ]);

        // Sync last_status to latest revision with a status
        $latestStatus = $submittal->revisions()
            ->latest('sort_order')
            ->whereNotNull('reply_status')
            ->value('reply_status');
        if ($latestStatus) {
            $submittal->update(['last_status' => $latestStatus]);
        }

        SubmittalAuditTrail::create([
            'submittal_id' => $submittal->id,
            'action'       => "Updated {$revision->rev_number}",
            'by_name'      => auth()->user()->name ?? 'User',
            'occurred_at'  => now(),
        ]);

        return $this->success($revision->fresh()->load('attachments'));
    }

    // ── DELETE /projects/{projectId}/submittals/{id}/revisions/{rid} ──────
    public function destroyRevision(int $projectId, int $id, int $rid): JsonResponse
    {
        $submittal = Submittal::where('company_id', auth()->user()->company_id)
            ->where('project_id', $projectId)->findOrFail($id);

        $revision = SubmittalRevision::where('submittal_id', $submittal->id)->findOrFail($rid);

        foreach ($revision->attachments as $att) {
            Storage::disk('public')->delete($att->file_path);
        }
        $revNum = $revision->rev_number;
        $revision->delete();

        SubmittalAuditTrail::create([
            'submittal_id' => $submittal->id,
            'action'       => "Deleted {$revNum}",
            'by_name'      => auth()->user()->name ?? 'User',
            'occurred_at'  => now(),
        ]);

        return $this->success(null, 'تم الحذف');
    }

    // ── POST …/revisions/{rid}/attachments ───────────────────────────────
    public function uploadAttachment(Request $request, int $projectId, int $id, int $rid): JsonResponse
    {
        $submittal = Submittal::where('company_id', auth()->user()->company_id)
            ->where('project_id', $projectId)->findOrFail($id);

        $revision = SubmittalRevision::where('submittal_id', $submittal->id)->findOrFail($rid);

        $request->validate([
            'file'            => 'required|file|max:20480',
            'attachment_type' => 'required|in:send,reply',
        ]);

        $file = $request->file('file');
        $path = $file->store("submittals/{$id}/revisions/{$rid}", 'public');

        $attachment = SubmittalAttachment::create([
            'revision_id'     => $revision->id,
            'attachment_type' => $request->attachment_type,
            'document_name'   => $file->getClientOriginalName(),
            'file_name'       => $file->getClientOriginalName(),
            'file_path'       => $path,
            'file_mime'       => $file->getMimeType(),
            'file_size'       => $file->getSize(),
        ]);

        return $this->created($attachment);
    }

    // ── DELETE …/revisions/{rid}/attachments/{aid} ───────────────────────
    public function destroyAttachment(int $projectId, int $id, int $rid, int $aid): JsonResponse
    {
        $submittal = Submittal::where('company_id', auth()->user()->company_id)
            ->where('project_id', $projectId)->findOrFail($id);

        $revision   = SubmittalRevision::where('submittal_id', $submittal->id)->findOrFail($rid);
        $attachment = SubmittalAttachment::where('revision_id', $revision->id)->findOrFail($aid);

        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return $this->success(null, 'تم الحذف');
    }

    // ── POST /projects/{projectId}/submittals/bulk-import ─────────────────
    public function bulkImport(Request $request, int $projectId): JsonResponse
    {
        $request->validate([
            'submittals'               => 'required|array',
            'submittals.*.description' => 'required|string',
            'submittals.*.family'      => 'nullable|string|max:50',
        ]);

        $companyId = auth()->user()->company_id;
        $maxSN     = Submittal::where('project_id', $projectId)->max('sn') ?? 0;
        $count     = 0;

        DB::transaction(function () use ($request, $projectId, $companyId, $maxSN, &$count) {
            foreach ($request->submittals as $i => $data) {
                $submittal = Submittal::create([
                    'company_id'  => $companyId,
                    'project_id'  => $projectId,
                    'sn'          => $data['sn'] ?? $maxSN + $i + 1,
                    'family'      => $data['family']      ?? 'General',
                    'ref_no'      => $data['ref_no']      ?? null,
                    'description' => $data['description'],
                    'last_status' => $data['last_status'] ?? null,
                    'submit_date' => !empty($data['submit_date']) ? $data['submit_date'] : null,
                ]);

                foreach (($data['revisions'] ?? []) as $ri => $rev) {
                    if (empty($rev['send_date']) && empty($rev['reply_date'])) continue;
                    SubmittalRevision::create([
                        'submittal_id' => $submittal->id,
                        'rev_number'   => $rev['rev_number'] ?? "REV.0{$ri}",
                        'send_date'    => $rev['send_date']    ?: null,
                        'reply_date'   => $rev['reply_date']   ?: null,
                        'reply_status' => $rev['reply_status'] ?: null,
                        'notes'        => $rev['notes']        ?? null,
                        'sort_order'   => $ri,
                    ]);
                }

                SubmittalAuditTrail::create([
                    'submittal_id' => $submittal->id,
                    'action'       => 'Imported from Excel',
                    'by_name'      => auth()->user()->name ?? 'User',
                    'occurred_at'  => now(),
                ]);
                $count++;
            }
        });

        return $this->success(['count' => $count], "تم استيراد {$count} Submittal بنجاح");
    }
}
