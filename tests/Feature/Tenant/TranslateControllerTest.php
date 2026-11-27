<?php

use App\Http\Controllers\Tenant\TranslateController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

test('translate controller joins all translated segments for multiline text', function () {
    Http::fake([
        'translate.googleapis.com/*' => Http::response([
            [
                ["पहली पंक्ति\n", "Line one\n", null, null, 1],
                ["दूसरी पंक्ति\n", "Line two\n", null, null, 1],
                ['तीसरी पंक्ति', 'Line three', null, null, 1],
            ],
            null,
            'en',
        ], 200),
    ]);

    $controller = app(TranslateController::class);
    $request = Request::create('/translate', 'GET', [
        'q' => "Line one\nLine two\nLine three",
        'to' => 'hi',
    ]);

    $response = $controller($request);

    expect($response->getData(true))->toBe([
        'text' => "पहली पंक्ति\nदूसरी पंक्ति\nतीसरी पंक्ति",
    ]);
});

test('translate controller returns empty string when query is empty', function () {
    $controller = app(TranslateController::class);
    $request = Request::create('/translate', 'GET', ['q' => '']);

    $response = $controller($request);

    expect($response->getData(true))->toBe(['text' => '']);
});

test('translate controller returns empty string on api failure', function () {
    Http::fake([
        'translate.googleapis.com/*' => Http::response([], 500),
    ]);

    $controller = app(TranslateController::class);
    $request = Request::create('/translate', 'GET', ['q' => 'Hello']);

    $response = $controller($request);

    expect($response->getData(true))->toBe(['text' => '']);
});
