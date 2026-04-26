<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Http\Controllers\Controller;
use App\Services\Procurement\GrnService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GrnController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly GrnService $service) {}

    /**
     * قائمة سندات الاستلام مع فلاتر اختيارية.
     */
    public function index(Request $request): JsonResponse
    {
        $grns = $this->service->list($request->only([
            'status', 'purchase_order_id', 'warehouse_id', 'search', 'date_from', 'date_to',
        ]));

        return $this->paginated($grns);
    }

    /**
     * إنشاء سند استلام جديد (مسودة).
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate($this->rules());
        $grn = $this->service->create($request->all());

        return $this->created($grn, 'تم إنشاء سند الاستلام بنجاح');
    }

    /**
     * عرض سند استلام واحد بتفاصيله كاملة.
     */
    public function show(int $id): JsonResponse
    {
        $grn = $this->service->findOrFail($id);

        return $this->success($grn);
    }

    /**
     * تعديل سند استلام في حالة مسودة.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate($this->updateRules());
        $grn = $this->service->update($id, $request->all());

        return $this->success($grn, 'تم تحديث سند الاستلام بنجاح');
    }

    /**
     * حذف سند استلام في حالة مسودة.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->service->delete($id);

        return $this->success(null, 'تم حذف سند الاستلام بنجاح');
    }

    /**
     * تأكيد سند الاستلام وتحديث المخزون.
     */
    public function confirm(int $id): JsonResponse
    {
        $grn = $this->service->confirm($id);

        return $this->success($grn, 'تم تأكيد سند الاستلام وتحديث المخزون');
    }

    /**
     * إلغاء سند استلام لم يُؤكد بعد.
     */
    public function cancel(int $id): JsonResponse
    {
        $grn = $this->service->cancel($id);

        return $this->success($grn, 'تم إلغاء سند الاستلام');
    }

    // ── Validation rules ──────────────────────────────────────────────────────

    private function rules(): array
    {
        return [
            'purchase_order_id'            => 'required|exists:purchase_orders,id',
            'warehouse_id'                 => 'required|exists:warehouses,id',
            'receipt_date'                 => 'required|date',
            'delivery_note_number'         => 'nullable|string|max:100',
            'vehicle_number'               => 'nullable|string|max:100',
            'notes'                        => 'nullable|string',
            'items'                        => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|exists:purchase_order_items,id',
            'items.*.quantity_received'    => 'required|numeric|min:0.001',
            'items.*.condition'            => 'nullable|in:good,damaged,rejected',
            'items.*.notes'                => 'nullable|string|max:255',
        ];
    }

    private function updateRules(): array
    {
        return [
            'warehouse_id'                 => 'sometimes|exists:warehouses,id',
            'receipt_date'                 => 'sometimes|date',
            'delivery_note_number'         => 'nullable|string|max:100',
            'vehicle_number'               => 'nullable|string|max:100',
            'notes'                        => 'nullable|string',
            'items'                        => 'sometimes|array|min:1',
            'items.*.purchase_order_item_id' => 'required_with:items|exists:purchase_order_items,id',
            'items.*.quantity_received'    => 'required_with:items|numeric|min:0.001',
            'items.*.condition'            => 'nullable|in:good,damaged,rejected',
            'items.*.notes'                => 'nullable|string|max:255',
        ];
    }
}
