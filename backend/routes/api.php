<?php

use App\Http\Controllers\Api\V1\BookingApiController;
use App\Http\Controllers\Api\V1\CustomerAgentAuthApiController;
use App\Http\Controllers\Api\V1\GdsApiController;
use App\Http\Controllers\Api\V1\PublicDataController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/bootstrap', [PublicDataController::class, 'bootstrap']);
    Route::get('/home', [PublicDataController::class, 'home']);
    Route::get('/hotels', [PublicDataController::class, 'hotels']);
    Route::get('/hotels/{identifier}', [PublicDataController::class, 'hotelDetail']);
    Route::get('/deals', [PublicDataController::class, 'deals']);
    Route::get('/packages', [PublicDataController::class, 'packages']);
    Route::get('/packages/{identifier}', [PublicDataController::class, 'packageDetail']);
    Route::get('/events', [PublicDataController::class, 'events']);
    Route::post('/enquiries', [PublicDataController::class, 'submitEnquiry']);

    Route::get('/cart', [BookingApiController::class, 'getCart']);
    Route::post('/cart', [BookingApiController::class, 'addToCart']);
    Route::delete('/cart/{id}', [BookingApiController::class, 'removeFromCart']);

    Route::post('/bookings', [BookingApiController::class, 'createBooking']);
    Route::get('/bookings/lookup', [BookingApiController::class, 'lookup']);
    Route::post('/bookings/{id}/cancel', [BookingApiController::class, 'cancel']);
    Route::post('/bookings/{id}/modify', [BookingApiController::class, 'modify']);

    Route::post('/auth/login', [CustomerAgentAuthApiController::class, 'login']);
    Route::post('/auth/register', [CustomerAgentAuthApiController::class, 'register']);
    Route::get('/agent/dashboard', [CustomerAgentAuthApiController::class, 'agentDashboard']);
    Route::put('/agent/profile', [CustomerAgentAuthApiController::class, 'updateAgentProfile']);

    // HotelsGDS Microsite & Geo Directory APIs
    Route::prefix('gds')->group(function () {
        Route::get('/portal', [GdsApiController::class, 'portal']);
        Route::get('/hotel/{identifier?}', [GdsApiController::class, 'hotel']);
        Route::get('/room/{roomId}', [GdsApiController::class, 'roomDetail'])->whereNumber('roomId');
        Route::get('/geo/country/{name?}', [GdsApiController::class, 'country']);
        Route::get('/geo/state/{name?}', [GdsApiController::class, 'state']);
        Route::get('/geo/city/{name}/hotels', [GdsApiController::class, 'cityHotelLinks']);
        Route::get('/geo/city/{name?}', [GdsApiController::class, 'city']);
        Route::get('/geo/location', [GdsApiController::class, 'location']);
        Route::get('/pages/{pageId?}', [GdsApiController::class, 'gdsPage']);
        Route::post('/query', [GdsApiController::class, 'submitQuery']);
    });
});
