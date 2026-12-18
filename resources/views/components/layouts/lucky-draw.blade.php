{{--
    Every lucky draw screen, in the look of Yara's "Good Fortune" poster: navy
    all over, white palm fronds in the top-left and bottom-right corners, and
    light blue waves along the bottom.
--}}
@props([
    'title' => null,
    // Centre the content in the space below the logo (screens with a single panel).
    'center' => false,
])

@php
    use App\Support\LuckyDrawImage;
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
    {{-- Outside the phone-width column (tablets, desktop) the page stays a deep navy.
         Buttons glow light blue: an orange halo turns muddy on navy. --}}
    <body class="lucky min-h-svh bg-navy-deep font-sans text-white antialiased">
        <div class="@container relative mx-auto flex min-h-svh w-full max-w-[480px] flex-col overflow-hidden bg-navy shadow-2xl shadow-black/40 [--lucky-glow:132_187_228]">
            {{-- Behind everything: palm fronds swaying gently in two corners, and the waves. --}}
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <img src="{{ LuckyDrawImage::url('palm-frond') }}" alt="" width="330" height="330" class="absolute -top-[4cqw] -left-[6cqw] h-auto w-[31cqw] origin-top-left animate-sway">
                {{-- The same frond turned around, so it grows from the bottom-right corner. --}}
                <div class="absolute right-[-4cqw] bottom-[5cqw] w-[33cqw] rotate-180">
                    <img src="{{ LuckyDrawImage::url('palm-frond') }}" alt="" width="330" height="330" class="h-auto w-full origin-top-left animate-sway [animation-delay:-3.5s]">
                </div>
                <img src="{{ LuckyDrawImage::url('wave') }}" alt="" width="400" height="90" class="absolute inset-x-0 bottom-0 h-auto w-full">
            </div>

            {{-- The white logo with the tagline in an outlined pill, as on the poster. --}}
            <header class="relative z-10 pt-[9cqw] pb-[2cqw] text-center">
                <a href="{{ session('lucky_draw.menu', route('home')) }}" class="relative mx-auto block w-[40cqw] animate-drop-in transition-transform duration-300 hover:scale-[1.03] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-sky">
                    <img
                        src="{{ LuckyDrawImage::url('logo-white') }}"
                        alt="{{ config('promo.brand') }}"
                        width="1200"
                        height="475"
                        class="h-auto w-full"
                    >
                </a>
                <p class="mt-[3.5cqw] inline-block animate-rise-in rounded-full border-[0.45cqw] border-white/90 px-[6cqw] py-[1.6cqw] text-[3.6cqw] leading-none font-medium tracking-[0.14em] text-white uppercase [animation-delay:0.3s]">
                    {{ config('promo.tagline') }}
                </p>
            </header>

            <main @class([
                'relative z-10 flex flex-1 flex-col items-center px-[6cqw] pt-[3cqw] pb-[14cqw]',
                'justify-center' => $center,
            ])>
                {{ $slot }}
            </main>

            {{-- On the waves. --}}
            <footer class="relative z-10 pb-[4cqw] text-center font-sans text-[2.9cqw] font-medium text-navy/80">
                {{ config('promo.copyright') }}
            </footer>
        </div>
    </body>
</html>
