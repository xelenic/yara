<?php

namespace App\Http\Controllers;

use App\Actions\ClaimGift;
use App\Exceptions\GiftAlreadyClaimed;
use App\Http\Requests\ClaimDetailsRequest;
use App\Models\QrCode;
use App\Models\TryAgainScan;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The lucky draw screens people see after scanning the QR card in their pack.
 *
 *   Gift card (/r/{code}):        1 name and contact number → 2 congratulations, Yara House {n} → 3 Merry Christmas
 *   Try-again card (/try-again):  menu → enter lucky draw → thanks for joining in
 *   No card (/):                  menu → type the code on the card → one of the above
 */
class LuckyDrawController extends Controller
{
    private const MENU = 'lucky_draw.menu';

    // ---- Home (no card scanned) ---------------------------------------------

    public function home(Request $request): View
    {
        return $this->menu($request, route('lucky.enter-code'));
    }

    /** Screen 2 without a code: people type the code printed on their card. */
    public function enterCode(): View
    {
        return view('lucky-draw.draw', ['resultUrl' => null]);
    }

    public function search(Request $request): RedirectResponse
    {
        $request->validate(
            ['code' => ['required', 'string', 'max:40']],
            ['code.required' => 'Please enter the code printed on your card.'],
        );

        if (QrCode::isTypedTryAgainCode($request->string('code'))) {
            TryAgainScan::record();
            $request->session()->put(self::MENU, route('redeem.try-again'));

            return redirect()->route('lucky.try-again.result');
        }

        $qrCode = QrCode::findTyped($request->string('code'));

        if ($qrCode === null) {
            return back()
                ->withInput()
                ->withErrors(['code' => "We couldn't find this code. Please check it against your card and try again."]);
        }

        $qrCode->recordScan();

        return redirect()->route('redeem.show', $qrCode->code);
    }

    // ---- Try-again card (every pack without a gift) -------------------------

    /**
     * Screen 1 for the try-again card: where its QR code points.
     *
     * Every visit straight from the QR code is counted. Coming back from
     * another page of the site ("Back to Menu") or reopening the menu for
     * the How to Join pop-up is the same person, so it isn't.
     */
    public function tryAgainMenu(Request $request): View
    {
        if (! $this->cameFromThisSite($request) && ! $request->boolean('how-to-join')) {
            TryAgainScan::record();
        }

        return $this->menu($request, route('lucky.try-again.draw'));
    }

    public function tryAgainDraw(): View
    {
        return view('lucky-draw.draw', ['resultUrl' => route('lucky.try-again.result')]);
    }

    /** Screen 7. */
    public function tryAgainResult(): View
    {
        return view('lucky-draw.not-won', ['menuUrl' => route('redeem.try-again')]);
    }

    // ---- Gift cards (each has its own code) ---------------------------------

    /**
     * Where a gift card's QR code points: screen 1, the winner's name and
     * contact number. Once they've claimed it, the same card takes them
     * straight back to their Yara House number.
     *
     * Every visit straight from the QR code is counted. Coming back from
     * another page of the site (a form with a mistake, the Terms &
     * Conditions) is the same person, so it isn't.
     */
    public function giftCard(Request $request, string $code): View|RedirectResponse
    {
        $qrCode = $this->qrCode($code);

        if ($this->claimedHere($request, $qrCode)) {
            return redirect()->route('lucky.result', $qrCode->code);
        }

        if (! $this->cameFromThisSite($request)) {
            $qrCode->recordScan();
        }

        if ($qrCode->claim !== null) {
            return $this->alreadyClaimed($qrCode);
        }

        // "Back to Menu" on the Terms & Conditions returns to this form.
        $request->session()->put(self::MENU, route('redeem.show', $qrCode->code));

        return view('lucky-draw.details', ['code' => $qrCode->code]);
    }

    /** "Continue" on screen 1: the gift is claimed. */
    public function store(ClaimDetailsRequest $request, ClaimGift $claimGift, string $code): RedirectResponse
    {
        $qrCode = $this->qrCode($code);

        try {
            $claim = $claimGift->handle(
                $qrCode,
                [...$request->details(), 'email' => null, 'nic' => null],
                $request->ip(),
                $request->userAgent(),
            );
        } catch (GiftAlreadyClaimed) {
            return redirect()->route('lucky.result', $qrCode->code);
        }

        $request->session()->put($this->claimKey($qrCode), $claim->reference);

        return redirect()->route('lucky.result', $qrCode->code);
    }

