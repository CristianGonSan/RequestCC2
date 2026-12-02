<?php

use App\Http\Controllers\Balance\BalanceController;
use App\Http\Controllers\Catalogs\CustomerController;
use App\Http\Controllers\Exports\ExportIncomesController;
use App\Http\Controllers\Exports\ExportMaterialRequestsController;
use App\Http\Controllers\Exports\ExportMoneyRequestsController;
use App\Http\Controllers\Incomes\UserIncomeController;
use App\Http\Controllers\Lookups\CompanyLookup;
use App\Http\Controllers\Lookups\CustomerLookup;
use App\Http\Controllers\Lookups\MaterialLookup;
use App\Http\Controllers\MaterialRequests\FulfillmentMaterialRequestController;
use App\Http\Controllers\MaterialRequests\ManagementMaterialRequestController;
use App\Http\Controllers\MaterialRequests\UserMaterialRequestController;
use App\Http\Controllers\Media\MediaController;
use App\Http\Controllers\MoneyRequests\AccountingMoneyRequestController;
use App\Http\Controllers\MoneyRequests\ManagementMoneyRequestController;
use App\Http\Controllers\MoneyRequests\UserMoneyRequestController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Catalogs\CompanyController;
use App\Http\Controllers\Catalogs\CostCenterController;
use App\Http\Controllers\Catalogs\MaterialController;
use App\Http\Controllers\Catalogs\TypeController;
use App\Http\Controllers\Catalogs\UnitController;
use App\Http\Controllers\Configurations\EmailNotificationsController;
use App\Http\Controllers\Lookups\CostCenterLookup;
use App\Http\Controllers\Lookups\TypeLookup;
use App\Http\Controllers\Lookups\UserLookup;

Route::get('/', fn () => redirect()->route('dashboard'))->name('root');
Route::get('/home', fn () => redirect()->route('dashboard'))->name('home');

// Inicio de Sesión
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);

// Cierre de Sesión
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Restablecimiento de Contraseña
Route::get('/password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');

Route::get('/password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/password/reset', [ResetPasswordController::class, 'reset']);

// Verificación de Correo Electrónico (si está habilitada)
Route::get('/email/verify', [VerificationController::class, 'show'])->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])->name('verification.verify');
Route::get('/email/resend', [VerificationController::class, 'resend'])->name('verification.resend');
Route::get('/email/{id}/verify', [VerificationController::class, 'sendEmailVerification'])->name('verification.send');

Route::get('disabled', fn () => view('auth.disabled'))->name('auth.disabled');

