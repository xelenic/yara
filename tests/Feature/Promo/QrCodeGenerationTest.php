<?php

use App\Enums\Gift;
use App\Models\QrCode;
use App\Services\QrCodeExporter;
use App\Services\QrCodeGenerator;
use setasign\Fpdi\PdfParser\PdfParser;
use setasign\Fpdi\PdfParser\StreamReader;
use setasign\Fpdi\PdfReader\PdfReader;

function generateCodes(int $smartTvs = 200, int $powerBanks = 200): int
{
    return app(QrCodeGenerator::class)->generate([
        Gift::SmartTv->value => $smartTvs,
        Gift::PowerBank->value => $powerBanks,
    ]);
}

it('generates one unique code per gift package and no codes for packages without a gift', function () {
    expect(generateCodes())->toBe(400);

    expect(QrCode::count())->toBe(400)
        ->and(QrCode::where('gift', Gift::SmartTv)->count())->toBe(200)
        ->and(QrCode::where('gift', Gift::PowerBank)->count())->toBe(200)
        ->and(QrCode::distinct()->count('code'))->toBe(400)
        ->and(QrCode::distinct()->count('serial'))->toBe(400);
});

it('makes long random codes and sequential serials', function () {
    generateCodes(smartTvs: 10, powerBanks: 10);

    QrCode::all()->each(function (QrCode $qrCode) {
        expect($qrCode->code)->toMatch('/^[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{12}$/');
    });

    expect(QrCode::orderBy('id')->pluck('serial')->first())->toBe('YR-0001')
        ->and(QrCode::orderBy('id')->pluck('serial')->last())->toBe('YR-0020');
});

it('mixes the two gifts randomly across serial numbers', function () {
    generateCodes();

    // A fair shuffle almost never puts all 200 smart TVs on the first 200 serials.
    $tvsInFirstHalf = QrCode::orderBy('id')->limit(200)->pluck('gift')
        ->filter(fn (Gift $gift) => $gift === Gift::SmartTv)
        ->count();

    expect($tvsInFirstHalf)->toBeLessThan(200)->toBeGreaterThan(0);
});

it('refuses to generate a second time, because codes are already printed', function () {
    generateCodes(smartTvs: 1, powerBanks: 1);

    expect(fn () => generateCodes(smartTvs: 1, powerBanks: 1))
        ->toThrow(RuntimeException::class, 'already been generated');

    expect(QrCode::count())->toBe(2);
});

it('rejects zero or negative gift numbers', function (int $smartTvs, int $powerBanks) {
    expect(fn () => generateCodes(smartTvs: $smartTvs, powerBanks: $powerBanks))
        ->toThrow(InvalidArgumentException::class);

    expect(QrCode::count())->toBe(0);
})->with([
    'no gifts at all' => [0, 0],
    'negative' => [-1, 5],
]);

it('can be run from the command line, using Yara\'s gift quantities unless told otherwise', function () {
    $this->artisan('app:generate-qr-codes', ['--smart-tv' => 2])
        ->expectsConfirmation('Generate these codes? This can only be done once.', 'yes')
        ->assertSuccessful();

    expect(QrCode::count())->toBe(26) // Yara's 25 gifts, with a second smart TV
        ->and(QrCode::where('gift', Gift::SmartTv)->count())->toBe(2)
        ->and(QrCode::where('gift', Gift::WaveBeamEarbuds)->count())->toBe(5)
        ->and(QrCode::where('gift', Gift::SonyHeadphones)->count())->toBe(4)
        ->and(QrCode::where('gift', Gift::JblGo)->count())->toBe(2);
});

it('exports the gift codes plus one shared try-again QR, without saying which gift each code wins', function () {
    config(['promo.qr_base_url' => 'https://promo.example.com']);
    config(['promo.card.template' => '/nowhere/card.pdf']); // bare QR export; cards are tested below
    generateCodes(smartTvs: 2, powerBanks: 3);

    $path = app(QrCodeExporter::class)->toZip();

    $zip = new ZipArchive;
    $zip->open($path);
    $csv = $zip->getFromName('codes.csv');
    $svgCount = collect(range(0, $zip->numFiles - 1))
        ->filter(fn (int $i) => str_starts_with($zip->getNameIndex($i), 'svg/'))
        ->count();
    $firstSvg = $zip->getFromName('svg/YR-0001.svg');
    $tryAgainSvg = $zip->getFromName('try-again.svg');
    $readme = $zip->getFromName('README.txt');
    $zip->close();
    unlink($path);

    $rows = array_map(str_getcsv(...), array_filter(explode("\n", $csv)));
    $code = QrCode::where('serial', 'YR-0001')->value('code');

    expect($rows[0])->toBe(['serial', 'code', 'url', 'svg_file', 'card_text'])
        ->and($rows)->toHaveCount(6)
        ->and($rows[1])->toBe(['YR-0001', $code, "https://promo.example.com/r/{$code}", 'svg/YR-0001.svg', "YR-{$code}"])
        ->and($svgCount)->toBe(5)
        ->and($firstSvg)->toContain('<svg')->toContain('#114376') // same Yara navy as the cards
        ->and($tryAgainSvg)->toContain('<svg')
        ->and($readme)->toContain('https://promo.example.com/try-again')
        ->and($readme)->not->toContain('READY-TO-PRINT CARDS')
        ->and(strtolower($csv))->not->toContain('smart_tv')->not->toContain('smart tv')
        ->not->toContain('power_bank')->not->toContain('power bank');
});

