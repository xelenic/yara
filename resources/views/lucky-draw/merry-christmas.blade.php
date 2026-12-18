{{--
    Screen 3 after scanning a gift card: a Christmas greeting to end on.
    The message is a placeholder until Yara sends its own wording.
--}}
<x-layouts.lucky-draw title="Merry Christmas" center>
    <x-lucky.panel class="min-h-[112cqw] w-[86cqw] animate-pop-in [animation-delay:0.2s]">
        <h1 class="mt-[1cqw] font-title text-[10cqw] leading-[1.02] font-bold text-navy">Merry<br>Christmas!</h1>

        <p class="mt-[5cqw] text-[4.8cqw] leading-snug text-balance">
            From all of us at {{ config('promo.brand') }}, thank you for celebrating with us. Wishing you and your loved ones a joyful Christmas and a happy New Year!
        </p>

        <img
            src="{{ \App\Support\LuckyDrawImage::url('tree') }}"
            alt=""
            width="900"
            height="900"
            class="mt-[4cqw] h-auto w-[30cqw] animate-rise-in [animation-delay:0.6s]"
        >

        <div class="mt-auto pt-[5cqw]">
            <x-lucky.button :href="route('home')" data-close variant="navy" primary class="w-[52cqw] animate-rise-in [animation-delay:0.8s]">Close</x-lucky.button>
        </div>
    </x-lucky.panel>

    <script>
        // Browsers only let a page close a tab that a script opened. Where
        // closing isn't allowed, "Close" carries on to the menu.
        document.querySelector('[data-close]').addEventListener('click', () => window.close());
    </script>
</x-layouts.lucky-draw>
