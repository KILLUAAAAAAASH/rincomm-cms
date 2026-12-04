<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminEmailChangeController;
use App\Http\Controllers\Admin\AdvisoryController;
use App\Http\Controllers\Admin\CashPaymentController;
use App\Http\Controllers\Admin\CoverageAreaController;
use App\Http\Controllers\Admin\CustomerDocumentController;
use App\Http\Controllers\Admin\DatabaseBackupController;
use App\Http\Controllers\Admin\EquipmentAssetController;
use App\Http\Controllers\Admin\EquipmentAssignmentController;
use App\Http\Controllers\Admin\EquipmentRetrievalController;
use App\Http\Controllers\Admin\HeroSlideController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\JobOrderController as AdminJobOrderController;
use App\Http\Controllers\Admin\JobOrderTeamController;
use App\Http\Controllers\Admin\PaymentProofReviewController;
use App\Http\Controllers\Admin\PlanChangeRequestController;
use App\Http\Controllers\Admin\PricingController;
use App\Http\Controllers\Admin\ProfileUpdateReviewController;
use App\Http\Controllers\Admin\RelocationRequestController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\ServiceApplicationController as AdminServiceApplicationController;
use App\Http\Controllers\Admin\ServicePlanController;
use App\Http\Controllers\Admin\SubscriberController;
use App\Http\Controllers\Admin\SubscriberNetworkAccountController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\SystemSettingsController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Admin\TicketConversationController;
use App\Http\Controllers\Admin\TicketWorkflowController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmployeeActivationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\PasswordResetVerificationController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\RegistrationVerificationController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Customer\BillingController;
use App\Http\Controllers\Customer\ConnectionStatusController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\GatewayPaymentController;
use App\Http\Controllers\Customer\PaymentProofSubmissionController;
use App\Http\Controllers\Customer\PlanChangeController as CustomerPlanChangeController;
use App\Http\Controllers\Customer\ProfileUpdateRequestController;
use App\Http\Controllers\Customer\TicketController as CustomerTicketController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\NotificationCenterController;
use App\Http\Controllers\PaymentReceiptController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceApplicationController;
use App\Http\Controllers\ServiceCoverageController;
use App\Http\Controllers\Technician\DashboardController as TechnicianDashboardController;
use App\Http\Controllers\Technician\JobOrderController;
use App\Http\Controllers\Technician\JobOrderProofController;
use App\Http\Controllers\Technician\TechnicianTicketNoteController;
use App\Http\Controllers\Webhook\PayMongoWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::view('/terms-and-conditions', 'legal.terms')->name('terms');

Route::get('/', [LandingPageController::class, 'index'])
    ->name('home');

Route::get('/apply/coverage', [ServiceCoverageController::class, 'create'])
    ->name('apply.coverage');

Route::post('/apply/coverage', [ServiceCoverageController::class, 'check'])
    ->name('apply.coverage.check');

