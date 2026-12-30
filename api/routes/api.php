<?php

use App\Http\Controllers\Api\V1\Admin\AdminCatalogController;
use App\Http\Controllers\Api\V1\Admin\AdminHotelController;
use App\Http\Controllers\Api\V1\Admin\AdminReportController;
use App\Http\Controllers\Api\V1\Admin\AdminRoomController;
use App\Http\Controllers\Api\V1\Admin\AdminStaffController;
use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\Guest\GuestCatalogController;
use App\Http\Controllers\Api\V1\Guest\GuestRequestController;
use App\Http\Controllers\Api\V1\Guest\GuestSessionController;
use App\Http\Controllers\Api\V1\DemoRequestController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\Platform\PlatformHotelController;
use App\Http\Controllers\Api\V1\Staff\StaffAuthController;
use App\Http\Controllers\Api\V1\Staff\StaffDashboardController;
use App\Http\Controllers\Api\V1\Staff\StaffRequestController;
use App\Http\Controllers\Api\V1\Staff\StaffStayController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('health', HealthController::class);
    Route::post('demo-requests', [DemoRequestController::class, 'store'])->middleware('throttle:demo-request');

    Route::prefix('guest')->middleware('throttle:guest-session')->group(function () {
        Route::post('sessions', [GuestSessionController::class, 'store']);
        Route::post('activate', [GuestSessionController::class, 'activate'])->middleware('throttle:guest-activate');
    });

    Route::prefix('guest')->middleware(['guest.session', 'throttle:guest-read'])->group(function () {
        Route::get('context', [GuestSessionController::class, 'show']);
        Route::get('services', [GuestCatalogController::class, 'services']);
        Route::get('menu', [GuestCatalogController::class, 'menu']);
        Route::get('requests', [GuestRequestController::class, 'index']);
        Route::get('requests/{reference}', [GuestRequestController::class, 'show']);
        Route::post('orders/quote', [GuestRequestController::class, 'quote']);
        Route::get('attachments/{attachment}', [AttachmentController::class, 'guest']);
    });

    Route::prefix('guest')->middleware(['guest.session', 'throttle:guest-submit'])->group(function () {
        Route::post('requests', [GuestRequestController::class, 'store']);
        Route::post('orders', [GuestRequestController::class, 'order']);
        Route::post('requests/{reference}/cancel', [GuestRequestController::class, 'cancel']);
        Route::post('requests/{reference}/feedback', [GuestRequestController::class, 'feedback']);
    });

    Route::prefix('staff')->group(function () {
        Route::post('login', [StaffAuthController::class, 'login'])->middleware('throttle:login');
        Route::post('logout', [StaffAuthController::class, 'logout'])->middleware('auth:sanctum');

        Route::middleware(['auth:sanctum', 'hotel.staff'])->group(function () {
            Route::get('me', [StaffAuthController::class, 'me']);
            Route::get('dashboard', StaffDashboardController::class);
            Route::get('departments', [StaffDashboardController::class, 'departments']);
            Route::get('assignees', [StaffDashboardController::class, 'assignees']);
            Route::get('notifications', [StaffRequestController::class, 'notifications']);
            Route::post('notifications/{notification}/read', [StaffRequestController::class, 'readNotification']);
            Route::get('requests', [StaffRequestController::class, 'index']);
            Route::get('requests/{id}', [StaffRequestController::class, 'show']);
            Route::patch('requests/{id}/status', [StaffRequestController::class, 'status']);
            Route::post('requests/{id}/assign', [StaffRequestController::class, 'assign']);
            Route::post('requests/{id}/notes', [StaffRequestController::class, 'note']);
            Route::patch('requests/{id}/priority', [StaffRequestController::class, 'priority']);
            Route::post('requests/{id}/escalate', [StaffRequestController::class, 'escalate']);
            Route::post('requests/{id}/payment', [StaffRequestController::class, 'payment']);
            Route::post('requests/{id}/refund', [StaffRequestController::class, 'refund']);
            Route::post('requests/{id}/items/{item}/unavailable', [StaffRequestController::class, 'unavailable']);
            Route::get('attachments/{attachment}', [AttachmentController::class, 'staff']);
        });

        Route::middleware(['auth:sanctum', 'hotel.staff', 'role:hotel_admin,receptionist'])->group(function () {
            Route::get('stays', [StaffStayController::class, 'index']);
            Route::get('stays/history', [StaffStayController::class, 'history']);
            Route::post('stays', [StaffStayController::class, 'store']);
            Route::get('stays/{stay}', [StaffStayController::class, 'show']);
            Route::post('stays/{stay}/occupants', [StaffStayController::class, 'addOccupant']);
            Route::post('stays/{stay}/extend', [StaffStayController::class, 'extend']);
            Route::post('stays/{stay}/checkout', [StaffStayController::class, 'checkout']);
            Route::post('occupants/{occupant}/checkout', [StaffStayController::class, 'checkoutOccupant']);
            Route::post('occupants/{occupant}/reissue', [StaffStayController::class, 'reissue']);
            Route::post('access-codes/{code}/revoke', [StaffStayController::class, 'revokeCode']);
        });
    });

    Route::prefix('admin')->middleware(['auth:sanctum', 'hotel.staff', 'role:hotel_admin'])->group(function () {
        Route::get('hotel', [AdminHotelController::class, 'show']);
        Route::patch('hotel', [AdminHotelController::class, 'update']);
        Route::post('hotel/logo', [AdminHotelController::class, 'logo']);
        Route::patch('settings', [AdminHotelController::class, 'settings']);
        Route::get('rooms', [AdminRoomController::class, 'index']);
        Route::post('rooms', [AdminRoomController::class, 'store']);
        Route::post('rooms/qr-codes/generate', [AdminRoomController::class, 'bulkIssue']);
        Route::get('rooms/qr-codes.zip', [AdminRoomController::class, 'bulkZip']);
        Route::get('rooms/{room}', [AdminRoomController::class, 'show']);
        Route::patch('rooms/{room}', [AdminRoomController::class, 'update']);
        Route::get('rooms/{room}/history', [AdminRoomController::class, 'history']);
        Route::get('rooms/{room}/qr-history', [AdminRoomController::class, 'qrHistory']);
        Route::post('rooms/{room}/qr-code', [AdminRoomController::class, 'qrAction']);
        Route::post('rooms/{room}/sessions/revoke', [AdminRoomController::class, 'revokeSessions']);
        Route::get('rooms/{room}/qr-code.svg', [AdminRoomController::class, 'svg']);
        Route::get('rooms/{room}/qr-code.png', [AdminRoomController::class, 'png']);
        Route::get('service-categories', [AdminCatalogController::class, 'serviceCategories']);
        Route::post('service-categories', [AdminCatalogController::class, 'storeServiceCategory']);
        Route::get('services', [AdminCatalogController::class, 'services']);
        Route::post('services', [AdminCatalogController::class, 'storeService']);
        Route::patch('services/{service}', [AdminCatalogController::class, 'updateService']);
        Route::get('menu-categories', [AdminCatalogController::class, 'menuCategories']);
        Route::post('menu-categories', [AdminCatalogController::class, 'storeMenuCategory']);
        Route::get('menu-items', [AdminCatalogController::class, 'menuItems']);
        Route::post('menu-items', [AdminCatalogController::class, 'storeMenuItem']);
        Route::patch('menu-items/{item}', [AdminCatalogController::class, 'updateMenuItem']);
        Route::post('menu-items/{item}/image', [AdminCatalogController::class, 'menuImage']);
        Route::get('staff', [AdminStaffController::class, 'index']);
        Route::post('staff', [AdminStaffController::class, 'store']);
        Route::patch('staff/{user}', [AdminStaffController::class, 'update']);
        Route::post('staff/{user}/password', [AdminStaffController::class, 'password']);
        Route::post('staff/{user}/status', [AdminStaffController::class, 'status']);
        Route::get('audit-logs', [AdminStaffController::class, 'audit']);
        Route::get('reports/requests', [AdminReportController::class, 'requests']);
        Route::get('reports/requests.csv', [AdminReportController::class, 'csv']);
    });

    Route::prefix('platform')->middleware(['auth:sanctum', 'role:platform_admin'])->group(function () {
        Route::get('health', [PlatformHotelController::class, 'health']);
        Route::get('hotels', [PlatformHotelController::class, 'index']);
        Route::post('hotels', [PlatformHotelController::class, 'store']);
        Route::patch('hotels/{hotel}', [PlatformHotelController::class, 'update']);
        Route::patch('hotels/{hotel}/status', [PlatformHotelController::class, 'status']);
        Route::post('hotels/{hotel}/admins', [PlatformHotelController::class, 'storeAdmin']);
        Route::post('hotels/{hotel}/admins/{user}/password', [PlatformHotelController::class, 'adminPassword']);
        Route::patch('hotels/{hotel}/admins/{user}/status', [PlatformHotelController::class, 'adminStatus']);
        Route::get('activity', [PlatformHotelController::class, 'activity']);
        Route::post('password', [PlatformHotelController::class, 'password'])->middleware('throttle:5,1');
        Route::get('demo-requests', [DemoRequestController::class, 'index']);
        Route::patch('demo-requests/{demoRequest}', [DemoRequestController::class, 'update']);
    });
});
