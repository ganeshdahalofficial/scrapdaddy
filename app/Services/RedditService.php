<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RedditService
{
    protected function tokenCacheKey(): string
    {
        return 'reddit_oauth_token';
    }

      public function fetch(): array
    {
        // Replace with actual scraping logic
        return [
            [
                'title' => 'New Airdrop: XYZ Token',
                'subreddit' => 'CryptoAirdrops',
                'created' => now()->toDateTimeString(),
                'url' => 'https://reddit.com/r/CryptoAirdrops/comments/xyz',
            ],
            // more posts...
        ];
    }

    public function getToken(): ?string
    {
        $ttl = config('reddit.comment.token_ttl_seconds', 250);

        return Cache::remember($this->tokenCacheKey(), $ttl, function () {
            $response = Http::withBasicAuth(
                config('reddit.client_id'),
                config('reddit.client_secret')
            )->asForm()->post('https://www.reddit.com/api/v1/access_token', [
                'grant_type' => 'password',
                'username' => config('reddit.username'),
                'password' => config('reddit.password'),
            ]);

            if (!$response->ok()) {
                Log::error('Reddit OAuth failed', ['status' => $response->status()]);
                return null;
            }

            return $response->json()['access_token'] ?? null;
        });
    }

    // ✅ Filter posts for quality
    protected function postIsSavage(string $title): bool
{
    $t = Str::lower($title);

    // 🚫 Words that almost always mean spam/garbage
    $mustNotContain = ['scam', 'phishing', 'pay to claim', 'referral spam'];

    // ✅ Words that indicate value
    $mustContain = [
        'claim', 'airdrop', 'drop', 'faucet', 'testnet', 
        'bonus', 'reward', 'credit', 'voucher', 'trial', 'free'
    ];

    // reject obvious junk
    foreach ($mustNotContain as $bad) {
        if (Str::contains($t, $bad)) {
            return false;
        }
    }

    // accept if it contains *any* good word
    foreach ($mustContain as $good) {
        if (Str::contains($t, $good)) {
            return true;
        }
    }

    // default reject
    return false;
}


    // ✅ Filter comments for actionability
    protected function commentIsActionable(string $body): bool
    {
        $b = Str::lower($body);
        $txPattern = '/0x[a-f0-9]{64}/i';

        $keywords = ['claim', 'withdraw', 'tx', 'i claimed', 'swapped', 'bridge'];
        foreach ($keywords as $k) {
            if (Str::contains($b, $k)) return true;
        }

        if (preg_match($txPattern, $body)) return true;

        return false;
    }

    // ✅ Fetch top comments for a post
    public function fetchTopCommentsForPost(string $permalink): array
    {
        $key = 'reddit_comments_' . md5($permalink);

        return Cache::remember($key, now()->addMinutes(config('reddit.comment.comments_cache_ttl_minutes', 360)), function () use ($permalink) {
            $token = $this->getToken();
            if (!$token) return [];

            $limit = config('reddit.comment.top_comments', 3);
            $url = rtrim('https://oauth.reddit.com' . $permalink, '/') . '/comments.json';

            $resp = Http::withToken($token)
                ->withHeaders(['User-Agent' => config('reddit.user_agent')])
                ->get($url, ['limit' => $limit, 'depth' => 1]);

            if (!$resp->ok()) return [];

            $json = $resp->json();
            $comments = [];

            if (is_array($json) && isset($json[1]['data']['children'])) {
                foreach ($json[1]['data']['children'] as $child) {
                    $c = $child['data'] ?? null;
                    if (!$c || empty($c['body'])) continue;

                    if ($this->commentIsActionable($c['body'])) {
                        $comments[] = [
                            'author' => $c['author'] ?? null,
                            'body' => $c['body'],
                            'score' => $c['score'] ?? 0,
                            'created' => date('Y-m-d H:i', $c['created_utc'] ?? time()),
                        ];
                    }

                    if (count($comments) >= $limit) break;
                }
            }

            return $comments;
        });
    }

    // ✅ Scrape one subreddit
    public function searchAirdrops(string $subreddit): array
    {
        $token = $this->getToken();
        if (!$token) return [];

        $resp = Http::withToken($token)
            ->withHeaders(['User-Agent' => config('reddit.user_agent')])
            ->get("https://oauth.reddit.com/r/{$subreddit}/new.json", [
                'limit' => 25,
            ]);

        if (!$resp->ok()) return [];

        $posts = $resp->json()['data']['children'] ?? [];
        $keywords = config('reddit.keywords', []);
        $cutoff = now()->subDays(30)->timestamp;

        $results = [];

        foreach ($posts as $post) {
            $data = $post['data'];
            $title = Str::lower($data['title'] ?? '');

            if ($data['created_utc'] < $cutoff) continue;
            if (!Str::contains($title, $keywords)) continue;
            if (!$this->postIsSavage($title)) continue;

            $results[] = [
                'subreddit' => $data['subreddit'],
                'title' => $data['title'],
                'url' => 'https://reddit.com' . $data['permalink'],
                'permalink' => $data['permalink'],
                'score' => $data['score'],
                'created' => date('Y-m-d H:i', $data['created_utc']),
            ];
        }

        return $results;
    }

    // ✅ Scrape all subs and fetch comments for top posts
    public function scrapeAll(): array
{
    return Cache::remember('reddit_scrape_all', now()->addMinutes(10), function () {
        $subs = config('reddit.subreddits', []);
        $allResults = [];

        foreach ($subs as $sub) {
            $matches = $this->searchAirdrops($sub);
            $allResults = array_merge($allResults, $matches);
        }

        if (!config('reddit.comment.enabled', true)) {
            return $allResults;
        }

        // Fetch comments for top N posts
        $maxPosts = config('reddit.comment.max_posts_for_comments', 5);
        $throttleMs = (int) config('reddit.comment.throttle_ms', 300);

        usort($allResults, fn($a, $b) => ($b['score'] ?? 0) <=> ($a['score'] ?? 0));

        foreach (array_slice($allResults, 0, $maxPosts) as $post) {
            usleep($throttleMs * 1000);

            $comments = $this->fetchTopCommentsForPost($post['permalink']);
            foreach ($allResults as &$r) {
                if ($r['url'] === $post['url']) {
                    $r['comments'] = $comments;
                    break;
                }
            }
            unset($r);
        }

        return $allResults;
    });
}

}
