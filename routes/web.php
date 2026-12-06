<?php

use App\Http\Controllers\Customers\CustomerActivityController;
use App\Http\Controllers\Customers\CustomerAssignmentController;
use App\Http\Controllers\Customers\CustomerBulkController;
use App\Http\Controllers\Customers\CustomerController;
use App\Http\Controllers\Customers\CustomerCsvController;
use App\Http\Controllers\Customers\CustomerRequirementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Inquiries\InquiryActivityController;
use App\Http\Controllers\Inquiries\InquiryBulkController;
use App\Http\Controllers\Inquiries\InquiryController;
use App\Http\Controllers\Inquiries\InquiryCsvController;
use App\Http\Controllers\Inquiries\InquiryRequirementController;
use App\Http\Controllers\Inquiries\InquiryStatusController;
use App\Http\Controllers\Properties\PropertyActivityController;
use App\Http\Controllers\Properties\PropertyBulkController;
use App\Http\Controllers\Properties\PropertyController;
use App\Http\Controllers\Properties\PropertyCsvController;
use App\Http\Controllers\Properties\PropertyImageController;
use App\Http\Controllers\Properties\PropertyStatusController;
use App\Http\Controllers\Leads\LeadActivityController;
use App\Http\Controllers\Leads\LeadAssignmentController;
use App\Http\Controllers\Leads\LeadBulkController;
use App\Http\Controllers\Leads\LeadController;
use App\Http\Controllers\Leads\LeadConversionController;
use App\Http\Controllers\Leads\LeadCsvController;
use App\Http\Controllers\Leads\LeadFollowUpController;
use App\Http\Controllers\Leads\LeadBoardController;
use App\Http\Controllers\Leads\LeadStatusController;
use App\Http\Controllers\Team\TeamController;
use App\Http\Middleware\EnsureUserHasCompany;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified', EnsureUserHasCompany::class])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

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
    Route::post('leads/{lead}/activities', LeadActivityController::class)->whereNumber('lead')->name('leads.activities.store');
    Route::post('leads/{lead}/convert', LeadConversionController::class)->whereNumber('lead')->name('leads.convert');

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

    // Property management (module 4).
    Route::get('properties/csv/template', [PropertyCsvController::class, 'template'])->name('properties.csv.template');
    Route::get('properties/csv', [PropertyCsvController::class, 'download'])->name('properties.csv.download');
    Route::post('properties/csv', [PropertyCsvController::class, 'upload'])->name('properties.csv.upload');
    Route::post('properties/bulk', PropertyBulkController::class)->name('properties.bulk');
    Route::resource('properties', PropertyController::class)->except(['create', 'edit'])->where(['property' => '[0-9]+']);
    Route::patch('properties/{property}/status', PropertyStatusController::class)->whereNumber('property')->name('properties.status');
    Route::post('properties/{property}/activities', PropertyActivityController::class)->whereNumber('property')->name('properties.activities.store');
    Route::scopeBindings()->group(function (): void {
        Route::post('properties/{property}/images', [PropertyImageController::class, 'store'])
            ->whereNumber('property')->name('properties.images.store');
        Route::patch('properties/{property}/images/{image}', [PropertyImageController::class, 'update'])
            ->whereNumber(['property', 'image'])->name('properties.images.update');
        Route::delete('properties/{property}/images/{image}', [PropertyImageController::class, 'destroy'])
            ->whereNumber(['property', 'image'])->name('properties.images.destroy');
    });

    // Inquiry management (module 5).
    Route::get('inquiries/csv/template', [InquiryCsvController::class, 'template'])->name('inquiries.csv.template');
    Route::get('inquiries/csv', [InquiryCsvController::class, 'download'])->name('inquiries.csv.download');
    Route::post('inquiries/csv', [InquiryCsvController::class, 'upload'])->name('inquiries.csv.upload');
    Route::post('inquiries/bulk', InquiryBulkController::class)->name('inquiries.bulk');
    Route::resource('inquiries', InquiryController::class)->except(['create', 'edit'])->where(['inquiry' => '[0-9]+']);
    Route::patch('inquiries/{inquiry}/status', InquiryStatusController::class)->whereNumber('inquiry')->name('inquiries.status');
    Route::post('inquiries/{inquiry}/activities', InquiryActivityController::class)->whereNumber('inquiry')->name('inquiries.activities.store');
    Route::post('inquiries/{inquiry}/requirement', InquiryRequirementController::class)->whereNumber('inquiry')->name('inquiries.requirement');

    // Users and roles (basic version of module 14): the people in a company account.
    Route::get('users', [TeamController::class, 'index'])->name('users.index');
    Route::post('users', [TeamController::class, 'store'])->name('users.store');
    Route::patch('users/{user}', [TeamController::class, 'update'])->whereNumber('user')->name('users.update');
    Route::put('users/{user}/password', [TeamController::class, 'password'])->whereNumber('user')->name('users.password');
    Route::patch('users/{user}/active', [TeamController::class, 'active'])->whereNumber('user')->name('users.active');

    // Modules from the product plan whose screens are not built yet.
    Route::get('{module}', fn (string $module) => Inertia::render('coming-soon', ['module' => $module]))
        ->whereIn('module', [
            'follow-ups', 'site-visits', 'agents', 'deals',
            'tasks', 'documents', 'expenses', 'reports', 'branches',
        ])
        ->name('modules.show');
});

require __DIR__.'/settings.php';
