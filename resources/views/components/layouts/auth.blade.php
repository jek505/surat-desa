{{-- Halaman masuk/daftar sesuai mockup: pita hijau dengan tombol kembali, tanpa menu dan footer. --}}
@props(['title', 'back', 'backLabel', 'sub' => null, 'pati' => null])
<x-layouts.base :title="$title">
    <div class="flex min-h-screen flex-col">
        <div @class(['bg-brand-700 text-white', 'px-6 pt-5' => $pati, 'px-6 pt-[18px] pb-[22px]' => ! $pati])>
            <div @class(['mx-auto flex max-w-[440px] justify-between', 'h-[150px] items-end' => $pati])>
                <div @class(['pb-[26px]' => $pati])>
                    <a href="{{ $back }}" class="inline-flex min-h-8 items-center gap-1.5 text-sm text-brand-200 hover:text-white"><x-icon name="arrow-left" class="size-4" />{{ $backLabel }}</a>
                    <h1 @class(['font-extrabold tracking-[-0.02em]', 'mt-3.5 text-[32px]' => $pati, 'mt-2.5 text-[28px]' => ! $pati])>{{ $title }}</h1>
                    @if ($sub)<p class="mt-1 text-sm text-brand-200">{{ $sub }}</p>@endif
                </div>
                @if ($pati)
                    <div class="-mb-[18px] w-[130px] shrink-0"><x-pati :pose="$pati" /></div>
                @endif
            </div>
        </div>
        <main id="isi" class="mx-auto flex w-full max-w-[440px] flex-1 flex-col px-6 pt-8 pb-6">
            @if (session()->hasAny(['success', 'error', 'warning']))
                <div class="mb-4"><x-flash /></div>
            @endif
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
