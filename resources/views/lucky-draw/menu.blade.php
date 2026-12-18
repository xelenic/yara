{{--
    The menu: where the try-again card points, and the home page. Only one
    button, "Claim your Prize", under a glass bubble with a gift inside.
--}}
<x-layouts.lucky-draw center>
    <div class="animate-pop-in [animation-delay:0.25s]">
        <x-lucky.bubble class="w-[58cqw] animate-float [animation-delay:1s]">
            <img src="{{ \App\Support\LuckyDrawImage::url('gift-box') }}" alt="" width="300" height="300" class="h-auto w-[54%] drop-shadow-[0_2cqw_2cqw_rgba(0,0,0,0.3)]">
        </x-lucky.bubble>
    </div>

    <x-lucky.claim-button :href="$claimUrl" class="mt-[12cqw] animate-pop-in [animation-delay:0.55s]">
        Claim your Prize
    </x-lucky.claim-button>

    {{-- Only opened by the /campaign address now; the menu has no button for it. --}}
    <x-lucky.how-to-join :open="request()->boolean('how-to-join')" />
</x-layouts.lucky-draw>
