<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\CryptoController;
use App\Http\Controllers\AirdropController;
use App\Http\Controllers\MediumController;
use App\Http\Controllers\TelegramAirdropController;
use App\Services\TelegramAirdropService;


// ✅ Landing page
Route::get('/', function () {
    return view('layouts.app'); // If this is your layout, consider creating a home.blade.php that extends it
});

// ✅ API endpoints
Route::get('/prices', [CryptoController::class, 'prices']);
Route::get('/price/{symbol}', [CryptoController::class, 'price']);
Route::get('/all-coins', [CryptoController::class, 'allCoins']);

// ✅ Page views
Route::view('/market', 'market')->name('market');
Route::view('/airdrops', 'airdrops')->name('airdrops');

// ✅ Airdrop feeds
Route::prefix('airdrops')->group(function () {
    Route::get('/reddit', [AirdropController::class, 'redditFeed']);
    Route::get('/medium', [MediumController::class, 'feed']);
});

// ✅ Telegram push (manual trigger)
use Illuminate\Http\Request;

use App\Services\RedditService;
use App\Services\MediumService;

Route::get('/trigger-airdrops', function () {
    $redditPosts = app(RedditService::class)->fetch();
    $mediumPosts = app(MediumService::class)->fetch();

    $posts = collect($redditPosts)->map(fn($p) => [
        'title' => $p['title'],
        'source' => 'Reddit',
        'tag' => $p['subreddit'] ?? '',
        'published' => $p['created'] ?? '',
        'link' => $p['url'],
    ])->merge(
        collect($mediumPosts)->map(fn($p) => [
            'title' => $p['title'],
            'source' => 'Medium',
            'tag' => $p['tag'] ?? '',
            'published' => $p['published'] ?? '',
            'link' => $p['link'],
        ])
    )->unique('link')->sortByDesc('published')->values()->all();

    (new TelegramAirdropService())->push($posts);

    return '✅ Airdrops pushed to Telegram';
});




// ✅ Telegram controller (manual post)
Route::post('/telegram/push-airdrop', [TelegramAirdropController::class, 'push']);
