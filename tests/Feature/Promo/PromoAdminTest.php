<?php

use App\Enums\ClaimStatus;
use App\Enums\Gift;
use App\Filament\Resources\Claims\ClaimResource;
use App\Filament\Resources\Claims\Pages\EditClaim;
use App\Filament\Resources\Claims\Pages\ListClaims;
use App\Filament\Resources\QrCodes\Pages\ListQrCodes;
use App\Filament\Widgets\PromoStatsOverview;
use App\Models\Claim;
use App\Models\QrCode;
use App\Models\TryAgainScan;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

it('shows the promo pages to admins', function () {
    QrCode::factory()->count(3)->create();
    Claim::factory()->create();

    $this->get('/admin/qr-codes')->assertOk();
    $this->get('/admin/claims')->assertOk();
    $this->get('/admin/claims/'.Claim::first()->id.'/edit')->assertOk();
});

it('keeps non-admins out of the promo pages and downloads', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/admin/qr-codes')->assertForbidden();
    $this->get('/admin/claims')->assertForbidden();
    $this->get(URL::temporarySignedRoute('admin.qr-codes.export', now()->addMinute()))->assertForbidden();
    $this->get(URL::temporarySignedRoute('admin.claims.export', now()->addMinute()))->assertForbidden();
});

it('rejects unsigned download links', function () {
    $this->get('/admin/exports/qr-codes')->assertForbidden();
    $this->get('/admin/exports/claims')->assertForbidden();
});

it('generates QR codes from the admin panel, starting from Yara\'s houses', function () {
    Livewire::test(ListQrCodes::class)
        ->assertActionVisible('generate')
        ->assertActionHidden('export')
        ->callAction('generate', data: [
            Gift::PowerBank->value => '2, 16, 24, 26,27 ,28',
        ])
        ->assertNotified('28 gift QR codes generated'); // Yara's 25 gifts, with 3 more power banks

    expect(QrCode::count())->toBe(28)
        ->and(QrCode::where('gift', Gift::PowerBank)->orderBy('house_number')->pluck('house_number')->all())->toBe([2, 16, 24, 26, 27, 28])
        ->and(QrCode::where('gift', Gift::SmartTv)->pluck('house_number')->all())->toBe([17])
        ->and(QrCode::where('gift', Gift::GalaxyTab)->count())->toBe(2);

    // Once generated, the button disappears so codes can't be regenerated.
    Livewire::test(ListQrCodes::class)
        ->assertActionHidden('generate')
        ->assertActionVisible('export');
});

it('refuses house numbers it can\'t read, or one house for two gifts', function () {
    Livewire::test(ListQrCodes::class)
        ->callAction('generate', data: [Gift::SmartTv->value => 'the big one'])
        ->assertHasActionErrors([Gift::SmartTv->value => 'regex']);

    Livewire::test(ListQrCodes::class)
        ->callAction('generate', data: [Gift::SmartTv->value => '11']) // house 11 holds the Apple Watch
        ->assertNotified('QR codes were not generated');

    expect(QrCode::count())->toBe(0);
});

it('downloads the print ZIP', function () {
    QrCode::factory()->count(3)->create();

    $response = $this->get(URL::temporarySignedRoute('admin.qr-codes.export', now()->addMinute()));

    $response->assertOk()->assertDownload('qr-codes-for-print.zip');

    // deleteFileAfterSend() only fires on a real download, so clean up here.
    $file = $response->baseResponse->getFile()->getPathname();
    expect($file)->toBeFile();
    unlink($file);
});

it('lists QR codes and can filter by gift', function () {
    $tvs = QrCode::factory()->forGift(Gift::SmartTv)->count(2)->create();
    $powerBanks = QrCode::factory()->forGift(Gift::PowerBank)->count(3)->create();

    Livewire::test(ListQrCodes::class)
        ->assertCanSeeTableRecords($tvs->merge($powerBanks))
        ->filterTable('gift', Gift::SmartTv->value)
        ->assertCanSeeTableRecords($tvs)
        ->assertCanNotSeeTableRecords($powerBanks);
});

it('shows a gift QR code preview', function () {
    $qrCode = QrCode::factory()->create();

    Livewire::test(ListQrCodes::class)
        ->mountAction(TestAction::make('showQr')->table($qrCode))
        ->assertMountedActionModalSeeHtml('<svg style="width:100%;height:auto"')
        ->assertMountedActionModalSee($qrCode->url());
});

it('shows the shared try-again QR code and how often it was scanned', function () {
    $this->freezeTime();
    TryAgainScan::factory()->count(2)->create(['scanned_at' => now()->subDay()]);
    TryAgainScan::factory()->create();

    Livewire::test(ListQrCodes::class)
        ->mountAction('tryAgainQr')
        ->assertMountedActionModalSeeHtml('<svg style="width:100%;height:auto"')
        ->assertMountedActionModalSee(QrCode::tryAgainUrl())
        ->assertMountedActionModalSee('Scanned 3 times so far (1 today)');
});

