<?php

namespace App\Services;

/**
 * Pure-PHP ISO/IEC 15417 Code 128 barcode generator producing crisp inline SVG.
 *
 * Automatically switches between Code Set B (alphanumeric/punctuation) and
 * Code Set C (double-density digit pairs) for compact, scannable barcodes.
 */
class BarcodeGenerator
{
    /**
     * Bar/space module widths for symbols 0..106.
     *
     * @var list<string>
     */
    private const PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312',
        '132212', '221213', '221312', '231212', '112232', '122132', '122231', '113222',
        '123122', '123221', '223211', '221132', '221231', '213212', '223112', '312131',
        '311222', '321122', '321221', '312212', '322112', '322211', '212123', '212321',
        '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121',
        '313121', '211331', '231131', '213113', '213311', '213131', '311123', '311321',
        '331121', '312113', '312311', '332111', '314111', '221411', '431111', '111224',
        '111422', '121124', '121421', '141122', '141221', '112214', '112412', '122114',
        '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112',
        '421211', '212141', '214121', '412121', '111143', '111341', '131141', '114113',
        '114311', '411113', '411311', '113141', '114131', '311141', '411131', '211412',
        '211214', '211232', '2331112',
    ];

    private const CODE_C = 99;

    private const CODE_B = 100;

    private const START_B = 104;

    private const START_C = 105;

    private const STOP = 106;

    /**
     * Encode text into a Code 128 symbol sequence (start, payload, checksum, stop).
     *
     * @return list<int>
     */
    public function encodeCode128(string $value): array
    {
        $normalized = $this->normalizePrintableAscii($value);
        if ($normalized === '') {
            return [];
        }

        $len = strlen($normalized);
        $codes = [];
        $pos = 0;

        // Start in Code C when beginning with 4+ digits (or exact 2-digit numeric string).
        $initialDigits = $this->leadingDigitCount($normalized, 0);
        if ($initialDigits >= 4 || ($len === 2 && $initialDigits === 2)) {
            $mode = 'C';
            $codes[] = self::START_C;
        } else {
            $mode = 'B';
            $codes[] = self::START_B;
        }

        while ($pos < $len) {
            $digitRun = $this->leadingDigitCount($normalized, $pos);

            if ($mode === 'C') {
                if ($digitRun >= 2) {
                    $codes[] = (int) substr($normalized, $pos, 2);
                    $pos += 2;

                    continue;
                }

                $codes[] = self::CODE_B;
                $mode = 'B';
            } else {
                // Switch to Code C when 4+ digits remain (or 4+ at even boundary).
                if ($digitRun >= 4) {
                    if ($digitRun % 2 === 1) {
                        $codes[] = ord($normalized[$pos]) - 32;
                        $pos++;
                    }
                    $codes[] = self::CODE_C;
                    $mode = 'C';

                    continue;
                }

                $codes[] = ord($normalized[$pos]) - 32;
                $pos++;
            }
        }

        $checksum = $codes[0];
        for ($i = 1, $count = count($codes); $i < $count; $i++) {
            $checksum += $codes[$i] * $i;
        }
        $codes[] = $checksum % 103;
        $codes[] = self::STOP;

        return $codes;
    }

    /**
     * Render a Code 128 barcode as a crisp inline SVG with quiet zones.
     */
    public function code128Svg(
        string $value,
        int $height = 36,
        string $barColor = '#0f172a',
        bool $showHumanReadable = false,
        int $quietZoneModules = 10,
    ): string {
        $codes = $this->encodeCode128($value);
        if ($codes === []) {
            return '';
        }

        $x = $quietZoneModules;
        $rects = [];

        foreach ($codes as $symbol) {
            $pattern = self::PATTERNS[$symbol] ?? '';
            $isBar = true;
            $patternLen = strlen($pattern);

            for ($i = 0; $i < $patternLen; $i++) {
                $width = (int) $pattern[$i];
                if ($isBar) {
                    $rects[] = '<rect x="'.$x.'" y="0" width="'.$width.'" height="'.$height.'" />';
                }
                $x += $width;
                $isBar = ! $isBar;
            }
        }

        $totalWidth = $x + $quietZoneModules;
        $svgHeight = $showHumanReadable ? $height + 12 : $height;
        $escapedValue = htmlspecialchars($this->normalizePrintableAscii($value), ENT_QUOTES, 'UTF-8');

        $labelMarkup = $showHumanReadable
            ? '<text x="'.($totalWidth / 2).'" y="'.($height + 10).'" text-anchor="middle" font-family="ui-monospace, SFMono-Regular, Menlo, monospace" font-size="9" fill="'.htmlspecialchars($barColor, ENT_QUOTES, 'UTF-8').'">'.$escapedValue.'</text>'
            : '';

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$totalWidth.' '.$svgHeight.'" width="100%" height="100%" preserveAspectRatio="none" role="img" aria-label="Barcode '.$escapedValue.'">'
            .'<g fill="'.htmlspecialchars($barColor, ENT_QUOTES, 'UTF-8').'">'
            .implode('', $rects)
            .'</g>'
            .$labelMarkup
            .'</svg>';
    }

    private function normalizePrintableAscii(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        $out = '';
        $len = strlen($trimmed);
        for ($i = 0; $i < $len; $i++) {
            $ord = ord($trimmed[$i]);
            if ($ord >= 32 && $ord <= 126) {
                $out .= $trimmed[$i];
            }
        }

        return $out;
    }

    private function leadingDigitCount(string $value, int $offset): int
    {
        $count = 0;
        $len = strlen($value);
        for ($i = $offset; $i < $len; $i++) {
            $ch = $value[$i];
            if ($ch < '0' || $ch > '9') {
                break;
            }
            $count++;
        }

        return $count;
    }
}
