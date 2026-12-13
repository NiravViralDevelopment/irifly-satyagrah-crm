<?php

use App\Http\Controllers\Account\ProjectController;
use App\Http\Controllers\Account\SubscriptionController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DemoRequestController;
use App\Http\Controllers\Admin\GroupAccountController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\GroupPeopleController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Ads\AdLeadSettingsController;
use App\Http\Controllers\Ads\GoogleAdsWebhookController;
use App\Http\Controllers\Auth\PasswordCodeController;
use App\Http\Controllers\Bookings\BookingController;
use App\Http\Controllers\Bookings\BookingFormController;
use App\Http\Controllers\Bookings\BookingPaymentController;
use App\Http\Controllers\Bookings\BookingSignatureController;
use App\Http\Controllers\Bookings\PublicSignatureController;
use App\Http\Controllers\Bookings\SalesOverviewController;
use App\Http\Controllers\Bookings\SalesTargetController;
use App\Http\Controllers\Campaigns\CampaignController;
use App\Http\Controllers\ComingSoonController;
use App\Http\Controllers\Construction\InspectionController;
use App\Http\Controllers\Construction\MaterialController;
use App\Http\Controllers\Construction\MilestoneController;
use App\Http\Controllers\Construction\OverviewController as ConstructionOverviewController;
use App\Http\Controllers\Construction\PartyController;
use App\Http\Controllers\Construction\PurchaseOrderController;
use App\Http\Controllers\Construction\SiteLogController;
use App\Http\Controllers\Construction\StockController;
use App\Http\Controllers\Customers\CustomerActivityController;
use App\Http\Controllers\Customers\CustomerAssignmentController;
use App\Http\Controllers\Customers\CustomerBulkController;
use App\Http\Controllers\Customers\CustomerController;
use App\Http\Controllers\Customers\CustomerCsvController;
use App\Http\Controllers\Customers\CustomerRequirementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Documents\DocumentController;
use App\Http\Controllers\Expenses\ExpenseController;
use App\Http\Controllers\FollowUps\FollowUpController;
use App\Http\Controllers\Inquiries\InquiryActivityController;
use App\Http\Controllers\Inquiries\InquiryBulkController;
use App\Http\Controllers\Inquiries\InquiryController;
use App\Http\Controllers\Inquiries\InquiryCsvController;
use App\Http\Controllers\Inquiries\InquiryRequirementController;
use App\Http\Controllers\Inquiries\InquiryStatusController;
use App\Http\Controllers\Leads\EnquiryController;
use App\Http\Controllers\Leads\LeadActivityController;
use App\Http\Controllers\Leads\LeadAssignmentController;
use App\Http\Controllers\Leads\LeadAssignmentSettingsController;
use App\Http\Controllers\Leads\LeadBoardController;
use App\Http\Controllers\Leads\LeadBulkController;
use App\Http\Controllers\Leads\LeadController;
use App\Http\Controllers\Leads\LeadConversionController;
use App\Http\Controllers\Leads\LeadCsvController;
use App\Http\Controllers\Leads\LeadFollowUpController;
use App\Http\Controllers\Leads\LeadMergeController;
use App\Http\Controllers\Leads\LeadRatingController;
use App\Http\Controllers\Leads\LeadShareController;
use App\Http\Controllers\Leads\LeadStatusController;
use App\Http\Controllers\Leads\LeadSuggestionController;
use App\Http\Controllers\PriceLists\PriceListController;
use App\Http\Controllers\PriceLists\PublicPriceListController;
use App\Http\Controllers\Properties\PropertyActivityController;
use App\Http\Controllers\Properties\PropertyBulkController;
use App\Http\Controllers\Properties\PropertyController;
use App\Http\Controllers\Properties\PropertyCsvController;
use App\Http\Controllers\Properties\PropertyImageController;
use App\Http\Controllers\Properties\PropertyNameController;
use App\Http\Controllers\Properties\PropertyNumberController;
use App\Http\Controllers\Properties\PropertyStatusController;
use App\Http\Controllers\Properties\UnitGridController;
use App\Http\Controllers\Reports\LeaderboardController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\SiteVisits\SiteVisitController;
use App\Http\Controllers\SiteVisits\VisitFeedbackController;
use App\Http\Controllers\Tasks\TaskController;
use App\Http\Controllers\Team\TeamController;
use App\Http\Controllers\Telephony\CallController;
use App\Http\Controllers\Telephony\TelephonySettingsController;
use App\Http\Controllers\Telephony\TelephonyWebhookController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\WhatsApp\WhatsAppMessageController;
use App\Http\Controllers\WhatsApp\WhatsAppSettingsController;
use App\Http\Middleware\EnsureUserHasCompany;
use Illuminate\Support\Facades\Route;

