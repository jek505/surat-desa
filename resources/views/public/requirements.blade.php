<x-layouts.app title="Syarat surat">
    <h1 class="text-2xl font-bold">Syarat surat</h1>
    <p class="mt-1 text-sm text-slate-600">Siapkan data berikut sebelum mengajukan. Semua surat memerlukan data diri orang yang dibuatkan surat (nama, NIK, tempat/tanggal lahir, jenis kelamin, agama, status perkawinan, pekerjaan, alamat) dan keperluan surat.</p>
    <div class="mt-6 space-y-4">
        @foreach ($types as $type)
            <article class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <h2 class="text-lg font-semibold">{{ $type->name }}</h2>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">± {{ $type->estimated_days }} hari kerja</span>
                </div>
                @if ($type->description)
                    <p class="mt-1 text-sm text-slate-600">{{ $type->description }}</p>
                @endif
                @if ($type->fields->isNotEmpty())
                    <p class="mt-3 text-sm font-medium">Data tambahan:</p>
                    <ul class="mt-1 list-inside list-disc text-sm text-slate-600">
                        @foreach ($type->fields as $field)
                            <li>{{ $field->label }}@unless ($field->is_required) (opsional)@endunless</li>
                        @endforeach
                    </ul>
                @endif
                <p class="mt-3 text-sm font-medium">Berkas pendukung:</p>
                @if ($type->needs_attachments && $type->requirements->isNotEmpty())
                    <ul class="mt-1 list-inside list-disc text-sm text-slate-600">
                        @foreach ($type->requirements as $req)
                            <li>{{ $req->name }} {{ $req->is_required ? '(wajib)' : '(bila ada)' }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-1 text-xs text-slate-500">Format JPG, PNG, atau PDF, maksimal 2 MB.</p>
                @else
                    <p class="mt-1 text-sm text-slate-600">Tidak perlu berkas.</p>
                @endif
            </article>
        @endforeach
    </div>
</x-layouts.app>
