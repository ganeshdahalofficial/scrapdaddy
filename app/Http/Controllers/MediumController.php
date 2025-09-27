<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use App\Services\MediumService;

class MediumController extends Controller
{
    public function feed(MediumService $medium): JsonResponse
    {
        $posts = $medium->scrapeAll();

        return response()->json([
            'count' => count($posts),
            'results' => $posts,
        ]);
    }
}