Route::get('/', [WelcomeController::class, 'show'])->name('home');
Route::post('/demo', [WelcomeController::class, 'demo'])->middleware('throttle:5,1')->name('demo.store');

/*
| Pages for the group's customers, opened from links the team sends. No sign-in:
| the random token in each link is the key.
*/
Route::get('feedback/{token}', [VisitFeedbackController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:60,1')->name('visit-feedback.show');
Route::post('feedback/{token}', [VisitFeedbackController::class, 'store'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('visit-feedback.store');

// Shared price lists and their brochures; the token in the link is the key.
Route::get('prices/{token}', [PublicPriceListController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:60,1')->name('price-list.show');
Route::get('prices/{token}/brochures/{document}', [PublicPriceListController::class, 'brochure'])->where('token', '[A-Za-z0-9]{40}')->whereNumber('document')->middleware('throttle:30,1')->name('price-list.brochure');

// The public enquiry form a group links from its ads and website; no sign-in.
Route::get('enquire/{company}', [EnquiryController::class, 'show'])->where('company', '[A-Za-z0-9-]+')->middleware('throttle:60,1')->name('enquiry.show');
Route::post('enquire/{company}', [EnquiryController::class, 'store'])->where('company', '[A-Za-z0-9-]+')->middleware('throttle:6,1')->name('enquiry.store');

// The buyer's page for signing a booking form on screen; the token in the link is the key.
Route::get('sign/{token}', [PublicSignatureController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:60,1')->name('signatures.show');
Route::post('sign/{token}', [PublicSignatureController::class, 'store'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('signatures.store');
Route::get('sign/{token}/pdf', [PublicSignatureController::class, 'pdf'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:20,1')->name('signatures.pdf');

// Google Ads lead form webhook; the key in the body identifies the group.
Route::post('webhooks/google-ads', GoogleAdsWebhookController::class)->middleware('throttle:120,1')->name('ads.webhooks.google');

/*
| Cloud telephony webhooks. No sign-in: the secret token in the URL identifies the group.
| Exempt from CSRF in bootstrap/app.php.
*/
Route::prefix('webhooks/telephony/{token}')->where(['token' => '[A-Za-z0-9]{48}'])->middleware('throttle:240,1')->group(function (): void {
    Route::post('status', [TelephonyWebhookController::class, 'status'])->name('telephony.webhooks.status');
    Route::match(['get', 'post'], 'incoming', [TelephonyWebhookController::class, 'incoming'])->name('telephony.webhooks.incoming');
    Route::get('route', [TelephonyWebhookController::class, 'route'])->name('telephony.webhooks.route');
});

/*
| Forgotten password, by a six-digit code sent to the person's email.
| Fortify's own link routes stay in place as a fallback.
*/
Route::middleware('guest')->group(function (): void {
    Route::post('forgot-password/code', [PasswordCodeController::class, 'send'])
        ->middleware('throttle:5,10')->name('password.code.send');
    Route::get('forgot-password/code', [PasswordCodeController::class, 'form'])->name('password.code.form');
    Route::post('forgot-password/reset', [PasswordCodeController::class, 'reset'])
        ->middleware('throttle:10,10')->name('password.code.reset');
});

/*
| Group (tenant) area. Everyone here belongs to a group; platform admins are sent to /admin.
| Subscription stays open when a group's plan has run out, so its owner can renew.
*/
Route::middleware(['auth', 'verified', EnsureUserHasCompany::class])->group(function () {
    Route::get('subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::post('subscription', [SubscriptionController::class, 'store'])->name('subscription.store');
    Route::get('subscription/payments/{payment}', [SubscriptionController::class, 'pay'])->whereNumber('payment')->name('subscription.pay');
    Route::post('subscription/payments/{payment}', [SubscriptionController::class, 'submit'])->whereNumber('payment')->name('subscription.submit');
    Route::delete('subscription/payments/{payment}', [SubscriptionController::class, 'cancel'])->whereNumber('payment')->name('subscription.cancel');
    Route::get('subscription/payments/{payment}/receipt', [SubscriptionController::class, 'receipt'])->whereNumber('payment')->name('subscription.receipt');

    Route::middleware('subscription')->group(function () {
        Route::middleware('module:dashboard')->group(function () {
            Route::get('dashboard', DashboardController::class)->name('dashboard');
        });

        Route::middleware('module:leads')->group(function () {
            // Lead management (module 2). CSV and bulk routes come before {lead} so they are not read as a lead id.
            Route::get('leads/csv/template', [LeadCsvController::class, 'template'])->name('leads.csv.template');
            Route::get('leads/csv', [LeadCsvController::class, 'download'])->name('leads.csv.download');
            Route::post('leads/csv', [LeadCsvController::class, 'upload'])->name('leads.csv.upload');
            Route::post('leads/bulk', LeadBulkController::class)->name('leads.bulk');
            Route::get('leads/board', LeadBoardController::class)->name('leads.board');
            Route::resource('leads', LeadController::class)->except(['create', 'edit'])->where(['lead' => '[0-9]+']);
            Route::patch('leads/{lead}/status', LeadStatusController::class)->whereNumber('lead')->name('leads.status');
            Route::patch('leads/{lead}/assign', LeadAssignmentController::class)->whereNumber('lead')->name('leads.assign');
            Route::patch('leads/{lead}/followup', LeadFollowUpController::class)->whereNumber('lead')->name('leads.followup');
            Route::patch('leads/{lead}/rating', LeadRatingController::class)->whereNumber('lead')->name('leads.rating');
            Route::post('leads/{lead}/merge', LeadMergeController::class)->whereNumber('lead')->name('leads.merge');
            Route::post('leads/{lead}/shared', LeadShareController::class)->whereNumber('lead')->name('leads.shared');
            Route::post('leads/{lead}/suggestion', LeadSuggestionController::class)->whereNumber('lead')->middleware('throttle:20,1')->name('leads.suggestion');
            Route::get('leaderboard', LeaderboardController::class)->name('leaderboard');
            Route::resource('campaigns', CampaignController::class)->only(['index', 'store', 'update', 'destroy'])->where(['campaign' => '[0-9]+']);
            Route::get('settings/ad-leads', [AdLeadSettingsController::class, 'edit'])->name('ad-leads.edit');
            Route::put('settings/ad-leads/{platform}', [AdLeadSettingsController::class, 'update'])->where('platform', 'google_ads|meta')->name('ad-leads.update');
            Route::post('settings/ad-leads/google_ads/key', [AdLeadSettingsController::class, 'newKey'])->name('ad-leads.key');
            Route::post('settings/ad-leads/{platform}/demo-lead', [AdLeadSettingsController::class, 'demoLead'])->where('platform', 'google_ads|meta')->middleware('throttle:20,1')->name('ad-leads.demo-lead');
            Route::get('settings/lead-assignment', [LeadAssignmentSettingsController::class, 'edit'])->name('lead-assignment.edit');
            Route::put('settings/lead-assignment', [LeadAssignmentSettingsController::class, 'update'])->name('lead-assignment.update');
            Route::post('leads/{lead}/activities', LeadActivityController::class)->whereNumber('lead')->name('leads.activities.store');
            Route::post('leads/{lead}/convert', LeadConversionController::class)->whereNumber('lead')->name('leads.convert');
        });

        Route::middleware('module:customers')->group(function () {
            // Customer management (module 3).
            Route::get('customers/csv/template', [CustomerCsvController::class, 'template'])->name('customers.csv.template');
            Route::get('customers/csv', [CustomerCsvController::class, 'download'])->name('customers.csv.download');
            Route::post('customers/csv', [CustomerCsvController::class, 'upload'])->name('customers.csv.upload');
            Route::post('customers/bulk', CustomerBulkController::class)->name('customers.bulk');
            Route::resource('customers', CustomerController::class)->except(['create', 'edit'])->where(['customer' => '[0-9]+']);
            Route::patch('customers/{customer}/assign', CustomerAssignmentController::class)->whereNumber('customer')->name('customers.assign');
            Route::post('customers/{customer}/activities', CustomerActivityController::class)->whereNumber('customer')->name('customers.activities.store');
            Route::scopeBindings()->group(function (): void {
                Route::post('customers/{customer}/requirements', [CustomerRequirementController::class, 'store'])
                    ->whereNumber('customer')->name('customers.requirements.store');
                Route::patch('customers/{customer}/requirements/{requirement}', [CustomerRequirementController::class, 'update'])
                    ->whereNumber(['customer', 'requirement'])->name('customers.requirements.update');
                Route::delete('customers/{customer}/requirements/{requirement}', [CustomerRequirementController::class, 'destroy'])
                    ->whereNumber(['customer', 'requirement'])->name('customers.requirements.destroy');
            });
        });

        Route::middleware('module:properties')->group(function () {
            // Property management (module 4).
            Route::get('units', UnitGridController::class)->name('units.grid');
            Route::resource('price-lists', PriceListController::class)->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['price-lists' => 'priceList'])->where(['priceList' => '[0-9]+']);
            Route::get('properties/csv/template', [PropertyCsvController::class, 'template'])->name('properties.csv.template');
            Route::get('properties/csv', [PropertyCsvController::class, 'download'])->name('properties.csv.download');
            Route::post('properties/csv', [PropertyCsvController::class, 'upload'])->name('properties.csv.upload');
            Route::post('properties/bulk', PropertyBulkController::class)->name('properties.bulk');
            Route::resource('properties', PropertyController::class)->except(['create', 'edit'])->where(['property' => '[0-9]+']);
            Route::patch('properties/{property}/status', PropertyStatusController::class)->whereNumber('property')->name('properties.status');
            Route::patch('properties/{property}/name', PropertyNameController::class)->whereNumber('property')->name('properties.rename');
            Route::patch('properties/{property}/number', PropertyNumberController::class)->whereNumber('property')->name('properties.number');
            Route::post('properties/{property}/activities', PropertyActivityController::class)->whereNumber('property')->name('properties.activities.store');
            Route::scopeBindings()->group(function (): void {
                Route::post('properties/{property}/images', [PropertyImageController::class, 'store'])
                    ->whereNumber('property')->name('properties.images.store');
                Route::patch('properties/{property}/images/{image}', [PropertyImageController::class, 'update'])
                    ->whereNumber(['property', 'image'])->name('properties.images.update');
                Route::delete('properties/{property}/images/{image}', [PropertyImageController::class, 'destroy'])
                    ->whereNumber(['property', 'image'])->name('properties.images.destroy');
            });
        });

        Route::middleware('module:inquiries')->group(function () {
            // Inquiry management (module 5).
            Route::get('inquiries/csv/template', [InquiryCsvController::class, 'template'])->name('inquiries.csv.template');
            Route::get('inquiries/csv', [InquiryCsvController::class, 'download'])->name('inquiries.csv.download');
            Route::post('inquiries/csv', [InquiryCsvController::class, 'upload'])->name('inquiries.csv.upload');
            Route::post('inquiries/bulk', InquiryBulkController::class)->name('inquiries.bulk');
            Route::resource('inquiries', InquiryController::class)->except(['create', 'edit'])->where(['inquiry' => '[0-9]+']);
            Route::patch('inquiries/{inquiry}/status', InquiryStatusController::class)->whereNumber('inquiry')->name('inquiries.status');
            Route::post('inquiries/{inquiry}/activities', InquiryActivityController::class)->whereNumber('inquiry')->name('inquiries.activities.store');
            Route::post('inquiries/{inquiry}/requirement', InquiryRequirementController::class)->whereNumber('inquiry')->name('inquiries.requirement');
        });

        Route::middleware('module:follow_ups')->group(function () {
            // Follow-up management (module 6).
            Route::get('follow-ups', [FollowUpController::class, 'index'])->name('followups.index');
            Route::get('follow-ups/lookup', [FollowUpController::class, 'lookup'])->name('followups.lookup');
            Route::post('follow-ups', [FollowUpController::class, 'store'])->name('followups.store');
            Route::patch('follow-ups/{followUp}', [FollowUpController::class, 'update'])->whereNumber('followUp')->name('followups.update');
            Route::post('follow-ups/{followUp}/done', [FollowUpController::class, 'complete'])->whereNumber('followUp')->name('followups.complete');
            Route::delete('follow-ups/{followUp}', [FollowUpController::class, 'destroy'])->whereNumber('followUp')->name('followups.destroy');
        });

        Route::middleware(['module:construction', 'can:manageConstruction'])->group(function () {
            Route::get('construction', [ConstructionOverviewController::class, 'index'])->name('construction.index');

            Route::get('construction/milestones', [MilestoneController::class, 'index'])->name('construction.milestones.index');
            Route::post('construction/milestones', [MilestoneController::class, 'store'])->name('construction.milestones.store');
            Route::patch('construction/milestones/{milestone}', [MilestoneController::class, 'update'])->whereNumber('milestone')->name('construction.milestones.update');
            Route::post('construction/milestones/{milestone}/progress', [MilestoneController::class, 'report'])->whereNumber('milestone')->name('construction.milestones.report');
            Route::delete('construction/milestones/{milestone}', [MilestoneController::class, 'destroy'])->whereNumber('milestone')->name('construction.milestones.destroy');

            Route::post('construction/inspections', [InspectionController::class, 'store'])->name('construction.inspections.store');
            Route::patch('construction/inspections/{inspection}', [InspectionController::class, 'update'])->whereNumber('inspection')->name('construction.inspections.update');
            Route::delete('construction/inspections/{inspection}', [InspectionController::class, 'destroy'])->whereNumber('inspection')->name('construction.inspections.destroy');

            Route::get('construction/parties', [PartyController::class, 'index'])->name('construction.parties.index');
            Route::post('construction/parties', [PartyController::class, 'store'])->name('construction.parties.store');
            Route::patch('construction/parties/{party}', [PartyController::class, 'update'])->whereNumber('party')->name('construction.parties.update');
            Route::delete('construction/parties/{party}', [PartyController::class, 'destroy'])->whereNumber('party')->name('construction.parties.destroy');

            Route::get('construction/log', [SiteLogController::class, 'index'])->name('construction.log.index');
            Route::post('construction/labour', [SiteLogController::class, 'storeLabour'])->name('construction.labour.store');
            Route::patch('construction/labour/{labour}', [SiteLogController::class, 'updateLabour'])->whereNumber('labour')->name('construction.labour.update');
            Route::delete('construction/labour/{labour}', [SiteLogController::class, 'destroyLabour'])->whereNumber('labour')->name('construction.labour.destroy');
            Route::post('construction/expenses', [SiteLogController::class, 'storeExpense'])->name('construction.expenses.store');
            Route::patch('construction/expenses/{expense}', [SiteLogController::class, 'updateExpense'])->whereNumber('expense')->name('construction.expenses.update');
            Route::delete('construction/expenses/{expense}', [SiteLogController::class, 'destroyExpense'])->whereNumber('expense')->name('construction.expenses.destroy');

            Route::get('construction/materials', [MaterialController::class, 'index'])->name('construction.materials.index');
            Route::post('construction/materials', [MaterialController::class, 'store'])->name('construction.materials.store');
            Route::patch('construction/materials/{material}', [MaterialController::class, 'update'])->whereNumber('material')->name('construction.materials.update');
            Route::delete('construction/materials/{material}', [MaterialController::class, 'destroy'])->whereNumber('material')->name('construction.materials.destroy');

            Route::get('construction/stock', [StockController::class, 'index'])->name('construction.stock.index');
            Route::get('construction/stock/{material}', [StockController::class, 'show'])->whereNumber('material')->name('construction.stock.show');
            Route::post('construction/stock', [StockController::class, 'store'])->name('construction.stock.store');
            Route::delete('construction/stock/{movement}', [StockController::class, 'destroy'])->whereNumber('movement')->name('construction.stock.destroy');

            Route::get('construction/purchases', [PurchaseOrderController::class, 'index'])->name('construction.purchases.index');
            Route::post('construction/purchases', [PurchaseOrderController::class, 'store'])->name('construction.purchases.store');
            Route::patch('construction/purchases/{order}', [PurchaseOrderController::class, 'update'])->whereNumber('order')->name('construction.purchases.update');
            Route::post('construction/purchases/{order}/send', [PurchaseOrderController::class, 'send'])->whereNumber('order')->name('construction.purchases.send');
            Route::post('construction/purchases/{order}/cancel', [PurchaseOrderController::class, 'cancel'])->whereNumber('order')->name('construction.purchases.cancel');
            Route::post('construction/purchases/{order}/receive', [PurchaseOrderController::class, 'receive'])->whereNumber('order')->name('construction.purchases.receive');
            Route::delete('construction/purchases/{order}', [PurchaseOrderController::class, 'destroy'])->whereNumber('order')->name('construction.purchases.destroy');
        });

        Route::middleware('module:deals')->group(function () {
            Route::get('sales', [SalesOverviewController::class, 'index'])->name('sales.index');
            Route::put('sales/targets', [SalesTargetController::class, 'update'])->name('sales.targets.update');
            Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
            Route::post('bookings', [BookingController::class, 'store'])->name('bookings.store');
            Route::get('bookings/{booking}', [BookingController::class, 'show'])->whereNumber('booking')->name('bookings.show');
            Route::get('bookings/{booking}/form', BookingFormController::class)->whereNumber('booking')->name('bookings.form');
            Route::post('bookings/{booking}/signature', [BookingSignatureController::class, 'store'])->whereNumber('booking')->middleware('throttle:20,1')->name('bookings.signature.store');
            Route::delete('bookings/{booking}/signature', [BookingSignatureController::class, 'destroy'])->whereNumber('booking')->name('bookings.signature.destroy');
            Route::get('bookings/{booking}/signature/pdf', [BookingSignatureController::class, 'pdf'])->whereNumber('booking')->name('bookings.signature.pdf');
            Route::patch('bookings/{booking}', [BookingController::class, 'update'])->whereNumber('booking')->name('bookings.update');
            Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->whereNumber('booking')->name('bookings.cancel');
            Route::post('bookings/{booking}/payments', [BookingPaymentController::class, 'store'])->whereNumber('booking')->name('bookings.payments.store');
            Route::patch('bookings/{booking}/payments/{payment}', [BookingPaymentController::class, 'status'])->whereNumber(['booking', 'payment'])->name('bookings.payments.status');
            Route::delete('bookings/{booking}/payments/{payment}', [BookingPaymentController::class, 'destroy'])->whereNumber(['booking', 'payment'])->name('bookings.payments.destroy');
            Route::put('bookings/{booking}/schedule', [BookingPaymentController::class, 'schedule'])->whereNumber('booking')->name('bookings.schedule.update');
        });

        Route::middleware('module:tasks')->group(function () {
            // Task management (module 10).
            Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
            Route::get('tasks/lookup', [TaskController::class, 'lookup'])->name('tasks.lookup');
            Route::post('tasks', [TaskController::class, 'store'])->name('tasks.store');
            Route::patch('tasks/{task}', [TaskController::class, 'update'])->whereNumber('task')->name('tasks.update');
            Route::patch('tasks/{task}/status', [TaskController::class, 'status'])->whereNumber('task')->name('tasks.status');
            Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->whereNumber('task')->name('tasks.destroy');
        });

        // Team: every plan can add people up to its user limit.
        Route::get('users', [TeamController::class, 'index'])->name('users.index');
        Route::post('users', [TeamController::class, 'store'])->name('users.store');
        Route::patch('users/{user}', [TeamController::class, 'update'])->whereNumber('user')->name('users.update');
        Route::put('users/{user}/password', [TeamController::class, 'password'])->whereNumber('user')->name('users.password');
        Route::patch('users/{user}/active', [TeamController::class, 'active'])->whereNumber('user')->name('users.active');

        // Projects (sites) inside the group, and the project switcher.
        Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::patch('projects/{project}', [ProjectController::class, 'update'])->whereNumber('project')->name('projects.update');
        Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->whereNumber('project')->name('projects.destroy');
        Route::put('projects/{project}/members', [ProjectController::class, 'members'])->whereNumber('project')->name('projects.members');
        Route::post('projects/{project}/units', [ProjectController::class, 'units'])->whereNumber('project')->name('projects.units');
        Route::post('current-project', [ProjectController::class, 'switch'])->name('projects.choose');

        Route::middleware('module:reports')->group(function () {
            Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('reports/download/{export}', [ReportController::class, 'export'])
                ->whereIn('export', array_keys(ReportController::EXPORTS))
                ->name('reports.download');
        });

        Route::middleware('module:site_visits')->group(function () {
            // Site visit management.
            Route::get('site-visits', [SiteVisitController::class, 'index'])->name('sitevisits.index');
            Route::get('site-visits/lookup', [SiteVisitController::class, 'lookup'])->name('sitevisits.lookup');
            Route::get('site-visits/properties', [SiteVisitController::class, 'properties'])->name('sitevisits.properties');
            Route::post('site-visits', [SiteVisitController::class, 'store'])->name('sitevisits.store');
            Route::patch('site-visits/{siteVisit}', [SiteVisitController::class, 'update'])->whereNumber('siteVisit')->name('sitevisits.update');
            Route::post('site-visits/{siteVisit}/done', [SiteVisitController::class, 'complete'])->whereNumber('siteVisit')->name('sitevisits.complete');
            Route::post('site-visits/{siteVisit}/close', [SiteVisitController::class, 'close'])->whereNumber('siteVisit')->name('sitevisits.close');
        });

        Route::middleware('module:documents')->group(function () {
            // Document management.
            Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
            Route::get('documents/lookup', [DocumentController::class, 'lookup'])->name('documents.lookup');
            Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
            Route::patch('documents/{document}', [DocumentController::class, 'update'])->whereNumber('document')->name('documents.update');
            Route::get('documents/{document}/file', [DocumentController::class, 'file'])->whereNumber('document')->name('documents.file');
            Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->whereNumber('document')->name('documents.destroy');
        });

        Route::middleware('module:expenses')->group(function () {
            // Expense management.
            Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
            Route::get('expenses/export', [ExpenseController::class, 'export'])->name('expenses.download');
            Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
            Route::post('expenses/{expense}', [ExpenseController::class, 'update'])->whereNumber('expense')->name('expenses.update');
            Route::post('expenses/{expense}/review', [ExpenseController::class, 'review'])->whereNumber('expense')->name('expenses.review');
            Route::get('expenses/{expense}/receipt', [ExpenseController::class, 'receipt'])->whereNumber('expense')->name('expenses.receipt');
            Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])->whereNumber('expense')->name('expenses.destroy');
        });

        Route::middleware('module:telephony')->group(function () {
            // Cloud telephony: click-to-call, the call log, recordings, transcripts and summaries.
            Route::get('calls', [CallController::class, 'index'])->name('calls.index');
            Route::get('calls/live', [CallController::class, 'live'])->name('calls.live');
            Route::post('calls', [CallController::class, 'store'])->middleware('throttle:20,1')->name('calls.store');
            Route::patch('calls/{call}', [CallController::class, 'update'])->whereNumber('call')->name('calls.update');
            Route::post('calls/{call}/retry', [CallController::class, 'retry'])->whereNumber('call')->name('calls.retry');
            Route::get('calls/{call}/recording', [CallController::class, 'recording'])->whereNumber('call')->name('calls.recording');

            Route::get('settings/telephony', [TelephonySettingsController::class, 'edit'])->name('telephony.edit');
            Route::put('settings/telephony', [TelephonySettingsController::class, 'update'])->name('telephony.update');
            Route::post('settings/telephony/test', [TelephonySettingsController::class, 'test'])->middleware('throttle:10,1')->name('telephony.test');
        });

        Route::middleware('module:whatsapp')->group(function () {
            // WhatsApp Business: messages from the CRM, automatic messages and their templates.
            Route::get('whatsapp', [WhatsAppMessageController::class, 'index'])->name('whatsapp.index');
            Route::get('whatsapp/compose', [WhatsAppMessageController::class, 'compose'])->name('whatsapp.compose');
            Route::post('whatsapp/messages', [WhatsAppMessageController::class, 'store'])->middleware('throttle:30,1')->name('whatsapp.store');

            Route::get('settings/whatsapp', [WhatsAppSettingsController::class, 'edit'])->name('whatsapp.settings.edit');
            Route::put('settings/whatsapp', [WhatsAppSettingsController::class, 'update'])->name('whatsapp.settings.update');
            Route::post('settings/whatsapp/test', [WhatsAppSettingsController::class, 'test'])->middleware('throttle:10,1')->name('whatsapp.settings.test');
            Route::post('settings/whatsapp/templates', [WhatsAppSettingsController::class, 'storeTemplate'])->name('whatsapp.templates.store');
            Route::put('settings/whatsapp/templates/{template}', [WhatsAppSettingsController::class, 'updateTemplate'])->whereNumber('template')->name('whatsapp.templates.update');
            Route::post('settings/whatsapp/templates/{template}/reset', [WhatsAppSettingsController::class, 'resetTemplate'])->whereNumber('template')->name('whatsapp.templates.reset');
            Route::delete('settings/whatsapp/templates/{template}', [WhatsAppSettingsController::class, 'destroyTemplate'])->whereNumber('template')->name('whatsapp.templates.destroy');
        });

        // Modules from the product plan whose screens are not built yet.
        Route::get('{module}', ComingSoonController::class)
            ->whereIn('module', ComingSoonController::SLUGS)
            ->name('modules.show');
    });
});

/*
| Platform admin area (Irifly's super admins).
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'super-admin'])->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');

    Route::get('groups', [GroupController::class, 'index'])->name('groups.index');
    Route::post('groups', [GroupController::class, 'store'])->name('groups.store');
    Route::get('groups/{group}', [GroupController::class, 'show'])->whereNumber('group')->name('groups.show');
    Route::patch('groups/{group}', [GroupController::class, 'update'])->whereNumber('group')->name('groups.update');
    Route::put('groups/{group}/subscription', [GroupAccountController::class, 'subscription'])->whereNumber('group')->name('groups.subscription');
    Route::patch('groups/{group}/status', [GroupAccountController::class, 'status'])->whereNumber('group')->name('groups.status');
    Route::put('groups/{group}/modules', [GroupAccountController::class, 'modules'])->whereNumber('group')->name('groups.modules');
    Route::post('groups/{group}/payments', [GroupAccountController::class, 'payment'])->whereNumber('group')->name('groups.payments.store');
    Route::post('groups/{group}/users', [GroupPeopleController::class, 'storeUser'])->whereNumber('group')->name('groups.users.store');
    Route::patch('groups/{group}/users/{user}', [GroupPeopleController::class, 'updateUser'])->whereNumber(['group', 'user'])->name('groups.users.update');
    Route::post('groups/{group}/projects', [GroupPeopleController::class, 'storeProject'])->whereNumber('group')->name('groups.projects.store');
    Route::patch('groups/{group}/projects/{project}', [GroupPeopleController::class, 'updateProject'])->whereNumber(['group', 'project'])->name('groups.projects.update');

    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('payments/{payment}/verify', [PaymentController::class, 'verify'])->whereNumber('payment')->name('payments.verify');
    Route::post('payments/{payment}/reject', [PaymentController::class, 'reject'])->whereNumber('payment')->name('payments.reject');
    Route::get('payments/{payment}/proof', [PaymentController::class, 'proof'])->whereNumber('payment')->name('payments.proof');
    Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])->whereNumber('payment')->name('payments.receipt');

    Route::get('plans', [PlanController::class, 'index'])->name('plans.index');
    Route::post('plans', [PlanController::class, 'store'])->name('plans.store');
    Route::patch('plans/{plan}', [PlanController::class, 'update'])->whereNumber('plan')->name('plans.update');

    Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('admins', [AdminUserController::class, 'index'])->name('admins.index');
    Route::post('admins', [AdminUserController::class, 'store'])->name('admins.store');
    Route::patch('admins/{admin}', [AdminUserController::class, 'toggle'])->whereNumber('admin')->name('admins.toggle');

    Route::get('audit', AuditLogController::class)->name('audit');

    Route::get('demo-requests', [DemoRequestController::class, 'index'])->name('demos.index');
    Route::patch('demo-requests/{demo}', [DemoRequestController::class, 'update'])->whereNumber('demo')->name('demos.update');
});

require __DIR__.'/settings.php';
