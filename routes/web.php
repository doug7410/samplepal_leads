<?php

use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\OfficeController;
use App\Http\Controllers\TerritoryController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    // Company routes
    Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::get('companies/create', [CompanyController::class, 'create'])->name('companies.create');
    Route::post('companies', [CompanyController::class, 'store'])->name('companies.store');
    Route::get('companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
    Route::delete('companies/{company}', [CompanyController::class, 'destroy'])->name('companies.destroy');

    // Territory routes (nested under companies)
    Route::get('companies/{company}/territories/create', [TerritoryController::class, 'create'])->name('territories.create');
    Route::post('companies/{company}/territories', [TerritoryController::class, 'store'])->name('territories.store');
    Route::delete('territories/{territory}', [TerritoryController::class, 'destroy'])->name('territories.destroy');

    // Office routes (nested under territories)
    Route::get('territories/{territory}/offices/create', [OfficeController::class, 'create'])->name('offices.create');
    Route::post('territories/{territory}/offices', [OfficeController::class, 'store'])->name('offices.store');
    Route::delete('offices/{office}', [OfficeController::class, 'destroy'])->name('offices.destroy');

    // Contact routes
    Route::get('contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::get('contacts/create/{office_id}', [ContactController::class, 'create'])->name('contacts.create');
    Route::post('contacts', [ContactController::class, 'store'])->name('contacts.store');
    Route::get('contacts/{id}/edit', [ContactController::class, 'edit'])->name('contacts.edit');
    Route::put('contacts/{id}', [ContactController::class, 'update'])->name('contacts.update');
    Route::delete('contacts/{id}', [ContactController::class, 'destroy'])->name('contacts.destroy');
    Route::post('contacts/{id}/toggle-contacted', [ContactController::class, 'toggleContacted'])->name('contacts.toggle-contacted');
    Route::patch('contacts/{id}/category', [ContactController::class, 'updateCategory'])->name('contacts.update-category');
    Route::post('contacts/{id}/toggle-approval', [ContactController::class, 'toggleApproval'])->name('contacts.toggle-approval');
    Route::post('contacts/{id}/toggle-champion', [ContactController::class, 'toggleChampion'])->name('contacts.toggle-champion');
    Route::patch('contacts/{id}/categorization-reason', [ContactController::class, 'updateCategorizationReason'])->name('contacts.update-categorization-reason');
    Route::patch('contacts/{id}/champion-reason', [ContactController::class, 'updateChampionReason'])->name('contacts.update-champion-reason');

    // Campaign routes
    Route::resource('campaigns', App\Http\Controllers\CampaignController::class);
    Route::post('campaigns/{campaign}/add-contacts', [App\Http\Controllers\CampaignController::class, 'addContacts'])->name('campaigns.add-contacts');
    Route::post('campaigns/{campaign}/remove-contacts', [App\Http\Controllers\CampaignController::class, 'removeContacts'])->name('campaigns.remove-contacts');
    Route::post('campaigns/{campaign}/add-territories', [App\Http\Controllers\CampaignController::class, 'addTerritories'])->name('campaigns.add-territories');
    Route::post('campaigns/{campaign}/remove-territories', [App\Http\Controllers\CampaignController::class, 'removeTerritories'])->name('campaigns.remove-territories');
    Route::post('campaigns/{campaign}/schedule', [App\Http\Controllers\CampaignController::class, 'schedule'])->name('campaigns.schedule');
    Route::post('campaigns/{campaign}/send', [App\Http\Controllers\CampaignController::class, 'send'])->name('campaigns.send');
    Route::post('campaigns/{campaign}/pause', [App\Http\Controllers\CampaignController::class, 'pause'])->name('campaigns.pause');
    Route::post('campaigns/{campaign}/resume', [App\Http\Controllers\CampaignController::class, 'resume'])->name('campaigns.resume');
    Route::post('campaigns/{campaign}/stop', [App\Http\Controllers\CampaignController::class, 'stop'])->name('campaigns.stop');
    Route::put('campaigns/{campaign}/contacts/{campaignContact}/status', [App\Http\Controllers\CampaignController::class, 'updateContactStatus'])->name('campaigns.contacts.update-status');

    // Campaign segment routes
    Route::post('campaigns/{campaign}/segments', [App\Http\Controllers\CampaignSegmentController::class, 'store'])->name('campaigns.segments.store');
    Route::put('campaigns/{campaign}/segments/{segment}', [App\Http\Controllers\CampaignSegmentController::class, 'update'])->name('campaigns.segments.update');
    Route::delete('campaigns/{campaign}/segments', [App\Http\Controllers\CampaignSegmentController::class, 'destroy'])->name('campaigns.segments.destroy');
    Route::post('campaigns/{campaign}/segments/{segment}/send', [App\Http\Controllers\CampaignSegmentController::class, 'send'])->name('campaigns.segments.send');

    // Sequence routes
    Route::resource('sequences', App\Http\Controllers\SequenceController::class);
    Route::post('sequences/{sequence}/activate', [App\Http\Controllers\SequenceController::class, 'activate'])->name('sequences.activate');
    Route::post('sequences/{sequence}/pause', [App\Http\Controllers\SequenceController::class, 'pause'])->name('sequences.pause');
    Route::post('sequences/{sequence}/contacts', [App\Http\Controllers\SequenceController::class, 'addContacts'])->name('sequences.add-contacts');
    Route::delete('sequences/{sequence}/contacts/{contact}', [App\Http\Controllers\SequenceController::class, 'removeContact'])->name('sequences.remove-contact');
});

// Email webhook for handling provider events (e.g. Resend.com)
Route::withoutMiddleware(['auth', 'web'])
    ->post('email/webhook', [App\Http\Controllers\EmailTrackingController::class, 'handleWebhook'])
    ->name('email.webhook');

// Track link clicks via ?ref={campaign_id}_{contact_id}
Route::withoutMiddleware(['auth', 'web'])
    ->get('email/track-click', [App\Http\Controllers\EmailTrackingController::class, 'trackClick'])
    ->name('email.track-click');

// Unsubscribe route - should be accessible without authentication
Route::get('email/unsubscribe/{campaign}/{contact}', [App\Http\Controllers\EmailTrackingController::class, 'unsubscribe'])
    ->name('email.unsubscribe');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
