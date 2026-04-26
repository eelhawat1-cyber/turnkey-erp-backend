<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\Procurement\PurchaseOrderController;
use App\Http\Controllers\Api\V1\Procurement\MaterialRequestController;
use App\Http\Controllers\Api\V1\Procurement\RfqController;
use App\Http\Controllers\Api\V1\Procurement\RfqAttachmentController;
use App\Http\Controllers\Api\V1\Procurement\PoPaymentScheduleController;
use App\Http\Controllers\Api\V1\Procurement\PoAttachmentController;
use App\Http\Controllers\Api\V1\Procurement\GrnController;
use App\Http\Controllers\Api\V1\Projects\ProjectController;
use App\Http\Controllers\Api\V1\Projects\ProjectInvoiceController;
use App\Http\Controllers\Api\V1\Projects\SubmittalController;
use App\Http\Controllers\Api\V1\Catalog\VendorController;
use App\Http\Controllers\Api\V1\Catalog\ItemController;
use App\Http\Controllers\Api\V1\Catalog\WarehouseController;
use App\Http\Controllers\Api\V1\Catalog\UomController;

// ── Auth (public) ─────────────────────────────────────────────────────────
Route::prefix('v1/auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
});

// ── Protected routes ──────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'company.access'])->prefix('v1')->group(function () {

    // Auth helpers
    Route::prefix('auth')->group(function () {
        Route::get('me',      [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh',[AuthController::class, 'refreshToken']);
    });

    // ── Dashboard ─────────────────────────────────────────────────────────
    Route::get('dashboard', [DashboardController::class, 'index']);

    // ── Procurement ───────────────────────────────────────────────────────
    Route::prefix('procurement')->group(function () {

        // Purchase Orders
        Route::get('purchase-orders/tracker',  [PurchaseOrderController::class, 'tracker']);
        Route::apiResource('purchase-orders', PurchaseOrderController::class);
        Route::prefix('purchase-orders')->group(function () {
            Route::post('{id}/submit',  [PurchaseOrderController::class, 'submit']);
            Route::post('{id}/approve', [PurchaseOrderController::class, 'approve']);
            Route::post('{id}/reject',  [PurchaseOrderController::class, 'reject']);
            Route::get('pending/mine',  [PurchaseOrderController::class, 'pending']);
        });

        // PO Payment Schedules & Attachments
        Route::prefix('purchase-orders/{poId}')->group(function () {
            Route::get('payment-schedules',                             [PoPaymentScheduleController::class, 'index']);
            Route::post('payment-schedules',                            [PoPaymentScheduleController::class, 'store']);
            Route::put('payment-schedules/{scheduleId}',                [PoPaymentScheduleController::class, 'update']);
            Route::post('payment-schedules/{scheduleId}/mark-paid',    [PoPaymentScheduleController::class, 'markPaid']);
            Route::post('payment-schedules/{scheduleId}/mark-pending', [PoPaymentScheduleController::class, 'markPending']);
            Route::get('attachments',                                   [PoAttachmentController::class, 'index']);
            Route::post('attachments',                                  [PoAttachmentController::class, 'store']);
            Route::delete('attachments/{attachmentId}',                 [PoAttachmentController::class, 'destroy']);
        });

        // Material Requests
        Route::apiResource('material-requests', MaterialRequestController::class);
        Route::prefix('material-requests')->group(function () {
            Route::post('{id}/submit',  [MaterialRequestController::class, 'submit']);
            Route::post('{id}/approve', [MaterialRequestController::class, 'approve']);
            Route::post('{id}/reject',  [MaterialRequestController::class, 'reject']);
        });

        // RFQs (simplified reference management)
        Route::apiResource('rfqs', RfqController::class);
        Route::prefix('rfqs/{rfqId}')->group(function () {
            Route::post('attachments',              [RfqAttachmentController::class, 'store']);
            Route::delete('attachments/{attachmentId}', [RfqAttachmentController::class, 'destroy']);
        });

        // GRN
        Route::apiResource('goods-receipts', GrnController::class);
        Route::prefix('goods-receipts')->group(function () {
            Route::post('{id}/confirm', [GrnController::class, 'confirm']);
            Route::post('{id}/cancel',  [GrnController::class, 'cancel']);
        });
    });

    // ── Catalog ───────────────────────────────────────────────────────────
    Route::prefix('catalog')->group(function () {
        Route::get('vendors/dropdown', [VendorController::class, 'dropdown']);
        Route::apiResource('vendors', VendorController::class);
        Route::post('vendors/{id}/documents',                       [VendorController::class, 'uploadDocument']);
        Route::delete('vendors/{vendorId}/documents/{docId}',       [VendorController::class, 'deleteDocument']);

        Route::get('items/dropdown', [ItemController::class, 'dropdown']);
        Route::apiResource('items', ItemController::class);

        Route::get('warehouses/dropdown', [WarehouseController::class, 'dropdown']);
        Route::apiResource('warehouses', WarehouseController::class);

        Route::get('uoms', [UomController::class, 'index']);
    });

    // ── Projects ──────────────────────────────────────────────────────────
    Route::apiResource('projects', ProjectController::class);
    Route::prefix('projects')->group(function () {
        Route::post('{id}/attachments',          [ProjectController::class, 'uploadAttachment']);
        Route::delete('{id}/attachments/{aid}',  [ProjectController::class, 'deleteAttachment']);
    });

    // ── Project Invoices & Billing ────────────────────────────────────────
    Route::prefix('projects/{projectId}/invoices')->group(function () {
        Route::get('/',                                        [ProjectInvoiceController::class, 'show']);
        Route::put('/config',                                  [ProjectInvoiceController::class, 'updateConfig']);
        Route::post('/milestones',                             [ProjectInvoiceController::class, 'storeMilestone']);
        Route::put('/milestones/{id}',                         [ProjectInvoiceController::class, 'updateMilestone']);
        Route::delete('/milestones/{id}',                      [ProjectInvoiceController::class, 'destroyMilestone']);
        Route::post('/',                                       [ProjectInvoiceController::class, 'storeInvoice']);
        Route::put('/{id}',                                    [ProjectInvoiceController::class, 'updateInvoice']);
        Route::delete('/{id}',                                 [ProjectInvoiceController::class, 'destroyInvoice']);
        Route::post('/{invoiceId}/payments',                   [ProjectInvoiceController::class, 'storePayment']);
        Route::delete('/{invoiceId}/payments/{id}',            [ProjectInvoiceController::class, 'destroyPayment']);
    });

    // ── Submittals (DCS) ─────────────────────────────────────────────────
    Route::prefix('projects/{projectId}/submittals')->group(function () {
        Route::get('/',                                              [SubmittalController::class, 'index']);
        Route::post('/bulk-import',                                  [SubmittalController::class, 'bulkImport']);
        Route::post('/',                                             [SubmittalController::class, 'store']);
        Route::put('/{id}',                                          [SubmittalController::class, 'update']);
        Route::delete('/{id}',                                       [SubmittalController::class, 'destroy']);
        Route::post('/{id}/revisions',                               [SubmittalController::class, 'storeRevision']);
        Route::put('/{id}/revisions/{rid}',                          [SubmittalController::class, 'updateRevision']);
        Route::delete('/{id}/revisions/{rid}',                       [SubmittalController::class, 'destroyRevision']);
        Route::post('/{id}/revisions/{rid}/attachments',             [SubmittalController::class, 'uploadAttachment']);
        Route::delete('/{id}/revisions/{rid}/attachments/{aid}',     [SubmittalController::class, 'destroyAttachment']);
    });

    // ── HR / Users ────────────────────────────────────────────────────────
    Route::prefix('users')->group(function () {});

    // ── Settings ──────────────────────────────────────────────────────────
    Route::prefix('settings')->group(function () {});
});