    /** Screen 2: which Yara House holds the winner's gift. */
    public function giftResult(Request $request, string $code): View|RedirectResponse
    {
        $qrCode = $this->qrCode($code);

        if ($this->claimedHere($request, $qrCode)) {
            return view('lucky-draw.prize', ['houseNumber' => $qrCode->house_number, 'code' => $qrCode->code]);
        }

        if ($qrCode->claim !== null) {
            return $this->alreadyClaimed($qrCode);
        }

        return redirect()->route('redeem.show', $qrCode->code);
    }

    /** Screen 3. */
    public function merryChristmas(Request $request, string $code): View|RedirectResponse
    {
        $qrCode = $this->qrCode($code);

        if (! $this->claimedHere($request, $qrCode)) {
            return redirect()->route('redeem.show', $qrCode->code);
        }

        return view('lucky-draw.merry-christmas');
    }

    // ---- Menu information pages ---------------------------------------------

    /**
     * "Campaign Details" is the How to Join pop-up on the menu. The menu opens
     * it in place; this address (for links and browsers without JavaScript)
     * shows the menu the person came from with the pop-up already open.
     */
    public function campaign(Request $request): RedirectResponse
    {
        $menu = $request->session()->get(self::MENU, route('home'));

        return redirect()->to($menu.'?how-to-join=1');
    }

    public function terms(Request $request): View
    {
        return view('lucky-draw.terms', [
            'menuUrl' => $request->session()->get(self::MENU, route('home')),
        ]);
    }

    public function winners(Request $request): View
    {
        return $this->message($request, 'Winners Gallery', [
            'Our winners will be celebrated here after the campaign. Check back soon!',
        ]);
    }

    // ---- Helpers --------------------------------------------------------------

    /** Screen 1; remembers it so "Back to Menu" on later screens returns here. */
    private function menu(Request $request, string $claimUrl): View
    {
        $request->session()->put(self::MENU, $request->url());

        return view('lucky-draw.menu', ['claimUrl' => $claimUrl]);
    }

    /**
     * @param  list<string>  $paragraphs
     */
    private function message(Request $request, string $title, array $paragraphs): View
    {
        return view('lucky-draw.message', [
            'title' => $title,
            'paragraphs' => $paragraphs,
            'menuUrl' => $request->session()->get(self::MENU, route('home')),
        ]);
    }

    private function alreadyClaimed(QrCode $qrCode): View
    {
        // Never show the winner's details to anyone else.
        return view('lucky-draw.message', [
            'title' => 'Already Claimed',
            'paragraphs' => [
                'The prize on this card was claimed on '.$qrCode->claim->created_at->format('j F Y').'.',
                'Each card can only be used once. If you claimed it yourself, our team will contact you.',
            ],
            'menuUrl' => route('home'),
        ]);
    }

    /** The gift card for this code, or the "code not found" screen. */
    private function qrCode(string $code): QrCode
    {
        $qrCode = QrCode::query()->where('code', strtoupper($code))->first();

        if ($qrCode === null) {
            throw new HttpResponseException(response()->view('lucky-draw.message', [
                'title' => "We couldn't find this code",
                'paragraphs' => [
                    'Please scan the QR card inside your '.config('promo.product').' again.',
                    'If it still doesn\'t work, tap "Claim Your Prize" on the menu and type the code printed on your card.',
                ],
                'menuUrl' => route('home'),
            ], 404));
        }

        return $qrCode;
    }

    /**
     * Whether the person followed a link on this site to get here. Scanning
     * a QR code opens the page without a referring page from this site.
     */
    private function cameFromThisSite(Request $request): bool
    {
        $referer = (string) $request->headers->get('referer');

        return $referer !== '' && parse_url($referer, PHP_URL_HOST) === $request->getHost();
    }

    private function claimedHere(Request $request, QrCode $qrCode): bool
    {
        $claim = $qrCode->claim;

        return $claim !== null && $request->session()->get($this->claimKey($qrCode)) === $claim->reference;
    }

    private function claimKey(QrCode $qrCode): string
    {
        return "claimed_gifts.{$qrCode->getKey()}";
    }
}
