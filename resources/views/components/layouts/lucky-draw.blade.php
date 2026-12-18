@props([
    'title' => null,
    // Gift stacks in the bottom corners (the menu, screen 1).
    'gifts' => false,
    // Room kept clear at the bottom for the footer (and the gifts, when shown).
    'bottom' => null,
    // Centre the content in the space below the logo (screens with a single panel).
    'center' => false,
])

@php
    use App\Support\LuckyDrawImage;

    // Baubles hanging from the navy band, either side of the logo:
    // [image, left edge, width, swing delay], in % of the screen width.
    $baubles = [
        ['bauble-sky-long', 2, 10, '-1.4s'],
        ['bauble-white-small', 13, 9, '0s'],
        ['bauble-orange', 76, 12, '-0.7s'],
        ['bauble-cream-small', 89, 9, '-2.1s'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        {{-- Claim pages are personal; keep them out of search engines. --}}
        <meta name="robots" content="noindex, nofollow">
        <meta name="theme-color" content="#114376">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
        <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        <title>{{ $title ? $title.' · ' : '' }}{{ config('promo.name') }}</title>

        <link rel="preload" as="image" href="{{ LuckyDrawImage::url('logo-white') }}">
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    {{-- Outside the phone-width column (tablets, desktop) the page stays a deep navy. --}}
    <body class="lucky min-h-svh bg-navy-deep font-sans text-navy antialiased">
        <div class="@container relative mx-auto flex min-h-svh w-full max-w-[480px] flex-col overflow-hidden bg-cream shadow-2xl shadow-black/40">
            {{-- Navy band with the white (secondary) logo, as the brand guide pairs them, and snow drifting down. --}}
            <header class="relative overflow-hidden bg-navy pt-[8cqw] pb-[6cqw] text-center">
                <div class="lucky-snow" aria-hidden="true"></div>
                <div class="absolute inset-x-0 bottom-0 h-[0.8cqw] bg-orange" aria-hidden="true"></div>

                <a href="{{ session('lucky_draw.menu', route('home')) }}" class="relative mx-auto block w-[42cqw] animate-drop-in transition-transform duration-300 hover:scale-[1.03] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-sky">
                    <img
                        src="{{ LuckyDrawImage::url('logo-white') }}"
                        alt="{{ config('promo.brand') }}"
                        width="1200"
                        height="475"
                        class="h-auto w-full"
                    >
                </a>
                <p class="relative mt-[2.4cqw] animate-rise-in font-title text-[3.4cqw] leading-none font-semibold tracking-[0.24em] text-sky uppercase [animation-delay:0.3s]">
                    {{ config('promo.tagline') }}
                </p>
            </header>

            {{-- Baubles hang in the band's corners, clear of the logo and tagline, and swing gently. --}}
            <div class="pointer-events-none absolute inset-x-0 top-0 z-20" aria-hidden="true">
                @foreach ($baubles as [$image, $left, $width, $delay])
                    <img
                        src="{{ LuckyDrawImage::url($image) }}"
                        alt=""
                        class="absolute top-0 h-auto origin-top animate-swing drop-shadow-[0_2cqw_2cqw_rgba(0,0,0,0.18)]"
                        style="left: {{ $left }}%; width: {{ $width }}%; animation-delay: {{ $delay }}"
                    >
                @endforeach
            </div>

            <main @class([
                'relative z-10 flex flex-1 flex-col items-center px-[6cqw] pt-[3cqw]',
                'justify-center' => $center,
                $bottom ?? ($gifts ? 'pb-[36cqw]' : 'pb-[14cqw]'),
            ])>
                {{ $slot }}
            </main>

            @if ($gifts)
                <img src="{{ LuckyDrawImage::url('gifts-left') }}" alt="" width="640" height="600" class="pointer-events-none absolute bottom-0 left-0 h-auto w-[34cqw] animate-rise-in [animation-delay:0.6s]" aria-hidden="true">
                <img src="{{ LuckyDrawImage::url('gifts-right') }}" alt="" width="640" height="600" class="pointer-events-none absolute right-0 bottom-0 h-auto w-[34cqw] animate-rise-in [animation-delay:0.7s]" aria-hidden="true">
            @endif

            <footer class="relative z-10 pb-[5cqw] text-center font-sans text-[2.9cqw] text-navy/80">
                {{ config('promo.copyright') }}
            </footer>
        </div>
    </body>
</html>
