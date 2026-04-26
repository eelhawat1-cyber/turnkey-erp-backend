<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $items = Item::with(['category', 'uom'])
            ->where('company_id', $companyId)
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%' . $search . '%')
                          ->orWhere('code', 'like', '%' . $search . '%')
                          ->orWhere('barcode', 'like', '%' . $search . '%');
                });
            })
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->latest()
            ->paginate(15);

        return $this->paginated($items);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'code'        => 'nullable|string|max:100',
            'barcode'     => 'nullable|string|max:100',
            'category_id' => 'nullable|exists:categories,id',
            'uom_id'      => 'required|exists:units_of_measure,id',
            'type'        => 'nullable|string|max:50',
            'is_active'   => 'sometimes|boolean',
        ]);

        $item = Item::create(array_merge(
            $request->all(),
            [
                'company_id' => auth()->user()->company_id,
                'is_active'  => $request->input('is_active', true),
            ]
        ));

        return $this->created($item->load('uom'), 'تم إنشاء الصنف بنجاح');
    }

    public function show(int $id): JsonResponse
    {
        $item = Item::with(['category', 'uom'])
            ->where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        return $this->success($item);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $item = Item::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        $request->validate([
            'name'        => 'sometimes|string|max:255',
            'code'        => 'nullable|string|max:100',
            'barcode'     => 'nullable|string|max:100',
            'category_id' => 'nullable|exists:categories,id',
            'uom_id'      => 'sometimes|exists:units_of_measure,id',
            'type'        => 'nullable|string|max:50',
            'is_active'   => 'sometimes|boolean',
        ]);

        $item->update($request->all());

        return $this->success($item->load('uom'), 'تم تحديث الصنف بنجاح');
    }

    public function destroy(int $id): JsonResponse
    {
        $item = Item::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        $item->delete();

        return $this->success(null, 'تم حذف الصنف بنجاح');
    }

    /**
     * Return active items as a lightweight dropdown list with UOM symbol.
     */
    public function dropdown(): JsonResponse
    {
        $items = Item::with(['uom:id,symbol'])
            ->where('company_id', auth()->user()->company_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'uom_id']);

        return $this->success($items);
    }
}
