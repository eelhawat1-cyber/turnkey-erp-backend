<?php

namespace App\Http\Controllers\Api\V1\Projects;

use App\Http\Controllers\Controller;
use App\Models\ProjectInvoiceConfig;
use App\Models\ProjectInvoiceMilestone;
use App\Models\ProjectInvoice;
use App\Models\ProjectInvoicePayment;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectInvoiceController extends Controller
{
    use ApiResponse;

    // ── GET /projects/{projectId}/invoices ────────────────────────────────
    public function show(int $projectId): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $config = ProjectInvoiceConfig::firstOrCreate(
            ['project_id' => $projectId],
            ['company_id' => $companyId, 'contract_value' => 0, 'variation_total' => 0, 'retention_pct' => 0]
        );

        $milestones = ProjectInvoiceMilestone::where('project_id', $projectId)
            ->where('company_id', $companyId)
            ->orderBy('planned_date')
            ->get()
            ->map(fn ($m) => [
                'id'              => $m->id,
                'name'            => $m->name,
                'percentage'      => $m->percentage,
                'expected_value'  => $m->expected_value,
                'planned_date'    => $m->planned_date?->format('Y-m-d'),
                'actual_date'     => $m->actual_date?->format('Y-m-d'),
                'collection_date' => $m->collection_date?->format('Y-m-d'),
                'status'          => $m->status,
                'linked_invoice_id' => $m->linked_invoice_id,
            ]);

        $invoices = ProjectInvoice::where('project_id', $projectId)
            ->where('company_id', $companyId)
            ->with('payments')
            ->orderBy('issue_date')
            ->get()
            ->map(fn ($inv) => [
                'id'               => $inv->id,
                'invoice_number'   => $inv->invoice_number,
                'milestone_id'     => $inv->milestone_id,
                'value'            => $inv->value,
                'tax_pct'          => $inv->tax_pct,
                'total_with_tax'   => $inv->total_with_tax,
                'issue_date'       => $inv->issue_date?->format('Y-m-d'),
                'due_date'         => $inv->due_date?->format('Y-m-d'),
                'status'           => $inv->status,
                'collected_amount' => $inv->collected_amount,
                'notes'            => $inv->notes,
                'attachments'      => $inv->attachments ?? [],
            ]);

        $payments = ProjectInvoicePayment::where('project_id', $projectId)
            ->where('company_id', $companyId)
            ->orderByDesc('date')
            ->get()
            ->map(fn ($p) => [
                'id'         => $p->id,
                'invoice_id' => $p->invoice_id,
                'amount'     => $p->amount,
                'date'       => $p->date?->format('Y-m-d'),
                'method'     => $p->method,
                'ref'        => $p->ref,
                'notes'      => $p->notes,
            ]);

        return $this->success([
            'config'     => [
                'contract_value'    => $config->contract_value,
                'variation_total'   => $config->variation_total,
                'retention_pct'     => $config->retention_pct,
                'retention_released'=> $config->retention_released,
                'retention_expected'=> $config->retention_expected?->format('Y-m-d'),
            ],
            'milestones' => $milestones,
            'invoices'   => $invoices,
            'payments'   => $payments,
        ]);
    }

    // ── PUT /projects/{projectId}/invoices/config ─────────────────────────
    public function updateConfig(Request $request, int $projectId): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'contract_value'     => 'required|numeric|min:0',
            'variation_total'    => 'nullable|numeric',
            'retention_pct'      => 'nullable|numeric|min:0|max:100',
            'retention_released' => 'nullable|numeric|min:0',
            'retention_expected' => 'nullable|date',
        ]);

        $config = ProjectInvoiceConfig::updateOrCreate(
            ['project_id' => $projectId],
            array_merge($validated, ['company_id' => $companyId])
        );

        return $this->success([
            'contract_value'    => $config->contract_value,
            'variation_total'   => $config->variation_total,
            'retention_pct'     => $config->retention_pct,
            'retention_released'=> $config->retention_released,
            'retention_expected'=> $config->retention_expected?->format('Y-m-d'),
        ]);
    }

    // ── POST /projects/{projectId}/invoices/milestones ────────────────────
    public function storeMilestone(Request $request, int $projectId): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'percentage'      => 'nullable|numeric|min:0|max:100',
            'expected_value'  => 'nullable|numeric|min:0',
            'planned_date'    => 'nullable|date',
            'actual_date'     => 'nullable|date',
            'collection_date' => 'nullable|date',
            'status'          => 'nullable|in:planned,invoiced,collected,delayed',
            'linked_invoice_id' => 'nullable|integer',
        ]);

        $milestone = ProjectInvoiceMilestone::create(array_merge($validated, [
            'project_id' => $projectId,
            'company_id' => $companyId,
        ]));

        return $this->created([
            'id'              => $milestone->id,
            'name'            => $milestone->name,
            'percentage'      => $milestone->percentage,
            'expected_value'  => $milestone->expected_value,
            'planned_date'    => $milestone->planned_date?->format('Y-m-d'),
            'actual_date'     => $milestone->actual_date?->format('Y-m-d'),
            'collection_date' => $milestone->collection_date?->format('Y-m-d'),
            'status'          => $milestone->status,
            'linked_invoice_id' => $milestone->linked_invoice_id,
        ]);
    }

    // ── PUT /projects/{projectId}/invoices/milestones/{id} ────────────────
    public function updateMilestone(Request $request, int $projectId, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $milestone = ProjectInvoiceMilestone::where('id', $id)
            ->where('project_id', $projectId)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $validated = $request->validate([
            'name'            => 'sometimes|string|max:255',
            'percentage'      => 'nullable|numeric|min:0|max:100',
            'expected_value'  => 'nullable|numeric|min:0',
            'planned_date'    => 'nullable|date',
            'actual_date'     => 'nullable|date',
            'collection_date' => 'nullable|date',
            'status'          => 'nullable|in:planned,invoiced,collected,delayed',
            'linked_invoice_id' => 'nullable|integer',
        ]);

        $milestone->update($validated);

        return $this->success([
            'id'              => $milestone->id,
            'name'            => $milestone->name,
            'percentage'      => $milestone->percentage,
            'expected_value'  => $milestone->expected_value,
            'planned_date'    => $milestone->planned_date?->format('Y-m-d'),
            'actual_date'     => $milestone->actual_date?->format('Y-m-d'),
            'collection_date' => $milestone->collection_date?->format('Y-m-d'),
            'status'          => $milestone->status,
            'linked_invoice_id' => $milestone->linked_invoice_id,
        ]);
    }

    // ── DELETE /projects/{projectId}/invoices/milestones/{id} ─────────────
    public function destroyMilestone(int $projectId, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        ProjectInvoiceMilestone::where('id', $id)
            ->where('project_id', $projectId)
            ->where('company_id', $companyId)
            ->firstOrFail()
            ->delete();

        return $this->success(null, 'تم حذف المرحلة بنجاح');
    }

    // ── POST /projects/{projectId}/invoices ───────────────────────────────
    public function storeInvoice(Request $request, int $projectId): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'invoice_number' => 'required|string|max:100',
            'milestone_id'   => 'nullable|integer',
            'value'          => 'required|numeric|min:0',
            'tax_pct'        => 'nullable|numeric|min:0|max:100',
            'total_with_tax' => 'nullable|numeric|min:0',
            'issue_date'     => 'required|date',
            'due_date'       => 'nullable|date',
            'status'         => 'nullable|in:draft,sent,partial,paid,overdue,cancelled',
            'notes'          => 'nullable|string',
            'attachments'    => 'nullable|array',
        ]);

        if (!isset($validated['total_with_tax'])) {
            $taxPct = $validated['tax_pct'] ?? 15;
            $validated['total_with_tax'] = $validated['value'] * (1 + $taxPct / 100);
        }

        $invoice = ProjectInvoice::create(array_merge($validated, [
            'project_id' => $projectId,
            'company_id' => $companyId,
        ]));

        return $this->created($this->formatInvoice($invoice));
    }

    // ── PUT /projects/{projectId}/invoices/{id} ───────────────────────────
    public function updateInvoice(Request $request, int $projectId, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $invoice = ProjectInvoice::where('id', $id)
            ->where('project_id', $projectId)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $validated = $request->validate([
            'invoice_number'   => 'sometimes|string|max:100',
            'milestone_id'     => 'nullable|integer',
            'value'            => 'sometimes|numeric|min:0',
            'tax_pct'          => 'nullable|numeric|min:0|max:100',
            'total_with_tax'   => 'nullable|numeric|min:0',
            'issue_date'       => 'sometimes|date',
            'due_date'         => 'nullable|date',
            'status'           => 'nullable|in:draft,sent,partial,paid,overdue,cancelled',
            'collected_amount' => 'nullable|numeric|min:0',
            'notes'            => 'nullable|string',
            'attachments'      => 'nullable|array',
        ]);

        $invoice->update($validated);

        return $this->success($this->formatInvoice($invoice->fresh()));
    }

    // ── DELETE /projects/{projectId}/invoices/{id} ────────────────────────
    public function destroyInvoice(int $projectId, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        ProjectInvoice::where('id', $id)
            ->where('project_id', $projectId)
            ->where('company_id', $companyId)
            ->firstOrFail()
            ->delete();

        return $this->success(null, 'تم حذف الفاتورة بنجاح');
    }

    // ── POST /projects/{projectId}/invoices/{invoiceId}/payments ──────────
    public function storePayment(Request $request, int $projectId, int $invoiceId): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $invoice = ProjectInvoice::where('id', $invoiceId)
            ->where('project_id', $projectId)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'date'   => 'required|date',
            'method' => 'nullable|in:bank_transfer,check,cash,other',
            'ref'    => 'nullable|string|max:200',
            'notes'  => 'nullable|string',
        ]);

        $payment = ProjectInvoicePayment::create(array_merge($validated, [
            'invoice_id' => $invoiceId,
            'project_id' => $projectId,
            'company_id' => $companyId,
        ]));

        // Auto-update invoice collected_amount and status
        $totalPaid = ProjectInvoicePayment::where('invoice_id', $invoiceId)->sum('amount');
        $total     = $invoice->total_with_tax ?: $invoice->value;
        $newStatus = $totalPaid >= $total ? 'paid' : ($totalPaid > 0 ? 'partial' : $invoice->status);
        $invoice->update(['collected_amount' => $totalPaid, 'status' => $newStatus]);

        return $this->created([
            'id'         => $payment->id,
            'invoice_id' => $payment->invoice_id,
            'amount'     => $payment->amount,
            'date'       => $payment->date?->format('Y-m-d'),
            'method'     => $payment->method,
            'ref'        => $payment->ref,
            'notes'      => $payment->notes,
            'invoice'    => $this->formatInvoice($invoice->fresh()),
        ]);
    }

    // ── DELETE /projects/{projectId}/invoices/{invoiceId}/payments/{id} ───
    public function destroyPayment(int $projectId, int $invoiceId, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        ProjectInvoicePayment::where('id', $id)
            ->where('invoice_id', $invoiceId)
            ->where('company_id', $companyId)
            ->firstOrFail()
            ->delete();

        // Recalculate collected_amount
        $invoice   = ProjectInvoice::findOrFail($invoiceId);
        $totalPaid = ProjectInvoicePayment::where('invoice_id', $invoiceId)->sum('amount');
        $total     = $invoice->total_with_tax ?: $invoice->value;
        $newStatus = $totalPaid >= $total && $total > 0 ? 'paid' : ($totalPaid > 0 ? 'partial' : 'sent');
        $invoice->update(['collected_amount' => $totalPaid, 'status' => $newStatus]);

        return $this->success(null, 'تم حذف الدفعة بنجاح');
    }

    private function formatInvoice(ProjectInvoice $inv): array
    {
        return [
            'id'               => $inv->id,
            'invoice_number'   => $inv->invoice_number,
            'milestone_id'     => $inv->milestone_id,
            'value'            => $inv->value,
            'tax_pct'          => $inv->tax_pct,
            'total_with_tax'   => $inv->total_with_tax,
            'issue_date'       => $inv->issue_date?->format('Y-m-d'),
            'due_date'         => $inv->due_date?->format('Y-m-d'),
            'status'           => $inv->status,
            'collected_amount' => $inv->collected_amount,
            'notes'            => $inv->notes,
            'attachments'      => $inv->attachments ?? [],
        ];
    }
}
