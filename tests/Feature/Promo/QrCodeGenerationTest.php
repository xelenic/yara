<?php

use App\Enums\Gift;
use App\Models\QrCode;
use App\Services\QrCodeExporter;
use App\Services\QrCodeGenerator;
use setasign\Fpdi\PdfParser\PdfParser;
use setasign\Fpdi\PdfParser\StreamReader;
use setasign\Fpdi\PdfReader\PdfReader;

/** Smart TVs get houses 1, 2, …; power banks the numbers after them. */
function generateCodes(int $smartTvs = 200, int $powerBanks = 200): int
{
    $houses = fn (int $from, int $count): array => $count > 0 ? range($from, $from + $count - 1) : [];

    return app(QrCodeGenerator::class)->generate([
        Gift::SmartTv->value => $houses(1, $smartTvs),
        Gift::PowerBank->value => $houses($smartTvs + 1, $powerBanks),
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

it('gives each code one of its gift\'s Yara House numbers, every house exactly once', function () {
    app(QrCodeGenerator::class)->generate([
        Gift::SmartTv->value => [17],
        Gift::GalaxyTab->value => [4, 23],
    ]);

    expect(QrCode::where('gift', Gift::SmartTv)->pluck('house_number')->all())->toBe([17])
        ->and(QrCode::where('gift', Gift::GalaxyTab)->orderBy('house_number')->pluck('house_number')->all())->toBe([4, 23]);
});

it('rejects missing, invalid or repeated house numbers', function (array $gifts, string $message) {
    expect(fn () => app(QrCodeGenerator::class)->generate($gifts))
        ->toThrow(InvalidArgumentException::class, $message);

    expect(QrCode::count())->toBe(0);
})->with([
    'no gifts at all' => [['smart_tv' => [], 'power_bank' => []], 'Enter at least one gift'],
    'house zero' => [['smart_tv' => [0]], 'whole numbers from 1'],
    'one house for two gifts' => [['smart_tv' => [11], 'power_bank' => [2, 11]], 'House 11 is given more than once'],
    'unknown gift' => [['grand_prize' => [1]], 'Unknown gift'],
]);

it('reads house numbers as the team types them', function (?string $input, array $houses) {
    expect(QrCodeGenerator::parseHouseNumbers($input))->toBe($houses);
})->with([
    ['4, 23', [4, 23]],
    ['4,23', [4, 23]],
    [' 17 ', [17]],
    ['', []],
    [null, []],
]);

it('refuses house numbers it can\'t read', function (string $input) {
    expect(fn () => QrCodeGenerator::parseHouseNumbers($input))
        ->toThrow(InvalidArgumentException::class, "Can't read house numbers");
})->with(['four', '4;23', '4,', '-1', '4.5']);

it('puts each of Yara\'s 25 gifts in its own house, numbered 1 to 25', function () {
    $houses = collect(Gift::cases())->flatMap(fn (Gift $gift): array => $gift->houseNumbers())->sort()->values()->all();

    expect($houses)->toBe(range(1, 25))
        ->and(Gift::AppleWatch->houseNumbers())->toBe([11])
        ->and(Gift::GalaxyTab->houseNumbers())->toBe([4, 23]);
});

it('can be run from the command line, using Yara\'s houses unless told otherwise', function () {
    $this->artisan('app:generate-qr-codes', ['--smart-tv' => '17,30'])
        ->expectsConfirmation('Generate these codes? This can only be done once.', 'yes')
        ->assertSuccessful();

    expect(QrCode::count())->toBe(26) // Yara's 25 gifts, with a second smart TV in house 30
        ->and(QrCode::where('gift', Gift::SmartTv)->orderBy('house_number')->pluck('house_number')->all())->toBe([17, 30])
        ->and(QrCode::where('gift', Gift::SonyHeadphones)->orderBy('house_number')->pluck('house_number')->all())->toBe([10, 15, 18, 22])
        ->and(QrCode::where('gift', Gift::JblGo)->count())->toBe(2);
});

it('stops on the command line when it can\'t read the house numbers', function () {
    $this->artisan('app:generate-qr-codes', ['--smart-tv' => 'seventeen'])
        ->expectsOutputToContain("Can't read house numbers")
        ->assertFailed();

    expect(QrCode::count())->toBe(0);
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

it('puts every gift card in one PDF, in serial order, without saying which gift each wins', function () {
    generateCodes(smartTvs: 2, powerBanks: 3);

    $files = zipFiles(app(QrCodeExporter::class)->toZip());

    $allCodes = QrCode::orderBy('id')->pluck('code')->map(fn ($code) => "YR-{$code}")->all();
    $cardFiles = array_values(array_filter(array_keys($files), fn (string $name) => str_starts_with($name, 'cards/')));

    expect($cardFiles)->toEqualCanonicalizing([QrCodeExporter::GIFT_CARDS_FILE, QrCodeExporter::TRY_AGAIN_CARD_FILE])
        ->and(cardTexts($files[QrCodeExporter::GIFT_CARDS_FILE]))->toBe($allCodes) // all 5, each once, serial order
        ->and(cardTexts($files[QrCodeExporter::TRY_AGAIN_CARD_FILE]))->toBe(['YR-MERRYXMAS']) // one card, the shared code
        ->and($files['README.txt'])->toContain('READY-TO-PRINT CARDS')
        ->and($files['README.txt'])->toContain("cards/gift-cards.pdf\n     5 pages: ALL the gift cards, one card per gift package, in serial order (YR-0001 to YR-0005).")
        ->and($files['README.txt'])->not->toContain('Smart TV')->not->toContain('Power Bank');

    // No temporary card PDFs left behind.
    expect(glob(storage_path('app/private/cards-*.pdf')))->toBe([]);
})->skip(! is_file(__DIR__.'/../../../resources/print/yara-qr-card-placeholder.pdf'), 'Card artwork PDF is not in this checkout.');

it('prints a card for every code it generated, even when a gift has none', function () {
    generateCodes(smartTvs: 3, powerBanks: 0);

    $files = zipFiles(app(QrCodeExporter::class)->toZip());

    expect(cardTexts($files[QrCodeExporter::GIFT_CARDS_FILE]))->toHaveCount(3)
        ->and($files['README.txt'])->toContain('3 pages: ALL the gift cards');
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
