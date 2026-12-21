<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\HotelController;
use App\Http\Controllers\Admin\HotelWorkspaceController;
use App\Http\Controllers\Admin\LoginAccountController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\Admin\TariffInventoryController;
use Illuminate\Support\Facades\Route;

/*
| Admin panel routes (loaded from web.php inside the "admin." name prefix).
| Generic table modules are served by ResourceController; see App\Admin\Crud\ResourceRegistry.
*/

/** Register the standard CRUD route set for generic resources under the current group. */
$crud = function () {
    Route::get('/', [ResourceController::class, 'index'])->name('index');
    Route::get('/create', [ResourceController::class, 'create'])->name('create');
    Route::post('/', [ResourceController::class, 'store'])->name('store');
    Route::get('/_options', [ResourceController::class, 'options'])->name('options');
    Route::post('/bulk', [ResourceController::class, 'bulk'])->name('bulk');
    Route::get('/{id}', [ResourceController::class, 'show'])->whereNumber('id')->name('show');
    Route::get('/{id}/edit', [ResourceController::class, 'edit'])->whereNumber('id')->name('edit');
    Route::put('/{id}', [ResourceController::class, 'update'])->whereNumber('id')->name('update');
    Route::delete('/{id}', [ResourceController::class, 'destroy'])->whereNumber('id')->name('destroy');
    Route::post('/{id}/toggle', [ResourceController::class, 'toggle'])->whereNumber('id')->name('toggle');
};
$resourceKey = '[a-z0-9-]+';

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');

