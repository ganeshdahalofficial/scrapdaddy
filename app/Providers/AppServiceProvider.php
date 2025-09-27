<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
{
    if (app()->runningInConsole()) return;
    if (request()->is('trigger-airdrops')) return;

    // Optional: throttle with session or cache
    if (!session()->has('telegram_pushed')) {
        session()->put('telegram_pushed', true);

        try {
            $redditPosts = app(\App\Services\RedditService::class)->fetch();
            $mediumPosts = app(\App\Services\MediumService::class)->fetch();

            $posts = collect($redditPosts)->merge($mediumPosts)->unique('link')->sortByDesc('published')->values()->all();

            (new \App\Services\TelegramAirdropService())->push($posts);
        } catch (\Throwable $e) {
            \Log::error('Telegram push failed in AppServiceProvider', ['error' => $e->getMessage()]);
        }
    }
}

}
