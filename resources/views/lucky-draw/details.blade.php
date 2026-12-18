{{--
    Screen 1 after scanning a gift card: the winner's name and contact number.
    "Continue" claims the gift and reveals its Yara House number (screen 2).
--}}
<x-layouts.lucky-draw title="Your details" center>
    <x-lucky.panel class="min-h-[112cqw] w-[86cqw] animate-pop-in [animation-delay:0.2s]">
        <form
            method="POST"
            action="{{ route('redeem.store', $code) }}"
            class="flex w-full flex-1 flex-col text-left"
            novalidate
            onsubmit="this.querySelector('button[type=submit]').disabled = true"
        >
            @csrf

            <div class="mt-[4cqw] space-y-[9cqw]">
                @foreach ([
                    ['name', 'Name', 'text', 'name', null],
                    ['phone', 'Contact Number', 'tel', 'tel', '07X XXX XXXX'],
                ] as [$field, $label, $type, $autocomplete, $placeholder])
                    <div class="animate-rise-in" style="animation-delay: {{ 0.4 + $loop->index * 0.12 }}s">
                        <label for="{{ $field }}" class="block font-title text-[5.6cqw] leading-none font-bold tracking-[0.08em] text-navy uppercase">{{ $label }}</label>
                        <input
                            id="{{ $field }}"
                            name="{{ $field }}"
                            type="{{ $type }}"
                            value="{{ old($field) }}"
                            autocomplete="{{ $autocomplete }}"
                            @if ($type === 'tel') inputmode="tel" @endif
                            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                            required
                            @error($field) aria-invalid="true" aria-errormessage="{{ $field }}-error" @enderror
                            @class([
                                'mt-[2cqw] w-full rounded-none border-b-[0.7cqw] bg-transparent px-[1cqw] py-[1.8cqw] text-[5.4cqw] text-stone-900 transition-colors duration-200 placeholder:text-stone-400 focus:border-sky focus:bg-sky/15 focus:outline-none',
                                'border-navy' => ! $errors->has($field),
                                'animate-shake border-red-600 [animation-delay:0.6s]' => $errors->has($field),
                            ])
                        >
                        @error($field)
                            <p id="{{ $field }}-error" class="mt-[1.5cqw] text-[3.8cqw] leading-tight font-semibold text-navy"><span class="mr-[1cqw] inline-block size-[2.2cqw] rounded-full bg-red-600 align-middle" aria-hidden="true"></span>{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

            <p class="mt-[8cqw] text-center text-[3.6cqw] leading-snug text-navy/80">
                By continuing, you agree to the campaign
                <a href="{{ route('lucky.terms') }}" target="_blank" rel="noopener" class="font-semibold underline underline-offset-2 hover:text-navy-light">Terms &amp; Conditions</a>.
            </p>

            <div class="mt-auto flex justify-center pt-[6cqw]">
                <x-lucky.button variant="navy" primary class="w-[52cqw] animate-rise-in [animation-delay:0.7s]">Continue</x-lucky.button>
            </div>
        </form>
    </x-lucky.panel>
</x-layouts.lucky-draw>
