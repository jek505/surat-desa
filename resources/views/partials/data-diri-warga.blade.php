{{--
    Kolom data diri bergaya mockup warga ("Tambah keluarga" / "Isi data").
    Variabel: $v (nilai awal), $lockIdentity (nama & NIK hanya dibaca), $alpine (pakai x-model="person.*").
--}}
@php
    use App\Support\Options;
    $v = $v ?? [];
    $lockIdentity = $lockIdentity ?? false;
    $alpine = $alpine ?? false;
    $grid = $grid ?? false; // tata letak dua kolom untuk panel petugas
    $model = fn ($f) => $alpine ? 'x-model=person.'.$f : '';
    $val = fn ($f) => old($f, $v[$f] ?? '');
    $input = $grid
        ? 'block w-full rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 py-[11px] text-[15px] font-normal text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none'
        : 'block w-full rounded-xl border-[1.5px] border-line-strong bg-white px-3.5 py-[13px] text-[17px] font-normal text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
    $label = $grid ? 'flex flex-col gap-1.5 text-sm font-semibold' : 'flex flex-col gap-1.5 text-[15px] font-semibold';
    $err = fn ($f) => $errors->first($f);
@endphp
<div class="{{ $grid ? 'grid grid-cols-[repeat(auto-fit,minmax(240px,1fr))] gap-4' : 'flex flex-col gap-4' }}">
    <label class="{{ $label }}">Nama lengkap
        <input name="name" value="{{ $val('name') }}" {{ $model('name') }} autocomplete="off" required data-label="Nama lengkap"
            class="{{ $input }} {{ $lockIdentity ? 'bg-page text-muted' : '' }}" @readonly($lockIdentity)>
        @if ($err('name'))<span class="text-[13px] font-semibold text-bahaya-800">{{ $err('name') }}</span>@endif
    </label>
    <label class="{{ $label }}">NIK
        <input name="nik" value="{{ $val('nik') }}" {{ $model('nik') }} inputmode="numeric" maxlength="16" pattern="\d{16}" required data-label="NIK" data-pattern-message="NIK harus 16 digit angka."
            class="{{ $input }} font-mono {{ $lockIdentity ? 'bg-page text-muted' : '' }}" @readonly($lockIdentity)>
        @if ($lockIdentity)<span class="text-[13px] font-normal text-muted">Nama dan NIK pemilik akun hanya dapat diubah petugas desa.</span>@endif
        @if ($err('nik'))<span class="text-[13px] font-semibold text-bahaya-800">{{ $err('nik') }}</span>@endif
    </label>
    <label class="{{ $label }}">Tempat lahir
        <input name="birth_place" value="{{ $val('birth_place') }}" {{ $model('birth_place') }} required data-label="Tempat lahir" class="{{ $input }}">
        @if ($err('birth_place'))<span class="text-[13px] font-semibold text-bahaya-800">{{ $err('birth_place') }}</span>@endif
    </label>
    <label class="{{ $label }}">Tanggal lahir
        <input name="birth_date" type="date" value="{{ $val('birth_date') }}" {{ $model('birth_date') }} max="{{ today()->toDateString() }}" required data-label="Tanggal lahir" class="{{ $input }}">
        @if ($err('birth_date'))<span class="text-[13px] font-semibold text-bahaya-800">{{ $err('birth_date') }}</span>@endif
    </label>
    <label class="{{ $label }}">Pekerjaan
        <input name="occupation" value="{{ $val('occupation') }}" {{ $model('occupation') }} required data-label="Pekerjaan" class="{{ $input }}">
        @if ($err('occupation'))<span class="text-[13px] font-semibold text-bahaya-800">{{ $err('occupation') }}</span>@endif
    </label>
    <fieldset>
        <legend class="text-[15px] font-semibold">Jenis kelamin</legend>
        <div class="mt-2 grid grid-cols-2 gap-2">
            @foreach (array_reverse(Options::GENDERS) as $o)
                <label class="flex min-h-12 cursor-pointer items-center gap-2.5 rounded-xl border-[1.5px] border-line bg-white px-3.5 text-[15px] font-semibold has-checked:border-2 has-checked:border-brand-700 has-checked:bg-brand-50">
                    <input type="radio" name="gender" value="{{ $o }}" {{ $model('gender') }} required data-label="Jenis kelamin" class="size-5 accent-brand-700" @checked($val('gender') === $o)>{{ $o }}
                </label>
            @endforeach
        </div>
        @if ($err('gender'))<span class="mt-1 block text-[13px] font-semibold text-bahaya-800">{{ $err('gender') }}</span>@endif
    </fieldset>
    <label class="{{ $label }}">Agama
        <select name="religion" {{ $model('religion') }} required data-label="Agama" class="{{ $input }}">
            <option value="">Pilih…</option>
            @foreach (Options::RELIGIONS as $o)<option @selected($val('religion') === $o)>{{ $o }}</option>@endforeach
        </select>
        @if ($err('religion'))<span class="text-[13px] font-semibold text-bahaya-800">{{ $err('religion') }}</span>@endif
    </label>
    <label class="{{ $label }}">Status perkawinan
        <select name="marital_status" {{ $model('marital_status') }} required data-label="Status perkawinan" class="{{ $input }}">
            <option value="">Pilih…</option>
            @foreach (Options::MARITAL as $o)<option @selected($val('marital_status') === $o)>{{ $o }}</option>@endforeach
        </select>
        @if ($err('marital_status'))<span class="text-[13px] font-semibold text-bahaya-800">{{ $err('marital_status') }}</span>@endif
    </label>
    <label class="{{ $label }}">Kewarganegaraan
        <select name="nationality" {{ $model('nationality') }} required data-label="Kewarganegaraan" class="{{ $input }}">
            @foreach (Options::NATIONALITY as $o)
                <option @selected($val('nationality') === $o || (! $val('nationality') && $o === 'WNI'))>{{ $o }}</option>
            @endforeach
        </select>
    </label>
    <label class="{{ $label }} {{ $grid ? 'col-span-full' : '' }}">Alamat lengkap
        <textarea name="address" rows="2" {{ $model('address') }} required data-label="Alamat lengkap" placeholder="Contoh: Dusun II, RT 003/RW 001" class="{{ $input }} resize-y">{{ $val('address') }}</textarea>
        @if ($err('address'))<span class="text-[13px] font-semibold text-bahaya-800">{{ $err('address') }}</span>@endif
    </label>
</div>
