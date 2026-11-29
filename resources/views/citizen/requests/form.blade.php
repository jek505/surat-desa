@php
    use App\Enums\Relationship;
    $editing = (bool) $letterRequest;
    $personFields = ['name', 'nik', 'birth_place', 'birth_date', 'gender', 'religion', 'occupation', 'marital_status', 'nationality', 'address'];
    $initial = collect($personFields)->mapWithKeys(fn ($f) => [$f => old($f, $prefill[$f] ?? ($f === 'nationality' ? 'WNI' : ''))])->all();
    $saved = $persons->map(fn ($p) => [
        'id' => $p->id, 'name' => $p->name, 'relation' => $p->relationship->label(),
        'relationship' => $p->relationship->value, 'complete' => $p->isComplete(), 'data' => $p->toPersonData(),
    ])->values();
    $autoPick = ! $editing && ! old('name') && empty($prefill);
    $back = $editing ? route('citizen.requests.show', $letterRequest) : route('citizen.requests.choose');
@endphp
<x-layouts.app :title="$editing ? 'Perbaiki pengajuan' : $type->name" :back="$back" :nav="false">
    <a href="{{ $back }}" class="link hidden items-center gap-1 text-sm sm:inline-flex"><x-icon name="arrow-left" class="size-4" /> {{ $editing ? 'Kembali' : 'Ganti jenis surat' }}</a>
    <div class="flex items-start gap-3 sm:mt-3">
        <span class="hidden size-12 shrink-0 items-center justify-center rounded-[13px] bg-brand-100 text-brand-700 sm:flex"><x-icon :name="'surat-'.$type->code" class="size-[26px]" stroke-width="1.8" /></span>
        <div class="min-w-0">
            <p class="eyebrow text-[13px] text-brand-700">{{ $editing ? 'Perbaiki pengajuan' : 'Langkah 2 dari 3' }}</p>
            <h1 class="mt-0.5 text-2xl font-extrabold leading-tight tracking-tight">{{ $type->name }}</h1>
        </div>
    </div>

    @if ($editing && $letterRequest->revision_note)
        <div class="mt-4 rounded-2xl border-l-4 border-kuning bg-kuning-50 p-4 text-sm text-kuning-900">
            <p class="flex items-center gap-2 font-semibold"><x-icon name="alert" /> Catatan dari petugas</p>
            <p class="mt-1 whitespace-pre-line">{{ $letterRequest->revision_note }}</p>
            <p class="mt-2 text-xs">Batas perbaikan: {{ $letterRequest->expires_at?->translatedFormat('l, j F Y H:i') }}</p>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data" id="letter-form"
        action="{{ $editing ? route('citizen.requests.update', $letterRequest) : route('citizen.requests.store', $type) }}"
        x-data="{
            saved: @js($saved),
            selected: @js($autoPick && $saved->isNotEmpty() ? (string) $saved->first()['id'] : ''),
            relationship: @js(old('relationship', $prefill['relationship'] ?? 'self')),
            person: @js($initial),
            pick(id) {
                this.selected = String(id);
                const p = this.saved.find(s => String(s.id) === this.selected);
                if (! p) {
                    this.person = { name: '', nik: '', birth_place: '', birth_date: '', gender: '', religion: '', occupation: '', marital_status: '', nationality: 'WNI', address: '' };
                    this.relationship = 'other';
                    return;
                }
                this.person = Object.assign({}, this.person, Object.fromEntries(Object.entries(p.data).map(([k, v]) => [k, v ?? ''])));
                this.relationship = p.relationship;
            },
        }"
        @if ($autoPick && $saved->isNotEmpty()) x-init="pick(selected)" @endif
        class="mt-5 space-y-4">
        @csrf
        @if ($editing) @method('PUT') @endif
        @error('limit')<div class="rounded-xl border border-bahaya/30 bg-bahaya-50 p-3 text-sm text-bahaya-800">{{ $message }}</div>@enderror

        <section class="card p-4 sm:p-5">
            <h2 class="flex items-center gap-2 font-semibold"><span class="flex size-6 items-center justify-center rounded-full bg-brand-700 text-xs text-white">1</span> Surat ini untuk siapa?</h2>
            @unless ($editing)
                @if ($saved->isNotEmpty())
                    <div class="mt-4 space-y-2">
                        <template x-for="s in saved" :key="s.id">
                            <label class="choice">
                                <input type="radio" name="_person" class="size-4 accent-brand-700" :value="s.id" :checked="selected === String(s.id)" @change="pick(s.id)">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 font-bold text-brand-800" x-text="s.name.charAt(0)"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-medium" x-text="s.name"></span>
                                    <span class="block text-xs text-muted" x-text="s.relation + (s.complete ? '' : ' · data belum lengkap')"></span>
                                </span>
                            </label>
                        </template>
                        <label class="choice">
                            <input type="radio" name="_person" class="size-4 accent-brand-700" value="" :checked="selected === ''" @change="pick('')">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-page text-muted"><x-icon name="plus" class="size-4" /></span>
                            <span class="font-medium">Orang lain (isi manual)</span>
                        </label>
                    </div>
                @endif

                <fieldset class="mt-4">
                    <legend class="label">Hubungan dengan Anda <span class="text-bahaya">*</span></legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (Relationship::cases() as $rel)
                            <label class="pill">
                                <input type="radio" name="relationship" value="{{ $rel->value }}" x-model="relationship" class="sr-only" required data-required-message="Pilih hubungan orang ini dengan Anda.">
                                {{ $rel->label() }}
                            </label>
                        @endforeach
                    </div>
                    @error('relationship')<p class="mt-1 text-xs text-bahaya">{{ $message }}</p>@enderror
                </fieldset>
            @else
                <p class="mt-2 text-sm text-muted">Hubungan dengan pemilik akun: <strong>{{ $letterRequest->relationship->label() }}</strong></p>
            @endunless
        </section>

        <section class="card p-4 sm:p-5">
            <h2 class="flex items-center gap-2 font-semibold"><span class="flex size-6 items-center justify-center rounded-full bg-brand-700 text-xs text-white">2</span> Data diri</h2>
            <p class="mb-4 mt-1 text-sm text-muted">Isi sesuai KTP/KK orang yang dibuatkan surat.</p>
            @include('partials.person-fields', ['v' => $initial, 'alpine' => true])
            @unless ($editing)
                <label class="mt-4 flex items-start gap-3 rounded-xl p-3 text-sm" :class="relationship === 'self' ? 'bg-page text-muted' : 'bg-kuning-50 text-ink'">
                    <input type="checkbox" name="save_person" value="1" :checked="relationship === 'self'" class="mt-0.5 size-4 accent-brand-700">
                    <span x-show="relationship === 'self'">Simpan data ini agar tidak perlu mengetik ulang lain kali</span>
                    <span x-show="relationship !== 'self'" x-cloak>Simpan data orang ini ke Data keluarga. <strong>Saya sudah mendapat izin</strong> dari yang bersangkutan untuk menyimpan datanya di akun saya.</span>
                </label>
            @endunless
        </section>

        <section class="card p-4 sm:p-5">
            <h2 class="mb-4 flex items-center gap-2 font-semibold"><span class="flex size-6 items-center justify-center rounded-full bg-brand-700 text-xs text-white">3</span> Keterangan surat</h2>
            @include('partials.letter-fields', ['type' => $type, 'v' => $prefill, 'letterRequest' => $letterRequest])
        </section>

        {{-- Tombol kirim tetap terlihat di bawah layar HP --}}
        <div class="pb-safe fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 px-4 pt-3 backdrop-blur sm:static sm:z-auto sm:border-0 sm:bg-transparent sm:p-0">
            <div class="mx-auto flex max-w-2xl gap-3 sm:justify-end">
                <a href="{{ $back }}" class="btn-secondary hidden sm:inline-flex">Batal</a>
                <button class="btn-primary w-full sm:w-auto"><x-icon name="arrow-right" class="order-last size-4" /> {{ $editing ? 'Kirim perbaikan' : 'Kirim pengajuan' }}</button>
            </div>
        </div>
    </form>
</x-layouts.app>
