{{--
    Screen 2 after scanning a gift card: the win. The prize itself stays a
    surprise: the winner is told which numbered house (drawer) at Yara House
    holds their gift.
--}}
@php
    $houseShape = '[clip-path:polygon(50%_0,100%_32%,100%_100%,0_100%,0_32%)]';
@endphp

<x-layouts.lucky-draw title="Congratulations!" center>
    <x-lucky.panel class="min-h-[112cqw] w-[86cqw] animate-pop-in [animation-delay:0.2s]">
        <h1 class="font-title text-[6.4cqw] leading-none font-bold text-navy uppercase">Congratulations!</h1>

        <p class="mt-[5cqw] text-[4.3cqw] font-semibold tracking-[0.12em] uppercase">Your gift awaits in</p>

        {{-- A little house with the number on it, edged in light blue. --}}
        <div class="relative mt-[3cqw] w-[54cqw] animate-pop-in drop-shadow-[0_1.5cqw_2cqw_rgba(0,0,0,0.18)] [animation-delay:0.5s]">
            <div class="absolute inset-0 bg-sky {{ $houseShape }}" aria-hidden="true"></div>
            <p class="relative m-[1.3cqw] flex flex-col items-center bg-navy px-[4cqw] pt-[12cqw] pb-[4cqw] text-white {{ $houseShape }}">
                <span class="font-title text-[4.4cqw] leading-none font-bold tracking-[0.14em] whitespace-nowrap text-sky uppercase">Yara House</span>
                <span class="mt-[1cqw] font-title text-[21cqw] leading-none font-bold">{{ $houseNumber }}</span>
            </p>
        </div>

        <p class="mt-[5cqw] text-[4.3cqw] leading-snug font-semibold text-balance uppercase">This is your chance to open your winning drawer!</p>

        <div class="mt-auto pt-[6cqw]">
            <x-lucky.button :href="route('lucky.merry-christmas', $code)" variant="navy" primary class="w-[52cqw] animate-rise-in [animation-delay:0.9s]">Continue</x-lucky.button>
        </div>
    </x-lucky.panel>

    <x-lucky.confetti />
</x-layouts.lucky-draw>
