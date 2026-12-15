<?php

use Illuminate\Support\Arr;

function flattenLocaleKeys(array $translations, string $prefix = ''): array
{
    return Arr::dot($translations, $prefix);
}

function extractPlaceholders(string $text): array
{
    preg_match_all('/:([a-zA-Z0-9_]+)/', $text, $matches);
    $placeholders = array_unique($matches[1] ?? []);
    sort($placeholders);

    return array_values($placeholders);
}

test('all English translation files have matching keys and placeholders in Hindi and Hinglish', function () {
    $langRoot = dirname(__DIR__, 2).'/lang';
    $enFiles = glob($langRoot.'/en/*.php') ?: [];

    expect($enFiles)->not->toBeEmpty();

    foreach ($enFiles as $enFile) {
        $filename = basename($enFile);
        $enMap = flattenLocaleKeys(require $enFile);

        foreach (['hi', 'hinglish'] as $locale) {
            $targetFile = $langRoot.'/'.$locale.'/'.$filename;
            expect(file_exists($targetFile))->toBeTrue("Missing {$locale}/{$filename}");

            $targetMap = flattenLocaleKeys(require $targetFile);

            $missingKeys = array_diff_key($enMap, $targetMap);
            expect($missingKeys)->toBeEmpty("Missing keys in {$locale}/{$filename}: ".implode(', ', array_keys($missingKeys)));

            $extraKeys = array_diff_key($targetMap, $enMap);
            expect($extraKeys)->toBeEmpty("Extra keys in {$locale}/{$filename}: ".implode(', ', array_keys($extraKeys)));

            foreach ($enMap as $key => $enValue) {
                $targetValue = $targetMap[$key];
                expect(is_string($targetValue) && trim($targetValue) !== '')
                    ->toBeTrue("Empty translation for {$locale}/{$filename}:{$key}");

                if (is_string($enValue) && is_string($targetValue)) {
                    expect(extractPlaceholders($targetValue))
                        ->toBe(
                            extractPlaceholders($enValue),
                            "Placeholder mismatch for {$locale}/{$filename}:{$key}"
                        );
                }
            }
        }
    }
});
