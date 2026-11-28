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
    <a href="{{ $back }}" class="link hidden text-sm sm:inline">← Kembali</a>
    <p class="text-xs font-medium uppercase tracking-wide text-brand-700 sm:mt-2">{{ $editing ? 'Perbaiki pengajuan' : 'Pengajuan baru' }}</p>
    <h1 class="text-xl font-bold leading-snug">{{ $type->name }}</h1>

    @if ($editing && $letterRequest->revision_note)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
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
        @error('limit')<div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ $message }}</div>@enderror

        <section class="card p-4 sm:p-5">
            <h2 class="flex items-center gap-2 font-semibold"><span class="flex size-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">1</span> Surat ini untuk siapa?</h2>
            @unless ($editing)
                @if ($saved->isNotEmpty())
                    <div class="mt-4 space-y-2">
                        <template x-for="s in saved" :key="s.id">
                            <label class="choice">
                                <input type="radio" name="_person" class="size-4 accent-brand-600" :value="s.id" :checked="selected === String(s.id)" @change="pick(s.id)">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-100 font-semibold text-slate-600" x-text="s.name.charAt(0)"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-medium" x-text="s.name"></span>
                                    <span class="block text-xs text-slate-500" x-text="s.relation + (s.complete ? '' : ' · data belum lengkap')"></span>
                                </span>
                            </label>
                        </template>
                        <label class="choice">
                            <input type="radio" name="_person" class="size-4 accent-brand-600" value="" :checked="selected === ''" @change="pick('')">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-600"><x-icon name="plus" class="size-4" /></span>
                            <span class="font-medium">Orang lain (isi manual)</span>
                        </label>
                    </div>
                @endif

                <fieldset class="mt-4">
                    <legend class="label">Hubungan dengan Anda <span class="text-red-600">*</span></legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (Relationship::cases() as $rel)
                            <label class="pill">
                                <input type="radio" name="relationship" value="{{ $rel->value }}" x-model="relationship" class="sr-only" required data-required-message="Pilih hubungan orang ini dengan Anda.">
                                {{ $rel->label() }}
                            </label>
                        @endforeach
                    </div>
                    @error('relationship')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </fieldset>
            @else
                <p class="mt-2 text-sm text-slate-600">Hubungan dengan pemilik akun: <strong>{{ $letterRequest->relationship->label() }}</strong></p>
            @endunless
        </section>

        <section class="card p-4 sm:p-5">
            <h2 class="flex items-center gap-2 font-semibold"><span class="flex size-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">2</span> Data diri</h2>
            <p class="mb-4 mt-1 text-sm text-slate-500">Isi sesuai KTP/KK orang yang dibuatkan surat.</p>
            @include('partials.person-fields', ['v' => $initial, 'alpine' => true])
            @unless ($editing)
                <label class="mt-4 flex items-start gap-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">
                    <input type="checkbox" name="save_person" value="1" checked class="mt-0.5 size-4 accent-brand-600">
                    Simpan data ini agar tidak perlu mengetik ulang lain kali
                </label>
            @endunless
        </section>

        <section class="card p-4 sm:p-5">
            <h2 class="mb-4 flex items-center gap-2 font-semibold"><span class="flex size-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">3</span> Keterangan surat</h2>
            @include('partials.letter-fields', ['type' => $type, 'v' => $prefill, 'letterRequest' => $letterRequest])
        </section>

        {{-- Tombol kirim tetap terlihat di bawah layar HP --}}
        <div class="pb-safe fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-4 pt-3 backdrop-blur sm:static sm:z-auto sm:border-0 sm:bg-transparent sm:p-0">
            <div class="mx-auto flex max-w-2xl gap-3 sm:justify-end">
                <a href="{{ $back }}" class="btn-secondary hidden sm:inline-flex">Batal</a>
                <button class="btn-primary w-full sm:w-auto">{{ $editing ? 'Kirim perbaikan' : 'Kirim pengajuan' }}</button>
            </div>
        </div>
    </form>
</x-layouts.app>
