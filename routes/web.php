<?php

use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\MaintenanceController;
use App\Http\Controllers\Admin\OperationsController;
use App\Http\Controllers\Admin\PricingController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\StorefrontAdminController;
use App\Http\Controllers\Admin\SupportController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Admin\WebsiteManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\DriverPortalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\StorefrontServicesController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Customer Website
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/vehicles', [PublicController::class, 'fleet'])->name('fleet.index');
Route::get('/vehicles/{vehicle}', [PublicController::class, 'showVehicle'])->name('fleet.show');
Route::post('/api/quote', [PublicController::class, 'quote'])->name('api.quote');
Route::get('/checkout/{vehicle}', [PublicController::class, 'checkout'])->name('booking.checkout');
Route::post('/checkout/{vehicle}', [PublicController::class, 'submitBooking'])->name('booking.submit');
Route::get('/booking/confirmation/{bookingNumber}', [PublicController::class, 'confirmation'])->name('booking.confirmation');

Route::get('/transfers', [StorefrontServicesController::class, 'transfers'])->name('pages.transfers');
Route::post('/transfers', [StorefrontServicesController::class, 'submitTransfer'])->name('pages.transfers.submit');
Route::get('/permits', [StorefrontServicesController::class, 'permits'])->name('pages.permits');
Route::post('/permits', [StorefrontServicesController::class, 'submitPermit'])->name('pages.permits.submit');
Route::get('/blogs', [StorefrontServicesController::class, 'blogs'])->name('pages.blogs');
Route::get('/blogs/{slug}', [StorefrontServicesController::class, 'showBlog'])->name('pages.blogs.show');
Route::get('/partners', [StorefrontServicesController::class, 'partners'])->name('pages.partners');
Route::post('/partners', [StorefrontServicesController::class, 'submitPartner'])->name('pages.partners.submit');

Route::get('/services', [PublicController::class, 'services'])->name('pages.services');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');
Route::get('/about', [PublicController::class, 'about'])->name('pages.about');
Route::get('/contact', [PublicController::class, 'contact'])->name('pages.contact');
Route::post('/contact', [PublicController::class, 'submitContact'])->name('pages.contact.submit');
Route::get('/faq', [PublicController::class, 'faq'])->name('pages.faq');
Route::get('/terms', [PublicController::class, 'terms'])->name('pages.terms');
Route::get('/privacy', [PublicController::class, 'privacy'])->name('pages.privacy');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [AuthController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [AuthController::class, 'updatePassword'])->name('profile.password');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});

