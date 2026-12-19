<?php

use App\Services\Print\ArtworkCleaner;
use App\Services\Print\QrCardRenderer;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\PdfParser;
use setasign\Fpdi\PdfParser\StreamReader;
use setasign\Fpdi\PdfReader\PdfReader;

const CARD_ARTWORK = __DIR__.'/../../../resources/print/yara-qr-card.pdf';

/** An outline exactly around the QR box, as FPDF draws it (points, from the bottom left). */
const BOX_OUTLINE = '37.61 159.10 83.52 -83.52 re';

/** Card artwork with a decorative frame and an outline marking the QR box inside it. */
function artworkWithBoxOutline(): string
{
    ['x' => $x, 'y' => $y, 'size' => $size] = config('promo.card.qr_box');

    $pdf = new Fpdi('P', 'mm', [56, 85]);
    $pdf->AddPage();
    $pdf->Rect($x - 3, $y - 3, $size + 6, $size + 6, 'FD');
    $pdf->Rect($x, $y, $size, $size, 'D');

    return $pdf->Output('S');
}

/** Decoded drawing instructions of one page. */
function pageContent(string $pdf, int $page = 1): string
{
    return (new PdfReader(new PdfParser(StreamReader::createByString($pdf))))->getPage($page)->getContentStream();
}

describe('preparing the card artwork', function () {
    it('uses the designer\'s card, without the sample QR code and code text that came with it', function () {
        $content = preg_replace('/\s+/', ' ', pageContent(file_get_contents(config('promo.card.template'))));

        expect(realpath(config('promo.card.template')))->toBe(realpath(CARD_ARTWORK))
            ->and($content)->toContain('29.11 167.615 100.53 -100.53 re B') // the white panel the QR code goes on
            ->and($content)->not->toContain(' 2.531 re')                    // the sample QR code's modules
            ->and($content)->not->toContain('Tj');
    });

    it('returns a PDF without layers unchanged', function () {
        $pdf = new Fpdi;
        $pdf->AddPage();
        $plain = $pdf->Output('S');

        expect(app(ArtworkCleaner::class)->apply($plain))->toBe($plain);
    });

    it('removes the QR box outline and nothing else, leaving the original bytes untouched', function () {
        $original = artworkWithBoxOutline();

        $cleaned = app(ArtworkCleaner::class)->apply($original, config('promo.card.qr_box'));
        $before = preg_replace('/\s+/', ' ', pageContent($original));
        $after = preg_replace('/\s+/', ' ', pageContent($cleaned));

        $strokes = fn (string $content): int => preg_match_all('/ (S|B)(?= |$)/', $content);

        expect($cleaned)->toStartWith(rtrim($original, "\r\n"))
            ->and($after)->toContain(BOX_OUTLINE.' n')
            ->and($after)->not->toContain(BOX_OUTLINE.' S')
            ->and($strokes($after))->toBe($strokes($before) - 1); // only that one outline; the frame is still drawn
    });
})->skip(! is_file(CARD_ARTWORK), 'Card artwork PDF is not in this checkout.');