Route::post(
    '/webhooks/paymongo',
    PayMongoWebhookController::class
)->name('webhooks.paymongo');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])
        ->name('password.request');

    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware('throttle:3,1')
        ->name('password.email');

    Route::get(
        '/forgot-password/verify/{challenge}',
        [PasswordResetVerificationController::class, 'create']
    )->name('password.reset.verify');

    Route::post(
        '/forgot-password/verify/{challenge}',
        [PasswordResetVerificationController::class, 'store']
    )
        ->middleware('throttle:5,1')
        ->name('password.reset.verify.store');

    Route::post(
        '/forgot-password/verify/{challenge}/resend',
        [PasswordResetVerificationController::class, 'resend']
    )
        ->middleware('throttle:3,1')
        ->name('password.reset.verify.resend');

    Route::get(
        '/reset-password/{challenge}',
        [ResetPasswordController::class, 'create']
    )->name('password.reset');

    Route::post(
        '/reset-password/{challenge}',
        [ResetPasswordController::class, 'store']
    )
        ->middleware('throttle:5,1')
        ->name('password.update');

    Route::get('/register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:3,1')
        ->name('register.store');

    Route::get(
        '/register/verify/{challenge}',
        [RegistrationVerificationController::class, 'create']
    )->name('register.verify');

    Route::post(
        '/register/verify/{challenge}',
        [RegistrationVerificationController::class, 'store']
    )
        ->middleware('throttle:5,1')
        ->name('register.verify.store');

    Route::post(
        '/register/verify/{challenge}/resend',
        [RegistrationVerificationController::class, 'resend']
    )
        ->middleware('throttle:3,1')
        ->name('register.verify.resend');

    Route::post(
        '/register/verify/{challenge}/cancel',
        [RegistrationVerificationController::class, 'cancel']
    )
        ->middleware('throttle:3,1')
        ->name('register.verify.cancel');

    Route::get(
        '/employee/activate/channel',
        [EmployeeActivationController::class, 'channel']
    )->name('employee.activation.channel');

    Route::post(
        '/employee/activate/channel',
        [EmployeeActivationController::class, 'send']
    )
        ->middleware('throttle:3,1')
        ->name('employee.activation.channel.store');

    Route::get(
        '/employee/activate/{challenge}',
        [EmployeeActivationController::class, 'create']
    )->name('employee.activation');

    Route::post(
        '/employee/activate/{challenge}',
        [EmployeeActivationController::class, 'store']
    )
        ->middleware('throttle:5,1')
        ->name('employee.activation.store');

    Route::post(
        '/employee/activate/{challenge}/resend',
        [EmployeeActivationController::class, 'resend']
    )
        ->middleware('throttle:3,1')
        ->name('employee.activation.resend');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Profile Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');
});

// Administrator's own login email change: requires verification of the NEW mailbox.
Route::middleware(['auth', 'active', 'role:admin'])->group(function () {
    Route::get('/admin/account/email', [AdminEmailChangeController::class, 'edit'])
        ->name('admin.email-change.edit');
    Route::post('/admin/account/email', [AdminEmailChangeController::class, 'requestChange'])
        ->middleware('throttle:3,60')
        ->name('admin.email-change.request');
    Route::get('/admin/account/email/verify/{change}/{token}', [AdminEmailChangeController::class, 'confirm'])
        ->whereNumber('change')
        ->where('token', '[a-f0-9]{64}')
        ->name('admin.email-change.confirm');
    Route::post('/admin/account/email/verify/{change}/{token}', [AdminEmailChangeController::class, 'apply'])
        ->middleware('throttle:5,1')
        ->whereNumber('change')
        ->where('token', '[a-f0-9]{64}')
        ->name('admin.email-change.apply');
});

