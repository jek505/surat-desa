@php
    use App\Support\Phone;
    $form = old('_form');
@endphp
<x-layouts.staff :title="'Akun '.$user->name">
    <a href="{{ route('staff.citizens.index') }}" class="link text-sm">← Akun warga</a>
    <div class="mt-3 grid gap-6 xl:grid-cols-[1fr_380px]">
        <div class="space-y-6">
            {{-- Identitas --}}
            <section class="card p-5">
                <div class="flex flex-wrap items-start gap-4">
                    @if ($user->hasPhoto())
                        <a href="{{ route('staff.citizens.photo', $user) }}" target="_blank" rel="noopener" title="Buka foto ukuran penuh">
                            <x-avatar :user="$user" size="size-20" text="text-2xl" />
                        </a>
                    @else
                        <x-avatar :user="$user" size="size-20" text="text-2xl" />
                    @endif
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold">{{ $user->name }}</h2>
                            <span class="tag bg-{{ $user->status->color() }}-50 text-{{ $user->status->color() }}-700">{{ $user->status->label() }}</span>
                        </div>
                        <p class="mt-1 text-sm text-muted">WA <span class="kode">{{ Phone::display($user->phone) }}</span> · terdaftar {{ $user->created_at->translatedFormat('j F Y') }}</p>
                        <div class="mt-1 flex items-center gap-2 text-sm" x-data="revealNik(@js(route('staff.citizens.nik', $user)))">
                            <span class="text-muted">NIK</span>
                            <span class="kode" x-text="nik ?? @js($user->maskedNik())"></span>
                            <button type="button" class="link text-xs" x-show="! nik" :disabled="loading" @click="show()">Tampilkan (dicatat di log)</button>
                        </div>
                        @if ($user->hasPhoto())
                            <form method="POST" action="{{ route('staff.citizens.photo.destroy', $user) }}" class="mt-2" onsubmit="return confirm('Hapus foto profil warga ini? Gunakan bila foto tidak pantas atau bukan wajah warga.')">
                                @csrf @method('DELETE')
                                <button class="text-xs font-medium text-bahaya hover:underline">Hapus foto (tidak pantas)</button>
                            </form>
                        @else
                            <p class="mt-2 text-xs text-muted">Warga belum mengunggah foto profil.</p>
                        @endif
                    </div>
                </div>
                @if ($user->rejection_reason)
                    <p class="mt-3 rounded-lg bg-bahaya-50 px-3 py-2 text-sm text-bahaya-800">Alasan ditolak: {{ $user->rejection_reason }}</p>
                @endif

                <details class="mt-5 rounded-xl border border-line" @if ($errors->hasAny(['name', 'nik'])) open @endif>
                    <summary class="cursor-pointer px-4 py-3 text-sm font-semibold">Koreksi nama / NIK</summary>
                    <form method="POST" action="{{ route('staff.citizens.identity', $user) }}" class="grid gap-3 border-t border-line p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                        @csrf @method('PUT')
                        <x-field label="Nama" name="name"><input id="name" name="name" value="{{ old('name', $user->name) }}" class="input" required></x-field>
                        <x-field label="NIK baru" name="nik"><input id="nik" name="nik" value="{{ old('nik') }}" class="input kode" maxlength="16" inputmode="numeric" placeholder="Kosongkan bila tidak diubah"></x-field>
                        <button class="btn-secondary">Simpan</button>
                    </form>
                </details>
            </section>

            <section class="card">
                <h3 class="border-b border-line px-5 py-4 font-semibold">Riwayat pengajuan</h3>
                <ul class="divide-y divide-line">
                    @forelse ($user->letterRequests->sortByDesc('created_at') as $r)
                        <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                            <div><a href="{{ route('staff.requests.show', $r) }}" class="link">{{ $r->letterType->name }}</a><p class="text-xs text-muted"><span class="kode">{{ $r->code }}</span> · {{ $r->subject_name }}</p></div>
                            <x-status-badge :status="$r->status" />
                        </li>
                    @empty
                        <li><x-empty>Belum ada pengajuan.</x-empty></li>
                    @endforelse
                </ul>
            </section>

            <section class="card p-5">
                <h3 class="font-semibold">Data keluarga tersimpan ({{ $user->savedPersons->count() }})</h3>
                <ul class="mt-2 space-y-1 text-sm">
                    @forelse ($user->savedPersons as $p)
                        <li>{{ $p->name }} <span class="text-xs text-muted">({{ $p->relationship->label() }})</span></li>
                    @empty
                        <li class="text-muted">Belum ada.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card space-y-3 p-5">
                <h3 class="font-semibold">Tindakan</h3>
                @if (! $user->isActive())
                    <form method="POST" action="{{ route('staff.citizens.activate', $user) }}">@csrf<button class="btn-primary w-full"><x-icon name="check" /> Aktifkan akun</button></form>
                @endif
                <a href="{{ $user->whatsappUrl() }}" target="_blank" rel="noopener" class="btn-secondary w-full"><x-icon name="phone" /> Hubungi via WA</a>
            </section>

            {{-- Pemulihan akun --}}
            <section class="card p-5">
                <h3 class="flex items-center gap-2 font-semibold"><x-icon name="key" class="size-4 text-brand-700" /> Pemulihan akun</h3>
                <div class="mt-3 rounded-xl bg-kuning-50 p-3 text-xs leading-relaxed text-kuning-900">
                    <p class="font-semibold">Minta warga menyebutkan 6 digit terakhir NIK-nya.</p>
                    <p class="mt-1">Jangan membacakan atau menebak NIK. Setelah 3 kali salah, pemulihan akun ini dikunci 30 menit dan percobaannya dicatat.</p>
                </div>

                <div class="mt-4" x-data="{ tab: @js($form === 'phone' ? 'phone' : 'reset') }">
                    <div class="grid grid-cols-2 rounded-lg bg-page p-1 text-sm font-semibold" role="tablist">
                        <button type="button" role="tab" class="rounded-md px-3 py-1.5" :class="tab === 'reset' ? 'bg-white shadow-sm text-ink' : 'text-muted'" @click="tab = 'reset'">Lupa sandi</button>
                        <button type="button" role="tab" class="rounded-md px-3 py-1.5" :class="tab === 'phone' ? 'bg-white shadow-sm text-ink' : 'text-muted'" @click="tab = 'phone'">Ganti nomor WA</button>
                    </div>

                    <form method="POST" action="{{ route('staff.citizens.reset', $user) }}" class="mt-4 space-y-3" x-show="tab === 'reset'">
                        @csrf
                        <input type="hidden" name="_form" value="reset">
                        <div>
                            <label for="reset_nik" class="label">6 digit terakhir NIK (dari warga)</label>
                            <input id="reset_nik" name="nik_last6" class="input kode tracking-[0.3em]" inputmode="numeric" maxlength="6" autocomplete="off" required>
                            @if ($form !== 'phone')
                                @error('nik_last6')<p class="mt-1 text-xs font-semibold text-bahaya-800">{{ $message }}</p>@enderror
                            @endif
                        </div>
                        <button class="btn-primary w-full">Buat kata sandi sementara</button>
                        <p class="text-xs text-muted">Berlaku 24 jam. Warga wajib menggantinya saat masuk; semua sesi lama diakhiri.</p>
                    </form>

                    <form method="POST" action="{{ route('staff.citizens.phone', $user) }}" class="mt-4 space-y-3" x-show="tab === 'phone'" x-cloak>
                        @csrf @method('PUT')
                        <input type="hidden" name="_form" value="phone">
                        <div>
                            <label for="phone_nik" class="label">6 digit terakhir NIK (dari warga)</label>
                            <input id="phone_nik" name="nik_last6" class="input kode tracking-[0.3em]" inputmode="numeric" maxlength="6" autocomplete="off" required>
                            @if ($form === 'phone')
                                @error('nik_last6')<p class="mt-1 text-xs font-semibold text-bahaya-800">{{ $message }}</p>@enderror
                            @endif
                        </div>
                        <x-field label="Nomor WhatsApp baru" name="phone"><input id="phone" name="phone" value="{{ old('phone') }}" class="input" inputmode="tel" placeholder="08…" required></x-field>
                        <x-field label="Alasan" name="reason"><input id="reason" name="reason" value="{{ old('reason') }}" class="input" placeholder="Mis. HP hilang, nomor lama tidak aktif" maxlength="255" required></x-field>
                        <button class="btn-primary w-full">Ganti nomor</button>
                        <p class="text-xs text-muted">Sebaiknya dilakukan saat warga datang ke kantor dengan KTP.</p>
                    </form>
                </div>
            </section>
        </aside>
    </div>
</x-layouts.staff>
