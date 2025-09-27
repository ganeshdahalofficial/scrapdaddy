<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use App\Services\RedditService;

class AirdropController extends Controller
{
    public function redditFeed(RedditService $reddit): JsonResponse
    {
        $posts = $reddit->scrapeAll();

        return response()->json([
            'count' => count($posts),
            'results' => $posts,
        ]);
    }
}