// Module 9 Feature 5: customer-owned profile update requests; no direct profile mutation.
Route::middleware(['auth', 'active', 'role:customer'])->group(function () {
    Route::get('/customer/profile-update-requests', [ProfileUpdateRequestController::class, 'index'])
        ->name('customer.profile-update-requests.index');
    Route::post('/customer/profile-update-requests', [ProfileUpdateRequestController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('customer.profile-update-requests.store');
});

/*
|--------------------------------------------------------------------------
| Administrator / Staff Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active', 'role:admin,staff'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Job Orders
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Support Tickets
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/tickets', [AdminTicketController::class, 'index'])
        ->name('admin.tickets.index');

    Route::get('/admin/tickets/create', [AdminTicketController::class, 'create'])
        ->name('admin.tickets.create');

    Route::post('/admin/tickets', [AdminTicketController::class, 'store'])
        ->name('admin.tickets.store');

    Route::get('/admin/tickets/{ticket}', [AdminTicketController::class, 'show'])
        ->name('admin.tickets.show');
    Route::patch(
        '/admin/tickets/{ticket}/assignment',
        [TicketWorkflowController::class, 'assign']
    )->name('admin.tickets.assignment.update');

    Route::patch(
        '/admin/tickets/{ticket}/status',
        [TicketWorkflowController::class, 'transition']
    )->name('admin.tickets.status.update');
    // Module 6 Feature 3: Customer-visible replies and private notes.
    Route::post(
        '/admin/tickets/{ticket}/replies',
        [TicketConversationController::class, 'reply']
    )->name('admin.tickets.replies.store');

    Route::post(
        '/admin/tickets/{ticket}/notes',
        [TicketConversationController::class, 'addNote']
    )->name('admin.tickets.notes.store');

    Route::get('/admin/job-orders', [AdminJobOrderController::class, 'index'])
        ->name('admin.job-orders.index');

    Route::get('/admin/job-orders/create', [AdminJobOrderController::class, 'create'])
        ->name('admin.job-orders.create');

    Route::post('/admin/job-orders', [AdminJobOrderController::class, 'store'])
        ->name('admin.job-orders.store');

    Route::patch(
        '/admin/job-orders/{jobOrder}/assignment',
        [AdminJobOrderController::class, 'updateAssignment']
    )->name('admin.job-orders.assignment.update');

    Route::patch(
        '/admin/job-orders/{jobOrder}/team',
        [JobOrderTeamController::class, 'update']
    )->name('admin.job-orders.team');

    Route::patch(
        '/admin/job-orders/{jobOrder}/cancel',
        [AdminJobOrderController::class, 'cancel']
    )->middleware('throttle:10,1')->name('admin.job-orders.cancel');

    Route::get('/admin/job-orders/{jobOrder}', [AdminJobOrderController::class, 'show'])
        ->name('admin.job-orders.show');

    /*
    |--------------------------------------------------------------------------
    | Equipment & Network Inventory — Module 8 Feature 1
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Module 8, Feature 2: Subscriber equipment binding
    |--------------------------------------------------------------------------
    */
    /*
    |--------------------------------------------------------------------------
    | Module 8, Feature 3: Physical equipment retrieval logging
    |--------------------------------------------------------------------------
    */
    Route::get('/admin/equipment-retrievals', [EquipmentRetrievalController::class, 'index'])
        ->name('admin.equipment-retrievals.index');

    Route::get('/admin/equipment-retrievals/create', [EquipmentRetrievalController::class, 'create'])
        ->name('admin.equipment-retrievals.create');

    Route::post('/admin/equipment-retrievals', [EquipmentRetrievalController::class, 'store'])
        ->name('admin.equipment-retrievals.store');

    Route::get('/admin/equipment-retrievals/{equipmentRetrieval}', [EquipmentRetrievalController::class, 'show'])
        ->name('admin.equipment-retrievals.show');

    Route::get('/admin/equipment-assignments', [EquipmentAssignmentController::class, 'index'])
        ->name('admin.equipment-assignments.index');

    Route::get('/admin/equipment-assignments/create', [EquipmentAssignmentController::class, 'create'])
        ->name('admin.equipment-assignments.create');

    Route::post('/admin/equipment-assignments', [EquipmentAssignmentController::class, 'store'])
        ->name('admin.equipment-assignments.store');

    Route::get('/admin/equipment-assets', [EquipmentAssetController::class, 'index'])
        ->name('admin.equipment-assets.index');

    Route::get('/admin/equipment-assets/create', [EquipmentAssetController::class, 'create'])
        ->name('admin.equipment-assets.create');

    Route::post('/admin/equipment-assets', [EquipmentAssetController::class, 'store'])
        ->name('admin.equipment-assets.store');

    Route::get('/admin/equipment-assets/{equipmentAsset}/edit', [EquipmentAssetController::class, 'edit'])
        ->name('admin.equipment-assets.edit');

    Route::patch('/admin/equipment-assets/{equipmentAsset}/archive', [EquipmentAssetController::class, 'archive'])
        ->middleware('role:admin')->name('admin.equipment-assets.archive');

    Route::delete('/admin/equipment-assets/{equipmentAsset}', [EquipmentAssetController::class, 'destroy'])
        ->middleware('role:admin')->name('admin.equipment-assets.destroy');

    Route::patch('/admin/equipment-assets/{equipmentAsset}', [EquipmentAssetController::class, 'update'])
        ->name('admin.equipment-assets.update');

    Route::get('/admin/equipment-assets/{equipmentAsset}', [EquipmentAssetController::class, 'show'])
        ->name('admin.equipment-assets.show');

    /*
    |--------------------------------------------------------------------------
    | User Management
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/users', [UserController::class, 'index'])
        ->name('admin.users.index');

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/users/create', [UserController::class, 'create'])
            ->name('admin.users.create');

        Route::post('/admin/users', [UserController::class, 'store'])
            ->name('admin.users.store');

        Route::get('/admin/activity-logs', [ActivityLogController::class, 'index'])
            ->name('admin.activity-logs.index');
    });

    Route::patch('/admin/users/{user}/status', [UserController::class, 'updateStatus'])
        ->name('admin.users.status');

    /*
    |--------------------------------------------------------------------------
    | Subscribers
    |--------------------------------------------------------------------------
    */

    // Module 9 Feature 5 - staff review of subscriber profile update requests.
    // Place BEFORE /admin/subscribers/{subscriber} route to avoid binding collisions.
    Route::get('/admin/subscribers/profile-update-requests', [ProfileUpdateReviewController::class, 'index'])
        ->name('admin.profile-update-requests.index');
    Route::post('/admin/subscribers/profile-update-requests/{profileUpdateRequest}/approve', [ProfileUpdateReviewController::class, 'approve'])
        ->middleware('throttle:20,1')
        ->name('admin.profile-update-requests.approve');
    Route::post('/admin/subscribers/profile-update-requests/{profileUpdateRequest}/reject', [ProfileUpdateReviewController::class, 'reject'])
        ->middleware('throttle:20,1')
        ->name('admin.profile-update-requests.reject');
    Route::get('/admin/subscribers', [SubscriberController::class, 'index'])
        ->name('admin.subscribers.index');

    Route::get('/admin/subscribers/{subscriber}/edit', [SubscriberController::class, 'edit'])
        ->name('admin.subscribers.edit');

    Route::patch('/admin/subscribers/{subscriber}', [SubscriberController::class, 'update'])
        ->name('admin.subscribers.update');

    Route::get('/admin/subscribers/{subscriber}', [SubscriberController::class, 'show'])
        ->name('admin.subscribers.show');

    Route::patch('/admin/subscribers/{subscriber}/status', [SubscriberController::class, 'updateStatus'])
        ->name('admin.subscribers.status');

    // MikroTik PPPoE account mapping: administrator only, never alters router state.
    Route::get('/admin/subscribers/{subscriber}/network-account', [SubscriberNetworkAccountController::class, 'show'])
        ->middleware('role:admin')
        ->name('admin.subscribers.network-account.show');

    Route::patch('/admin/subscribers/{subscriber}/network-account', [SubscriberNetworkAccountController::class, 'update'])
        ->middleware('role:admin')
        ->name('admin.subscribers.network-account.update');

    Route::delete('/admin/subscribers/{subscriber}/network-account', [SubscriberNetworkAccountController::class, 'destroy'])
        ->middleware('role:admin')
        ->name('admin.subscribers.network-account.destroy');

    Route::patch(
        '/admin/subscribers/{subscriber}/subscriptions/{subscription}/activate',
        [SubscriptionController::class, 'activate']
    )->name('admin.subscribers.subscriptions.activate');

    Route::patch(
        '/admin/subscribers/{subscriber}/subscriptions/{subscription}/discount',
        [SubscriptionController::class, 'updateDiscount']
    )->name('admin.subscribers.subscriptions.discount');

    /*
    |--------------------------------------------------------------------------
    | Customer Documents
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/admin/subscribers/{subscriber}/documents',
        [CustomerDocumentController::class, 'store']
    )->name('admin.subscribers.documents.store');

    Route::get(
        '/admin/subscribers/{subscriber}/documents/{document}',
        [CustomerDocumentController::class, 'show']
    )->name('admin.subscribers.documents.show');

    Route::get(
        '/admin/subscribers/{subscriber}/documents/{document}/download',
        [CustomerDocumentController::class, 'download']
    )->name('admin.subscribers.documents.download');

    Route::delete(
        '/admin/subscribers/{subscriber}/documents/{document}',
        [CustomerDocumentController::class, 'destroy']
    )->name('admin.subscribers.documents.destroy');

    /*
    |--------------------------------------------------------------------------
    | Plan Change Requests
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/admin/subscribers/{subscriber}/plan-change-requests',
        [PlanChangeRequestController::class, 'store']
    )->name('admin.subscribers.plan-change-requests.store');

    Route::patch(
        '/admin/subscribers/{subscriber}/plan-change-requests/{planChangeRequest}/approve',
        [PlanChangeRequestController::class, 'approve']
    )->name('admin.subscribers.plan-change-requests.approve');

    Route::patch(
        '/admin/subscribers/{subscriber}/plan-change-requests/{planChangeRequest}/reject',
        [PlanChangeRequestController::class, 'reject']
    )->name('admin.subscribers.plan-change-requests.reject');

    /*
    |--------------------------------------------------------------------------
    | Relocation Requests
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/admin/subscribers/{subscriber}/relocation-requests',
        [RelocationRequestController::class, 'store']
    )->name('admin.subscribers.relocation-requests.store');

    Route::patch(
        '/admin/subscribers/{subscriber}/relocation-requests/{relocationRequest}/approve',
        [RelocationRequestController::class, 'approve']
    )->name('admin.subscribers.relocation-requests.approve');

    Route::patch(
        '/admin/subscribers/{subscriber}/relocation-requests/{relocationRequest}/reject',
        [RelocationRequestController::class, 'reject']
    )->name('admin.subscribers.relocation-requests.reject');

    Route::patch(
        '/admin/subscribers/{subscriber}/relocation-requests/{relocationRequest}/complete',
        [RelocationRequestController::class, 'complete']
    )->name('admin.subscribers.relocation-requests.complete');

    /*
    |--------------------------------------------------------------------------
    | Service Applications
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/applications', [AdminServiceApplicationController::class, 'index'])
        ->name('admin.applications.index');

    Route::get('/admin/applications/{application}', [AdminServiceApplicationController::class, 'show'])
        ->name('admin.applications.show');

    Route::post('/admin/applications/{application}/approve', [AdminServiceApplicationController::class, 'approve'])
        ->name('admin.applications.approve');

    Route::post('/admin/applications/{application}/reject', [AdminServiceApplicationController::class, 'reject'])
        ->name('admin.applications.reject');

    /*
    |--------------------------------------------------------------------------
    | Service Plans
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/service-plans', [ServicePlanController::class, 'index'])
        ->name('admin.service-plans.index');

    Route::get('/admin/service-plans/create', [ServicePlanController::class, 'create'])
        ->name('admin.service-plans.create');

    Route::post('/admin/service-plans', [ServicePlanController::class, 'store'])
        ->name('admin.service-plans.store');

    Route::get('/admin/service-plans/{servicePlan}/edit', [ServicePlanController::class, 'edit'])
        ->name('admin.service-plans.edit');

    Route::patch('/admin/service-plans/{servicePlan}', [ServicePlanController::class, 'update'])
        ->name('admin.service-plans.update');

    Route::patch('/admin/service-plans/{servicePlan}/status', [ServicePlanController::class, 'updateStatus'])
        ->name('admin.service-plans.status');

    /*
    |--------------------------------------------------------------------------
    | Billing & Invoicing
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/invoices', [InvoiceController::class, 'index'])
        ->name('admin.invoices.index');

    Route::post(
        '/admin/invoices/{invoice}/cash-payments',
        [CashPaymentController::class, 'store']
    )->name('admin.invoices.cash-payments.store');

    // Feature 4: staff-only private evidence retrieval and manual payment verification.
    Route::get('/admin/invoices/{invoice}/payment-proofs/{submission}/download', [PaymentProofReviewController::class, 'download'])
        ->name('admin.invoices.payment-proofs.download');
    Route::post('/admin/invoices/{invoice}/payment-proofs/{submission}/review', [PaymentProofReviewController::class, 'review'])
        ->name('admin.invoices.payment-proofs.review');
    Route::get('/admin/invoices/{invoice}', [InvoiceController::class, 'show'])
        ->name('admin.invoices.show');

    Route::get(
        '/admin/invoices/{invoice}/payments/{payment}/receipt',
        [PaymentReceiptController::class, 'show']
    )->name('admin.invoices.payments.receipt.show');

    /*
    |--------------------------------------------------------------------------
    | Hero Slides
    |--------------------------------------------------------------------------
    */

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('hero-slides', HeroSlideController::class)
            ->except('show');
    });
});

