{{-- Mockup "2 · Isi data" + langkah pratinjau sebelum dikirim. Juga dipakai untuk memperbaiki pengajuan. --}}
@php
    use App\Enums\Relationship;
    use App\Services\DocumentRenderer;
    use Illuminate\Support\Str;

    $renderer = app(DocumentRenderer::class);
    $templateBlocks = $renderer->previewBlocks($type->currentVersion);
    $staticValues = $renderer->staticPreviewValues($type);

    $user = auth()->user();
    $editing = (bool) $letterRequest;
    $personFields = ['name', 'nik', 'birth_place', 'birth_date', 'gender', 'religion', 'occupation', 'marital_status', 'nationality', 'address'];
    $hasInput = $editing || old('name') !== null || ! empty($prefill);
    $initial = collect($personFields)->mapWithKeys(fn ($f) => [$f => old($f, $prefill[$f] ?? ($f === 'nationality' ? 'WNI' : ''))])->all();

    $selfPerson = $persons->first(fn ($p) => $p->relationship === Relationship::Self);
    $self = $selfPerson
        ? ['data' => $selfPerson->toPersonData(), 'complete' => $selfPerson->isComplete()]
        : ['data' => ['name' => $user->name, 'nik' => $user->nik], 'complete' => false];
    $saved = $persons->reject(fn ($p) => $p->relationship === Relationship::Self)->map(fn ($p) => [
        'id' => $p->id, 'name' => $p->name, 'relation' => Str::lower($p->relationship->label()),
        'relationship' => $p->relationship->value, 'complete' => $p->isComplete(), 'data' => $p->toPersonData(),
    ])->values();

    $relationship = old('relationship', $prefill['relationship'] ?? 'self');
    $untuk = $relationship === 'self' ? 'self' : 'other';
    $back = $editing ? route('citizen.requests.show', $letterRequest) : route('citizen.requests.choose');
    $fieldMeta = $type->fields->map(fn ($f) => ['key' => $f->key, 'label' => $f->label])->values();
    $existing = $editing ? $letterRequest->attachments->keyBy('letter_type_requirement_id') : collect();
    $inputClass = 'block w-full rounded-xl border-[1.5px] border-line-strong bg-white px-3.5 py-[13px] text-[17px] text-ink placeholder:text-[#7D8983] focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
    $labelClass = 'flex flex-col gap-1.5 text-[15px] font-semibold';
