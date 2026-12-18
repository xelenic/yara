{{--
    Campaign Terms & Conditions.
    PLACEHOLDER WORDING: replace it word for word with the client's approved
    text before launch. Names, dates and contacts come from config/promo.php.
--}}
@php
    $organiser = config('promo.organiser');
    $product = config('promo.product');
    $privacyUrl = config('promo.privacy_url');
    $supportContact = config('promo.support_contact');
@endphp

<x-layouts.lucky-draw title="Terms & Conditions">
    <div class="mt-[6cqw] w-[82cqw] animate-rise-in [animation-delay:0.2s]">
        <x-lucky.button :href="$menuUrl" variant="outline" size="xs">
            <span aria-hidden="true">&#8249;</span> Back
        </x-lucky.button>
    </div>

    <x-lucky.panel class="mt-[4cqw] w-[82cqw] animate-pop-in px-[5cqw] pt-[6cqw] pb-[2cqw] [animation-delay:0.3s]">
        <h1 class="font-title text-[4.4cqw] leading-tight font-bold text-navy">{{ config('promo.name') }}</h1>
        <p class="mt-[1cqw] text-[4.4cqw]">Terms &amp; Conditions</p>

        {{-- Only this text scrolls; the heading and Back stay in view. --}}
        <div class="lucky-scroll mt-[4cqw] w-full" tabindex="0" role="region" aria-label="Terms and Conditions text">
            <div class="space-y-[5cqw] pr-[2.5cqw] pb-[10cqw] text-left text-[3.6cqw] leading-[1.45]">
                <section>
                    <h2 class="font-title text-[3.5cqw] font-bold text-navy uppercase">1. Organiser and eligibility</h2>
                    <ol class="mt-[2cqw] space-y-[2.5cqw]">
                        <x-lucky.clause number="1.1">
                            The {{ config('promo.name') }} (the “Campaign”) is organised by {{ $organiser }} (the “Organiser”).
                        </x-lucky.clause>
                        <x-lucky.clause number="1.2">
                            The Campaign is open to residents of Sri Lanka who hold a valid National Identity Card (NIC) or passport. Participants under eighteen (18) need the written approval of a parent or guardian, to be provided to the Organiser on request.
                        </x-lucky.clause>
                    </ol>
                </section>

                <section>
                    <h2 class="font-title text-[3.5cqw] font-bold text-navy uppercase">2. Campaign Period</h2>
                    <ol class="mt-[2cqw] space-y-[2.5cqw]">
                        <x-lucky.clause number="2.1">
                            The Campaign opens on {{ config('promo.period.opens') }} and closes on {{ config('promo.period.closes') }}, Sri Lanka Standard Time (UTC+05:30). Entries must be submitted through the Campaign portal before the closing time. The Organiser may revise the Campaign Period at any time without prior notice. Submissions received after the Campaign Period are void.
                        </x-lucky.clause>
                    </ol>
                </section>

                <section>
                    <h2 class="font-title text-[3.5cqw] font-bold text-navy uppercase">3. How to Enter</h2>
                    <ol class="mt-[2cqw] space-y-[2.5cqw]">
                        <x-lucky.clause number="3.1">
                            During the Campaign Period, purchase an eligible {{ $product }} in Sri Lanka. Scan the QR code on the entry card inside the pack and follow the instructions on the Campaign portal.
                        </x-lucky.clause>
                        <x-lucky.clause number="3.2">
                            Only one entry per card is permitted. Keep the original entry card for verification if you win.
                        </x-lucky.clause>
                    </ol>
                </section>

                <section>
                    <h2 class="font-title text-[3.5cqw] font-bold text-navy uppercase">4. Results and Prize Claims</h2>
                    <ol class="mt-[2cqw] space-y-[2.5cqw]">
                        <x-lucky.clause number="4.1">
                            The portal shows your result immediately after you enter. If it shows “Thanks for joining in! This entry didn't win a prize.”, no prize was awarded for that entry. The same card cannot be used for another entry.
                        </x-lucky.clause>
                        <x-lucky.clause number="4.2">
                            If your card is a winning card, the portal will ask for your name and mobile number, then show the number of the Yara House drawer that holds your prize. Submit accurate details to claim your prize. The Organiser may contact you to verify your win and ask you to present the original entry card.
                        </x-lucky.clause>
                        <x-lucky.clause number="4.3">
                            Prizes will be dispatched to verified winners within seven working days of winner confirmation. Prizes cannot be exchanged for cash or for other items. Product warranties, where offered, are provided by the manufacturer or retailer under their own terms.
                        </x-lucky.clause>
                    </ol>
                </section>

                <section>
                    <h2 class="font-title text-[3.5cqw] font-bold text-navy uppercase">5. Personal Information and Enquiries</h2>
                    <ol class="mt-[2cqw] space-y-[2.5cqw]">
                        <x-lucky.clause number="5.1">
                            The Organiser uses the contact details submitted by winners only to verify claims, contact winners and arrange prize delivery.
                            @if (filled($privacyUrl))
                                For details on how your information is handled, see
                                <a href="{{ $privacyUrl }}" target="_blank" rel="noopener" class="break-all text-navy underline underline-offset-2">{{ $privacyUrl }}</a>.
                            @endif
                        </x-lucky.clause>
                        @if (filled($supportContact))
                            <x-lucky.clause number="5.2">
                                For Campaign enquiries, contact
                                <a href="tel:{{ preg_replace('/[^\d+]/', '', $supportContact) }}" class="whitespace-nowrap text-navy underline underline-offset-2">{{ $supportContact }}</a>.
                            </x-lucky.clause>
                        @endif
                    </ol>
                </section>
            </div>
        </div>
    </x-lucky.panel>
</x-layouts.lucky-draw>
