<?php

namespace App\Services\Inventory;

use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\WarehouseStock;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Record a stock IN transaction (GRN, opening balance, etc.)
     * Uses Weighted Average Cost method.
     */
    public function stockIn(
        int    $itemId,
        int    $warehouseId,
        float  $quantity,
        float  $unitCost,
        string $transactionType,
        int    $referenceId,
        string $referenceType,
        int    $companyId,
        ?string $notes = null
    ): StockTransaction {
        return DB::transaction(function () use (
            $itemId, $warehouseId, $quantity, $unitCost,
            $transactionType, $referenceId, $referenceType, $companyId, $notes
        ) {
            $stock = WarehouseStock::firstOrCreate(
                ['item_id' => $itemId, 'warehouse_id' => $warehouseId],
                ['quantity' => 0, 'avg_cost' => 0, 'company_id' => $companyId]
            );

            // Weighted average cost
            $oldQty   = $stock->quantity;
            $oldCost  = $stock->avg_cost;
            $newQty   = $oldQty + $quantity;
            $newAvg   = $newQty > 0
                ? (($oldQty * $oldCost) + ($quantity * $unitCost)) / $newQty
                : $unitCost;

            $stock->update(['quantity' => $newQty, 'avg_cost' => round($newAvg, 4)]);

            return StockTransaction::create([
                'company_id'       => $companyId,
                'item_id'          => $itemId,
                'warehouse_id'     => $warehouseId,
                'transaction_type' => $transactionType,
                'reference_id'     => $referenceId,
                'reference_type'   => $referenceType,
                'quantity'         => $quantity,
                'unit_cost'        => $unitCost,
                'total_cost'       => round($quantity * $unitCost, 2),
                'balance_qty'      => $newQty,
                'balance_cost'     => round($newQty * $newAvg, 2),
                'notes'            => $notes,
                'created_by'       => auth()->id(),
            ]);
        });
    }

    /**
     * Record a stock OUT transaction (issue to project, transfer, etc.)
     */
    public function stockOut(
        int    $itemId,
        int    $warehouseId,
        float  $quantity,
        string $transactionType,
        int    $referenceId,
        string $referenceType,
        int    $companyId,
        ?string $notes = null
    ): StockTransaction {
        return DB::transaction(function () use (
            $itemId, $warehouseId, $quantity,
            $transactionType, $referenceId, $referenceType, $companyId, $notes
        ) {
            $stock = WarehouseStock::where('item_id', $itemId)
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $stock->quantity < $quantity,
                422,
                "الكمية المطلوبة ({$quantity}) أكبر من الرصيد المتاح ({$stock->quantity})"
            );

            $unitCost = $stock->avg_cost;
            $newQty   = $stock->quantity - $quantity;

            $stock->update(['quantity' => $newQty]);

            return StockTransaction::create([
                'company_id'       => $companyId,
                'item_id'          => $itemId,
                'warehouse_id'     => $warehouseId,
                'transaction_type' => $transactionType,
                'reference_id'     => $referenceId,
                'reference_type'   => $referenceType,
                'quantity'         => -$quantity,
                'unit_cost'        => $unitCost,
                'total_cost'       => round($quantity * $unitCost, 2),
                'balance_qty'      => $newQty,
                'balance_cost'     => round($newQty * $unitCost, 2),
                'notes'            => $notes,
                'created_by'       => auth()->id(),
            ]);
        });
    }

    /**
     * Get current stock level for an item in a warehouse.
     */
    public function getBalance(int $itemId, int $warehouseId): float
    {
        return WarehouseStock::where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->value('quantity') ?? 0.0;
    }

    /**
     * Get all items below their reorder point for a company.
     */
    public function getLowStockAlerts(int $companyId): \Illuminate\Support\Collection
    {
        return WarehouseStock::with(['item', 'warehouse'])
            ->whereHas('item', fn($q) => $q->where('company_id', $companyId))
            ->whereColumn('quantity', '<=', 'reorder_point')
            ->get();
    }
}
