<?php
namespace App\Http\Controllers\Api\V1\Procurement;

use App\Http\Controllers\Controller;
use App\Models\PoPaymentSchedule;
use App\Models\PurchaseOrder;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PoPaymentScheduleController extends Controller
{
    use ApiResponse;

    public function index(int $poId): JsonResponse
    {
        $po        = PurchaseOrder::where('company_id', auth()->user()->company_id)->findOrFail($poId);
        $schedules = $po->paymentSchedules()->get();

        // Auto-update overdue statuses
        foreach ($schedules as $s) { $s->autoUpdateStatus(); }
        $schedules = $po->paymentSchedules()->get();
        $schedules->each(fn($s) => $s->append('attachment_url'));

        return $this->success($schedules);
    }

    public function store(Request $request, int $poId): JsonResponse
    {
        $po = PurchaseOrder::where('company_id', auth()->user()->company_id)->findOrFail($poId);

        $request->validate([
            'schedules'                      => 'required|array|min:1',
            'schedules.*.installment_number' => 'required|integer|min:1',
            'schedules.*.percentage'         => 'required|numeric|min:0|max:100',
            'schedules.*.amount'             => 'required|numeric|min:0',
            'schedules.*.due_date'           => 'required|date',
            'schedules.*.notes'              => 'nullable|string|max:500',
        ]);

        // Validate total percentage = 100
        $totalPct = collect($request->schedules)->sum('percentage');
        if (abs($totalPct - 100) > 0.01) {
            return response()->json(['message' => 'مجموع النسب يجب أن يساوي 100%'], 422);
        }

        // Delete old schedules and recreate
        $po->paymentSchedules()->whereNot('status', 'paid')->delete();

        $created = [];
        foreach ($request->schedules as $s) {
            $created[] = PoPaymentSchedule::create([
                'purchase_order_id'  => $po->id,
                'installment_number' => $s['installment_number'],
                'percentage'         => $s['percentage'],
                'amount'             => $s['amount'],
                'due_date'           => $s['due_date'],
                'status'             => 'pending',
                'notes'              => $s['notes'] ?? null,
            ]);
        }

        return $this->created($created, 'تم حفظ جدول السداد بنجاح');
    }

    public function markPaid(Request $request, int $poId, int $scheduleId): JsonResponse
    {
        $po       = PurchaseOrder::where('company_id', auth()->user()->company_id)->findOrFail($poId);
        $schedule = PoPaymentSchedule::where('purchase_order_id', $po->id)->findOrFail($scheduleId);

        $request->validate([
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'notes'      => 'nullable|string|max:500',
        ]);

        $data = [
            'status'  => 'paid',
            'paid_at' => now(),
            'paid_by' => auth()->id(),
            'notes'   => $request->notes ?? $schedule->notes,
        ];

        if ($request->hasFile('attachment')) {
            if ($schedule->attachment_path) {
                Storage::disk('public')->delete($schedule->attachment_path);
            }
            $file = $request->file('attachment');
            $data['attachment_path'] = $file->store("po/{$poId}/payments", 'public');
            $data['attachment_name'] = $file->getClientOriginalName();
        }

        $schedule->update($data);
        $schedule->append('attachment_url');

        return $this->success($schedule, 'تم تسجيل الدفعة بنجاح');
    }

    public function markPending(int $poId, int $scheduleId): JsonResponse
    {
        $po       = PurchaseOrder::where('company_id', auth()->user()->company_id)->findOrFail($poId);
        $schedule = PoPaymentSchedule::where('purchase_order_id', $po->id)->findOrFail($scheduleId);

        $schedule->update(['status' => 'pending', 'paid_at' => null, 'paid_by' => null]);

        return $this->success($schedule, 'تم إعادة الدفعة لحالة معلقة');
    }

    public function update(Request $request, int $poId, int $scheduleId): JsonResponse
    {
        $po       = PurchaseOrder::where('company_id', auth()->user()->company_id)->findOrFail($poId);
        $schedule = PoPaymentSchedule::where('purchase_order_id', $po->id)->findOrFail($scheduleId);

        if ($schedule->status === 'paid') {
            return response()->json(['message' => 'لا يمكن تعديل دفعة مدفوعة'], 422);
        }

        $request->validate([
            'percentage' => 'required|numeric|min:0.1|max:100',
            'amount'     => 'required|numeric|min:0',
            'due_date'   => 'required|date',
        ]);

        // Validate that total percentages still equal 100
        $otherPct = PoPaymentSchedule::where('purchase_order_id', $po->id)
            ->where('id', '!=', $scheduleId)
            ->sum('percentage');

        if (abs(($otherPct + (float) $request->percentage) - 100) > 0.5) {
            return response()->json([
                'message' => 'مجموع النسب يجب أن يساوي 100%، المتاح: ' . round(100 - $otherPct, 2) . '%'
            ], 422);
        }

        $schedule->update([
            'percentage' => $request->percentage,
            'amount'     => $request->amount,
            'due_date'   => $request->due_date,
        ]);

        return $this->success($schedule, 'تم تحديث الدفعة بنجاح');
    }
}
