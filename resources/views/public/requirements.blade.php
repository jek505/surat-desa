<x-layouts.app title="Syarat surat">
    <p class="eyebrow text-stempel">Sebelum mengajukan</p>
    <h1 class="mt-1 text-[34px] leading-tight font-extrabold tracking-[-0.03em]">Syarat surat</h1>
    <p class="mt-2 text-[15px] leading-relaxed text-muted">Siapkan data berikut sebelum mengajukan. Semua surat memerlukan data diri orang yang dibuatkan surat (nama, NIK, tempat/tanggal lahir, jenis kelamin, agama, status perkawinan, pekerjaan, alamat) dan keperluan surat.</p>
    <div class="mt-6 space-y-4">
        @foreach ($types as $type)
            <article id="jenis-{{ $type->code }}" class="card scroll-mt-24 p-5">
                <div class="flex flex-wrap items-center gap-3.5">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-[13px] bg-brand-100 text-brand-700"><x-icon :name="'surat-'.$type->code" class="size-[26px]" stroke-width="1.8" /></span>
                    <h2 class="min-w-0 flex-1 text-lg font-extrabold">{{ $type->name }}</h2>
                    <span class="kode text-sm font-normal text-brand-700">± {{ $type->estimated_days }} hari kerja</span>
                </div>
                @if ($type->description)
                    <p class="mt-1 text-sm text-muted">{{ $type->description }}</p>
                @endif
                @if ($type->fields->isNotEmpty())
                    <p class="mt-3 text-sm font-medium">Data tambahan:</p>
                    <ul class="mt-1 list-inside list-disc text-sm text-muted">
                        @foreach ($type->fields as $field)
                            <li>{{ $field->label }}@unless ($field->is_required) (opsional)@endunless</li>
                        @endforeach
                    </ul>
                @endif
                <p class="mt-3 text-sm font-medium">Berkas pendukung:</p>
                @if ($type->needs_attachments && $type->requirements->isNotEmpty())
                    <ul class="mt-1 list-inside list-disc text-sm text-muted">
                        @foreach ($type->requirements as $req)
                            <li>{{ $req->name }} {{ $req->is_required ? '(wajib)' : '(bila ada)' }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-1 text-xs text-muted">Format JPG, PNG, atau PDF, maksimal 2 MB.</p>
                @else
                    <p class="mt-1 text-sm text-muted">Tidak perlu berkas.</p>
                @endif
            </article>
        @endforeach
    </div>
</x-layouts.app>