/*
|--------------------------------------------------------------------------
| Customer Portal
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:customer'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/dashboard', [CustomerPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/bookings', [CustomerPortalController::class, 'bookings'])->name('bookings');
    Route::get('/bookings/{booking}', [CustomerPortalController::class, 'showBooking'])->name('bookings.show');
    Route::post('/bookings/{booking}/extend', [CustomerPortalController::class, 'requestExtension'])->name('bookings.extend');
    Route::post('/bookings/{booking}/cancel', [CustomerPortalController::class, 'requestCancellation'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/review', [CustomerPortalController::class, 'submitReview'])->name('bookings.review');
    Route::get('/invoices', [CustomerPortalController::class, 'invoices'])->name('invoices');
    Route::get('/invoices/{invoice}/pdf', [CustomerPortalController::class, 'downloadInvoice'])->name('invoices.pdf');
    Route::get('/agreements/{agreement}/pdf', [CustomerPortalController::class, 'downloadAgreement'])->name('agreements.pdf');
    Route::get('/documents', [CustomerPortalController::class, 'documents'])->name('documents');
    Route::post('/documents', [CustomerPortalController::class, 'uploadDocument'])->name('documents.upload');
    Route::get('/documents/{document}/download', [CustomerPortalController::class, 'downloadDocument'])->name('documents.download');
    Route::get('/support', [CustomerPortalController::class, 'support'])->name('support');
    Route::post('/support', [CustomerPortalController::class, 'createTicket'])->name('support.store');
    Route::get('/profile', [CustomerPortalController::class, 'profile'])->name('profile');
    Route::put('/profile', [CustomerPortalController::class, 'updateProfile'])->name('profile.update');
});

/*
|--------------------------------------------------------------------------
| Driver Portal
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:driver'])->prefix('driver')->name('driver.')->group(function () {
    Route::get('/dashboard', [DriverPortalController::class, 'dashboard'])->name('dashboard');
    Route::post('/assignments/{assignment}/status', [DriverPortalController::class, 'updateTrip'])->name('assignments.status');
    Route::post('/assignments/{assignment}/expenses', [DriverPortalController::class, 'addExpense'])->name('assignments.expenses');
});

/*
|--------------------------------------------------------------------------
| Admin & Staff Panel
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:super_admin,manager,rental_officer,accountant'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:dashboard.view');
    Route::get('/global-search', [DashboardController::class, 'globalSearch'])->name('global-search')->middleware('permission:dashboard.view');

    // Vehicles & Fleet
    Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index')->middleware('permission:vehicles.view');
    Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create')->middleware('permission:vehicles.manage');
    Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store')->middleware('permission:vehicles.manage');
    Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show')->middleware('permission:vehicles.view');
    Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit')->middleware('permission:vehicles.manage');
    Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update')->middleware('permission:vehicles.manage');
    Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy')->middleware('permission:vehicles.manage');
    Route::post('/vehicles/{vehicle}/documents', [VehicleController::class, 'uploadDocument'])->name('vehicles.documents.store')->middleware('permission:vehicles.manage');
    Route::get('/vehicle-documents/{document}/download', [VehicleController::class, 'downloadDocument'])->name('vehicles.documents.download')->middleware('permission:vehicles.view');
    Route::post('/vehicles/{vehicle}/transfer', [VehicleController::class, 'transfer'])->name('vehicles.transfer')->middleware('permission:vehicles.transfer');
    Route::post('/vehicles/{vehicle}/images/{image}/primary', [VehicleController::class, 'setPrimaryImage'])->name('vehicles.images.primary')->middleware('permission:vehicles.manage');
    Route::delete('/vehicles/{vehicle}/images/{image}', [VehicleController::class, 'deleteImage'])->name('vehicles.images.destroy')->middleware('permission:vehicles.manage');
    Route::post('/vehicles/{vehicle}/damages/{damage}/resolve', [VehicleController::class, 'resolveDamage'])->name('vehicles.damages.resolve')->middleware('permission:vehicles.manage');

    // Categories, Seasonal Rates & Addons
    Route::middleware('permission:pricing.manage')->group(function () {
        Route::get('/pricing', [PricingController::class, 'categories'])->name('categories.index');
        Route::post('/pricing/categories', [PricingController::class, 'storeCategory'])->name('categories.store');
        Route::put('/pricing/categories/{category}', [PricingController::class, 'updateCategory'])->name('categories.update');
        Route::post('/pricing/seasonal-rates', [PricingController::class, 'storeSeasonalRate'])->name('seasonal-rates.store');
        Route::delete('/pricing/seasonal-rates/{seasonalRate}', [PricingController::class, 'deleteSeasonalRate'])->name('seasonal-rates.destroy');
        Route::post('/pricing/addons', [PricingController::class, 'storeAddon'])->name('addons.store');
        Route::post('/pricing/addons/{addon}/toggle', [PricingController::class, 'toggleAddon'])->name('addons.toggle');
        Route::delete('/pricing/addons/{addon}', [PricingController::class, 'deleteAddon'])->name('addons.destroy');
    });

    // Branches
    Route::middleware('permission:branches.manage')->group(function () {
        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
    });

    // Customers
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index')->middleware('permission:customers.view');
    Route::get('/customers/check-duplicate', [CustomerController::class, 'checkDuplicate'])->name('customers.check-duplicate')->middleware('permission:customers.view');
    Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create')->middleware('permission:customers.manage');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store')->middleware('permission:customers.manage');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show')->middleware('permission:customers.view');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit')->middleware('permission:customers.manage');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update')->middleware('permission:customers.manage');
    Route::post('/customers/{customer}/restriction', [CustomerController::class, 'toggleRestriction'])->name('customers.restriction')->middleware('permission:customers.verify');
    Route::post('/customers/{customer}/documents', [CustomerController::class, 'uploadDocument'])->name('customers.documents.store')->middleware('permission:customers.manage');
    Route::post('/customer-documents/{document}/verify', [CustomerController::class, 'verifyDocument'])->name('customers.documents.verify')->middleware('permission:customers.verify');
    Route::get('/customer-documents/{document}/download', [CustomerController::class, 'downloadDocument'])->name('customers.documents.download')->middleware('permission:customers.view');

    // Bookings
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index')->middleware('permission:bookings.view');
    Route::get('/bookings/calendar', [BookingController::class, 'calendar'])->name('bookings.calendar')->middleware('permission:bookings.view');
    Route::post('/bookings/check-quote', [BookingController::class, 'checkQuote'])->name('bookings.check-quote')->middleware('permission:bookings.create');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create')->middleware('permission:bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store')->middleware('permission:bookings.create');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show')->middleware('permission:bookings.view');
    Route::post('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.status')->middleware('permission:bookings.manage');
    Route::post('/bookings/{booking}/reschedule', [BookingController::class, 'reschedule'])->name('bookings.reschedule')->middleware('permission:bookings.manage');
    Route::post('/bookings/{booking}/assign-driver', [BookingController::class, 'assignDriver'])->name('bookings.assign-driver')->middleware('permission:bookings.manage');
    Route::post('/bookings/{booking}/customer-request', [BookingController::class, 'handleCustomerRequest'])->name('bookings.customer-request')->middleware('permission:bookings.manage');

    // Agreements, Handovers, Returns
    Route::get('/agreements', [OperationsController::class, 'agreements'])->name('agreements.index')->middleware('permission:agreements.manage');
    Route::post('/bookings/{booking}/agreements', [OperationsController::class, 'generateAgreement'])->name('agreements.generate')->middleware('permission:agreements.manage');
    Route::get('/agreements/{agreement}', [OperationsController::class, 'showAgreement'])->name('agreements.show')->middleware('permission:agreements.manage');
    Route::post('/agreements/{agreement}/sign', [OperationsController::class, 'signAgreement'])->name('agreements.sign')->middleware('permission:agreements.manage');
    Route::get('/agreements/{agreement}/pdf', [OperationsController::class, 'agreementPdf'])->name('agreements.pdf')->middleware('permission:agreements.manage');

    Route::get('/bookings/{booking}/handover', [OperationsController::class, 'showHandoverForm'])->name('handovers.create')->middleware('permission:handovers.manage');
    Route::post('/bookings/{booking}/handover', [OperationsController::class, 'storeHandover'])->name('handovers.store')->middleware('permission:handovers.manage');
    Route::get('/handovers/{handover}/pdf', [OperationsController::class, 'handoverPdf'])->name('handovers.pdf')->middleware('permission:handovers.manage');

    Route::get('/bookings/{booking}/return', [OperationsController::class, 'showReturnForm'])->name('returns.create')->middleware('permission:returns.manage');
    Route::post('/bookings/{booking}/return/preview', [OperationsController::class, 'previewReturn'])->name('returns.preview')->middleware('permission:returns.manage');
    Route::post('/bookings/{booking}/return', [OperationsController::class, 'storeReturn'])->name('returns.store')->middleware('permission:returns.manage');
    Route::get('/returns/{vehicleReturn}/pdf', [OperationsController::class, 'returnPdf'])->name('returns.pdf')->middleware('permission:returns.manage');

    // Finance
    Route::get('/payments', [FinanceController::class, 'payments'])->name('payments.index')->middleware('permission:payments.view');
    Route::post('/payments', [FinanceController::class, 'recordPayment'])->name('payments.store')->middleware('permission:payments.record');
    Route::post('/payments/{payment}/reverse', [FinanceController::class, 'reversePayment'])->name('payments.reverse')->middleware('permission:payments.reverse');
    Route::get('/payments/{payment}/receipt', [FinanceController::class, 'receiptPdf'])->name('payments.receipt')->middleware('permission:payments.view');

    Route::get('/invoices', [FinanceController::class, 'invoices'])->name('invoices.index')->middleware('permission:invoices.manage');
    Route::get('/invoices/{invoice}', [FinanceController::class, 'showInvoice'])->name('invoices.show')->middleware('permission:invoices.manage');
    Route::get('/invoices/{invoice}/pdf', [FinanceController::class, 'invoicePdf'])->name('invoices.pdf')->middleware('permission:invoices.manage');

    Route::get('/deposits', [FinanceController::class, 'deposits'])->name('deposits.index')->middleware('permission:deposits.manage');
    Route::post('/refunds', [FinanceController::class, 'requestRefund'])->name('refunds.store')->middleware('permission:refunds.request');
    Route::post('/refunds/{refund}/process', [FinanceController::class, 'processRefund'])->name('refunds.process')->middleware('permission:refunds.approve');

    // Drivers
    Route::get('/drivers', [DriverController::class, 'index'])->name('drivers.index')->middleware('permission:drivers.view');
    Route::post('/drivers', [DriverController::class, 'store'])->name('drivers.store')->middleware('permission:drivers.manage');
    Route::get('/drivers/{driver}', [DriverController::class, 'show'])->name('drivers.show')->middleware('permission:drivers.view');
    Route::put('/drivers/{driver}', [DriverController::class, 'update'])->name('drivers.update')->middleware('permission:drivers.manage');

    // Maintenance
    Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index')->middleware('permission:maintenance.view');
    Route::post('/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store')->middleware('permission:maintenance.manage');
    Route::post('/maintenance/{record}/status', [MaintenanceController::class, 'updateStatus'])->name('maintenance.status')->middleware('permission:maintenance.manage');
    Route::post('/maintenance/schedules', [MaintenanceController::class, 'storeSchedule'])->name('maintenance.schedules.store')->middleware('permission:maintenance.manage');
    Route::post('/maintenance/schedules/{schedule}/complete', [MaintenanceController::class, 'completeSchedule'])->name('maintenance.schedules.complete')->middleware('permission:maintenance.manage');
    Route::post('/suppliers', [MaintenanceController::class, 'storeSupplier'])->name('suppliers.store')->middleware('permission:maintenance.manage');
    Route::post('/suppliers/{supplier}/toggle', [MaintenanceController::class, 'toggleSupplier'])->name('suppliers.toggle')->middleware('permission:maintenance.manage');

    // Expenses
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index')->middleware('permission:expenses.view');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store')->middleware('permission:expenses.create');
    Route::post('/expenses/categories', [ExpenseController::class, 'storeCategory'])->name('expenses.categories.store')->middleware('permission:expenses.approve');
    Route::post('/expenses/{expense}/status', [ExpenseController::class, 'updateStatus'])->name('expenses.status')->middleware('permission:expenses.approve');
    Route::get('/expenses/{expense}/attachment', [ExpenseController::class, 'downloadAttachment'])->name('expenses.attachment')->middleware('permission:expenses.view');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index')->middleware('permission:reports.operational');

    // Reviews & Support
    Route::get('/support', [SupportController::class, 'index'])->name('support.index')->middleware('permission:support.manage');
    Route::post('/support/{ticket}/reply', [SupportController::class, 'replyTicket'])->name('support.reply')->middleware('permission:support.manage');
    Route::post('/reviews/{review}/toggle', [SupportController::class, 'toggleReview'])->name('reviews.toggle')->middleware('permission:support.manage');

    // Extended Storefront Management (Permits, Transfers, Promos, Blogs, Partners)
    Route::get('/permits', [StorefrontAdminController::class, 'permits'])->name('permits.index')->middleware('permission:bookings.view');
    Route::post('/permits/{permit}', [StorefrontAdminController::class, 'updatePermit'])->name('permits.update')->middleware('permission:bookings.manage');
    Route::get('/permits/{permit}/file/{type}', [StorefrontAdminController::class, 'downloadPermitFile'])->name('permits.file')->middleware('permission:bookings.view');

    Route::get('/transfers', [StorefrontAdminController::class, 'transfers'])->name('transfers.index')->middleware('permission:bookings.view');
    Route::post('/transfers/{transfer}', [StorefrontAdminController::class, 'updateTransferBooking'])->name('transfers.update')->middleware('permission:bookings.manage');
    Route::post('/transfer-routes', [StorefrontAdminController::class, 'storeTransferRoute'])->name('transfer-routes.store')->middleware('permission:pricing.manage');
    Route::delete('/transfer-routes/{route}', [StorefrontAdminController::class, 'destroyTransferRoute'])->name('transfer-routes.destroy')->middleware('permission:pricing.manage');

    Route::get('/promo-codes', [StorefrontAdminController::class, 'promos'])->name('promos.index')->middleware('permission:pricing.manage');
    Route::post('/promo-codes', [StorefrontAdminController::class, 'storePromo'])->name('promos.store')->middleware('permission:pricing.manage');
    Route::post('/promo-codes/{promo}/toggle', [StorefrontAdminController::class, 'togglePromo'])->name('promos.toggle')->middleware('permission:pricing.manage');
    Route::delete('/promo-codes/{promo}', [StorefrontAdminController::class, 'destroyPromo'])->name('promos.destroy')->middleware('permission:pricing.manage');

    Route::get('/blogs', [StorefrontAdminController::class, 'blogs'])->name('blogs.index')->middleware('permission:support.manage');
    Route::post('/blogs', [StorefrontAdminController::class, 'storeBlog'])->name('blogs.store')->middleware('permission:support.manage');
    Route::delete('/blogs/{post}', [StorefrontAdminController::class, 'destroyBlog'])->name('blogs.destroy')->middleware('permission:support.manage');

    Route::get('/partners', [StorefrontAdminController::class, 'partners'])->name('partners.index')->middleware('permission:support.manage');
    Route::post('/partners/{partner}', [StorefrontAdminController::class, 'updatePartner'])->name('partners.update')->middleware('permission:support.manage');

    // Users & Roles
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/users', [SystemController::class, 'users'])->name('users.index');
        Route::post('/users', [SystemController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [SystemController::class, 'updateUser'])->name('users.update');
        Route::post('/users/{user}/toggle', [SystemController::class, 'toggleUser'])->name('users.toggle');
        Route::post('/roles/{role}/permissions', [SystemController::class, 'updateRolePermissions'])->name('roles.permissions');
    });

    // Settings
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [SystemController::class, 'settings'])->name('settings.index');
        Route::post('/settings', [SystemController::class, 'saveSettings'])->name('settings.save');
        Route::post('/payment-methods', [SystemController::class, 'storePaymentMethod'])->name('payment-methods.store');
        Route::post('/payment-methods/{method}/toggle', [SystemController::class, 'togglePaymentMethod'])->name('payment-methods.toggle');

        // Website Content & Media Management (CMS)
        Route::prefix('website')->name('website.')->group(function () {
            Route::get('/homepage', [WebsiteManagementController::class, 'homepage'])->name('homepage');
            Route::post('/homepage', [WebsiteManagementController::class, 'saveHomepage'])->name('homepage.save');

            Route::get('/about', [WebsiteManagementController::class, 'about'])->name('about');
            Route::post('/about', [WebsiteManagementController::class, 'saveAbout'])->name('about.save');

            Route::get('/services', [WebsiteManagementController::class, 'services'])->name('services');
            Route::get('/destinations', [WebsiteManagementController::class, 'destinations'])->name('destinations');
            Route::post('/items', [WebsiteManagementController::class, 'storeItem'])->name('items.store');
            Route::put('/items/{item}', [WebsiteManagementController::class, 'updateItem'])->name('items.update');
            Route::delete('/items/{item}', [WebsiteManagementController::class, 'destroyItem'])->name('items.destroy');

            Route::get('/featured-vehicles', [WebsiteManagementController::class, 'featuredVehicles'])->name('featured-vehicles');
            Route::post('/featured-vehicles/{vehicle}', [WebsiteManagementController::class, 'updateFeaturedVehicle'])->name('featured-vehicles.update');

            Route::get('/reviews', [WebsiteManagementController::class, 'reviews'])->name('reviews');
            Route::post('/reviews/{review}', [WebsiteManagementController::class, 'updateReview'])->name('reviews.update');
            Route::delete('/reviews/{review}', [WebsiteManagementController::class, 'destroyReview'])->name('reviews.destroy');

            Route::get('/contact', [WebsiteManagementController::class, 'contact'])->name('contact');
            Route::post('/contact', [WebsiteManagementController::class, 'saveContact'])->name('contact.save');

            Route::get('/media', [WebsiteManagementController::class, 'media'])->name('media');
            Route::post('/media/upload', [WebsiteManagementController::class, 'uploadMedia'])->name('media.upload');
            Route::put('/media/{asset}', [WebsiteManagementController::class, 'updateMedia'])->name('media.update');
            Route::delete('/media/{asset}', [WebsiteManagementController::class, 'destroyMedia'])->name('media.destroy');

            Route::get('/settings', [WebsiteManagementController::class, 'settings'])->name('settings');
            Route::post('/settings', [WebsiteManagementController::class, 'saveSettings'])->name('settings.save');
            Route::post('/publish-all', [WebsiteManagementController::class, 'publishAll'])->name('publish-all');
            Route::post('/clear-cache', [WebsiteManagementController::class, 'clearCache'])->name('clear-cache');
        });
    });

    // Audit Logs
    Route::get('/audit-logs', [SystemController::class, 'auditLogs'])->name('audit-logs.index')->middleware('permission:audit.view');

    // Backups
    Route::middleware('permission:backups.manage')->group(function () {
        Route::get('/backups', [SystemController::class, 'backups'])->name('backups.index');
        Route::post('/backups', [SystemController::class, 'createBackup'])->name('backups.create');
        Route::get('/backups/{backup}/download', [SystemController::class, 'downloadBackup'])->name('backups.download');
    });
});
