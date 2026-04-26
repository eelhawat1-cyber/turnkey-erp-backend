<?php

namespace App\Http\Controllers\Api\V1\Projects;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProjectController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Project::with(['manager:id,name'])
            ->where('company_id', auth()->user()->company_id);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('code', 'like', "%{$request->search}%")
                  ->orWhere('client_name', 'like', "%{$request->search}%")
                  ->orWhere('contract_number', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->filled('type'))   $query->where('type',   $request->type);

        $projects = $query->latest()->paginate(15);

        return $this->paginated($projects);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'              => 'required|string|max:255',
            'client_name'       => 'nullable|string|max:255',
            'location'          => 'nullable|string|max:255',
            'contract_number'   => 'nullable|string|max:100',
            'rfx_number'        => 'nullable|string|max:100',
            'type'              => 'required|in:active,tender,study',
            'status'            => 'nullable|in:planning,active,on_hold,completed,cancelled',
            'start_date'        => 'nullable|date',
            'end_date'          => 'nullable|date',
            'value_without_tax' => 'nullable|numeric|min:0',
            'value_with_tax'    => 'nullable|numeric|min:0',
            'contract_value'    => 'nullable|numeric|min:0',
            'budget'            => 'nullable|numeric|min:0',
            'manager_id'        => 'nullable|exists:users,id',
            'description'       => 'nullable|string',
            'currency'          => 'nullable|string|size:3',
            // Timeline
            'sign_date'     => 'nullable|date',
            'kickoff_date'  => 'nullable|date',
            'tcc_date'      => 'nullable|date',
            'tcc2_date'     => 'nullable|date',
            'fac_date'      => 'nullable|date',
            'pac_date'      => 'nullable|date',
        ]);

        $data = $request->all();
        $data['company_id']   = auth()->user()->company_id;
        // Ensure NOT-NULL columns with defaults never receive null
        $data['budget']       = $data['budget']       ?? 0;
        $data['actual_cost']  = $data['actual_cost']  ?? 0;
        $data['progress']     = $data['progress']     ?? 0;
        $data['contract_value'] = $data['contract_value'] ?? $data['value_without_tax'] ?? 0;
        // Remove empty string dates so they don't fail date casting
        foreach (['start_date','end_date','sign_date','kickoff_date','tcc_date','tcc2_date','fac_date','pac_date'] as $d) {
            if (isset($data[$d]) && $data[$d] === '') unset($data[$d]);
        }

        $project = Project::create($data);

        return $this->created($project->load('manager:id,name'), 'تم إنشاء المشروع بنجاح');
    }

    public function show(int $id): JsonResponse
    {
        $project = Project::with([
            'manager:id,name',
            'milestones' => fn($q) => $q->orderBy('planned_date'),
            'wbsItems'   => fn($q) => $q->whereNull('parent_id')->orderBy('code'),
            'attachments.uploader:id,name',
            'purchaseOrders' => fn($q) => $q->latest()->limit(10),
            'siteReports'    => fn($q) => $q->with('reportedBy:id,name')->latest('report_date')->limit(5),
        ])
        ->where('company_id', auth()->user()->company_id)
        ->findOrFail($id);

        return $this->success($project);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $project = Project::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $request->validate([
            'name'              => 'sometimes|required|string|max:255',
            'client_name'       => 'nullable|string|max:255',
            'location'          => 'nullable|string|max:255',
            'contract_number'   => 'nullable|string|max:100',
            'rfx_number'        => 'nullable|string|max:100',
            'type'              => 'sometimes|required|in:active,tender,study',
            'status'            => 'sometimes|required|in:planning,active,on_hold,completed,cancelled',
            'progress'          => 'sometimes|integer|min:0|max:100',
            'start_date'        => 'nullable|date',
            'end_date'          => 'nullable|date',
            'value_without_tax' => 'nullable|numeric|min:0',
            'value_with_tax'    => 'nullable|numeric|min:0',
            'contract_value'    => 'nullable|numeric|min:0',
            'budget'            => 'nullable|numeric|min:0',
            'description'       => 'nullable|string',
            'currency'          => 'nullable|string|size:3',
            // Timeline
            'sign_date'    => 'nullable|date',
            'kickoff_date' => 'nullable|date',
            'tcc_date'     => 'nullable|date',
            'tcc2_date'    => 'nullable|date',
            'fac_date'     => 'nullable|date',
            'pac_date'     => 'nullable|date',
        ]);

        $data = $request->all();
        // Remove empty string dates
        foreach (['start_date','end_date','sign_date','kickoff_date','tcc_date','tcc2_date','fac_date','pac_date'] as $d) {
            if (isset($data[$d]) && $data[$d] === '') unset($data[$d]);
        }
        // Prevent null on NOT-NULL columns
        if (array_key_exists('budget', $data) && $data['budget'] === null)      $data['budget']      = 0;
        if (array_key_exists('actual_cost', $data) && $data['actual_cost'] === null) $data['actual_cost'] = 0;

        $project->update($data);

        return $this->success(
            $project->fresh(['manager:id,name', 'attachments.uploader:id,name']),
            'تم تحديث المشروع بنجاح'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $project = Project::where('company_id', auth()->user()->company_id)->findOrFail($id);
        // Delete all attachment files
        foreach ($project->attachments as $att) {
            Storage::disk('public')->delete($att->file_path);
        }
        $project->delete();
        return $this->success(null, 'تم حذف المشروع بنجاح');
    }

    // ── Attachments ───────────────────────────────────────────────────────────

    public function uploadAttachment(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $project   = Project::where('company_id', $companyId)->findOrFail($id);

        $request->validate([
            'file'          => 'required|file|mimes:pdf,jpg,jpeg,png,gif,doc,docx,xlsx,xls,zip|max:20480',
            'document_name' => 'required|string|max:255',
            'document_type' => 'nullable|string|max:100',
            'notes'         => 'nullable|string|max:500',
        ]);

        $file = $request->file('file');
        $path = $file->store("projects/{$id}/attachments", 'public');

        $attachment = ProjectAttachment::create([
            'project_id'    => $project->id,
            'company_id'    => $companyId,
            'uploaded_by'   => auth()->id(),
            'document_name' => $request->document_name,
            'document_type' => $request->document_type,
            'file_name'     => $file->getClientOriginalName(),
            'file_path'     => $path,
            'file_mime'     => $file->getMimeType(),
            'file_size'     => $file->getSize(),
            'notes'         => $request->notes,
        ]);

        return $this->created($attachment->load('uploader:id,name'), 'تم رفع المرفق بنجاح');
    }

    public function deleteAttachment(int $projectId, int $attachmentId): JsonResponse
    {
        $project    = Project::where('company_id', auth()->user()->company_id)->findOrFail($projectId);
        $attachment = ProjectAttachment::where('project_id', $project->id)->findOrFail($attachmentId);

        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return $this->success(null, 'تم حذف المرفق بنجاح');
    }
}
