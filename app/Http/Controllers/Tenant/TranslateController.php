<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TranslateController extends Controller
{
    /**
     * Translate English text (including multi-line content) to the target language.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $text = $request->query('q', '');
        $to = $request->query('to', 'hi');

        if (! $text) {
            return response()->json(['text' => '']);
        }

        try {
            $response = Http::get('https://translate.googleapis.com/translate_a/single', [
                'client' => 'gtx',
                'sl' => 'en',
                'tl' => $to,
                'dt' => 't',
                'q' => $text,
            ]);

            $segments = $response->json()[0] ?? [];
            $translated = is_array($segments)
                ? collect($segments)->map(fn (mixed $segment): string => is_array($segment) ? ($segment[0] ?? '') : '')->implode('')
                : '';

            return response()->json(['text' => $translated]);
        } catch (Exception $e) {
            return response()->json(['text' => '']);
        }
    }
}
