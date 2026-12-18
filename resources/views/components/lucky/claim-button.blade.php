{{--
    "Claim your Prize", the one button on the menu. A ring of light runs round
    its edge, ripples spread out behind it, sparkles twinkle around it, the
    gift wiggles now and then and the arrow points the way.
--}}
@props(['href'])

@php
    // Sparkles round the button: [left, top, size, delay, colour], in cqw from its top-left corner.
    $sparkles = [
        [-3, -5, 6, '0s', '#ffffff'],
        [9, 14, 4, '1.1s', '#84bbe4'],
        [68, -7, 5, '0.6s', '#84bbe4'],
        [79, 11, 6.5, '1.6s', '#ffffff'],
        [36, -9, 4, '1.9s', '#ffffff'],
        [52, 17, 4.5, '0.9s', '#c6e0f4'],
    ];
@endphp

<div {{ $attributes->class('relative w-[82cqw]') }}>
    <span class="lucky-claim-ripple" aria-hidden="true"></span>
    <span class="lucky-claim-ripple [animation-delay:1.3s]" aria-hidden="true"></span>

    <a
        href="{{ $href }}"
        class="lucky-claim-ring group relative z-10 block rounded-full p-[1.2cqw] shadow-[0_2.5cqw_5cqw_rgba(0,0,0,0.35),0_0_5cqw_rgba(132,187,228,0.45)] transition duration-200 ease-out hover:-translate-y-[0.8cqw] hover:scale-[1.03] focus-visible:outline-3 focus-visible:outline-offset-4 focus-visible:outline-white active:translate-y-0 active:scale-[0.95]"
    >
        <span class="lucky-shine-idle relative flex items-center justify-center gap-[2.6cqw] overflow-hidden rounded-full bg-[linear-gradient(180deg,#ffffff_0%,#e6f2fb_100%)] px-[4cqw] py-[3.6cqw] font-title text-[6.4cqw] leading-none font-bold whitespace-nowrap text-navy">
            {{-- A light blue gift with a navy ribbon, which shows up on the white button. --}}
            <svg viewBox="0 0 32 32" class="size-[8cqw] shrink-0 animate-wiggle" aria-hidden="true">
                <rect x="4" y="14" width="24" height="15" rx="2" fill="#84bbe4"/>
                <rect x="2.5" y="9.5" width="27" height="6" rx="1.5" fill="#84bbe4"/>
                <rect x="4" y="15.5" width="24" height="1.6" fill="#000" fill-opacity=".12"/>
                <rect x="14" y="9.5" width="4" height="19.5" fill="#114376"/>
                <path d="M16 9.5C11 3 5.5 4.6 8 8.4c1.4 1.6 5 1.4 8 1.1Z" fill="#114376"/>
                <path d="M16 9.5C21 3 26.5 4.6 24 8.4c-1.4 1.6-5 1.4-8 1.1Z" fill="#114376"/>
            </svg>
            <span class="relative">{{ $slot }}</span>
            <svg viewBox="0 0 24 24" class="size-[4.8cqw] shrink-0 animate-nudge" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 5l7 7-7 7"/>
            </svg>
            <span class="lucky-shine" aria-hidden="true"></span>
        </span>
    </a>

    @foreach ($sparkles as [$left, $top, $size, $delay, $colour])
        <svg viewBox="0 0 24 24" class="pointer-events-none absolute z-20 animate-twinkle" style="left: {{ $left }}cqw; top: {{ $top }}cqw; width: {{ $size }}cqw; animation-delay: {{ $delay }}" aria-hidden="true">
            <path d="M12 0C13 8 16 11 24 12C16 13 13 16 12 24C11 16 8 13 0 12C8 11 11 8 12 0Z" fill="{{ $colour }}"/>
        </svg>
    @endforeach
</div>
