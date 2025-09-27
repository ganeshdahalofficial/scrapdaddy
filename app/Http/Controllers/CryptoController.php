<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class CryptoController extends Controller
{
    // ✅ All coins (500+ USDT pairs)
   public function allCoins()
{
    $response = Http::get('https://api.binance.com/api/v3/ticker/24hr');
    $data = $response->json();

    $coins = collect($data)
        ->filter(fn($item) => str_ends_with($item['symbol'], 'USDT'))
        ->map(fn($item) => [
            'symbol' => str_replace('USDT', '', $item['symbol']),
            'price' => round($item['lastPrice'], 4),
            'change' => round($item['priceChangePercent'], 2),
            'volume' => round($item['quoteVolume'], 2)
        ])
        ->values();

    return response()->json($coins);
}


    // ✅ Single coin price with cache fallback
    public function price($symbol = 'BTC')
    {
        $binanceSymbol = strtoupper($symbol) . 'USDT';

        $response = Http::get('https://api.binance.com/api/v3/ticker/price', [
            'symbol' => $binanceSymbol
        ]);

        $price = $response->json()['price'] ?? null;

        if (is_numeric($price)) {
            Cache::put("price_{$binanceSymbol}", $price, now()->addMinutes(5));
        } else {
            $price = Cache::get("price_{$binanceSymbol}", 'N/A');
        }

        return response()->json([
            'coin' => strtoupper($symbol),
            'price' => is_numeric($price) ? round($price, 2) . ' USD' : 'N/A'
        ]);
    }

    // ✅ Bulk prices for dashboard (top 5 coins)
    public function prices()
    {
        $symbols = [
            'BTC' => 'BTCUSDT',
            'ETH' => 'ETHUSDT',
            'DOGE' => 'DOGEUSDT',
            'LTC' => 'LTCUSDT',
            'XRP' => 'XRPUSDT'
        ];

        $result = [];

        foreach ($symbols as $name => $binanceSymbol) {
            $response = Http::get('https://api.binance.com/api/v3/ticker/price', [
                'symbol' => $binanceSymbol
            ]);

            $price = $response->json()['price'] ?? null;

            if (is_numeric($price)) {
                Cache::put("price_{$binanceSymbol}", $price, now()->addMinutes(5));
            } else {
                $price = Cache::get("price_{$binanceSymbol}", 'N/A');
                \Log::warning("Missing price for $binanceSymbol — using cached value", ['cached' => $price]);
            }

            $result[$name] = [
                'coin' => $name,
                'price' => is_numeric($price) ? round($price, 6) . ' USD' : 'N/A'
            ];
        }

        return response()->json($result);
    }
}
