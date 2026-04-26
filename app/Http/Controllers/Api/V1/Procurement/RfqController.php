<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Rfq;
use App\Services\Procurement\RfqService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RfqController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly RfqService $service) {}

    public function index(Request $request): JsonResponse
    {
        $rfqs = $this->service->list($request->only([
            'status', 'project_id', 'vendor_id', 'search', 'date_from', 'date_to',
        ]));
        return $this->paginated($rfqs);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'project_id'   => 'nullable|exists:projects,id',
            'vendor_id'    => 'nullable|exists:vendors,id',
            'po_reference' => 'nullable|string|max:255',
            'issue_date'   => 'required|date',
            'deadline'     => 'nullable|date',
            'notes'        => 'nullable|string',
        ]);

        $rfq = $this->service->create($data);
        return $this->created($rfq);
    }

    public function show(int $id): JsonResponse
    {
        $rfq = $this->service->findOrFail($id);
        return $this->success($rfq);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'project_id'   => 'sometimes|nullable|exists:projects,id',
            'vendor_id'    => 'sometimes|nullable|exists:vendors,id',
            'po_reference' => 'sometimes|nullable|string|max:255',
            'issue_date'   => 'sometimes|date',
            'deadline'     => 'sometimes|nullable|date',
            'notes'        => 'sometimes|nullable|string',
        ]);

        $rfq = $this->service->update($id, $data);
        return $this->success($rfq);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->service->delete($id);
        return $this->success(null, 'تم حذف الطلب بنجاح');
    }
}
