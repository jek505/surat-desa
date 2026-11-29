<x-layouts.staff title="Jenis surat baru" :kepala="false">
    <a href="{{ route('staff.letter-types.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold no-underline hover:text-ink"><x-icon name="arrow-left" class="size-4" stroke-width="2.2" />Jenis surat</a>
    <h1 class="mt-2.5 text-[28px] leading-tight font-extrabold tracking-[-0.02em]">Jenis surat baru</h1>
    <form method="POST" action="{{ route('staff.letter-types.store') }}" class="mt-5 flex max-w-[760px] flex-col gap-4 rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
        @csrf
        @include('staff.letter-types._details')
        <p class="text-sm text-muted">Setelah disimpan, Anda diarahkan untuk mengunggah template Word.</p>
        <button class="tekan min-h-[46px] self-start rounded-[10px] bg-brand-700 px-[18px] text-[15px] font-bold text-white hover:bg-brand-800">Simpan dan unggah template</button>
    </form>
</x-layouts.staff>