describe('rendering QR cards', function () {
    it('prints one card per URL at the artwork\'s exact size', function () {
        $path = app(QrCardRenderer::class)->render([
            'https://promo.example.com/r/AAAAAAAAAAAA',
            'https://promo.example.com/r/BBBBBBBBBBBB',
            'https://promo.example.com/r/CCCCCCCCCCCC',
        ], 'Gift cards');

        $pdf = new Fpdi;
        $pages = $pdf->setSourceFile($path);
        $size = $pdf->getTemplateSize($pdf->importPage(1), null, null);
        unlink($path);

        expect($pages)->toBe(3)
            ->and(round($size['width'], 1))->toBe(56.0)   // mm
            ->and(round($size['height'], 1))->toBe(85.0);
    });

    it('scales the QR code to fill the artwork\'s box, in Yara navy, leaving the configured white margin', function (float $marginMm, float $marginPt) {
        config(['promo.card.qr_margin' => $marginMm]);
        $path = app(QrCardRenderer::class)->render(['https://promo.example.com/r/AAAAAAAAAAAA'], 'Card');
        $content = pageContent(file_get_contents($path));
        unlink($path);

        // The QR code is the block of rectangles drawn in #114376.
        expect($content)->toContain('0.067 0.263 0.463 rg');
        $qr = substr($content, strpos($content, '0.067 0.263 0.463 rg'));
        preg_match_all('/([\d.]+) ([\d.]+) ([\d.]+) ([\d.]+) re/', $qr, $m, PREG_SET_ORDER);

        $left = min(array_map(fn ($r) => (float) $r[1], $m));
        $right = max(array_map(fn ($r) => (float) $r[1] + (float) $r[3], $m));
        $bottom = min(array_map(fn ($r) => (float) $r[2], $m));
        $top = max(array_map(fn ($r) => (float) $r[2] + (float) $r[4], $m));

        // Box in PDF points: x 37.610–121.131, y 75.582–159.103.
        expect(count($m))->toBeGreaterThan(100)
            ->and(round($left - 37.610, 1))->toEqual($marginPt)
            ->and(round(121.131 - $right, 1))->toEqual($marginPt)
            ->and(round($bottom - 75.582, 1))->toEqual($marginPt)
            ->and(round(159.103 - $top, 1))->toEqual($marginPt);
    })->with([
        'no margin: fills the box exactly' => [0.0, 0.0],
        '0.75 mm margin' => [0.75, 2.1],
        '1 mm margin' => [1.0, 2.8],
    ]);

    it('by default fills the box, with the box outline removed', function () {
        expect((float) config('promo.card.qr_margin'))->toBe(0.0)
            ->and(config('promo.card.remove_box_outline'))->toBeTrue();
    });

    it('embeds the artwork once, however many cards there are', function () {
        $renderer = app(QrCardRenderer::class);
        $one = $renderer->render(['https://promo.example.com/r/AAAAAAAAAAAA'], 'Card');
        $fifty = $renderer->render(array_map(fn ($i) => "https://promo.example.com/r/CODE{$i}", range(1, 50)), 'Cards');

        $growth = filesize($fifty) - filesize($one);
        unlink($one);
        unlink($fifty);

        expect($growth)->toBeLessThan(200 * 1024); // 49 extra cards add only their QR codes
    });

    it('explains clearly when the artwork file is missing', function () {
        config(['promo.card.template' => '/nowhere/card.pdf']);

        expect(fn () => app(QrCardRenderer::class)->render(['https://x.test/r/A'], 'Card'))
            ->toThrow(RuntimeException::class, 'Card artwork not found');
    });

    it('prints the code text centred at the bottom, like the designer\'s sample, in the card font', function (string $text) {
        $path = app(QrCardRenderer::class)->render([
            ['url' => 'https://promo.example.com/r/QNTU8RJF7YCH', 'text' => $text],
        ], 'Card');
        $pdf = file_get_contents($path);
        $content = preg_replace('/\s+/', ' ', pageContent($pdf));
        unlink($path);

        expect($pdf)->toMatch('#/BaseFont /([A-Z]{6}\+)?StintUltraCondensed-Regular#')  // the font is embedded
            ->and($content)->toMatch('/0\.067 0\.263 0\.463 rg BT [\d.]+ [\d.]+ Td \('.$text.'\) Tj ET/');

        preg_match('/BT ([\d.]+) ([\d.]+) Td \('.$text.'\)/', $content, $m);

        // Text width from the font's own metrics, at 10.5 pt.
        $font = json_decode(file_get_contents(config('promo.card.code_text.font')), true);
        $width = array_sum(array_map(fn (string $char) => $font['cw'][ord($char)], str_split($text))) * 10.5 / 1000;
        $mm = 72 / 25.4;

        // The middle of the text is the middle of the 56 mm card; baseline 82.81 mm from the top (85 mm card).
        expect(round((float) $m[1] + $width / 2, 1))->toBe(round(56 / 2 * $mm, 1))
            ->and(round((float) $m[2], 1))->toBe(round((85 - 82.81) * $mm, 1));
    })->with(['YR-QNTU8RJF7YCH', 'YR-MERRYXMAS']);

    it('prints no text on cards without any', function () {
        $path = app(QrCardRenderer::class)->render(['https://promo.example.com/try-again'], 'Card');
        $pdf = file_get_contents($path);
        unlink($path);

        expect(pageContent($pdf))->not->toContain('Tj')
            ->and($pdf)->not->toContain('StintUltraCondensed');
    });

    it('explains clearly when the card font is missing', function () {
        config(['promo.card.code_text.font' => '/nowhere/font.json']);

        expect(fn () => app(QrCardRenderer::class)->render([['url' => 'https://x.test/r/A', 'text' => 'YR-A']], 'Card'))
            ->toThrow(RuntimeException::class, 'Card font not found');
    });
})->skip(! is_file(CARD_ARTWORK), 'Card artwork PDF is not in this checkout.');