it('lets admins update a claim\'s hand-over status and notes', function () {
    $claim = Claim::factory()->create();

    Livewire::test(EditClaim::class, ['record' => $claim->getRouteKey()])
        ->fillForm([
            'status' => ClaimStatus::PrizeSent->value,
            'notes' => 'Couriered on 20 Dec',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($claim->fresh())
        ->status->toBe(ClaimStatus::PrizeSent)
        ->notes->toBe('Couriered on 20 Dec');
});

it('lets admins add the winner\'s address and mark them as contacted', function () {
    $this->freezeSecond();
    $claim = Claim::factory()->create();

    expect($claim->fresh())->is_contacted->toBeFalse()->contacted_at->toBeNull();

    Livewire::test(EditClaim::class, ['record' => $claim->getRouteKey()])
        ->fillForm([
            'address' => "12 Galle Road\nColombo 03",
            'is_contacted' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($claim->fresh())
        ->address->toBe("12 Galle Road\nColombo 03")
        ->is_contacted->toBeTrue()
        ->contacted_at->toEqual(now());

    // Taking the mark off clears when they were contacted.
    Livewire::test(EditClaim::class, ['record' => $claim->getRouteKey()])
        ->fillForm(['is_contacted' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($claim->fresh())->is_contacted->toBeFalse()->contacted_at->toBeNull();
});

it('marks winners as contacted from the claims list and filters by it', function () {
    $this->freezeSecond();
    [$called, $waiting] = Claim::factory()->count(2)->create();

    Livewire::test(ListClaims::class)
        ->call('updateTableColumnState', 'is_contacted', (string) $called->getKey(), true)
        ->filterTable('is_contacted', true)
        ->assertCanSeeTableRecords([$called])
        ->assertCanNotSeeTableRecords([$waiting])
        ->filterTable('is_contacted', false)
        ->assertCanSeeTableRecords([$waiting])
        ->assertCanNotSeeTableRecords([$called]);

    expect($called->fresh())->is_contacted->toBeTrue()->contacted_at->toEqual(now());
});

it('does not allow claims to be created or deleted in the admin panel', function () {
    $claim = Claim::factory()->create();

    $this->get('/admin/claims/create')->assertNotFound();

    Livewire::test(EditClaim::class, ['record' => $claim->getRouteKey()])
        ->assertActionDoesNotExist('delete');
});

it('downloads claims as CSV, defusing spreadsheet formulas', function () {
    Claim::factory()->create(['name' => '=HYPERLINK("http://evil")', 'phone' => '+94771234567']);

    $response = $this->get(URL::temporarySignedRoute('admin.claims.export', now()->addMinute()));
    $csv = $response->streamedContent();

    $response->assertOk();
    expect($csv)->toContain("'=HYPERLINK")
        ->and($csv)->toContain(',+94771234567,');
});

it('includes the address and contacted mark in the CSV, even without an email', function () {
    $this->freezeSecond();
    $claim = Claim::factory()->create(['email' => null]);
    $claim->forceFill(['address' => '12 Galle Road, Colombo 03', 'is_contacted' => true])->save();

    $csv = $this->get(URL::temporarySignedRoute('admin.claims.export', now()->addMinute()))->streamedContent();
    $rows = array_map(str_getcsv(...), explode("\n", trim($csv)));
    $row = array_combine($rows[0], $rows[1]);

    expect($row)
        ->contacted->toBe('Yes')
        ->contacted_at->toBe(now()->toDateTimeString())
        ->address->toBe('12 Galle Road, Colombo 03')
        ->email->toBe('')
        ->yara_house->toBe((string) $claim->qrCode->house_number);
});

it('shows promo stats on the dashboard', function () {
    $this->freezeTime();
    QrCode::factory()->forGift(Gift::PowerBank)->count(3)->create(['scan_count' => 1]);
    QrCode::factory()->forGift(Gift::SmartTv)->count(2)->create();
    Claim::factory()->create(['qr_code_id' => QrCode::factory()->forGift(Gift::SmartTv)]);
    TryAgainScan::factory()->count(4)->create(['scanned_at' => now()->subDay()]);
    TryAgainScan::factory()->count(3)->create();

    Livewire::test(PromoStatsOverview::class)
        ->assertSee('Gift QR codes scanned')
        ->assertSee('3 / 6')
        ->assertSeeInOrder(['Try-again card scans', '7', '3 today'])
        ->assertSee('43-inch Smart TV')
        ->assertSee('1 / 3')
        ->assertSee('Waiting for hand-over');
});

it('shows the pending claims count in the navigation', function () {
    Claim::factory()->count(2)->create();
    Claim::factory()->create(['status' => ClaimStatus::Collected]);

    Livewire::test(ListClaims::class)->assertOk();

    expect(ClaimResource::getNavigationBadge())->toBe('2');
});
