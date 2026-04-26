<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Models\UnitOfMeasure;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class UomController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $uoms = UnitOfMeasure::where('company_id', auth()->user()->company_id)
            ->where('is_active', true)
            ->orderBy('name_ar')
            ->get(['id', 'name', 'name_ar', 'symbol']);

        return $this->success($uoms);
    }
}