@endphp
<x-layouts.warga :title="$editing ? 'Perbaiki pengajuan' : $type->name">
    <x-slot:kepala>
        <header class="border-b-[1.5px] border-line bg-white">
            <div class="mx-auto max-w-[560px] px-[18px] py-3.5">
                <div x-show="$store.form.tahap === 'isi'">
                    <a href="{{ $back }}" class="inline-flex min-h-8 items-center gap-1.5 text-sm font-semibold text-brand-700 no-underline hover:text-ink">
                        <x-icon name="arrow-left" class="size-4" stroke-width="2.2" />{{ $editing ? 'Kembali' : 'Ganti jenis surat' }}
                    </a>
                    <p class="mt-1.5 font-mono text-[13px] text-muted uppercase">{{ $editing ? 'Perbaiki pengajuan' : 'Langkah 2 dari 3' }}</p>
                </div>
                <div x-show="$store.form.tahap === 'pratinjau'" x-cloak>
                    <button type="button" @click="$store.form.tahap = 'isi'" class="inline-flex min-h-8 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-ink">
                        <x-icon name="arrow-left" class="size-4" stroke-width="2.2" />Ubah isian
                    </button>
                    <p class="mt-1.5 font-mono text-[13px] text-muted uppercase">{{ $editing ? 'Perbaiki pengajuan' : 'Langkah 2 dari 3' }} · Pratinjau</p>
                </div>
                <h1 class="mt-0.5 text-[22px] font-extrabold tracking-[-0.02em]">{{ $type->name }}</h1>
                @unless ($editing)
                    <p class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-brand-700" x-show="$store.form.tahap === 'isi'">
                        <x-icon name="check" class="size-3.5" stroke-width="2.4" />Isian tersimpan otomatis di HP ini
                    </p>
                @endunless
            </div>
        </header>
    </x-slot:kepala>

    <form method="POST" enctype="multipart/form-data" id="letter-form" novalidate
        action="{{ $editing ? route('citizen.requests.update', $letterRequest) : route('citizen.requests.store', $type) }}"
        x-data="formSurat(@js([
            'editing' => $editing,
            'untuk' => $untuk,
            'self' => $self,
            'saved' => $saved,
            'pilih' => $untuk === 'other' ? 'baru' : null,
            'relationship' => $relationship,
            'person' => $initial,
            'periksa' => $editing || old('name') !== null,
            'hasInput' => $hasInput,
            'draftKey' => $editing ? null : 'surat-desa:draf:'.$user->id.':'.$type->code,
            'fields' => $fieldMeta,
            'staticValues' => $staticValues,
        ]))"
        @lanjut.window="lanjut()" @input="simpanDraf()" @submit="hapusDraf()"
        class="contents">
        @csrf
        @if ($editing) @method('PUT') @endif

        {{-- ================= Langkah isi ================= --}}
        <div x-show="$store.form.tahap === 'isi'" class="flex flex-col gap-[18px]">
            @error('limit')<div class="rounded-xl bg-bahaya-50 p-3 text-sm font-semibold text-bahaya-800" role="alert">{{ $message }}</div>@enderror

            @if ($editing && $letterRequest->revision_note)
                <div class="rounded-2xl bg-kuning-50 p-4 text-kuning-900">
                    <p class="flex items-center gap-2 text-[15px] font-extrabold"><x-icon name="edit" class="size-4" stroke-width="2" />Catatan petugas</p>
                    <p class="mt-1 text-sm leading-normal whitespace-pre-line text-[#3D3300]">{{ $letterRequest->revision_note }}</p>
                    @if ($letterRequest->expires_at)
                        <p class="mt-2 text-[13px]">Batas perbaikan: {{ $letterRequest->expires_at->translatedFormat('l, j F Y H.i') }}</p>
                    @endif
                </div>
            @endif

            @if ($editing)
                <p class="text-sm text-muted">Untuk <strong class="text-ink">{{ $letterRequest->subject_name }}</strong> · {{ Str::lower($letterRequest->relationship->label()) }}</p>
            @else
                <fieldset>
                    <legend class="text-[15px] font-bold">Surat ini untuk siapa?</legend>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <button type="button" @click="pakaiDiri()" :aria-pressed="untuk === 'self'"
                            class="tekan min-h-12 rounded-xl border-2 text-[15px] font-bold transition-colors"
                            :class="untuk === 'self' ? 'border-brand-700 bg-brand-700 text-white' : 'border-line bg-white text-ink hover:border-line-strong'">Saya sendiri</button>
                        <button type="button" @click="pakaiLain()" :aria-pressed="untuk === 'other'"
                            class="tekan min-h-12 rounded-xl border-2 text-[15px] font-bold transition-colors"
                            :class="untuk === 'other' ? 'border-brand-700 bg-brand-700 text-white' : 'border-line bg-white text-ink hover:border-line-strong'">Orang lain</button>
                    </div>
                </fieldset>

                <div x-show="untuk === 'other'" x-cloak class="buka flex flex-col gap-2">
                    <span class="text-sm font-semibold">{{ $saved->isNotEmpty() ? 'Pilih dari data keluarga' : 'Data keluarga masih kosong' }}</span>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="s in saved" :key="s.id">
                            <button type="button" @click="pilihOrang(s.id)" :aria-pressed="pilih === s.id"
                                class="tekan min-h-10 rounded-full border-[1.5px] px-3.5 text-sm font-semibold"
                                :class="pilih === s.id ? 'border-brand-700 bg-brand-700 text-white' : 'border-line-strong bg-white text-ink'"
                                x-text="s.name + ' · ' + s.relation"></button>
                        </template>
                        <button type="button" @click="pilihOrang('baru')" :aria-pressed="pilih === 'baru'"
                            class="tekan min-h-10 rounded-full border-[1.5px] border-dashed px-3.5 text-sm font-semibold"
                            :class="pilih === 'baru' ? 'border-brand-700 bg-brand-50 text-brand-700' : 'border-line-strong bg-white text-brand-700'">+ Orang baru</button>
                    </div>

                    <fieldset x-show="pilih === 'baru'" class="mt-1">
                        <legend class="text-sm font-semibold">Hubungan dengan Anda</legend>
                        <div class="mt-1.5 flex flex-wrap gap-2">
                            @foreach (Relationship::cases() as $rel)
                                @continue($rel === Relationship::Self)
                                <label class="cursor-pointer">
                                    <input type="radio" value="{{ $rel->value }}" x-model="relationship" :required="pilih === 'baru'" class="peer sr-only" data-label="Hubungan dengan Anda" name="_hubungan">
                                    <span class="flex min-h-10 items-center rounded-full border-[1.5px] border-line-strong bg-white px-3.5 text-sm font-semibold peer-checked:border-brand-700 peer-checked:bg-brand-700 peer-checked:text-white peer-focus-visible:outline-3 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-kuning">{{ $rel->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </div>
                <input type="hidden" name="relationship" :value="relationship">
            @endif

            {{-- Ringkasan data diri; "Periksa" membuka kolom lengkap --}}
            <div class="flex items-center gap-3 rounded-[14px] border-[1.5px] border-line bg-white px-4 py-3.5" x-show="! periksa">
                <span class="min-w-0 flex-1">
                    <span class="block text-[13px] text-muted">Data diri terisi otomatis</span>
                    <strong class="block truncate text-[15px]" x-text="person.name">{{ $initial['name'] }}</strong>
                    <span class="font-mono text-sm text-[#3B4740]" x-text="nikSamar()"></span>
                </span>
                <button type="button" @click="periksa = true" class="min-h-11 text-sm font-bold text-brand-700 hover:text-ink">Periksa</button>
            </div>

            <section data-data-diri x-show="periksa" x-cloak class="buka rounded-[14px] border-[1.5px] border-line bg-white p-4">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-[15px] font-extrabold">Data diri</h2>
                        <p class="text-[13px] text-muted">Sesuai KTP/KK orang yang dibuatkan surat.</p>
                    </div>
                    @unless ($editing)
                        <button type="button" x-show="person.name && person.nik && person.address" @click="if ($el.closest('section').querySelector(':invalid')) { $el.closest('form').reportValidity() } else { periksa = false }" class="min-h-9 shrink-0 text-sm font-bold text-brand-700 hover:text-ink">Tutup</button>
                    @endunless
                </div>
                @include('partials.data-diri-warga', ['v' => $initial, 'alpine' => true])
                @unless ($editing)
                    <input type="hidden" name="save_person" value="1" x-bind:disabled="untuk !== 'self'">
                    <label x-show="untuk === 'other' && pilih === 'baru'" class="mt-4 flex items-start gap-3 rounded-xl bg-kuning-50 p-3 text-sm">
                        <input type="checkbox" name="save_person" value="1" class="mt-0.5 size-5 accent-brand-700" x-bind:disabled="! (untuk === 'other' && pilih === 'baru')">
                        <span>Simpan data orang ini ke Data keluarga. <strong>Saya sudah mendapat izin</strong> dari yang bersangkutan untuk menyimpan datanya di akun saya.</span>
                    </label>
                @endunless
            </section>

            {{-- Kolom khusus jenis surat --}}
            @foreach ($type->fields as $field)
                @php $name = 'fields['.$field->key.']'; $value = old('fields.'.$field->key, $prefill['fields'][$field->key] ?? ''); $err = 'fields.'.$field->key; @endphp
                <label class="{{ $labelClass }}">
                    <span>{{ $field->label }}@unless ($field->is_required) <span class="rounded-full bg-[#E8ECE9] px-2 py-0.5 text-xs font-bold text-[#3B4740]">boleh dilewati</span>@endunless</span>
                    @if ($field->type === 'textarea')
                        <textarea name="{{ $name }}" rows="2" data-draf data-label="{{ $field->label }}" class="{{ $inputClass }} resize-y font-normal" @required($field->is_required)>{{ $value }}</textarea>
                    @else
                        <input name="{{ $name }}" type="{{ $field->type === 'date' ? 'date' : ($field->type === 'number' ? 'number' : 'text') }}" @if ($field->type === 'number') inputmode="numeric" @endif value="{{ $value }}" data-draf data-label="{{ $field->label }}"
                            class="{{ $inputClass }} {{ $field->type === 'number' ? 'font-mono' : 'font-normal' }}" @required($field->is_required)>
                    @endif
                    @error($err)<span class="text-[13px] font-semibold text-bahaya-800">{{ $message }}</span>@enderror
                </label>
            @endforeach

            <label class="{{ $labelClass }}">Keperluan
                <textarea name="purpose" rows="2" maxlength="255" data-draf data-label="Keperluan" required placeholder="Contoh: persyaratan melamar pekerjaan" class="{{ $inputClass }} resize-y font-normal">{{ old('purpose', $prefill['purpose'] ?? '') }}</textarea>
                @error('purpose')<span class="text-[13px] font-semibold text-bahaya-800">{{ $message }}</span>@enderror
            </label>

            {{-- Berkas pendukung --}}
            @if ($type->needs_attachments)
                @foreach ($type->requirements as $req)
                    @php $name = 'files['.$req->id.']'; $has = $existing->get($req->id); $wajib = $req->is_required && ! $has; @endphp
                    <div class="flex flex-col gap-2" x-data="berkas(2 * 1024 * 1024)">
                        <span class="text-[15px] font-semibold">{{ $req->name }}@unless ($req->is_required) <span class="rounded-full bg-[#E8ECE9] px-2 py-0.5 text-xs font-bold text-[#3B4740]">boleh dilewati</span>@endunless</span>
                        <input type="file" id="berkas-{{ $req->id }}" name="{{ $name }}" x-ref="input" accept=".jpg,.jpeg,.png,.pdf" class="sr-only" data-label="{{ $req->name }}" @change="pilih($event)" @required($wajib)>

                        <label for="berkas-{{ $req->id }}" x-show="! nama" class="zona flex min-h-[72px] cursor-pointer items-center gap-3 rounded-xl border-[1.5px] border-dashed border-line-strong bg-white p-3">
                            <span class="flex size-11 flex-none items-center justify-center rounded-lg bg-brand-200 text-brand-700"><x-icon name="upload" class="size-[22px]" stroke-width="2" /></span>
                            <span class="min-w-0 flex-1">
                                @if ($has)
                                    <span class="block truncate text-sm font-semibold">{{ $has->name }}</span>
                                    <span class="block text-xs text-muted">Sudah terkirim · ketuk untuk mengganti</span>
                                @else
                                    <span class="block text-sm font-bold text-brand-700">Pilih foto atau PDF</span>
                                    <span class="block text-xs text-muted">Dari galeri atau kamera HP</span>
                                @endif
                            </span>
                        </label>

                        <div x-show="nama" x-cloak class="foto-muncul flex items-center gap-3 rounded-xl border-[1.5px] border-line bg-white p-3">
                            <span class="flex size-11 flex-none items-center justify-center rounded-lg bg-brand-200 text-brand-700"><x-icon name="image" class="size-[22px]" stroke-width="2" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold" x-text="nama"></span>
                                <span class="mt-1.5 block h-1 overflow-hidden rounded-sm bg-[#E4E9E5]"><span class="isi-up block h-full w-full bg-brand-700"></span></span>
                                <span class="mt-1 block text-xs text-muted" x-text="'Siap dikirim · ' + ukuran"></span>
                            </span>
                            <button type="button" @click="kosongkan()" aria-label="Hapus berkas" class="flex size-11 flex-none items-center justify-center rounded-[10px] text-bahaya-800 hover:bg-bahaya-50"><x-icon name="trash" class="size-5" stroke-width="2" /></button>
                        </div>
                        <span x-show="galat" x-text="galat" x-cloak class="text-[13px] font-semibold text-bahaya-800" role="alert"></span>
                        @error('files.'.$req->id)<span class="text-[13px] font-semibold text-bahaya-800">{{ $message }}</span>@enderror
                    </div>
                @endforeach
                <span class="-mt-2.5 text-[13px] text-muted">JPG, PNG, atau PDF, paling besar 2 MB. Dihapus otomatis setelah surat selesai.</span>
            @endif

            <label class="{{ $labelClass }}">
                <span>Keterangan untuk petugas <span class="rounded-full bg-[#E8ECE9] px-2 py-0.5 text-xs font-bold text-[#3B4740]">boleh dilewati</span></span>
                <textarea name="notes" rows="2" maxlength="1000" data-draf class="{{ $inputClass }} resize-y font-normal">{{ old('notes', $prefill['notes'] ?? '') }}</textarea>
            </label>
        </div>

        {{-- ================= Langkah pratinjau ================= --}}
        <div x-show="$store.form.tahap === 'pratinjau'" x-cloak class="flex flex-col gap-4">
            <p class="text-[15px] leading-normal text-muted">Periksa sekali lagi. Bila ada yang salah, tekan <strong class="text-ink">Ubah isian</strong>.</p>
            <section aria-label="Pratinjau surat" class="hasil-muncul rounded-2xl border-[1.5px] border-line bg-white p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[15px] font-extrabold">Pratinjau</h2>
                    <span class="text-xs text-muted">Belum dikirim</span>
                </div>
                <x-surat-draf class="mt-2.5" tinggi="min-h-[250px]" :title="$type->name" :blocks="$templateBlocks" :live="true" alpine="draf()" />
                <p class="mt-2 text-[13px] text-muted">Nomor surat muncul setelah disetujui petugas.</p>
            </section>
            <template x-if="$store.form.tahap === 'pratinjau' && berkasDipilih().length">
                <p class="flex items-start gap-2 rounded-xl border-[1.5px] border-line bg-white px-4 py-3 text-sm"><x-icon name="paperclip" class="mt-0.5 size-4 shrink-0 text-brand-700" /><span x-text="'Berkas: ' + berkasDipilih().join(', ')"></span></p>
            </template>
        </div>
    </form>

    <x-slot:aksi>
        <button type="button" x-show="$store.form.tahap === 'isi'" @click="$dispatch('lanjut')"
            class="tekan flex min-h-[54px] w-full items-center justify-center gap-2 rounded-[14px] bg-brand-700 text-base font-bold text-white hover:bg-brand-800">
            Lanjut: lihat pratinjau<x-icon name="arrow-right" class="size-[18px]" stroke-width="2.2" />
        </button>
        <div x-show="$store.form.tahap === 'pratinjau'" x-cloak class="grid grid-cols-[auto_1fr] gap-2">
            <button type="button" @click="$store.form.tahap = 'isi'" class="tekan min-h-[54px] rounded-[14px] border-[1.5px] border-line-strong bg-white px-4 text-[15px] font-bold">Ubah isian</button>
            <button type="submit" form="letter-form" class="tekan flex min-h-[54px] items-center justify-center gap-2 rounded-[14px] bg-brand-700 text-base font-bold text-white hover:bg-brand-800">
                {{ $editing ? 'Kirim perbaikan' : 'Kirim pengajuan' }}<x-icon name="arrow-right" class="size-[18px]" stroke-width="2.2" />
            </button>
        </div>
    </x-slot:aksi>
</x-layouts.warga>
