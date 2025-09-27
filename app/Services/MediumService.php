<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MediumService
{

    public function fetch(): array
    {
        // Replace with actual RSS parsing logic
        return [
            [
                'title' => 'Testnet Launch: ABC Chain',
                'tag' => 'airdrop',
                'published' => now()->toDateTimeString(),
                'link' => 'https://medium.com/@abcchain/testnet-launch',
            ],
            // more posts...
        ];
    }
    public function fetchTagged(string $tag): array
    {
        $url = "https://medium.com/feed/tag/{$tag}";
        $response = Http::get($url);

        if (!$response->ok()) {
            Log::error("Medium RSS fetch failed for tag: {$tag}");
            return [];
        }

        try {
            $xml = simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NOCDATA);
        } catch (\Throwable $e) {
            Log::error("XML parse error for tag {$tag}: " . $e->getMessage());
            return [];
        }

        $cutoff = now()->subDays(30);
        $keywords = config('medium.keywords', []);

        $results = [];

        foreach ($xml->channel->item as $item) {
            $title = Str::lower((string) $item->title);
            $desc = Str::lower((string) $item->description);
            $pubDate = \Carbon\Carbon::parse((string) $item->pubDate);

            if ($pubDate->lt($cutoff)) {
                continue;
            }

            if (Str::contains($title, $keywords) || Str::contains($desc, $keywords)) {
                $results[] = [
                    'title' => (string) $item->title,
                    'link' => (string) $item->link,
                    'published' => $pubDate->format('Y-m-d H:i'),
                    'tag' => $tag,
                ];
            }
        }

        return $results;
    }

    public function scrapeAll(): array
    {
        $tags = config('medium.tags', []);
        $all = [];

        foreach ($tags as $tag) {
            $matches = $this->fetchTagged($tag);
            Log::info("Scraped Medium tag {$tag}: " . count($matches) . " matches");
            $all = array_merge($all, $matches);
        }

        return $all;
    }
}
