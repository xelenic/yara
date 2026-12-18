{{--
    Screen 2: "Enter Lucky Draw".
    After scanning a card the code is already known ($resultUrl). Arriving from
    the home page there is no code yet, so people type the one printed on their card.
--}}
<x-layouts.lucky-draw title="Enter Lucky Draw">
    <p class="mt-[10cqw] animate-rise-in text-center font-title text-[6.2cqw] leading-tight font-semibold [animation-delay:0.3s]">
        Enter for a chance to win a prize.
    </p>

    @if ($resultUrl)
        <x-lucky.button :href="$resultUrl" variant="white" size="lg" primary data-draw class="mt-[5cqw] w-[72cqw] animate-pop-in [animation-delay:0.5s]">
            Enter Lucky Draw
        </x-lucky.button>
    @else
        <form
            method="POST"
            action="{{ route('redeem.search') }}"
            class="mt-[4cqw] flex w-full animate-rise-in flex-col items-center [animation-delay:0.4s]"
            novalidate
            onsubmit="this.querySelector('button').disabled = true"
        >
            @csrf

            <label for="code" class="text-center text-[4.6cqw] leading-tight">
                Type the code printed at the bottom right of your card
            </label>
            <input
                id="code"
                name="code"
                type="text"
                value="{{ old('code') }}"
                placeholder="{{ config('promo.card.code_text.prefix') }}XXXXXXXXXXXX"
                autocomplete="off"
                autocapitalize="characters"
                spellcheck="false"
                required
                @error('code') aria-invalid="true" aria-errormessage="code-error" @enderror
                @class([
                    'mt-[2.5cqw] w-[78cqw] rounded-full border-[0.6cqw] bg-white px-[5cqw] py-[2.6cqw] text-center font-title text-[5.2cqw] font-bold tracking-wide text-navy uppercase shadow-inner transition duration-200 placeholder:font-sans placeholder:font-normal placeholder:text-stone-400 focus:scale-[1.02] focus:ring-[1cqw] focus:ring-sky/50 focus:outline-none',
                    'border-sky' => ! $errors->has('code'),
                    'animate-shake border-red-600 [animation-delay:0.5s]' => $errors->has('code'),
                ])
            >
            @error('code')
                <p id="code-error" role="alert" class="mt-[2cqw] w-[82cqw] animate-pop-in rounded-[3cqw] bg-white px-[3cqw] py-[1.5cqw] text-center text-[4.4cqw] text-navy ring-[0.4cqw] ring-red-600/70">
                    {{ $message }}
                </p>
            @enderror

            <x-lucky.button variant="white" size="lg" primary class="mt-[4cqw] w-[72cqw]">Enter Lucky Draw</x-lucky.button>
        </form>
    @endif

    <p class="mt-[4cqw] animate-rise-in text-center text-[5cqw] [animation-delay:0.7s]">
        One entry per card.
    </p>

    <div class="mt-[7cqw] animate-pop-in [animation-delay:0.85s]">
        <x-lucky.bubble class="w-[40cqw] animate-float [animation-delay:1.6s]">
            <img src="{{ \App\Support\LuckyDrawImage::url('gift-box') }}" alt="" width="300" height="300" class="h-auto w-[54%] drop-shadow-[0_2cqw_2cqw_rgba(0,0,0,0.3)]">
        </x-lucky.bubble>
    </div>

    @if ($resultUrl)
        {{-- "Drawing your entry…": a short moment of suspense before the result. --}}
        <div id="drawing" class="fixed inset-0 z-50 hidden flex-col items-center justify-center bg-navy/95 backdrop-blur-sm" role="status" aria-live="polite">
            <div class="@container w-full max-w-[480px] text-center">
                <img src="{{ \App\Support\LuckyDrawImage::url('logo-white') }}" alt="" class="lucky-drawing-logo mx-auto h-auto w-[60cqw] drop-shadow-[0_2cqw_3cqw_rgba(0,0,0,0.25)]">
                <p class="lucky-drawing-text mt-[6cqw] font-title text-[7.2cqw] font-bold text-white">Drawing your entry</p>
            </div>
        </div>

        <script>
            (() => {
                const overlay = document.getElementById('drawing');
                const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                document.querySelector('[data-draw]').addEventListener('click', (event) => {
                    if (reduceMotion || event.metaKey || event.ctrlKey || event.shiftKey) return;
                    event.preventDefault();
                    const href = event.currentTarget.href; // only set while the click is being handled
                    overlay.classList.replace('hidden', 'flex');
                    setTimeout(() => { window.location.href = href; }, 1400);
                });

                // Coming back with the browser's Back button: don't keep showing the overlay.
                window.addEventListener('pageshow', () => overlay.classList.replace('flex', 'hidden'));
            })();
        </script>
    @endif
</x-layouts.lucky-draw>
