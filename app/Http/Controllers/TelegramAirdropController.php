<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TelegramAirdropController extends Controller
{
    protected $botToken = '8357701011:AAHcsrDe_s26NfM-l5vrYfS7Kzp13c5dRos';
    protected $chatId = '-1003136770205'; // Crypto Daddy supergroup
    protected $threadId = 4;              // Airdrops topic

    public function push(Request $request)
    {
        $post = $request->validate([
            'title' => 'required|string',
            'source' => 'required|string',
            'tag' => 'nullable|string',
            'published' => 'nullable|string',
            'link' => 'required|url',
        ]);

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

        return response()->json([
            'status' => 'sent',
            'telegram_response' => $response->json(),
        ]);
    }
}
