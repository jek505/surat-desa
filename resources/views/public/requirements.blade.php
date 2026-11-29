@php
    $umum = 'Nama, NIK, tempat dan tanggal lahir, jenis kelamin, agama, pekerjaan, alamat, keperluan.';
    $citizen = auth()->user()?->role === \App\Enums\Role::Warga;
@endphp
<x-layouts.app title="Syarat surat" :full="true">
    <div class="mx-auto max-w-[1248px] px-4 pt-10 pb-[72px] sm:px-6 sm:pt-12">
        <p class="eyebrow text-stempel">Sebelum mengajukan</p>
        <h1 class="mt-1.5 text-[34px] leading-tight font-extrabold tracking-[-0.03em] sm:text-[44px]">Syarat surat</h1>
        <p class="mt-3 max-w-[640px] text-[17px] leading-relaxed text-muted">Data diri diisi di formulir. Berkas hanya diminta untuk surat tertentu, dan foto KTP atau KK tidak pernah diminta.</p>

        <div class="mt-9 flex flex-wrap items-start gap-8">
            <nav aria-label="Daftar jenis surat" class="flex max-w-[260px] flex-[1_1_220px] flex-col gap-0.5 max-lg:hidden lg:sticky lg:top-24">
                @foreach ($types as $type)
                    <a href="#jenis-{{ $type->code }}" class="flex items-center gap-2.5 rounded-[10px] px-3 py-2.5 text-[15px] font-semibold text-ink hover:bg-white">
                        <x-icon :name="'surat-'.$type->code" class="size-[18px] shrink-0 text-brand-700" />{{ $type->name }}
                    </a>
                @endforeach
            </nav>

            <div class="flex min-w-0 flex-[999_1_560px] flex-col gap-4">
                @foreach ($types as $type)
                    @php
                        $data = $type->fields->isEmpty() ? $umum : $umum.' '.$type->fields->pluck('label')->map(fn ($l) => mb_strtolower(mb_substr($l, 0, 1)).mb_substr($l, 1))->join(', ', ', dan ').'.';
                        $berkas = $type->needs_attachments ? $type->requirements : collect();
                        $ajukan = $citizen ? route('citizen.requests.create', $type) : route('login');
                    @endphp
                    <article id="jenis-{{ $type->code }}" class="scroll-mt-24 rounded-2xl border-[1.5px] border-line bg-white p-5 sm:p-6">
                        <div class="flex flex-wrap items-center gap-3.5">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-[13px] bg-brand-100 text-brand-700"><x-icon :name="'surat-'.$type->code" class="size-[26px]" stroke-width="1.8" /></span>
                            <div class="min-w-[200px] flex-1">
                                <h2 class="text-[21px] leading-snug font-extrabold">{{ $type->name }}</h2>
                                @if ($type->description)<p class="mt-0.5 text-sm text-muted">{{ $type->description }}</p>@endif
                            </div>
                            <span class="kode text-sm font-normal text-brand-700">± {{ $type->estimated_days }} hari kerja</span>
                        </div>

                        <div class="mt-[18px] grid grid-cols-[repeat(auto-fit,minmax(240px,1fr))] gap-5">
                            <div>
                                <h3 class="text-[13px] font-bold tracking-[0.06em] text-muted uppercase">Data di formulir</h3>
                                <p class="mt-2 text-[15px] leading-relaxed">{{ $data }}</p>
                            </div>
                            <div>
                                <h3 class="text-[13px] font-bold tracking-[0.06em] text-muted uppercase">Berkas</h3>
                                @forelse ($berkas as $req)
                                    <p class="mt-2 flex items-start gap-2 text-[15px]">
                                        <x-icon name="paperclip" class="mt-0.5 size-4 shrink-0 text-brand-700" />
                                        <span>{{ $req->name }}
                                            <span class="ml-1 rounded-full px-2 py-0.5 text-xs font-bold {{ $req->is_required ? 'bg-kuning-50 text-kuning-900' : 'bg-[#E8ECE9] text-[#3B4740]' }}">{{ $req->is_required ? 'wajib' : 'boleh dilewati' }}</span>
                                        </span>
                                    </p>
                                @empty
                                    <p class="mt-2 flex items-center gap-2 text-[15px]"><x-icon name="check" class="size-4 text-brand-700" />Tidak perlu berkas</p>
                                @endforelse
                                @if ($berkas->isNotEmpty())
                                    <p class="mt-2 text-xs text-muted">Foto atau PDF, paling besar 2 MB. Dihapus otomatis setelah surat selesai.</p>
                                @endif
                            </div>
                        </div>

                        <a href="{{ $ajukan }}" class="mt-5 inline-flex min-h-11 items-center gap-2 rounded-[10px] bg-brand-700 px-[18px] text-[15px] font-bold text-white hover:bg-brand-800">Ajukan surat ini</a>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.app>
