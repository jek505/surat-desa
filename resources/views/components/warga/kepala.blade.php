{{-- Kepala halaman alur warga: tautan kembali, langkah (opsional), judul. --}}
@props(['back', 'backLabel' => 'Kembali', 'step' => null, 'title'])
<header {{ $attributes->merge(['class' => 'border-b-[1.5px] border-line bg-white']) }}>
    <div class="mx-auto max-w-[560px] px-[18px] pt-3.5 pb-4">
        <a href="{{ $back }}" class="inline-flex min-h-8 items-center gap-1.5 text-sm font-semibold text-brand-700 no-underline hover:text-ink">
            <x-icon name="arrow-left" class="size-4" stroke-width="2.2" />{{ $backLabel }}
        </a>
        @if ($step)
            <p class="mt-2 font-mono text-[13px] text-muted uppercase">{{ $step }}</p>
        @endif
        <h1 @class(['text-2xl font-extrabold tracking-[-0.02em]', 'mt-0.5' => $step, 'mt-2' => ! $step])>{{ $title }}</h1>
        {{ $slot }}
    </div>
</header>
