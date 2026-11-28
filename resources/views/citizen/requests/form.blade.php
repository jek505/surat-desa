@php
    use App\Enums\Relationship;
    $editing = (bool) $letterRequest;
    $personFields = ['name', 'nik', 'birth_place', 'birth_date', 'gender', 'religion', 'occupation', 'marital_status', 'nationality', 'address'];
    $initial = collect($personFields)->mapWithKeys(fn ($f) => [$f => old($f, $prefill[$f] ?? ($f === 'nationality' ? 'WNI' : ''))])->all();
    $saved = $persons->map(fn ($p) => ['id' => $p->id, 'label' => $p->name.' — '.$p->relationship->label(), 'relationship' => $p->relationship->value, 'data' => $p->toPersonData()])->values();
@endphp
<x-layouts.app :title="$editing ? 'Perbaiki pengajuan' : $type->name">
    <a href="{{ $editing ? route('citizen.requests.show', $letterRequest) : route('citizen.requests.choose') }}" class="link text-sm">← Kembali</a>
    <h1 class="mt-2 text-2xl font-bold">{{ $editing ? 'Perbaiki pengajuan' : 'Ajukan '.$type->name }}</h1>

    @if ($editing && $letterRequest->revision_note)
        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Catatan dari petugas:</p>
            <p class="mt-1 whitespace-pre-line">{{ $letterRequest->revision_note }}</p>
            <p class="mt-2 text-xs">Batas perbaikan: {{ $letterRequest->expires_at?->locale('id')->translatedFormat('l, j F Y H:i') }}</p>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data"
        action="{{ $editing ? route('citizen.requests.update', $letterRequest) : route('citizen.requests.store', $type) }}"
        x-data="{
            saved: @js($saved),
            selected: '',
            relationship: @js(old('relationship', $prefill['relationship'] ?? 'self')),
            person: @js($initial),
            pick() {
                const p = this.saved.find(s => String(s.id) === String(this.selected));
                if (! p) return;
                this.person = Object.assign({}, this.person, Object.fromEntries(Object.entries(p.data).map(([k, v]) => [k, v ?? ''])));
                this.relationship = p.relationship;
            },
        }"
        @if (! $editing) x-init="if (! @js((bool) old('name') || ! empty($prefill))) { selected = saved.length ? String(saved[0].id) : ''; pick(); }" @endif
        class="mt-6 space-y-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        @error('limit')<div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ $message }}</div>@enderror

        <section class="card p-5">
            <h2 class="font-semibold">1. Surat ini untuk siapa?</h2>
            @unless ($editing)
                @if ($persons->isNotEmpty())
                    <div class="mt-4">
                        <label class="label" for="saved">Pilih dari data tersimpan</label>
                        <select id="saved" x-model="selected" @change="pick()" class="input">
                            <option value="">— Isi data orang lain secara manual —</option>
                            <template x-for="s in saved" :key="s.id">
                                <option :value="s.id" x-text="s.label"></option>
                            </template>
                        </select>
                    </div>
                @endif
                <x-field label="Hubungan dengan Anda (pemilik akun)" name="relationship" required class="mt-4">
                    <select id="relationship" name="relationship" x-model="relationship" class="input" required>
                        @foreach (Relationship::cases() as $rel)
                            <option value="{{ $rel->value }}">{{ $rel->label() }}</option>
                        @endforeach
                    </select>
                </x-field>
            @else
                <p class="mt-2 text-sm text-slate-600">Hubungan dengan pemilik akun: <strong>{{ $letterRequest->relationship->label() }}</strong></p>
            @endunless
        </section>

        <section class="card p-5">
            <h2 class="font-semibold">2. Data diri orang yang dibuatkan surat</h2>
            <p class="mb-4 text-sm text-slate-500">Isi sesuai KTP/KK.</p>
            @include('partials.person-fields', ['v' => $initial, 'alpine' => true])
            @unless ($editing)
                <label class="mt-4 flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="save_person" value="1" checked class="rounded border-slate-300">
                    Simpan data ini agar tidak perlu mengetik ulang lain kali
                </label>
            @endunless
        </section>

        <section class="card p-5">
            <h2 class="mb-4 font-semibold">3. Keterangan surat</h2>
            @include('partials.letter-fields', ['type' => $type, 'v' => $prefill, 'letterRequest' => $letterRequest])
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ $editing ? route('citizen.requests.show', $letterRequest) : route('citizen.requests.choose') }}" class="btn-secondary">Batal</a>
            <button class="btn-primary">{{ $editing ? 'Kirim perbaikan' : 'Kirim pengajuan' }}</button>
        </div>
    </form>
</x-layouts.app>
