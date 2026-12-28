<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Analytics\UsageStatsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class UsageStatsController extends Controller
{
    public function index(): View
    {
        return view('dashboard.usage-stats');
    }

    public function data(Request $request, UsageStatsService $stats): JsonResponse
    {
        $input = $request->validate([
            'days' => ['nullable', 'integer', Rule::in(config('usage_stats.periods'))],
        ]);
        if (! $stats->configured()) {
            return response()->json(['status' => false, 'code' => 'not_configured'], 503);
        }
        try {
            return response()->json(['status' => true, 'data' => $stats->report((int) ($input['days'] ?? 28))]);
        } catch (Throwable $exception) {
            Log::warning('Usage statistics unavailable: '.$exception->getMessage());

            return response()->json(['status' => false, 'code' => 'unavailable'], 503);
        }
    }
}
