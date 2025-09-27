<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;


class TelegramAirdropService
{
    protected $botToken = '8357701011:AAHcsrDe_s26NfM-l5vrYfS7Kzp13c5dRos';
    protected $chatId = '-1003136770205'; // Crypto Daddy supergroup
    protected $threadId = 4;              // Airdrops topic

    public function push(array $posts): void
    {
        foreach ($posts as $post) {
            $cacheKey = 'airdrops_sent:' . md5($post['link']);

            if (!Cache::has($cacheKey)) {
                $this->sendToTelegram($post);
                Cache::put($cacheKey, true, now()->addDays(2));
            }
        }
    }

    protected function sendToTelegram(array $post): void
    {
        $text = "*{$post['title']}*\n"
              . "_Source:_ {$post['source']}\n"
              . ($post['tag'] ? "_Tag:_ {$post['tag']}\n" : '')
              . ($post['published'] ? "_Published:_ {$post['published']}\n" : '')
              . "[🔗 View]({$post['link']})";

        $response = Http::post("https://api.telegram.org/bot{$this->botToken}/sendMessage", [
            'chat_id' => $this->chatId,
            'message_thread_id' => $this->threadId,
            'text' => $text,
            'parse_mode' => 'Markdown',
            'disable_web_page_preview' => true,
        ]);

        if (!$response->ok()) {
           Log::error('Telegram push failed', ['post' => $post,
                'response' => $response->json(),]);

        }
    }
}

