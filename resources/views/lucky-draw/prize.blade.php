{{-- Screens 3 and 4: "Congrats! You won …". --}}
@php
    // Browsers wrap at hyphens: keep words like "WH-CH520" and "43-inch" on one line.
    $prizeName = collect(explode(' ', $gift->getLabel()))
        ->map(fn (string $word): string => str_contains($word, '-') ? '<span class="whitespace-nowrap">'.e($word).'</span>' : e($word))
        ->implode(' ');
@endphp
<x-layouts.lucky-draw :title="'You won '.$gift->getLabel()" center>
    <x-lucky.panel class="animate-pop-in [animation-delay:0.2s]">
        <img
            src="{{ \App\Support\LuckyDrawImage::url($gift->prizeImage()) }}"
            alt="{{ $gift->getLabel() }}"
            class="h-auto w-[56cqw] rounded-[2.4cqw] shadow-[0_1.5cqw_3cqw_rgba(0,0,0,0.18)]"
        >

        <h1 class="mt-[7cqw] font-title text-[7.2cqw] leading-none font-bold text-navy">Congrats!</h1>
        <p class="mt-[1.5cqw] text-[5.2cqw]">You won</p>
        <p class="mt-[2.5cqw] font-title text-[7.4cqw] leading-[1.1] font-bold text-balance text-navy">{!! $prizeName !!}</p>

        <x-lucky.button :href="route('lucky.details', $code)" variant="navy" size="sm" primary class="mt-[7cqw] animate-rise-in [animation-delay:0.9s]">
            Enter Contact Details
        </x-lucky.button>
    </x-lucky.panel>

    <x-lucky.confetti />
</x-layouts.lucky-draw>
