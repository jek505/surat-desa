@php
    $isKades = auth()->user()->role === \App\Enums\Role::Kades;
@endphp
<x-layouts.staff title="Antrean TTD & pengambilan">
    {{-- Menunggu tanda tangan: kartu bercentang, nyaman di HP Kepala Desa --}}
    <section x-data="{ dipilih: [], semua: @js($requests->pluck('id')->map(fn ($id) => (string) $id)->values()) }">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold">Menunggu tanda tangan <span class="kode text-muted">({{ $requests->count() }})</span></h2>
                <p class="mt-0.5 max-w-2xl text-sm text-muted">
                    {{ $isKades
                        ? 'Setelah surat ditandatangani dan distempel, tandai di sini agar warga tahu suratnya siap diambil.'
                        : 'Cetak, bawa ke Kepala Desa, lalu tandai setelah ditandatangani dan distempel.' }}
                </p>
            </div>
            @if ($requests->isNotEmpty())
                <button type="button" class="btn-secondary btn-sm" @click="dipilih = dipilih.length === semua.length ? [] : [...semua]"
                    x-text="dipilih.length === semua.length ? 'Batalkan pilihan' : 'Pilih semua ({{ $requests->count() }})'">Pilih semua</button>
            @endif
        </div>

        <form method="POST" action="{{ route('staff.signatures.sign') }}" class="mt-4">
            @csrf
            @error('ids')<p class="mb-3 rounded-xl bg-bahaya-50 px-4 py-2.5 text-sm font-semibold text-bahaya-800">{{ $message }}</p>@enderror
            <div class="grid gap-2.5 md:grid-cols-2 2xl:grid-cols-3">
                @forelse ($requests as $r)
                    <label class="flex cursor-pointer items-start gap-3 rounded-2xl border-2 bg-white p-4 transition has-checked:border-brand-700 has-checked:bg-brand-50" :class="dipilih.includes('{{ $r->id }}') ? '' : 'border-line'">
                        <input type="checkbox" name="ids[]" value="{{ $r->id }}" x-model="dipilih" class="mt-1 size-5 shrink-0 accent-brand-700">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-700"><x-icon :name="'surat-'.$r->letterType->code" stroke-width="1.8" /></span>
                        <span class="min-w-0 flex-1">
                            <strong class="block leading-snug">{{ $r->letterType->name }}</strong>
                            <span class="block truncate text-sm">{{ $r->subject_name }}</span>
                            <span class="kode mt-1 block truncate text-xs text-muted">{{ $r->letter?->number ?? 'belum bernomor' }}</span>
                        </span>
                        <a href="{{ route('staff.requests.show', $r) }}" class="link shrink-0 text-xs" @click.stop>Detail</a>
                    </label>
                @empty
                    <div class="card col-span-full flex items-center gap-4 p-6">
                        <span class="flex size-12 items-center justify-center rounded-full bg-brand-50 text-brand-700"><x-icon name="check-double" class="size-6" /></span>
                        <div><p class="font-semibold">Tidak ada surat yang menunggu tanda tangan.</p><p class="text-sm text-muted">Surat yang sudah disetujui akan muncul di sini.</p></div>
                    </div>
                @endforelse
            </div>

            @if ($requests->isNotEmpty())
                <div class="pb-safe sticky bottom-0 z-20 -mx-4 mt-4 border-t border-line bg-page/95 px-4 pt-3 backdrop-blur sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0">
                    <button class="btn-primary min-h-13 w-full text-base sm:w-auto" :disabled="dipilih.length === 0" :class="dipilih.length === 0 && 'opacity-50'">
                        <x-icon name="signature" class="size-5" />
                        <span x-text="dipilih.length ? 'Tandai ' + dipilih.length + ' surat sudah ditandatangani' : 'Pilih surat yang sudah ditandatangani'">Tandai sudah ditandatangani</span>
                    </button>
                </div>
            @endif
        </form>
    </section>

    {{-- Siap diambil --}}
    <section class="mt-10">
        <h2 class="text-lg font-bold">Siap diambil <span class="kode text-muted">({{ $ready->count() }})</span></h2>
        <p class="mt-0.5 max-w-2xl text-sm text-muted">Tekan <strong>Kabari</strong> untuk mengirim WhatsApp bahwa surat siap. Saat warga datang, cocokkan kode pengajuan lalu catat penyerahan. Boleh diwakilkan keluarga.</p>

        <div class="card mt-4 divide-y divide-line">
            @forelse ($ready as $r)
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3.5 sm:px-5">
                    <span class="kode rounded-lg bg-stempel-50 px-2.5 py-1 text-sm text-stempel-700">{{ $r->code }}</span>
                    <span class="min-w-0 flex-1">
                        <strong class="block truncate">{{ $r->subject_name }}</strong>
                        <span class="block truncate text-sm text-muted">{{ $r->letterType->name }} · siap {{ $r->updated_at->diffForHumans() }}</span>
                    </span>
                    <span class="flex shrink-0 gap-2">
                        @if ($r->user)
                            <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" class="btn-wa btn-sm"><x-icon-wa /> Kabari</a>
                        @endif
                        @unless ($isKades)
                            <a href="{{ route('staff.requests.show', $r) }}#serahkan" class="btn-secondary btn-sm">Serahkan</a>
                        @endunless
                    </span>
                </div>
            @empty
                <p class="px-5 py-6 text-sm text-muted">Belum ada surat yang siap diambil.</p>
            @endforelse
        </div>
    </section>
</x-layouts.staff>
