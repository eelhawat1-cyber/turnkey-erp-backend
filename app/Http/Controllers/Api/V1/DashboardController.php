<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\MaterialRequest;
use App\Models\Vendor;
use App\Models\WarehouseStock;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        // ── Projects ──────────────────────────────────────────────────────
        $projects = Project::where('company_id', $companyId)->get();

        $activeProjects = $projects->where('type', 'active');
        $totalProjects  = $projects->count();

        $avgProgress    = $activeProjects->count() > 0
            ? (int) round($activeProjects->avg('progress') ?? 0)
            : 0;

        $onTrackProjects = $activeProjects->filter(function ($p) {
            return !$p->end_date || now()->lte($p->end_date);
        })->count();

        $contractsValue = $projects->sum('contract_value');

        $projectsByStatus = [
            ['label' => 'قيد التنفيذ', 'count' => $activeProjects->where('status', 'active')->count(),    'color' => '#2563eb'],
            ['label' => 'لم يبدأ',     'count' => $activeProjects->where('status', 'planning')->count(),  'color' => '#94a3b8'],
            ['label' => 'متوقف',       'count' => $activeProjects->where('status', 'on_hold')->count(),   'color' => '#f59e0b'],
            ['label' => 'منتهي',       'count' => $projects->where('status', 'completed')->count(),       'color' => '#22c55e'],
        ];

        // ── Purchase Orders ───────────────────────────────────────────────
        $pendingPOs = PurchaseOrder::where('company_id', $companyId)
            ->whereIn('status', ['pending_approval', 'submitted'])
            ->count();

        $pendingApprovals = PurchaseOrder::where('company_id', $companyId)
            ->whereIn('status', ['pending_approval', 'submitted'])
            ->with('vendor:id,name')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn ($po) => [
                'id'           => $po->id,
                'code'         => $po->po_number,
                'vendor_name'  => $po->vendor?->name ?? '—',
                'total_amount' => (float) $po->total_amount,
            ]);

        // ── Monthly Procurement Chart (last 6 months) ─────────────────────
        $monthlyChart = collect(range(5, 0))->map(function ($monthsAgo) use ($companyId) {
            $date = now()->subMonths($monthsAgo);
            $value = PurchaseOrder::where('company_id', $companyId)
                ->whereYear('po_date', $date->year)
                ->whereMonth('po_date', $date->month)
                ->sum('total_amount');

            return [
                'month'          => $date->locale('ar')->isoFormat('MMM'),
                'value'          => (float) $value,
                'isCurrentMonth' => $monthsAgo === 0,
            ];
        })->values();

        // ── Vendors ───────────────────────────────────────────────────────
        $vendorsCount = Vendor::where('company_id', $companyId)
            ->where('status', 'active')
            ->count();

        // ── Material Requests ─────────────────────────────────────────────
        $pendingMRs = 0;
        if (class_exists(MaterialRequest::class)) {
            $pendingMRs = MaterialRequest::where('company_id', $companyId)
                ->whereIn('status', ['draft', 'pending_approval'])
                ->count();
        }

        // ── Low Stock ─────────────────────────────────────────────────────
        $lowStockItems = WarehouseStock::where('warehouse_stocks.company_id', $companyId)
            ->join('items', 'items.id', '=', 'warehouse_stocks.item_id')
            ->join('warehouses', 'warehouses.id', '=', 'warehouse_stocks.warehouse_id')
            ->whereColumn('warehouse_stocks.quantity', '<', DB::raw('COALESCE(items.reorder_point, 0)'))
            ->where('items.reorder_point', '>', 0)
            ->select([
                'warehouse_stocks.id',
                'items.name',
                'warehouses.name as warehouse',
                'warehouse_stocks.quantity as qty_on_hand',
                'items.reorder_point as min_stock_qty',
            ])
            ->limit(10)
            ->get()
            ->map(fn ($s) => [
                'id'           => $s->id,
                'name'         => $s->name,
                'warehouse'    => $s->warehouse,
                'qty_on_hand'  => (float) $s->qty_on_hand,
                'min_stock_qty'=> (float) $s->min_stock_qty,
                'uom'          => '',
            ]);

        // ── Active Projects List ──────────────────────────────────────────
        $activeProjectsList = Project::where('company_id', $companyId)
            ->where('type', 'active')
            ->whereIn('status', ['active', 'planning'])
            ->with('manager:id,name')
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn ($p) => [
                'id'          => $p->id,
                'code'        => $p->code,
                'name'        => $p->name,
                'pm'          => $p->manager?->name ?? '—',
                'progress'    => (int) ($p->progress ?? 0),
                'planned_end' => $p->end_date?->format('Y-m-d') ?? '—',
                'onTrack'     => !$p->end_date || now()->lte($p->end_date),
            ]);

        return $this->success([
            'stats' => [
                'activeProjects'  => $activeProjects->count(),
                'totalProjects'   => $totalProjects,
                'onTrackProjects' => $onTrackProjects,
                'avgProgress'     => $avgProgress,
                'pendingPOs'      => $pendingPOs,
                'lowStock'        => $lowStockItems->count(),
                'contractsValue'  => (float) $contractsValue,
                'vendors'         => $vendorsCount,
                'pendingMRs'      => $pendingMRs,
            ],
            'projectsByStatus'   => $projectsByStatus,
            'monthlyChart'       => $monthlyChart,
            'activeProjects'     => $activeProjectsList,
            'pendingApprovals'   => $pendingApprovals,
            'lowStockItems'      => $lowStockItems,
        ]);
    }
}
