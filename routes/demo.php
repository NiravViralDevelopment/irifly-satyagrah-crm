<?php

use App\Support\Demo\DemoData;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
| Screens built frontend-first, fed with sample records from DemoData.
| Loaded only outside production (see routes/web.php). Each route is
| replaced by a real controller when its module's backend is built.
*/

Route::get('dashboard', fn () => Inertia::render('dashboard', DemoData::dashboard()))
    ->name('dashboard');

Route::get('leads', fn () => Inertia::render('leads/index', [
    'leads' => DemoData::leads(),
]))->name('leads.index');

Route::get('leads/{lead}', function (string $lead) {
    $record = DemoData::lead($lead);
    abort_if($record === null, 404);

    return Inertia::render('leads/show', ['lead' => $record]);
})->name('leads.show');

Route::get('{module}', fn (string $module) => Inertia::render('coming-soon', [
    'module' => $module,
]))
    ->whereIn('module', ['inbox', 'deals', 'site-visits', 'invoices', 'payments', 'subscriptions', 'tickets', 'reports'])
    ->name('modules.show');
