{{-- Mockup "Akun warga · detail & reset sandi" --}}
@php
    use App\Enums\AccountStatus;
    use App\Support\Phone;
    use Illuminate\Support\Str;
    $form = old('_form');
    // Sandi sementara ditampilkan di kartu reset (bukan di pita atas).
    $temp = session()->pull('temporary_password');
    $resetError = $form !== 'phone' && $errors->has('nik_last6');
    $phoneOpen = $form === 'phone' && $errors->any();
    $txt = 'block w-full rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 py-[11px] text-[15px] text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
@endphp
<x-layouts.staff :title="$user->name" :kepala="false">
    <a href="{{ route('staff.citizens.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold no-underline hover:text-ink"><x-icon name="arrow-left" class="size-4" stroke-width="2.2" />Akun warga</a>

    <div class="mt-3.5 flex flex-wrap items-center gap-[18px]">
        @if ($user->hasPhoto())
            <a href="{{ route('staff.citizens.photo', $user) }}" target="_blank" rel="noopener" title="Buka foto ukuran penuh" class="foto-muncul"><x-avatar :user="$user" size="size-20" text="text-2xl" class="ring-0!" /></a>
        @else
            <x-avatar :user="$user" size="size-20" text="text-2xl" />
        @endif
        <div class="min-w-[220px] flex-1">
            <h1 class="text-[28px] leading-tight font-extrabold tracking-[-0.02em]">{{ $user->name }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-2.5 text-sm text-[#3B4740]" x-data="revealNik(@js(route('staff.citizens.nik', $user)))">
                <span class="font-mono text-base font-bold" x-text="nik ?? @js($user->maskedNik())">{{ $user->maskedNik() }}</span>
                <button type="button" x-show="! nik" :disabled="loading" @click="show()" class="text-xs font-bold text-brand-700 hover:underline" title="Setiap kali NIK penuh dilihat, tercatat di log">Lihat</button>
                · {{ Phone::display($user->phone) }}
                · {{ $user->isActive() ? 'aktif sejak '.($user->activated_at ?? $user->created_at)->translatedFormat('j F Y') : 'daftar '.$user->created_at->translatedFormat('j F Y') }}
            </p>
        </div>
        <span @class([
            'inline-flex items-center gap-1.5 rounded-full px-3 py-[5px] text-[13px] font-bold',
            'bg-brand-100 text-brand-700' => $user->status === AccountStatus::Active,
            'bg-kuning-50 text-kuning-900' => $user->status === AccountStatus::Pending,
            'bg-bahaya-50 text-bahaya-800' => $user->status === AccountStatus::Rejected,
        ])><x-icon :name="$user->status === AccountStatus::Active ? 'check' : ($user->status === AccountStatus::Pending ? 'clock' : 'x')" class="size-3.5" stroke-width="2.4" />{{ $user->status->label() }}</span>
    </div>

    @if ($user->rejection_reason && $user->status === AccountStatus::Rejected)
        <p class="mt-3 rounded-[10px] bg-bahaya-50 px-3.5 py-2.5 text-sm text-bahaya-800">Alasan ditolak: {{ $user->rejection_reason }}</p>
    @endif
    @unless ($user->isActive())
        <div class="mt-4 flex flex-wrap gap-2">
            <form method="POST" action="{{ route('staff.citizens.activate', $user) }}">@csrf<button class="tekan inline-flex min-h-11 items-center gap-2 rounded-[10px] bg-brand-700 px-4 text-sm font-bold text-white hover:bg-brand-800"><x-icon name="check" class="size-[18px]" stroke-width="2.4" />Aktifkan akun</button></form>
            <a href="{{ $user->whatsappUrl() }}" target="_blank" rel="noopener" class="tekan inline-flex min-h-11 items-center gap-2 rounded-[10px] border-[1.5px] border-brand-700 px-4 text-sm font-bold no-underline hover:bg-brand-50"><x-icon-wa class="size-[18px]" />Hubungi via WA</a>
        </div>
    @endunless

    <div class="mt-[22px] flex flex-wrap items-start gap-[18px]">
        {{-- Reset kata sandi --}}
        <section class="min-w-0 flex-[1_1_380px] rounded-2xl border-2 border-ink bg-white p-5">
            <h2 class="text-[17px] font-extrabold">Reset kata sandi</h2>
            <p class="mt-1.5 text-sm leading-[1.55] text-[#3B4740]">Minta warga menyebutkan <strong>6 digit terakhir NIK</strong>-nya. Jangan bacakan NIK kepada penelepon.</p>
            <form method="POST" action="{{ route('staff.citizens.reset', $user) }}" class="mt-3.5 flex flex-wrap items-end gap-2.5">
                @csrf
                <input type="hidden" name="_form" value="reset">
                <label @class(['flex flex-col gap-1.5 text-sm font-semibold', 'goyang' => $resetError])>6 digit yang disebutkan warga
                    <input name="nik_last6" inputmode="numeric" maxlength="6" autocomplete="off" required data-label="6 digit terakhir NIK"
                        @class(['w-[180px] rounded-[10px] border-2 bg-white px-3 py-[9px] font-mono text-[22px] font-bold tracking-[0.3em] text-ink focus:outline-none', 'border-bahaya' => $resetError, 'border-brand-700' => $temp, 'border-line-strong focus:border-brand-700' => ! $resetError && ! $temp])>
                </label>
                <button class="tekan min-h-[50px] rounded-[10px] bg-brand-700 px-[18px] text-[15px] font-bold text-white hover:bg-brand-800">Periksa</button>
            </form>
            @if ($resetError)
                <div role="alert" class="buka mt-3.5 rounded-[10px] bg-bahaya-50 px-3.5 py-3 text-sm text-[#5E120B]"><strong>Tidak cocok.</strong> {{ $errors->first('nik_last6') }} Percobaan ini tercatat di log.</div>
            @endif
            @if ($temp)
                <div class="buka mt-3.5 rounded-xl bg-brand-100 p-3.5">
                    <p class="text-sm font-bold text-brand-700">Cocok. Kata sandi sementara dibuat.</p>
                    <p class="mt-2 font-mono text-[26px] font-bold tracking-[0.06em]">{{ $temp['password'] }}</p>
                    <p class="mt-1 text-[13px] text-[#3B4740]">Berlaku 24 jam dan hanya ditampilkan sekali. Saat warga masuk, ia wajib membuat kata sandi baru; sesi lama sudah diputus.</p>
                    <a href="{{ $temp['wa'] }}" target="_blank" rel="noopener" class="tekan mt-2.5 inline-flex min-h-11 items-center gap-2 rounded-[10px] bg-brand-700 px-3.5 text-sm font-bold text-white no-underline hover:bg-brand-800 hover:text-white"><x-icon-wa class="size-[18px]" />Kirim lewat WhatsApp</a>
                </div>
            @endif
            <p class="mt-3 text-[13px] text-muted">Setelah 3 kali salah, pemulihan akun ini dikunci 30 menit.</p>
        </section>

        <div class="flex min-w-0 flex-[1_1_340px] flex-col gap-[18px]">
            {{-- Ganti nomor WhatsApp --}}
            <section class="rounded-2xl border-[1.5px] border-line bg-white p-5" x-data="{ buka: @js($phoneOpen) }">
                <h2 class="text-base font-extrabold">Ganti nomor WhatsApp</h2>
                <p class="mt-1.5 text-sm leading-[1.55] text-[#3B4740]">Untuk warga yang kehilangan nomor lama. Butuh verifikasi 6 digit NIK yang sama dan alasan. Nomor lama dicatat tersamar di log.</p>
                <button type="button" x-show="! buka" @click="buka = true" class="tekan mt-3 min-h-11 rounded-[10px] border-[1.5px] border-brand-700 bg-white px-3.5 text-sm font-bold text-brand-700 hover:bg-brand-50">Ganti nomor</button>
                <form method="POST" action="{{ route('staff.citizens.phone', $user) }}" x-show="buka" x-cloak class="buka mt-3 flex flex-col gap-3">
                    @csrf @method('PUT')
                    <input type="hidden" name="_form" value="phone">
                    <label class="flex flex-col gap-1.5 text-sm font-semibold">6 digit terakhir NIK (dari warga)
                        <input name="nik_last6" inputmode="numeric" maxlength="6" autocomplete="off" required data-label="6 digit terakhir NIK" class="{{ $txt }} font-mono tracking-[0.3em]">
                        @if ($form === 'phone')@error('nik_last6')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror @endif
                    </label>
                    <label class="flex flex-col gap-1.5 text-sm font-semibold">Nomor WhatsApp baru
                        <input name="phone" value="{{ old('phone') }}" inputmode="tel" placeholder="08…" required data-label="Nomor WhatsApp baru" class="{{ $txt }} font-mono">
                        @error('phone')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
                    </label>
                    <label class="flex flex-col gap-1.5 text-sm font-semibold">Alasan
                        <input name="reason" value="{{ old('reason') }}" maxlength="255" placeholder="Misalnya HP hilang, nomor lama tidak aktif" required data-label="Alasan" class="{{ $txt }}">
                        @error('reason')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="buka = false" class="min-h-11 rounded-[10px] border-[1.5px] border-line bg-white text-sm font-bold">Batal</button>
                        <button class="tekan min-h-11 rounded-[10px] bg-brand-700 text-sm font-bold text-white hover:bg-brand-800">Ganti nomor</button>
                    </div>
                    <p class="text-xs text-muted">Sebaiknya dilakukan saat warga datang ke kantor dengan KTP. Sesi lama warga diputus.</p>
                </form>
            </section>

            {{-- Pengajuan dari akun ini --}}
            <section class="rounded-2xl border-[1.5px] border-line bg-white p-5">
                <h2 class="text-base font-extrabold">Pengajuan dari akun ini</h2>
                @forelse ($user->letterRequests->sortByDesc('created_at') as $r)
                    <a href="{{ route('staff.requests.show', $r) }}" class="mt-3 flex flex-wrap items-center gap-2.5 text-ink no-underline hover:text-ink">
                        <span class="w-[150px] font-mono font-bold">{{ $r->code }}</span>
                        <span class="min-w-[140px] flex-1 text-sm">{{ Str::after($r->letterType->name, 'Surat ') }}, {{ $r->relationship->value === 'self' ? 'untuk diri sendiri' : 'untuk '.$r->subject_name }}</span>
                        <x-status-badge :status="$r->status" />
                    </a>
                @empty
                    <p class="mt-2 text-sm text-muted">Belum ada pengajuan.</p>
                @endforelse
            </section>

            {{-- Lain-lain --}}
            <section class="rounded-2xl border-[1.5px] border-line bg-white p-5 text-sm">
                <h2 class="text-base font-extrabold">Data lain</h2>
                <p class="mt-2 text-muted">Data keluarga tersimpan: {{ $user->savedPersons->count() ? $user->savedPersons->map(fn ($p) => $p->name.' ('.Str::lower($p->relationship->label()).')')->join(', ') : 'belum ada' }}.</p>
                <details class="mt-3 rounded-[10px] border-[1.5px] border-line" @if ($errors->hasAny(['name', 'nik']) && $form !== 'phone') open @endif>
                    <summary class="cursor-pointer px-3.5 py-2.5 font-bold">Koreksi nama / NIK</summary>
                    <form method="POST" action="{{ route('staff.citizens.identity', $user) }}" class="flex flex-col gap-3 border-t border-line p-3.5">
                        @csrf @method('PUT')
                        <label class="flex flex-col gap-1.5 font-semibold">Nama
                            <input name="name" value="{{ old('name', $user->name) }}" required class="{{ $txt }}">
                            @error('name')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
                        </label>
                        <label class="flex flex-col gap-1.5 font-semibold">NIK baru
                            <input name="nik" value="{{ old('nik') }}" maxlength="16" inputmode="numeric" placeholder="Kosongkan bila tidak diubah" class="{{ $txt }} font-mono">
                            @error('nik')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
                        </label>
                        <button class="tekan min-h-11 self-start rounded-[10px] border-[1.5px] border-brand-700 px-4 font-bold text-brand-700 hover:bg-brand-50">Simpan koreksi</button>
                    </form>
                </details>
                @if ($user->hasPhoto())
                    <form method="POST" action="{{ route('staff.citizens.photo.destroy', $user) }}" class="mt-3" x-data="{ yakin: false }">
                        @csrf @method('DELETE')
                        <button type="button" x-show="! yakin" @click="yakin = true" class="min-h-9 font-bold text-bahaya-800 underline underline-offset-4">Hapus foto profil (tidak pantas / bukan wajah warga)</button>
                        <span x-show="yakin" x-cloak class="buka flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-bahaya-800">Hapus foto ini?</span>
                            <button type="button" @click="yakin = false" class="min-h-9 rounded-lg border-[1.5px] border-line px-3 font-bold">Tidak</button>
                            <button class="min-h-9 rounded-lg bg-bahaya px-3 font-bold text-white">Ya, hapus</button>
                        </span>
                    </form>
                @endif
            </section>
        </div>
    </div>
</x-layouts.staff>
