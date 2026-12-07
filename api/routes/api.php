<?php

use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\BuyerController;
use App\Http\Controllers\Api\V1\BuyerCsvController;
use App\Http\Controllers\Api\V1\CertificationController;
use App\Http\Controllers\Api\V1\ColourController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DeliveryController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\LocalesController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\LogoutController;
use App\Http\Controllers\Api\V1\LotController;
use App\Http\Controllers\Api\V1\MaterialCategoryController;
use App\Http\Controllers\Api\V1\MaterialController;
use App\Http\Controllers\Api\V1\MaterialCsvController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MeMenusController;
use App\Http\Controllers\Api\V1\MeNotificationController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\MeSessionController;
use App\Http\Controllers\Api\V1\NotificationTemplateController;
use App\Http\Controllers\Api\V1\OrderBreakdownController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\OrderPlanController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PurchaseOrderController;
use App\Http\Controllers\Api\V1\RequisitionController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\SettingImageController;
use App\Http\Controllers\Api\V1\SizeController;
use App\Http\Controllers\Api\V1\StyleController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\SupplierCsvController;
use App\Http\Controllers\Api\V1\SupplierMaterialController;
use App\Http\Controllers\Api\V1\SupplierMaterialCsvController;
use App\Http\Controllers\Api\V1\UnitController;
use App\Http\Controllers\Api\V1\UnitConversionController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserCsvController;
use App\Http\Controllers\Api\V1\UserSessionController;
use App\Http\Controllers\Api\V1\UserStatusController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('health', HealthController::class);
    Route::middleware('throttle:public')->group(function (): void {
        Route::get('meta/locales', LocalesController::class);
        Route::get('public/settings', [SettingController::class, 'publicShow']);
    });

    // Authenticated routes. Module routes add ->middleware('can:<permission>').
    Route::middleware(['auth:api', EnsureUserIsActive::class, 'throttle:api'])->group(function (): void {
        Route::get('me', MeController::class);
        Route::get('me/menus', MeMenusController::class);
        Route::patch('me', [ProfileController::class, 'update']);
        Route::get('me/sessions', [MeSessionController::class, 'index']);
        Route::delete('me/sessions/{session}', [MeSessionController::class, 'destroy']);
        Route::get('me/notifications', [MeNotificationController::class, 'index']);
        Route::post('me/notifications/read-all', [MeNotificationController::class, 'readAll']);
        Route::post('me/notifications/{notification}/read', [MeNotificationController::class, 'read']);
        Route::post('logout', LogoutController::class);
        Route::get('dashboard', DashboardController::class)->middleware('can:dashboard.view');

        Route::post('settings/logo', [SettingImageController::class, 'storeLogo']);
        Route::delete('settings/logo', [SettingImageController::class, 'destroyLogo']);
        Route::post('settings/favicon', [SettingImageController::class, 'storeFavicon']);
        Route::delete('settings/favicon', [SettingImageController::class, 'destroyFavicon']);
        Route::apiSingleton('settings', SettingController::class);

        // Access: users, roles (+ the permission list for the matrix), menu tree
        Route::patch('users/{user}/status', UserStatusController::class);
        Route::get('users/{user}/sessions', [UserSessionController::class, 'index']);
        Route::delete('users/{user}/sessions', [UserSessionController::class, 'destroy']);
        Route::get('users/export', [UserCsvController::class, 'export']);
        Route::post('users/import', [UserCsvController::class, 'import']);
        Route::apiResource('users', UserController::class);
        Route::apiResource('roles', RoleController::class);
        Route::get('permissions', PermissionController::class)->middleware('can:roles.view');
        Route::put('menus/reorder', [MenuController::class, 'reorder']);
        Route::get('menus', [MenuController::class, 'index']);
        Route::patch('menus/{menu}', [MenuController::class, 'update']);
        Route::apiResource('audit-logs', AuditLogController::class)->only(['index', 'show'])->parameters(['audit-logs' => 'auditLog'])->middleware('can:audit.view');

        // Platform services: files on records, notification wording
        Route::get('attachments/{type}/{id}', [AttachmentController::class, 'index'])->whereNumber('id');
        Route::post('attachments/{type}/{id}', [AttachmentController::class, 'store'])->whereNumber('id');
        Route::get('attachments/{attachment}', [AttachmentController::class, 'show']);
        Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy']);
        Route::get('notification-templates', [NotificationTemplateController::class, 'index']);
        Route::patch('notification-templates/{notificationTemplate}', [NotificationTemplateController::class, 'update']);

        Route::get('units/options', [UnitController::class, 'options']);
        Route::apiResource('units', UnitController::class);
        Route::get('unit-conversions/options', [UnitConversionController::class, 'options']);
        Route::apiResource('unit-conversions', UnitConversionController::class)->parameters(['unit-conversions' => 'unitConversion']);
        Route::get('material-categories/options', [MaterialCategoryController::class, 'options']);
        Route::apiResource('material-categories', MaterialCategoryController::class)->parameters(['material-categories' => 'materialCategory']);
        Route::get('colours/options', [ColourController::class, 'options']);
        Route::apiResource('colours', ColourController::class);
        Route::get('sizes/options', [SizeController::class, 'options']);
        Route::apiResource('sizes', SizeController::class);
        Route::get('certifications/options', [CertificationController::class, 'options']);
        Route::apiResource('certifications', CertificationController::class);
        Route::get('materials/options', [MaterialController::class, 'options']);
        Route::get('materials/export', [MaterialCsvController::class, 'export']);
        Route::post('materials/import', [MaterialCsvController::class, 'import']);
        Route::apiResource('materials', MaterialController::class);
        Route::get('buyers/options', [BuyerController::class, 'options']);
        Route::get('buyers/export', [BuyerCsvController::class, 'export']);
        Route::post('buyers/import', [BuyerCsvController::class, 'import']);
        Route::apiResource('buyers', BuyerController::class);
        Route::get('suppliers/options', [SupplierController::class, 'options']);
        Route::get('suppliers/export', [SupplierCsvController::class, 'export']);
        Route::post('suppliers/import', [SupplierCsvController::class, 'import']);
        Route::apiResource('suppliers', SupplierController::class);
        Route::get('supplier-materials/options', [SupplierMaterialController::class, 'options']);
        Route::get('supplier-materials/export', [SupplierMaterialCsvController::class, 'export']);
        Route::post('supplier-materials/import', [SupplierMaterialCsvController::class, 'import']);
        Route::apiResource('supplier-materials', SupplierMaterialController::class)->parameters(['supplier-materials' => 'supplierMaterial']);
        Route::get('styles/options', [StyleController::class, 'options']);
        Route::put('styles/{style}/bom', [StyleController::class, 'bom']);
        Route::apiResource('styles', StyleController::class);
        Route::get('orders/options', [OrderController::class, 'options']);
        Route::apiResource('orders', OrderController::class);
        Route::put('orders/{order}/lines', [OrderBreakdownController::class, 'lines']);
        Route::patch('orders/{order}/status', [OrderBreakdownController::class, 'status']);
        Route::get('orders/{order}/plan', [OrderPlanController::class, 'show'])->middleware('can:order_plans.view');
        Route::middleware('can:order_plans.update')->group(function (): void {
            Route::patch('orders/{order}/plan', [OrderPlanController::class, 'update']);
            Route::put('orders/{order}/plan/materials', [OrderPlanController::class, 'materials']);
            Route::post('orders/{order}/plan/materials/copy', [OrderPlanController::class, 'copy']);
            Route::post('orders/{order}/plan/batches', [OrderPlanController::class, 'batches']);
            Route::patch('orders/{order}/plan/batches/{batch}', [OrderPlanController::class, 'batch']);
        });
        Route::get('locations/options', [LocationController::class, 'options']);
        Route::apiResource('locations', LocationController::class);
        Route::apiResource('requisitions', RequisitionController::class);
        Route::put('requisitions/{requisition}/lines', [RequisitionController::class, 'lines']);
        Route::patch('requisitions/{requisition}/status', [RequisitionController::class, 'status']);
        Route::apiResource('purchase-orders', PurchaseOrderController::class)->parameters(['purchase-orders' => 'purchaseOrder']);
        Route::put('purchase-orders/{purchaseOrder}/lines', [PurchaseOrderController::class, 'lines']);
        Route::patch('purchase-orders/{purchaseOrder}/status', [PurchaseOrderController::class, 'status']);
        Route::get('deliveries/open-orders', [DeliveryController::class, 'openOrders']);
        Route::apiResource('deliveries', DeliveryController::class)->except('update');
        Route::patch('deliveries/{delivery}/status', [DeliveryController::class, 'status']);
        Route::apiResource('invoices', InvoiceController::class);
        Route::apiResource('lots', LotController::class)->only(['index', 'show']);
        Route::post('lots/{lot}/inspections', [LotController::class, 'inspect']);
        Route::post('lots/{lot}/returns', [LotController::class, 'giveBack']);
        // <make:module routes> new modules register their routes above this line
    });
});