/** Every file in a ZIP, by name. */
function zipFiles(string $path): array
{
    $zip = new ZipArchive;
    $zip->open($path);
    $files = [];

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $files[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
    }

    $zip->close();
    unlink($path);

    return $files;
}

/** The code text printed on each page of a card PDF, in page order. */
function cardTexts(string $pdf): array
{
    $reader = new PdfReader(new PdfParser(StreamReader::createByString($pdf)));

    return array_map(function (int $page) use ($reader): ?string {
        preg_match('/\((YR-[A-Z0-9]+)\) Tj/', $reader->getPage($page)->getContentStream(), $m);

        return $m[1] ?? null;
    }, range(1, $reader->getPageCount()));
}

it('puts each gift\'s cards in its own PDF, in serial order', function () {
    generateCodes(smartTvs: 2, powerBanks: 3);

    $files = zipFiles(app(QrCodeExporter::class)->toZip());

    $tvFile = QrCodeExporter::giftCardsFile(Gift::SmartTv);
    $powerBankFile = QrCodeExporter::giftCardsFile(Gift::PowerBank);
    $expectedTexts = fn (Gift $gift) => QrCode::where('gift', $gift)->orderBy('id')->pluck('code')->map(fn ($code) => "YR-{$code}")->all();

    expect($tvFile)->toBe('cards/43-inch-smart-tv-cards.pdf')
        ->and($powerBankFile)->toBe('cards/power-bank-cards.pdf')
        ->and(array_keys($files))->toContain($tvFile, $powerBankFile, QrCodeExporter::TRY_AGAIN_CARD_FILE)
        ->and(cardTexts($files[$tvFile]))->toBe($expectedTexts(Gift::SmartTv))
        ->and(cardTexts($files[$powerBankFile]))->toBe($expectedTexts(Gift::PowerBank))
        ->and(cardTexts($files[QrCodeExporter::TRY_AGAIN_CARD_FILE]))->toBe(['YR-MERRYXMAS']) // one card, the shared code
        ->and($files['README.txt'])->toContain('READY-TO-PRINT CARDS')
        ->and($files['README.txt'])->toContain("{$tvFile}\n     2 pages: one card per 43-inch Smart TV package.")
        ->and($files['README.txt'])->toContain("{$powerBankFile}\n     3 pages: one card per Power Bank package.");

    // No temporary card PDFs left behind.
    expect(glob(storage_path('app/private/cards-*.pdf')))->toBe([]);
})->skip(! is_file(__DIR__.'/../../../resources/print/yara-qr-card-placeholder.pdf'), 'Card artwork PDF is not in this checkout.');

it('leaves out the PDF for a gift without any codes', function () {
    generateCodes(smartTvs: 3, powerBanks: 0);

    $files = zipFiles(app(QrCodeExporter::class)->toZip());

    expect(array_keys($files))->toContain(QrCodeExporter::giftCardsFile(Gift::SmartTv))
        ->not->toContain(QrCodeExporter::giftCardsFile(Gift::PowerBank))
        ->and($files['README.txt'])->not->toContain('Power Bank');
})->skip(! is_file(__DIR__.'/../../../resources/print/yara-qr-card-placeholder.pdf'), 'Card artwork PDF is not in this checkout.');

it('cleans up if building the cards fails halfway', function () {
    generateCodes(smartTvs: 2, powerBanks: 2);
    config(['promo.card.code_text.font' => '/nowhere/font.json']); // fails on the first gift card

    expect(fn () => app(QrCodeExporter::class)->toZip())->toThrow(RuntimeException::class, 'Card font not found');

    // Neither the finished card PDFs nor the half-written ZIP are left behind.
    expect(glob(storage_path('app/private/cards-*.pdf')))->toBe([])
        ->and(glob(storage_path('app/private/qr-export-*.zip')))->toBe([]);
})->skip(! is_file(__DIR__.'/../../../resources/print/yara-qr-card-placeholder.pdf'), 'Card artwork PDF is not in this checkout.');

it('points the shared try-again QR at the try-again page', function () {
    config(['promo.qr_base_url' => 'https://promo.example.com/']);

    expect(QrCode::tryAgainUrl())->toBe('https://promo.example.com/try-again');
});