Route::middleware(['admin.auth', 'admin.once'])->group(function () use ($crud, $resourceKey) {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('change-password');
    Route::post('/change-password', [AuthController::class, 'updateChangePassword'])->name('change-password.update');

    // AJAX helpers
    Route::get('/ajax/locations-by-city/{cityId}', [HotelController::class, 'locationsByCity'])->whereNumber('cityId')->name('ajax.locations');
    Route::get('/ajax/hotels-search', [TariffInventoryController::class, 'searchHotelsAjax'])->name('ajax.hotels');
    Route::get('/ajax/room-types-by-hotel/{hotelId}', [TariffInventoryController::class, 'roomTypesByHotel'])->whereNumber('hotelId')->name('ajax.room-types');
    Route::get('/ajax/geo/{type}/{parentId}', [LoginAccountController::class, 'geoOptions'])->whereIn('type', ['states', 'cities'])->whereNumber('parentId')->name('ajax.geo');
    Route::get('/ajax/rooms-by-hotel/{hotelId}', [BookingController::class, 'roomsByHotelAjax'])->whereNumber('hotelId')->name('ajax.rooms');

    // ---------------------------------------------------------------- hotels
    Route::get('/hotels', [HotelController::class, 'index'])->name('hotels.index');
    Route::get('/hotels/create', [HotelController::class, 'create'])->middleware('admin.auth:super')->name('hotels.create');
    Route::post('/hotels', [HotelController::class, 'store'])->middleware('admin.auth:super')->name('hotels.store');

    Route::prefix('/hotels/{hotelId}')->whereNumber('hotelId')->middleware('admin.hotel')->group(function () use ($crud, $resourceKey) {
        Route::get('/', [HotelController::class, 'show'])->name('hotels.show');
        Route::get('/edit', [HotelController::class, 'edit'])->name('hotels.edit');
        Route::put('/', [HotelController::class, 'update'])->name('hotels.update');

        Route::get('/home', [HotelWorkspaceController::class, 'home'])->middleware('admin.hotel:home')->name('hotel.home');
        Route::post('/home', [HotelWorkspaceController::class, 'saveHome'])->middleware('admin.hotel:home')->name('hotel.home.save');
        Route::get('/about', [HotelWorkspaceController::class, 'about'])->middleware('admin.hotel:about')->name('hotel.about');
        Route::post('/about', [HotelWorkspaceController::class, 'saveAbout'])->middleware('admin.hotel:about')->name('hotel.about.save');
        Route::get('/attractions', [HotelWorkspaceController::class, 'attractions'])->middleware('admin.hotel:attractions')->name('hotel.attractions');
        Route::post('/attractions', [HotelWorkspaceController::class, 'saveAttractions'])->middleware('admin.hotel:attractions')->name('hotel.attractions.save');
        Route::get('/main-info', [HotelWorkspaceController::class, 'mainInfo'])->middleware('admin.hotel:home')->name('hotel.main-info');
        Route::post('/main-info', [HotelWorkspaceController::class, 'saveMainInfo'])->middleware('admin.hotel:home')->name('hotel.main-info.save');
        Route::get('/taxes', [HotelWorkspaceController::class, 'taxes'])->middleware('admin.hotel:taxes')->name('hotel.taxes');
        Route::post('/taxes', [HotelWorkspaceController::class, 'saveTaxes'])->middleware('admin.hotel:taxes')->name('hotel.taxes.save');
        Route::get('/amenities', [HotelWorkspaceController::class, 'amenities'])->middleware('admin.hotel:amenities')->name('hotel.amenities');
        Route::post('/amenities', [HotelWorkspaceController::class, 'saveAmenities'])->middleware('admin.hotel:amenities')->name('hotel.amenities.save');
        Route::get('/banquets', [HotelWorkspaceController::class, 'banquets'])->middleware('admin.hotel:banquets')->name('hotel.banquets');
        Route::post('/banquets', [HotelWorkspaceController::class, 'saveBanquet'])->middleware('admin.hotel:banquets')->name('hotel.banquets.save');
        Route::delete('/banquets/images/{imageId}', [HotelWorkspaceController::class, 'deleteBanquetImage'])->whereNumber('imageId')->middleware('admin.hotel:banquets')->name('hotel.banquets.image.delete');
        Route::get('/faqs', [HotelWorkspaceController::class, 'faqs'])->middleware('admin.hotel:home')->name('hotel.faqs');
        Route::post('/faqs', [HotelWorkspaceController::class, 'saveFaqs'])->middleware('admin.hotel:home')->name('hotel.faqs.save');
        Route::get('/metas',[HotelWorkspaceController::class, 'metas'])->middleware('admin.hotel:cms')->name('hotel.metas');
        Route::post('/metas', [HotelWorkspaceController::class, 'saveMetas'])->middleware('admin.hotel:cms')->name('hotel.metas.save');

        Route::get('/tariffs', [TariffInventoryController::class, 'tariffs'])->middleware('admin.hotel:tariffs')->name('hotel.tariffs');
        Route::get('/tariffs-b2b', [TariffInventoryController::class, 'tariffsB2b'])->middleware('admin.hotel:tariffs')->name('hotel.tariffs-b2b');
        Route::post('/tariffs', [TariffInventoryController::class, 'saveTariffs'])->middleware('admin.hotel:tariffs')->name('hotel.tariffs.save');
        Route::get('/rate-inclusions', [TariffInventoryController::class, 'rateInclusions'])->middleware('admin.hotel:tariffs')->name('hotel.rate-inclusions');
        Route::post('/rate-inclusions', [TariffInventoryController::class, 'saveRateInclusions'])->middleware('admin.hotel:tariffs')->name('hotel.rate-inclusions.save');

        // generic hotel modules (rooms, deals, policies, special rates, promotions, restaurant, photos, accounts…)
        Route::prefix('/manage/{resource}')->where(['resource' => $resourceKey])->name('hotel.res.')->group($crud);
    });

    // ---------------------------------------------------------------- bookings & inventory
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{id}', [BookingController::class, 'show'])->whereNumber('id')->name('bookings.show');
    Route::post('/bookings/{id}/status', [BookingController::class, 'updateStatus'])->whereNumber('id')->name('bookings.status');
    Route::get('/bookings/{id}/voucher', [BookingController::class, 'voucher'])->whereNumber('id')->name('bookings.voucher');

    Route::get('/stop-selling', [TariffInventoryController::class, 'stopSelling'])->name('stop-selling.index');
    Route::post('/stop-selling', [TariffInventoryController::class, 'storeStopSelling'])->name('stop-selling.store');
    Route::delete('/stop-selling/{id}', [TariffInventoryController::class, 'deleteStopSelling'])->whereNumber('id')->name('stop-selling.delete');

    // ---------------------------------------------------------------- logins (super & parent-hotel admins)
    Route::get('/hotel-logins', [LoginAccountController::class, 'hotelLogins'])->name('hotel-logins.index');
    Route::get('/hotel-logins/create', [LoginAccountController::class, 'createHotelLogin'])->name('hotel-logins.create');
    Route::post('/hotel-logins', [LoginAccountController::class, 'storeHotelLogin'])->name('hotel-logins.store');
    Route::get('/hotel-logins/{id}/edit', [LoginAccountController::class, 'editHotelLogin'])->whereNumber('id')->name('hotel-logins.edit');
    Route::put('/hotel-logins/{id}', [LoginAccountController::class, 'updateHotelLogin'])->whereNumber('id')->name('hotel-logins.update');
    Route::post('/hotel-logins/bulk', [LoginAccountController::class, 'bulkHotelLogins'])->name('hotel-logins.bulk');
    Route::post('/hotel-logins/{id}/toggle', [LoginAccountController::class, 'toggleHotelLogin'])->whereNumber('id')->name('hotel-logins.toggle');
    Route::delete('/hotel-logins/{id}', [LoginAccountController::class, 'deleteHotelLogin'])->whereNumber('id')->name('hotel-logins.delete');

    // ---------------------------------------------------------------- super admin only
    Route::middleware('admin.auth:super')->group(function () use ($crud, $resourceKey) {
        Route::get('/hotels-pending', [HotelController::class, 'pending'])->name('hotels.pending');
        Route::post('/hotels/{hotelId}/approve', [HotelController::class, 'approvePending'])->whereNumber('hotelId')->name('hotels.approve');
        Route::post('/hotels/{hotelId}/authorize-mail', [HotelController::class, 'authorizeMail'])->whereNumber('hotelId')->name('hotels.authorize-mail');
        Route::post('/hotels/bulk', [HotelController::class, 'bulk'])->name('hotels.bulk');
        Route::post('/hotels/{hotelId}/toggle-status', [HotelController::class, 'toggleStatus'])->whereNumber('hotelId')->name('hotels.toggle-status');
        Route::delete('/hotels/{hotelId}', [HotelController::class, 'destroy'])->whereNumber('hotelId')->name('hotels.destroy');

        Route::get('/bookings-direct', [BookingController::class, 'direct'])->name('bookings.direct');
        Route::get('/bookings-direct/create', [BookingController::class, 'createDirect'])->name('bookings.direct.create');
        Route::post('/bookings-direct', [BookingController::class, 'storeDirect'])->name('bookings.direct.store');
        Route::get('/bookings-cancelled', [BookingController::class, 'cancelled'])->name('bookings.cancelled');
        Route::delete('/bookings/{id}', [BookingController::class, 'destroy'])->whereNumber('id')->name('bookings.delete');

        Route::get('/prom-deals', [TariffInventoryController::class, 'promDeals'])->name('prom-deals.index');
        Route::post('/prom-deals/bulk', [TariffInventoryController::class, 'bulkPromDeals'])->name('prom-deals.bulk');
        Route::get('/last-minute', [TariffInventoryController::class, 'lastMinute'])->name('last-minute.index');
        Route::post('/last-minute', [TariffInventoryController::class, 'saveLastMinute'])->name('last-minute.save');
        Route::get('/rankings/hotels', [TariffInventoryController::class, 'hotelRanking'])->name('rankings.hotels');
        Route::post('/rankings/hotels', [TariffInventoryController::class, 'saveHotelRanking'])->name('rankings.hotels.save');
        Route::get('/rankings/deals', [TariffInventoryController::class, 'dealRanking'])->name('rankings.deals');
        Route::post('/rankings/deals', [TariffInventoryController::class, 'saveDealRanking'])->name('rankings.deals.save');

        Route::get('/agent-logins', [LoginAccountController::class, 'agentLogins'])->name('agent-logins.index');
        Route::get('/agent-logins/create', [LoginAccountController::class, 'createAgentLogin'])->name('agent-logins.create');
        Route::post('/agent-logins', [LoginAccountController::class, 'storeAgentLogin'])->name('agent-logins.store');
        Route::get('/agent-logins/{id}', [LoginAccountController::class, 'showAgentLogin'])->whereNumber('id')->name('agent-logins.show');
        Route::get('/agent-logins/{id}/edit', [LoginAccountController::class, 'editAgentLogin'])->whereNumber('id')->name('agent-logins.edit');
        Route::put('/agent-logins/{id}', [LoginAccountController::class, 'updateAgentLogin'])->whereNumber('id')->name('agent-logins.update');
        Route::post('/agent-logins/bulk', [LoginAccountController::class, 'bulkAgentLogins'])->name('agent-logins.bulk');
        Route::post('/agent-logins/{id}/toggle', [LoginAccountController::class, 'toggleAgentLogin'])->whereNumber('id')->name('agent-logins.toggle');
        Route::delete('/agent-logins/{id}', [LoginAccountController::class, 'deleteAgentLogin'])->whereNumber('id')->name('agent-logins.delete');

        // generic modules: masters, geo, CMS, packages, feedback…
        Route::prefix('/manage/{resource}')->where(['resource' => $resourceKey])->name('res.')->group($crud);
        Route::prefix('/cities/{cityId}/manage/{resource}')->whereNumber('cityId')->where(['resource' => $resourceKey])->name('city.res.')->group($crud);
        Route::prefix('/countries/{countryId}/manage/{resource}')->whereNumber('countryId')->where(['resource' => $resourceKey])->name('country.res.')->group($crud);
        Route::prefix('/states/{stateId}/manage/{resource}')->whereNumber('stateId')->where(['resource' => $resourceKey])->name('state.res.')->group($crud);
        Route::prefix('/listing/{subId}/manage/{resource}')->whereNumber('subId')->where(['resource' => $resourceKey])->name('listing.res.')->group($crud);
    });
});
