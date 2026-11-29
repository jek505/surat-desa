@php
    use App\Models\Setting;
    use App\Support\Phone;
    $openPhone = $errors->has('phone') || ($errors->has('current_password') && old('_form') === 'phone');
    $openDelete = $errors->has('confirm') || ($errors->has('current_password') && old('_form') === 'delete');
@endphp
<x-layouts.app title="Akun saya">
    <p class="eyebrow">Akun saya</p>

    {{-- Kartu identitas --}}
    <section class="card mt-2 overflow-hidden">
        <div class="flex items-center gap-4 p-5">
            <div class="relative">
                <x-avatar :user="$user" size="size-20" text="text-2xl" />
                @if ($user->hasPhoto())
                    <span class="absolute -bottom-1 -right-1 flex size-7 items-center justify-center rounded-full bg-brand-700 text-white ring-2 ring-white"><x-icon name="camera" class="size-3.5" /></span>
                @endif
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-lg font-bold">{{ $user->name }}</p>
                <p class="kode mt-0.5 text-sm text-muted">{{ $user->maskedNik() }}</p>
                <span class="tag mt-2 bg-{{ $user->status->color() }}-50 text-{{ $user->status->color() }}-700">{{ $user->status->label() }}</span>
            </div>
        </div>

        <div class="border-t border-line bg-page/60 px-5 py-4" x-data="{ nama: '' }">
            <form method="POST" action="{{ route('citizen.account.photo.store') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                @csrf
                <label class="btn-secondary btn-sm cursor-pointer">
                    <x-icon name="upload" class="size-4" /> {{ $user->hasPhoto() ? 'Ganti foto' : 'Unggah foto profil' }}
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only" required
                        @change="nama = $event.target.files[0]?.name ?? ''; if (nama) $nextTick(() => $el.form.requestSubmit())">
                </label>
                <span class="text-xs text-muted" x-text="nama ? 'Mengunggah ' + nama + '…' : 'JPG, PNG, atau WebP, maks. 2 MB'"></span>
            </form>
            @if ($user->hasPhoto())
                <form method="POST" action="{{ route('citizen.account.photo.destroy') }}" class="mt-2">
                    @csrf @method('DELETE')
                    <button class="text-xs font-medium text-bahaya hover:underline">Hapus foto</button>
                </form>
            @endif
            @error('photo')<p class="mt-2 text-xs text-bahaya">{{ $message }}</p>@enderror
            <p class="mt-2 text-xs text-muted">Foto membantu petugas mengenali Anda saat aktivasi dan pengambilan surat. Foto hanya dilihat Anda dan petugas desa.</p>
        </div>
    </section>

    {{-- Data akun --}}
    <section class="card mt-4">
        <dl class="divide-y divide-line text-sm">
            <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                <dt class="flex items-center gap-2 text-muted"><x-icon name="id-card" class="size-4" /> Nama &amp; NIK</dt>
                <dd class="flex items-center gap-1.5 text-xs text-muted"><x-icon name="lock" class="size-3.5" /> Diubah lewat kantor desa</dd>
            </div>
            <div x-data="{ buka: @js($openPhone) }">
                <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                    <dt class="flex items-center gap-2 text-muted"><x-icon name="phone" class="size-4" /> WhatsApp</dt>
                    <dd class="flex items-center gap-3">
                        <span class="kode">{{ Phone::display($user->phone) }}</span>
                        <button type="button" class="link text-xs" @click="buka = ! buka" x-text="buka ? 'Tutup' : 'Ganti'"></button>
                    </dd>
                </div>
                <form method="POST" action="{{ route('citizen.account.phone') }}" class="grid gap-3 border-t border-line bg-page/60 px-5 py-4 sm:grid-cols-2" x-show="buka" x-cloak x-transition.opacity>
                    @csrf @method('PUT')
                    <input type="hidden" name="_form" value="phone">
                    <x-field label="Nomor WhatsApp baru" name="phone">
                        <input id="phone" name="phone" value="{{ old('phone') }}" class="input" inputmode="tel" placeholder="08…" required>
                    </x-field>
                    <div>
                        <label for="phone_password" class="label">Kata sandi Anda</label>
                        <input id="phone_password" type="password" name="current_password" class="input" autocomplete="current-password" required>
                        @if (old('_form') === 'phone')
                    @error('current_password')<p class="mt-1 text-xs font-semibold text-bahaya-800">{{ $message }}</p>@enderror
                @endif
                    </div>
                    <p class="text-xs text-muted sm:col-span-2">Setelah diganti, Anda masuk dengan nomor baru. Sesi di perangkat lain akan diakhiri.</p>
                    <div class="sm:col-span-2"><button class="btn-primary btn-sm">Simpan nomor baru</button></div>
                </form>
            </div>
        </dl>
    </section>

    {{-- Menu --}}
    <nav class="card mt-4 divide-y divide-line">
        @foreach ([
            [route('password.edit'), 'key', 'Ganti kata sandi', null],
            [route('citizen.account.data'), 'eye', 'Data saya', 'Lihat & unduh semua data yang kami simpan'],
            [route('citizen.persons.index'), 'users', 'Data keluarga', null],
            [route('public.privacy'), 'shield', 'Kebijakan privasi', null],
        ] as [$url, $icon, $label, $sub])
            <a href="{{ $url }}" class="flex items-center gap-3 px-5 py-4 text-sm hover:bg-page">
                <span class="flex size-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-icon :name="$icon" class="size-[18px]" /></span>
                <span class="flex-1">
                    <span class="block font-semibold">{{ $label }}</span>
                    @if ($sub)<span class="block text-xs text-muted">{{ $sub }}</span>@endif
                </span>
                <x-icon name="chevron" class="size-4 text-line-strong" />
            </a>
        @endforeach
    </nav>

    <section class="card mt-4 p-5 text-sm">
        <p class="flex items-center gap-2 font-semibold"><x-icon name="pin" class="size-4 text-brand-700" /> {{ Setting::get('village_name') }}</p>
        <p class="mt-1 text-muted">{{ Setting::get('village_address') }}</p>
        <p class="mt-1 text-muted">Jam layanan: {{ Setting::get('service_hours') }}</p>
    </section>

    <form method="POST" action="{{ route('logout') }}" class="mt-4">
        @csrf
        <button class="btn-secondary w-full"><x-icon name="logout" /> Keluar</button>
    </form>

    {{-- Zona berbahaya --}}
    <section class="mt-8 rounded-2xl border border-bahaya/30 bg-bahaya-50/50 p-5" x-data="{ buka: @js($openDelete), ketik: '' }">
        <div class="flex items-start gap-3">
            <x-icon name="trash" class="mt-0.5 size-5 text-bahaya" />
            <div class="flex-1">
                <h2 class="font-semibold text-bahaya-800">Hapus akun</h2>
                <p class="mt-1 text-sm text-muted">Akun, foto, data keluarga, dan isian pengajuan Anda dihapus. Buku agenda surat yang sudah terbit tetap disimpan desa sesuai aturan kearsipan.</p>
                <button type="button" class="btn-ghost btn-sm mt-3 text-bahaya" @click="buka = true" x-show="! buka">Saya ingin menghapus akun</button>
            </div>
        </div>
        <form method="POST" action="{{ route('citizen.account.destroy') }}" class="mt-4 space-y-3" x-show="buka" x-cloak x-transition.opacity>
            @csrf @method('DELETE')
            <input type="hidden" name="_form" value="delete">
            <div>
                <label for="del_password" class="label">Kata sandi Anda</label>
                <input id="del_password" type="password" name="current_password" class="input" autocomplete="current-password" required>
                @if (old('_form') === 'delete')
                    @error('current_password')<p class="mt-1 text-xs font-semibold text-bahaya-800">{{ $message }}</p>@enderror
                @endif
            </div>
            <x-field label="Ketik HAPUS untuk mengonfirmasi" name="confirm">
                <input id="confirm" name="confirm" x-model="ketik" class="input kode" autocomplete="off" required>
            </x-field>
            <div class="flex gap-2">
                <button class="btn-danger btn-sm" :disabled="ketik !== 'HAPUS'" :class="ketik !== 'HAPUS' && 'opacity-50'">Hapus akun selamanya</button>
                <button type="button" class="btn-ghost btn-sm" @click="buka = false; ketik = ''">Batal</button>
            </div>
        </form>
    </section>
</x-layouts.app>
