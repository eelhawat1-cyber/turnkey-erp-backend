<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Http\Controllers\Controller;
use App\Services\Procurement\MaterialRequestService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaterialRequestController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly MaterialRequestService $service) {}

    public function index(Request $request): JsonResponse
    {
        $mrs = $this->service->list($request->only(['status', 'project_id', 'search']));

        return $this->paginated($mrs);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'warehouse_id'                   => 'required|exists:warehouses,id',
            'project_id'                     => 'nullable|exists:projects,id',
            'required_date'                  => 'nullable|date',
            'notes'                          => 'nullable|string',
            'items'                          => 'required|array|min:1',
            'items.*.item_id'                => 'required|exists:items,id',
            'items.*.uom_id'                 => 'required|exists:units_of_measure,id',
            'items.*.quantity_requested'     => 'required|numeric|min:0.001',
            'items.*.notes'                  => 'nullable|string',
        ]);

        $mr = $this->service->create($request->all());

        return $this->created($mr, 'تم إنشاء طلب المواد بنجاح');
    }

    public function show(int $id): JsonResponse
    {
        return $this->success($this->service->findOrFail($id));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'warehouse_id'                   => 'sometimes|exists:warehouses,id',
            'project_id'                     => 'nullable|exists:projects,id',
            'required_date'                  => 'nullable|date',
            'notes'                          => 'nullable|string',
            'items'                          => 'sometimes|array|min:1',
            'items.*.item_id'                => 'required_with:items|exists:items,id',
            'items.*.uom_id'                 => 'required_with:items|exists:units_of_measure,id',
            'items.*.quantity_requested'     => 'required_with:items|numeric|min:0.001',
        ]);

        return $this->success($this->service->update($id, $request->all()), 'تم تحديث طلب المواد');
    }

    public function destroy(int $id): JsonResponse
    {
        $this->service->delete($id);

        return $this->success(null, 'تم حذف طلب المواد');
    }

    public function submit(int $id): JsonResponse
    {
        return $this->success($this->service->submit($id), 'تم إرسال الطلب للاعتماد');
    }

    public function approve(int $id): JsonResponse
    {
        return $this->success($this->service->approve($id), 'تم اعتماد الطلب');
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $request->validate(['reason' => 'required|string|max:500']);

        return $this->success($this->service->reject($id, $request->reason), 'تم رفض الطلب');
    }
}
