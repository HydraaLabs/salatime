<?php

use App\Http\Controllers\Quran\API\Category\CategoryController;
use App\Http\Controllers\Quran\API\Chapter\ChapterController;
use App\Http\Controllers\Quran\API\Dhikr\DhikrController;
use App\Http\Controllers\Quran\API\Dua\DuaController;
use App\Http\Controllers\Quran\API\HaramCode\HaramCodeController;
use App\Http\Controllers\Quran\API\HomeLayout\HomeLayoutController;
use App\Http\Controllers\Quran\API\Juze\JuzesController;
use App\Http\Controllers\Quran\API\Mosque\NearbyMosqueController;
use App\Http\Controllers\Quran\API\PrayerTime\PrayerTimeController;
use App\Http\Controllers\Quran\API\Reciter\ReciterController;
use App\Http\Controllers\Quran\API\Settings\SettingsController;
use App\Http\Controllers\Quran\API\SifatName\SifatNameController;
use App\Http\Controllers\Quran\API\Theme\ThemeController;
use App\Http\Controllers\Quran\API\Translator\TranslatorController;
use App\Http\Controllers\Quran\API\Verse\VerseController;
use App\Http\Controllers\Quran\API\WallPaper\WallpaperController;
use App\Http\Controllers\Quran\WallPaper\WallpaperCategoryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    abort_if($request->user() instanceof \App\Models\Mobile\MobileAccount, 403);
    return $request->user();
});


// Static public content is cached inside Laravel (file store today, Memcached
// compatible later). Route parameters and canonicalized query strings are part
// of the key; successful admin mutations rotate the namespace version.
Route::middleware('public.api.cache:content,86400')->group(function () {
    Route::get('chapters', [ChapterController::class, 'index']);
    Route::get('verses/{chapter}', [VerseController::class, 'index']);
    Route::get('juzes', [JuzesController::class, 'index']);
    Route::get('translators', [TranslatorController::class, 'index']);
    Route::get('dua-list', [DuaController::class, 'index']);
    Route::get('dua-details/{id}', [DuaController::class, 'show']);
    Route::get('dhikr-list', [DhikrController::class, 'dhikrList']);
    Route::get('dhikr-details/{id}', [DhikrController::class, 'show']);
    Route::get('sifat-name-list', [SifatNameController::class, 'dhikrList']);
    Route::get('sifat-name-details/{id}', [SifatNameController::class, 'show']);
    Route::get('haram-code-list', [HaramCodeController::class, 'haramCodeList']);
    Route::get('get-cities', [PrayerTimeController::class, 'getCities']);
    Route::get('reciters', [ReciterController::class, 'index']);
    Route::get('reciter-sura/{reciter}', [ReciterController::class, 'reciterSuraList']);
    Route::get('wallpapers', [WallpaperController::class, 'index']);
    Route::get('wallpaper-category', [WallpaperCategoryController::class, 'wallpaperCategory']);
});
Route::any('today-prayer-time', [PrayerTimeController::class, 'getPrayerTime']);
Route::post('prayer-time-calendar', [PrayerTimeController::class, 'getPrayerCalendar']);
Route::get('prayer-by-location', [PrayerTimeController::class, 'prayerByLocation']);
// OpenStreetMap mosques behind a tile cache; see NearbyMosqueService.
Route::get('mosques/nearby', [NearbyMosqueController::class, 'index']);
Route::get('settings', [SettingsController::class, 'index']);
Route::middleware('public.api.cache:settings,600')->group(function () {
    Route::get('theme', [ThemeController::class, 'index']);
    Route::get('home-layout', [HomeLayoutController::class, 'index']);
});
Route::get('donation-categories', [CategoryController::class, 'index']);
// Donations, payment methods and the AI chat are disabled in the app (since
// 1.0.3 and 1.0.22): their public endpoints are removed.

// Mobile accounts are isolated from administrator users and sessions.
require __DIR__.'/mobile.php';
