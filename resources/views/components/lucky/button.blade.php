@props([
    // A link when set; otherwise a button (submit by default).
    'href' => null,
    'type' => 'submit',
    // On the navy page: white (main action), sky (other actions), outline (small "Back" link).
    // Inside a white panel: navy.
    'variant' => 'sky',
    // Size: lg (menu's main button), md (most buttons), sm (small buttons inside panels), xs ("Back").
    'size' => 'md',
    // Main call to action: glows softly and shines now and then, to draw the eye.
    'primary' => false,
])

@php
    $colors = [
        'navy' => 'bg-navy text-white shadow-[0_1cqw_2cqw_rgba(0,0,0,0.18)] hover:bg-navy-light',
        'sky' => 'bg-sky text-navy shadow-[0_1cqw_2cqw_rgba(0,0,0,0.12)] hover:bg-[#97c7ea]',
        'white' => 'bg-white text-navy shadow-[0_1cqw_2cqw_rgba(0,0,0,0.15)] hover:bg-cream',
        'outline' => 'border-[0.4cqw] border-white/80 bg-transparent text-white hover:bg-white/10',
    ][$variant];

    $sizes = [
        'lg' => 'px-[5cqw] py-[3cqw] text-[5.4cqw]',
        'md' => 'px-[5cqw] py-[2.2cqw] text-[4.3cqw]',
        'sm' => 'px-[5cqw] py-[1.9cqw] text-[4cqw]',
        'xs' => 'px-[3cqw] py-[0.6cqw] text-[3.5cqw]',
    ][$size];

    // Hover (on devices that can hover): lift, grow a little, shine sweeps across. Tap: press in.
    // Labels stay on one line.
    $classes = "group relative inline-flex shrink-0 items-center justify-center gap-[1.5cqw] overflow-hidden rounded-full text-center font-title leading-none font-bold whitespace-nowrap {$colors} {$sizes} "
        .'transition duration-200 ease-out hover:-translate-y-[0.8cqw] hover:scale-[1.03] active:translate-y-0 active:scale-[0.95] '
        .'focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-orange '
        .'disabled:pointer-events-none disabled:opacity-70'
        .($primary ? ' lucky-shine-idle animate-glow' : '');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
@endif
    <span class="relative">{{ $slot }}</span>
    <span class="lucky-shine" aria-hidden="true"></span>
@if ($href)
    </a>
@else
    </button>
@endif
