<?php

use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HealthcareController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\ParkingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SmartCityController;
use App\Http\Controllers\SuperAdmin\AuthController as SuperAdminAuthController;
use App\Http\Controllers\SuperAdmin\ColonyOperationsController as SuperAdminColonyOperationsController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\ModulesController as SuperAdminModulesController;
use App\Http\Controllers\SuperAdmin\RecordsController as SuperAdminRecordsController;
use App\Http\Controllers\SuperAdmin\RolesController as SuperAdminRolesController;
use App\Http\Controllers\SuperAdmin\TenantsController as SuperAdminTenantsController;
use App\Http\Controllers\TenantAdmin\AuthController as TenantAdminAuthController;
use App\Http\Controllers\TenantAdmin\DashboardController as TenantAdminDashboardController;
use App\Http\Controllers\VisitorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guest routes — login (mobile + password) & resident registration
|--------------------------------------------------------------------------
*/
Route::middleware(['tenant.active', 'guest'])->group(function () {
    Route::get('/', fn () => redirect()->route('login'));
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('tenant-admin')->name('tenantadmin.')->group(function () {
    Route::middleware('guest:tenant')->group(function () {
        Route::get('/login', [TenantAdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [TenantAdminAuthController::class, 'login'])
            ->middleware('throttle:6,1')
            ->name('login.attempt');
    });

    Route::middleware(['tenant.admin', 'tenant.admin.context'])->group(function () {
        Route::get('/', TenantAdminDashboardController::class)->name('dashboard');
        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings/tenant', [AdminSettingsController::class, 'updateTenant'])->name('settings.tenant.update');
        Route::post('/settings/banks', [AdminSettingsController::class, 'storeBank'])->name('settings.banks.store');
        Route::put('/settings/banks/{bankDetail}', [AdminSettingsController::class, 'updateBank'])->whereNumber('bankDetail')->name('settings.banks.update');
        Route::delete('/settings/banks/{bankDetail}', [AdminSettingsController::class, 'destroyBank'])->whereNumber('bankDetail')->name('settings.banks.destroy');
        Route::get('/records/{module}/create', [SuperAdminRecordsController::class, 'create'])->name('records.create');
        Route::post('/records/{module}', [SuperAdminRecordsController::class, 'store'])->name('records.store');
        Route::get('/records/{module}/{record}/edit', [SuperAdminRecordsController::class, 'edit'])
            ->whereNumber('record')
            ->name('records.edit');
        Route::patch('/records/{module}/{record}', [SuperAdminRecordsController::class, 'update'])
            ->whereNumber('record')
            ->name('records.update');
        Route::patch('/records/complaints/{record}/status', [SuperAdminRecordsController::class, 'updateComplaintStatus'])
            ->whereNumber('record')
            ->name('records.complaints.status');
        Route::post('/roles', [SuperAdminRolesController::class, 'store'])->name('roles.store');
        Route::post('/roles/assign', [SuperAdminRolesController::class, 'assign'])->name('roles.assign');
        Route::patch('/roles/{role}', [SuperAdminRolesController::class, 'update'])
            ->whereNumber('role')
            ->name('roles.update');
        Route::get('/records/{module}', SuperAdminRecordsController::class)->name('records');
        Route::post('/logout', [TenantAdminAuthController::class, 'logout'])->name('logout');
    });
});

Route::prefix('super-admin')->name('superadmin.')->group(function () {
    Route::get('/login', [SuperAdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [SuperAdminAuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.attempt');

    Route::middleware('superadmin')->group(function () {
        Route::get('/', SuperAdminDashboardController::class)->name('dashboard');
        Route::get('/modules', [SuperAdminModulesController::class, 'index'])->name('modules.index');
        Route::post('/modules', [SuperAdminModulesController::class, 'store'])->name('modules.store');
        Route::put('/modules/{moduleEntry}', [SuperAdminModulesController::class, 'update'])
            ->whereNumber('moduleEntry')
            ->name('modules.update');
        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings/tenant', [AdminSettingsController::class, 'updateTenant'])->name('settings.tenant.update');
        Route::post('/settings/banks', [AdminSettingsController::class, 'storeBank'])->name('settings.banks.store');
        Route::put('/settings/banks/{bankDetail}', [AdminSettingsController::class, 'updateBank'])->whereNumber('bankDetail')->name('settings.banks.update');
        Route::delete('/settings/banks/{bankDetail}', [AdminSettingsController::class, 'destroyBank'])->whereNumber('bankDetail')->name('settings.banks.destroy');
        Route::get('/colonies/{tenant}/operations', [SuperAdminColonyOperationsController::class, 'index'])
            ->middleware('superadmin.tenant.context')
            ->name('colonies.operations');
        Route::post('/colonies/{tenant}/maintenance', [SuperAdminColonyOperationsController::class, 'storeMaintenance'])
            ->middleware('superadmin.tenant.context')
            ->name('colonies.maintenance.store');
        Route::post('/colonies/{tenant}/notices', [SuperAdminColonyOperationsController::class, 'storeNotice'])
            ->middleware('superadmin.tenant.context')
            ->name('colonies.notices.store');
        Route::post('/colonies/{tenant}/announcements', [SuperAdminColonyOperationsController::class, 'storeAnnouncement'])
            ->middleware('superadmin.tenant.context')
            ->name('colonies.announcements.store');
        Route::patch('/colonies/{tenant}/announcements/{post}', [SuperAdminColonyOperationsController::class, 'updateAnnouncement'])
            ->whereNumber('post')
            ->middleware('superadmin.tenant.context')
            ->name('colonies.announcements.update');
        Route::patch('/colonies/{tenant}/issues/{complaint}/status', [SuperAdminColonyOperationsController::class, 'updateIssueStatus'])
            ->middleware('superadmin.tenant.context')
            ->name('colonies.issues.status');
        Route::post('/colonies/{tenant}/issues/{complaint}/messages', [SuperAdminColonyOperationsController::class, 'storeIssueMessage'])
            ->middleware('superadmin.tenant.context')
            ->name('colonies.issues.messages.store');
        Route::get('/records/{module}/create', [SuperAdminRecordsController::class, 'create'])->name('records.create');
        Route::post('/records/{module}', [SuperAdminRecordsController::class, 'store'])->name('records.store');
        Route::get('/records/{module}/{record}/edit', [SuperAdminRecordsController::class, 'edit'])
            ->whereNumber('record')
            ->name('records.edit');
        Route::patch('/records/{module}/{record}', [SuperAdminRecordsController::class, 'update'])
            ->whereNumber('record')
            ->name('records.update');
        Route::patch('/records/complaints/{record}/status', [SuperAdminRecordsController::class, 'updateComplaintStatus'])
            ->whereNumber('record')
            ->name('records.complaints.status');
        Route::post('/roles', [SuperAdminRolesController::class, 'store'])->name('roles.store');
        Route::post('/roles/assign', [SuperAdminRolesController::class, 'assign'])->name('roles.assign');
        Route::patch('/roles/{role}', [SuperAdminRolesController::class, 'update'])
            ->whereNumber('role')
            ->name('roles.update');
        Route::get('/records/{module}', SuperAdminRecordsController::class)->name('records');
        Route::post('/tenants', [SuperAdminTenantsController::class, 'store'])->name('tenants.store');
        Route::patch('/tenants/{tenant}', [SuperAdminTenantsController::class, 'update'])->name('tenants.update');
        Route::patch('/tenants/{tenant}/status', [SuperAdminTenantsController::class, 'toggleStatus'])
            ->name('tenants.toggle-status');
        Route::post('/logout', [SuperAdminAuthController::class, 'logout'])->name('logout');
    });
});

/*
|--------------------------------------------------------------------------
| Authenticated app routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'approved', 'tenant.active'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Residents
    Route::middleware('module:users')->group(function () {
        Route::get('/residents', [ResidentController::class, 'index'])->name('residents.index');
        Route::get('/residents/create', [ResidentController::class, 'create'])->name('residents.create');
        Route::post('/residents', [ResidentController::class, 'store'])->name('residents.store');
        Route::post('/residents/{resident}/approve', [ResidentController::class, 'approve'])->name('residents.approve');
        Route::post('/residents/{resident}/reject', [ResidentController::class, 'reject'])->name('residents.reject');
    });

    // Maintenance
    Route::middleware('module:maintenance-bills')->group(function () {
        Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
        Route::get('/maintenance/create', [MaintenanceController::class, 'create'])->name('maintenance.create');
        Route::post('/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
        Route::post('/maintenance/default-amount', [MaintenanceController::class, 'updateDefaultAmount'])->name('maintenance.default-amount');
        Route::post('/maintenance/bulk-delete', [MaintenanceController::class, 'bulkDestroy'])->name('maintenance.bulk-destroy');
        Route::post('/maintenance/bulk-restore', [MaintenanceController::class, 'bulkRestore'])->name('maintenance.bulk-restore');
        Route::post('/maintenance/{id}/restore', [MaintenanceController::class, 'restore'])->name('maintenance.restore');
        Route::delete('/maintenance/{bill}', [MaintenanceController::class, 'destroy'])->name('maintenance.destroy');
        Route::post('/maintenance/{bill}/pay', [MaintenanceController::class, 'pay'])->name('maintenance.pay');
        Route::post('/maintenance/pay-resident', [MaintenanceController::class, 'payResident'])->name('maintenance.pay-resident');
    });

    // Expenses
    Route::middleware('module:expenses')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::get('/expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
        Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    });

    // Complaints
    Route::middleware('module:complaints')->group(function () {
        Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
        Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
        Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');
        Route::patch('/complaints/{complaint}/status', [ComplaintController::class, 'updateStatus'])->name('complaints.status');
        Route::post('/complaints/{complaint}/rating', [ComplaintController::class, 'storeRating'])->name('complaints.rating');
        Route::post('/complaints/{complaint}/messages', [ComplaintController::class, 'storeMessage'])->name('complaints.messages.store');
    });

    // Visitors
    Route::middleware('module:visitors')->group(function () {
        Route::get('/visitors', [VisitorController::class, 'index'])->name('visitors.index');
        Route::get('/visitors/create', [VisitorController::class, 'create'])->name('visitors.create');
        Route::post('/visitors', [VisitorController::class, 'store'])->name('visitors.store');
        Route::post('/visitors/{visitor}/checkin', [VisitorController::class, 'checkIn'])->name('visitors.checkin');
        Route::post('/visitors/{visitor}/checkout', [VisitorController::class, 'checkOut'])->name('visitors.checkout');
    });

    // Notices
    Route::middleware('module:notices')->group(function () {
        Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
        Route::get('/notices/create', [NoticeController::class, 'create'])->name('notices.create');
        Route::post('/notices', [NoticeController::class, 'store'])->name('notices.store');
        Route::delete('/notices/{notice}', [NoticeController::class, 'destroy'])->name('notices.destroy');
    });

    // Events
    Route::middleware('module:events')->group(function () {
        Route::get('/events', [EventController::class, 'index'])->name('events.index');
        Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
        Route::post('/events', [EventController::class, 'store'])->name('events.store');
        Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
        Route::post('/events/{event}/rsvp', [EventController::class, 'rsvp'])->name('events.rsvp');
        Route::post('/events/{event}/pay', [EventController::class, 'submitPayment'])->name('events.pay');
        Route::post('/event-payments/{payment}/approve', [EventController::class, 'approvePayment'])->name('events.payments.approve');
        Route::post('/event-payments/{payment}/reject', [EventController::class, 'rejectPayment'])->name('events.payments.reject');
    });

    // Parking
    Route::middleware('module:parking-slots')->group(function () {
        Route::get('/parking', [ParkingController::class, 'index'])->name('parking.index');
        Route::get('/parking/create', [ParkingController::class, 'create'])->name('parking.create');
        Route::post('/parking', [ParkingController::class, 'store'])->name('parking.store');
    });

    // Services
    Route::middleware('module:service-providers')->group(function () {
        Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
        Route::get('/services/create', [ServiceController::class, 'create'])->name('services.create');
        Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
    });

    // Community
    Route::middleware('module:community-posts')->group(function () {
        Route::get('/community', [CommunityController::class, 'index'])->name('community.index');
        Route::post('/community', [CommunityController::class, 'store'])->name('community.store');
        Route::patch('/community/{post}', [CommunityController::class, 'update'])->name('community.update');
        Route::post('/community/{post}/like', [CommunityController::class, 'like'])->name('community.like');
        Route::post('/community/{post}/comments', [CommunityController::class, 'storeComment'])->name('community.comments.store');
        Route::post('/community/{post}/vote', [CommunityController::class, 'vote'])->name('community.vote');
    });

    // Healthcare
    Route::middleware('module:healthcare-contacts')->group(function () {
        Route::get('/healthcare', [HealthcareController::class, 'index'])->name('healthcare.index');
        Route::post('/healthcare', [HealthcareController::class, 'store'])->name('healthcare.store');
    });

    // Jobs
    Route::middleware('module:job-posts')->group(function () {
        Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
        Route::get('/jobs/create', [JobController::class, 'create'])->name('jobs.create');
        Route::post('/jobs', [JobController::class, 'store'])->name('jobs.store');
        Route::post('/jobs/{job}/close', [JobController::class, 'close'])->name('jobs.close');
    });

    // Smart City
    Route::middleware('module:smart-city')->group(function () {
        Route::get('/smart', [SmartCityController::class, 'index'])->name('smart.index');
        Route::post('/smart', [SmartCityController::class, 'store'])->name('smart.store');
        Route::put('/smart/{utility}', [SmartCityController::class, 'update'])->name('smart.update');
        Route::post('/smart/{utility}/toggle', [SmartCityController::class, 'toggle'])->name('smart.toggle');
        Route::delete('/smart/{utility}', [SmartCityController::class, 'destroy'])->name('smart.destroy');
    });

    // Reports (admin only — enforced in controller)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // Roles (admin only — enforced in controller)
    Route::middleware('module:roles')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    });
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
});