Route::middleware(['auth', 'active'])->group(function () {

    Route::get('account', [AccountController::class, 'show'])
        ->name('account');

    Route::resource('incomes', UserIncomeController::class)->only(['index', 'create', 'show', 'edit']);

    Route::resource('money-requests', UserMoneyRequestController::class)->only(['index', 'create', 'show', 'edit']);
    Route::resource('material-requests', UserMaterialRequestController::class)->only(['index', 'create', 'show', 'edit']);

    Route::prefix('management')->name('management.')->group(function () {
        Route::resource('money-requests', ManagementMoneyRequestController::class)->except(['destroy'])->middleware('permission:manage_requests');
        Route::resource('material-requests', ManagementMaterialRequestController::class)->only(['index', 'show'])->middleware('permission:manage_material_requests');
    });

    Route::prefix('fulfillment')->name('fulfillment.')->group(function () {
        Route::resource('material-requests', FulfillmentMaterialRequestController::class)
            ->only(['index', 'show'])
            ->middleware('permission:fulfill_material_requests');
    });

    Route::prefix('accounting/money-requests')->name('accounting.money-requests.')->middleware('permission:manage_accounting')
        ->group(function () {
            Route::get('', [AccountingMoneyRequestController::class, 'index'])->name('index');
            Route::get('{requests}', [AccountingMoneyRequestController::class, 'show'])->name('show');
        });

    Route::resource('users', UserController::class)->only(['index', 'create', 'show', 'edit'])->middleware('permission:manage_users');
    Route::resource('roles', RoleController::class)->only(['index', 'create', 'show', 'edit'])->middleware('permission:manage_roles');

    Route::resource('types', TypeController::class)->only(['index', 'create', 'show', 'edit'])->middleware('permission:manage_types');
    Route::resource('companies', CompanyController::class)->only(['index', 'create', 'show', 'edit'])->middleware('permission:manage_companies');
    Route::resource('cost-centers', CostCenterController::class)->only(['index', 'create', 'show', 'edit'])->middleware('permission:manage_cost_centers');
    Route::resource('units', UnitController::class)->only(['index', 'create', 'show', 'edit'])->middleware('permission:manage_units');
    Route::resource('materials', MaterialController::class)->only(['index', 'create', 'show', 'edit'])->middleware('permission:manage_materials');
    Route::resource('customers', CustomerController::class)->only(['index', 'create', 'show', 'edit'])->middleware('permission:manage_customers');

    Route::prefix('export')->middleware('permission:export')->name('export.')->group(function () {
        Route::get('material-requests', [ExportMaterialRequestsController::class, 'index'])->name('material-requests.index');
        Route::get('material-requests/download', [ExportMaterialRequestsController::class, 'export'])->name('material-requests.download');

        Route::get('money-requests', [ExportMoneyRequestsController::class, 'index'])->name('money-requests.index');
        Route::get('money-requests/download', [ExportMoneyRequestsController::class, 'export'])->name('money-requests.download');

        Route::get('incomes', [ExportIncomesController::class, 'index'])->name('incomes.index');
        Route::get('incomes/download', [ExportIncomesController::class, 'export'])->name('incomes.download');

        Route::prefix('lookups')->name('lookups.')->group(function () {
            Route::get('cost-centers/select2', [CostCenterLookup::class, 'select2'])
                ->name('cost-centers.select2');

            Route::get('users/select2', [UserLookup::class, 'select2'])
                ->name('users.select2');

            Route::get('customers/select2', [CustomerLookup::class, 'select2'])
                ->name('customers.select2');
        });
    });

    Route::prefix('balance')->group(function () {
        Route::get('', [BalanceController::class, 'index'])->name('balance.index');
    });

    Route::prefix('reports')->middleware('permission:view_summary')->group(function () {
        Route::get('', [ReportController::class, 'index'])->name('reports.index');
        Route::get('export', [ReportController::class, 'export'])->name('reports.export');
    });

    Route::get('configurations/mail-notifications', [EmailNotificationsController::class, 'index'])
        ->middleware('permission:manage_configurations')
        ->name('configurations.mailNotifications');

    Route::prefix('account')->group(function () {
        Route::get('profile', [AccountController::class, 'profile'])->name('account.profile');
    });

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('auth')->group(function (): void {
        Route::get('/media', [MediaController::class, 'index'])
            ->middleware('permission:view_media')
            ->name('media.index');

        Route::get('/media/{id}/{filename}', [MediaController::class, 'show'])
            ->where('id', '[0-9]+')
            ->name('media.show');

        Route::get('/media/{id}/{filename}/download', [MediaController::class, 'download'])
            ->where('id', '[0-9]+')
            ->name('media.download');
    });

    Route::get('info', fn () => view('info'))->name('info');

    /*
    |--------------------------------------------------------------------------
    | Lookups (Select2)
    |--------------------------------------------------------------------------
    */
    Route::prefix('lookups')->name('lookups.')->group(function () {
        Route::get('cost-centers/select2/auth', [CostCenterLookup::class, 'select2ByAuthUser'])
            ->name('cost-centers.select2.auth');

        Route::get('companies/select2/auth', [CompanyLookup::class, 'select2ByAuthUser'])
            ->name('companies.select2.auth');

        Route::get('cost-centers/select2', [CostCenterLookup::class, 'select2'])
            ->name('cost-centers.select2');

        Route::get('companies/select2', [CompanyLookup::class, 'select2'])
            ->name('companies.select2');

        Route::get('types/select2/auth', [TypeLookup::class, 'select2ByAuthUser'])
            ->name('types.select2.auth');

        Route::get('materials/select2', [MaterialLookup::class, 'select2'])
            ->name('materials.select2');

        Route::get('customers/select2', [CustomerLookup::class, 'select2'])
            ->name('customers.select2');
    });
});
