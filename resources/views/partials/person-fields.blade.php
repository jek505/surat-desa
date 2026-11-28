{{-- Variabel: $v (array nilai awal), $lockIdentity (bool), $alpine (bool: pakai x-model person.*) --}}
@php
    use App\Support\Options;
    $v = $v ?? [];
    $lockIdentity = $lockIdentity ?? false;
    $alpine = $alpine ?? false;
    $model = fn ($f) => $alpine ? 'x-model=person.'.$f : '';
    $val = fn ($f) => old($f, $v[$f] ?? '');
@endphp
<div class="grid gap-4 sm:grid-cols-2">
    <x-field label="Nama lengkap" name="name" required class="sm:col-span-2">
        <input id="name" name="name" value="{{ $val('name') }}" {{ $model('name') }} class="input {{ $lockIdentity ? 'bg-slate-100' : '' }}" @readonly($lockIdentity) required>
    </x-field>
    <x-field label="NIK" name="nik" required>
        <input id="nik" name="nik" value="{{ $val('nik') }}" {{ $model('nik') }} class="input {{ $lockIdentity ? 'bg-slate-100' : '' }}" inputmode="numeric" maxlength="16" pattern="\d{16}" data-pattern-message="NIK harus 16 digit angka." @readonly($lockIdentity) required>
    </x-field>
    <x-field label="Kewarganegaraan" name="nationality" required>
        <select id="nationality" name="nationality" {{ $model('nationality') }} class="input" required>
            @foreach (Options::NATIONALITY as $o)
                <option @selected($val('nationality') === $o || (! $val('nationality') && $o === 'WNI'))>{{ $o }}</option>
            @endforeach
        </select>
    </x-field>
    <x-field label="Tempat lahir" name="birth_place" required>
        <input id="birth_place" name="birth_place" value="{{ $val('birth_place') }}" {{ $model('birth_place') }} class="input" required>
    </x-field>
    <x-field label="Tanggal lahir" name="birth_date" required>
        <input id="birth_date" name="birth_date" type="date" value="{{ $val('birth_date') }}" {{ $model('birth_date') }} class="input" max="{{ today()->toDateString() }}" required>
    </x-field>
    <x-field label="Jenis kelamin" name="gender" required>
        <select id="gender" name="gender" {{ $model('gender') }} class="input" required>
            <option value="">Pilih…</option>
            @foreach (Options::GENDERS as $o)<option @selected($val('gender') === $o)>{{ $o }}</option>@endforeach
        </select>
    </x-field>
    <x-field label="Agama" name="religion" required>
        <select id="religion" name="religion" {{ $model('religion') }} class="input" required>
            <option value="">Pilih…</option>
            @foreach (Options::RELIGIONS as $o)<option @selected($val('religion') === $o)>{{ $o }}</option>@endforeach
        </select>
    </x-field>
    <x-field label="Status perkawinan" name="marital_status" required>
        <select id="marital_status" name="marital_status" {{ $model('marital_status') }} class="input" required>
            <option value="">Pilih…</option>
            @foreach (Options::MARITAL as $o)<option @selected($val('marital_status') === $o)>{{ $o }}</option>@endforeach
        </select>
    </x-field>
    <x-field label="Pekerjaan" name="occupation" required>
        <input id="occupation" name="occupation" value="{{ $val('occupation') }}" {{ $model('occupation') }} class="input" required>
    </x-field>
    <x-field label="Alamat lengkap" name="address" hint="Contoh: Dusun II, RT 003/RW 001" required class="sm:col-span-2">
        <textarea id="address" name="address" rows="2" {{ $model('address') }} class="input" required>{{ $val('address') }}</textarea>
    </x-field>
</div>
