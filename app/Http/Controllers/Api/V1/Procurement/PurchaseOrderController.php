<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Services\Procurement\PurchaseOrderService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly PurchaseOrderService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', \App\Models\PurchaseOrder::class);
        $pos = $this->service->list($request->only([
            'status', 'vendor_id', 'project_id', 'search', 'date_from', 'date_to',
        ]));
        return $this->paginated($pos);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', \App\Models\PurchaseOrder::class);
        $request->validate($this->rules());
        $po = $this->service->create($request->all());
        return $this->created($po, 'تم إنشاء أمر الشراء بنجاح');
    }

    public function show(int $id): JsonResponse
    {
        $po = $this->service->findOrFail($id);
        $this->authorize('view', $po);
        return $this->success($po);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $po = $this->service->findOrFail($id);
        $this->authorize('update', $po);
        $request->validate($this->rules());
        $po = $this->service->update($id, $request->all());
        return $this->success($po, 'تم تحديث أمر الشراء بنجاح');
    }

    public function destroy(int $id): JsonResponse
    {
        $po = $this->service->findOrFail($id);
        $this->authorize('delete', $po);
        $this->service->delete($id);
        return $this->success(null, 'تم حذف أمر الشراء بنجاح');
    }

    public function submit(int $id): JsonResponse
    {
        $po = $this->service->submit($id);
        return $this->success($po, 'تم إرسال أمر الشراء للموافقة');
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $request->validate(['notes' => 'nullable|string|max:500']);
        $po = $this->service->approve($id, $request->notes);
        return $this->success($po, 'تمت الموافقة على أمر الشراء');
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $request->validate(['reason' => 'required|string|max:500']);
        $po = $this->service->reject($id, $request->reason);
        return $this->success($po, 'تم رفض أمر الشراء');
    }

    public function pending(): JsonResponse
    {
        $pos = $this->service->getPendingForUser(auth()->id());
        return $this->paginated($pos);
    }

    public function tracker(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $pos = PurchaseOrder::where('company_id', $companyId)
            ->with(['vendor:id,name', 'project:id,name', 'paymentSchedules'])
            ->orderBy('po_date', 'desc')
            ->get();

        // Auto-update overdue statuses
        foreach ($pos as $po) {
            foreach ($po->paymentSchedules as $s) {
                $s->autoUpdateStatus();
            }
        }

        // Reload after status updates
        $pos->load('paymentSchedules');

        $data = $pos->map(function ($po) {
            $schedules    = $po->paymentSchedules;
            $paidCount    = $schedules->where('status', 'paid')->count();
            $overdueCount = $schedules->where('status', 'overdue')->count();
            $paidAmount   = $schedules->where('status', 'paid')->sum('amount');

            return [
                'id'            => $po->id,
                'po_number'     => $po->po_number,
                'status'        => $po->status,
                'total_amount'  => (float) $po->total_amount,
                'po_date'       => $po->po_date?->toDateString(),
                'vendor_id'     => $po->vendor_id,
                'vendor_name'   => $po->vendor?->name,
                'project_id'    => $po->project_id,
                'project_name'  => $po->project?->name,
                'paid_count'    => $paidCount,
                'overdue_count' => $overdueCount,
                'paid_amount'   => (float) $paidAmount,
                'schedules'     => $schedules->map(fn($s) => [
                    'id'                 => $s->id,
                    'installment_number' => $s->installment_number,
                    'percentage'         => (float) $s->percentage,
                    'amount'             => (float) $s->amount,
                    'due_date'           => $s->due_date?->toDateString(),
                    'status'             => $s->status,
                    'paid_at'            => $s->paid_at?->toDateString(),
                    'notes'              => $s->notes,
                ])->values(),
            ];
        });

        return $this->success($data->values());
    }

    private function rules(): array
    {
        return [
            'vendor_id'      => 'required|exists:vendors,id',
            'warehouse_id'   => 'required|exists:warehouses,id',
            'project_id'     => 'nullable|exists:projects,id',
            'po_date'        => 'required|date',
            'expected_date'  => 'nullable|date|after_or_equal:po_date',
            'currency'       => 'nullable|string|size:3',
            'exchange_rate'  => 'nullable|numeric|min:0.0001',
            'payment_terms'  => 'nullable|string|max:255',
            'delivery_terms' => 'nullable|string|max:255',
            'notes'          => 'nullable|string',
            'po_reference'   => 'nullable|string|max:255',
            'rfq_id'         => 'nullable|exists:rfqs,id',
            'rfq_reference'  => 'nullable|string|max:255',
            'items'          => 'required|array|min:1',
            'items.*.item_id'          => 'nullable|exists:items,id',
            'items.*.item_name'        => 'nullable|string|max:255',
            'items.*.unit'             => 'nullable|string|max:50',
            'items.*.uom_id'           => 'nullable|exists:units_of_measure,id',
            'items.*.quantity'         => 'required|numeric|min:0.001',
            'items.*.unit_price'       => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.tax_percent'      => 'nullable|numeric|min:0|max:100',
            'items.*.notes'            => 'nullable|string|max:255',
        ];
    }
}