/*
|--------------------------------------------------------------------------
| Technician Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active', 'role:technician'])->group(function () {
    Route::get('/technician/dashboard', [TechnicianDashboardController::class, 'index'])
        ->name('technician.dashboard');

    /*
    |--------------------------------------------------------------------------
    | Job Orders
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/technician/job-orders',
        [JobOrderController::class, 'index']
    )->name('technician.job-orders.index');

    Route::get(
        '/technician/job-orders/{jobOrder}',
        [JobOrderController::class, 'show']
    )->name('technician.job-orders.show');

    Route::post(
        '/technician/job-orders/{jobOrder}/ticket-notes',
        [TechnicianTicketNoteController::class, 'store']
    )->middleware('throttle:10,1')
        ->name('technician.job-orders.ticket-notes.store');

    Route::patch(
        '/technician/job-orders/{jobOrder}/start',
        [JobOrderController::class, 'start']
    )->name('technician.job-orders.start');

    Route::patch(
        '/technician/job-orders/{jobOrder}/complete',
        [JobOrderController::class, 'complete']
    )->name('technician.job-orders.complete');

    /*
    |--------------------------------------------------------------------------
    | Job Order Proofs
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/technician/job-orders/{jobOrder}/proofs',
        [JobOrderProofController::class, 'store']
    )->name('technician.job-orders.proofs.store');

    Route::get(
        '/technician/job-orders/{jobOrder}/proofs/{proof}',
        [JobOrderProofController::class, 'show']
    )->name('technician.job-orders.proofs.show');

    Route::get(
        '/technician/job-orders/{jobOrder}/proofs/{proof}/download',
        [JobOrderProofController::class, 'download']
    )->name('technician.job-orders.proofs.download');

    Route::delete(
        '/technician/job-orders/{jobOrder}/proofs/{proof}',
        [JobOrderProofController::class, 'destroy']
    )->name('technician.job-orders.proofs.destroy');
});

/*
|--------------------------------------------------------------------------
| Customer Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active', 'role:customer'])->group(function () {
    Route::get('/customer/dashboard', [CustomerDashboardController::class, 'index'])
        ->name('customer.dashboard');
    // Customer-only status endpoint. Never accepts a subscriber or router username from the URL.
    Route::get('/customer/connection-status', [ConnectionStatusController::class, 'show'])
        ->name('customer.connection-status.show');

    // Customer-only plan management and requests. No subscriber ID in the URL.
    /*
    |--------------------------------------------------------------------------
    | Customer Support Tickets
    |--------------------------------------------------------------------------
    */

    Route::get('/customer/tickets', [CustomerTicketController::class, 'index'])
        ->name('customer.tickets.index');

    Route::get('/customer/tickets/create', [CustomerTicketController::class, 'create'])
        ->name('customer.tickets.create');

    Route::post('/customer/tickets', [CustomerTicketController::class, 'store'])
        ->name('customer.tickets.store');

    Route::get('/customer/tickets/{ticket}', [CustomerTicketController::class, 'show'])
        ->name('customer.tickets.show');
    // Module 6 Feature 3: Subscriber ticket replies.
    Route::post(
        '/customer/tickets/{ticket}/replies',
        [App\Http\Controllers\Customer\TicketConversationController::class, 'reply']
    )->name('customer.tickets.replies.store');

    Route::get('/customer/plan-changes', [CustomerPlanChangeController::class, 'index'])
        ->name('customer.plan-changes.index');

    Route::post('/customer/plan-changes', [CustomerPlanChangeController::class, 'store'])
        ->name('customer.plan-changes.store');

    Route::get('/customer/billing', [BillingController::class, 'index'])
        ->name('customer.billing.index');

    Route::get(
        '/customer/billing/invoices/{invoice}',
        [BillingController::class, 'show']
    )->name('customer.billing.show');

    Route::get(
        '/customer/billing/invoices/{invoice}/payments/{payment}/receipt',
        [PaymentReceiptController::class, 'show']
    )->name('customer.billing.payments.receipt.show');

    Route::post(
        '/customer/billing/invoices/{invoice}/payment-proofs',
        [PaymentProofSubmissionController::class, 'store']
    )->name('customer.billing.payment-proofs.store');
    Route::post(
        '/customer/billing/invoices/{invoice}/gateway-payments',
        [GatewayPaymentController::class, 'store']
    )->name('customer.billing.gateway-payments.store');

    Route::post(
        '/customer/billing/invoices/{invoice}/gateway-payments/recover',
        [GatewayPaymentController::class, 'recover']
    )->name('customer.billing.gateway-payments.recover');

    Route::get('/customer/application', [ServiceApplicationController::class, 'create'])
        ->name('customer.application.create');

    Route::post('/customer/application', [ServiceApplicationController::class, 'store'])
        ->name('customer.application.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/notifications/summary', [NotificationCenterController::class, 'summary'])->middleware('throttle:120,1')->name('notifications.summary');
    Route::post('/notifications/read-all', [NotificationCenterController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications', [NotificationCenterController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{messageDelivery}/read', [NotificationCenterController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/{messageDelivery}/dismiss', [NotificationCenterController::class, 'dismiss'])->name('notifications.dismiss');
    Route::post('/notifications/{messageDelivery}/restore', [NotificationCenterController::class, 'restore'])->name('notifications.restore');
    Route::post('/notifications/{messageDelivery}/retry', [NotificationCenterController::class, 'retry'])->middleware('role:admin')->name('notifications.retry');
});
Route::middleware(['auth', 'active', 'role:admin,staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/coverage-areas', [CoverageAreaController::class, 'index'])->name('coverage.index');
    Route::get('/coverage-areas/create', [CoverageAreaController::class, 'create'])->name('coverage.create');
    Route::post('/coverage-areas', [CoverageAreaController::class, 'store'])->name('coverage.store');
    Route::get('/coverage-areas/{serviceArea}/edit', [CoverageAreaController::class, 'edit'])->name('coverage.edit');
    Route::patch('/coverage-areas/{serviceArea}', [CoverageAreaController::class, 'update'])->name('coverage.update');
    Route::patch('/subscribers/{customer}/coverage-area', [CoverageAreaController::class, 'assign'])->name('coverage.assign');
    Route::get('/advisories', [AdvisoryController::class, 'index'])->name('advisories.index');
    Route::get('/advisories/create', [AdvisoryController::class, 'create'])->name('advisories.create');
    Route::post('/advisories', [AdvisoryController::class, 'store'])->name('advisories.store');
    Route::post('/advisories/{advisory}/publish', [AdvisoryController::class, 'publish'])->name('advisories.publish');
    Route::post('/advisories/{advisory}/resolve', [AdvisoryController::class, 'resolve'])->name('advisories.resolve');
});

Route::middleware(['auth', 'active', 'role:admin,staff'])->get('/admin/reports', [ReportsController::class, 'index'])->name('admin.reports.index');
Route::middleware(['auth', 'active', 'role:admin'])->group(function () {
    Route::get('/admin/system-settings', [SystemSettingsController::class, 'index'])->name('admin.settings.index');
    Route::patch('/admin/system-settings', [SystemSettingsController::class, 'update'])->name('admin.settings.update');
});

Route::middleware(['auth', 'active', 'role:admin'])->group(function () {
    Route::get('/admin/addon-pricing', [PricingController::class, 'index'])->name('admin.pricing.index');
    Route::post('/admin/addon-pricing', [PricingController::class, 'store'])->name('admin.pricing.store');
    Route::patch('/admin/addon-pricing/{addonService}', [PricingController::class, 'update'])->name('admin.pricing.update');
    Route::post('/admin/invoices/{invoice}/adjust', [PricingController::class, 'adjust'])->name('admin.invoices.adjust');
});

Route::post('/admin/database-backups', [DatabaseBackupController::class, 'store'])->middleware(['auth', 'active', 'role:admin', 'throttle:3,10'])->name('admin.backups.store');

