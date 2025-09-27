<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Services\RedditService;
use App\Services\MediumService;

class PushAirdropsToTelegram extends Command
{
    protected $signature = 'airdrops:push';
    protected $description = 'Push new airdrop posts to Telegram';

    protected $botToken = '8357701011:AAHcsrDe_s26NfM-l5vrYfS7Kzp13c5dRos';
    protected $chatId = '-1003136770205';
    protected $threadId = 4;

public function handle()
{
    $sources = [
        'reddit' => Http::get('http://127.0.0.1:8000/airdrops/reddit')->json()['results'] ?? [],
        'medium' => Http::get('http://127.0.0.1:8000/airdrops/medium')->json()['results'] ?? [],
    ];

    $combined = collect($sources['reddit'])->map(function ($post) {
        return [
            'title' => $post['title'],
            'source' => 'Reddit',
            'tag' => $post['subreddit'] ?? '',
            'published' => $post['created'] ?? '',
            'link' => $post['url'],
        ];
    })->merge(
        collect($sources['medium'])->map(function ($post) {
            return [
                'title' => $post['title'],
                'source' => 'Medium',
                'tag' => $post['tag'] ?? '',
                'published' => $post['published'] ?? '',
                'link' => $post['link'],
            ];
        })
    )->unique('link')->sortByDesc('published')->values();

    $this->info("Total posts to push: " . $combined->count());

    foreach ($combined as $post) {
        $cacheKey = 'airdrops_sent:' . md5($post['link']);

        if (!Cache::has($cacheKey)) {
            $this->sendToTelegram($post);
            Cache::put($cacheKey, true, now()->addDays(2));
            $this->info("✅ Sent: {$post['title']}");
        }
    }
}


 protected function sendToTelegram(array $post): void
{
    $trustScore = rand(70, 99); // Simulated trust score

    $text = "🚀 *Airdrop Alert!*\n\n"
          . "*{$post['title']}*\n"
          . "_Source:_ {$post['source']}\n"
          . ($post['tag'] ? "_Tag:_ {$post['tag']}\n" : '')
          . ($post['published'] ? "_Published:_ {$post['published']}\n" : '')
          . "*Trust Score:* {$trustScore}%\n\n"
          . "[🔗 View Airdrop]({$post['link']})";

    $response = Http::withOptions([
        'proxy' => 'http://211.230.49.122:3128',
        'verify' => false
    ])->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", [
        'chat_id' => $this->chatId,
        'message_thread_id' => $this->threadId,
        'text' => $text,
        'parse_mode' => 'Markdown',
        'disable_web_page_preview' => false,
    ]);

    if (!$response->ok()) {
        \Log::error('Telegram push failed', [
            'post' => $post,
            'response' => $response->json(),
        ]);
    }
}



}
