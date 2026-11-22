<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Outside the "web" group: no session, no CSRF, not limited to office IPs. Each door checks its own secret.
Route::get('/webhook/whatsapp', [WebhookController::class, 'verify'])->middleware('throttle:30,1');
Route::post('/webhook/whatsapp', [WebhookController::class, 'receive'])->middleware('throttle:600,1');
Route::post('/webhook/lead/{token}', [WebhookController::class, 'leadCapture'])->middleware('throttle:20,1')->where('token', '[A-Za-z0-9]{20,64}');
Route::match(['get', 'post'], '/webhook/leads/{platform}/{token}', [\App\Http\Controllers\LeadWebhookController::class, 'handle'])
    ->middleware('throttle:300,1')->where(['platform' => '[a-z_]{3,20}', 'token' => '[A-Za-z0-9]{20,64}']);

// Share link for a catalogue file (price list, brochure): read-only, ends on its expiry date.
Route::get('/f/{token}', [\App\Http\Controllers\CatalogueController::class, 'shared'])->middleware('throttle:60,1')->where('token', '[A-Za-z0-9]{40}')->name('catalogue.shared');

// Solvix Hub (only on Solvix's own install): licence answers for customer installs, and Razorpay payments.
Route::post('/api/licence/activate', [\App\Http\Controllers\Hub\HubApiController::class, 'activate'])->middleware('throttle:20,1');
Route::post('/api/licence/check', [\App\Http\Controllers\Hub\HubApiController::class, 'check'])->middleware('throttle:60,1');
Route::post('/api/licence/pay', [\App\Http\Controllers\Hub\HubApiController::class, 'pay'])->middleware('throttle:10,1');
Route::post('/webhook/razorpay', [\App\Http\Controllers\Hub\HubApiController::class, 'razorpay'])->middleware('throttle:120,1');

// Finished calls from the telephony provider (Exotel status callback, or any other provider's call webhook).
Route::post('/webhook/calls/{provider}/{token}', [\App\Http\Controllers\CallController::class, 'webhook'])->middleware('throttle:300,1')->where(['provider' => 'exotel|other', 'token' => '[A-Za-z0-9]{40}']);
