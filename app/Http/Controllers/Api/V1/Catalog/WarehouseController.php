<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $warehouses = Warehouse::where('company_id', $companyId)
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%' . $search . '%')
                          ->orWhere('code', 'like', '%' . $search . '%');
                });
            })
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)))
            ->latest()
            ->paginate(15);

        return $this->paginated($warehouses);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'      => 'required|string|max:255',
            'code'      => 'nullable|string|max:50',
            'location'  => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $warehouse = Warehouse::create(array_merge(
            $request->only(['name', 'name_ar', 'code', 'location', 'manager_id']),
            [
                'company_id' => auth()->user()->company_id,
                'is_active'  => $request->input('is_active', true),
            ]
        ));

        return $this->created($warehouse, 'تم إنشاء المستودع بنجاح');
    }

    public function show(int $id): JsonResponse
    {
        $warehouse = Warehouse::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        return $this->success($warehouse);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $warehouse = Warehouse::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        $request->validate([
            'name'      => 'sometimes|string|max:255',
            'code'      => 'nullable|string|max:50',
            'location'  => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $warehouse->update($request->only(['name', 'name_ar', 'code', 'location', 'manager_id', 'is_active']));

        return $this->success($warehouse, 'تم تحديث المستودع بنجاح');
    }

    public function destroy(int $id): JsonResponse
    {
        $warehouse = Warehouse::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        $warehouse->delete();

        return $this->success(null, 'تم حذف المستودع بنجاح');
    }

    /**
     * Return all active warehouses as a lightweight dropdown list.
     */
    public function dropdown(): JsonResponse
    {
        $warehouses = Warehouse::where('company_id', auth()->user()->company_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return $this->success($warehouses);
    }
}
