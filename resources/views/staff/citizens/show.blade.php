<x-layouts.staff :title="'Akun '.$user->name">
    <a href="{{ route('staff.citizens.index') }}" class="link text-sm">← Akun warga</a>
    <div class="mt-3 grid gap-6 xl:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <section class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold">{{ $user->name }}</h2>
                        <p class="text-sm text-slate-600">WA {{ \App\Support\Phone::display($user->phone) }} · terdaftar {{ $user->created_at->locale('id')->translatedFormat('j F Y') }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-medium bg-{{ $user->status->color() }}-50 text-{{ $user->status->color() }}-700">{{ $user->status->label() }}</span>
                </div>
                @if ($user->rejection_reason)
                    <p class="mt-2 text-sm text-red-700">Alasan ditolak: {{ $user->rejection_reason }}</p>
                @endif
                <form method="POST" action="{{ route('staff.citizens.identity', $user) }}" class="mt-5 grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                    @csrf @method('PUT')
                    <x-field label="Nama (koreksi)" name="name"><input id="name" name="name" value="{{ old('name', $user->name) }}" class="input" required></x-field>
                    <x-field label="NIK (koreksi)" name="nik"><input id="nik" name="nik" value="{{ old('nik', $user->nik) }}" class="input font-mono" maxlength="16" required></x-field>
                    <button class="btn-secondary">Simpan</button>
                </form>
                <p class="mt-2 text-xs text-slate-500">Membuka halaman ini menampilkan NIK lengkap untuk koreksi.</p>
            </section>
            <section class="card">
                <h3 class="border-b border-slate-200 px-5 py-4 font-semibold">Riwayat pengajuan</h3>
                <ul class="divide-y divide-slate-100">
                    @forelse ($user->letterRequests->sortByDesc('created_at') as $r)
                        <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                            <div><a href="{{ route('staff.requests.show', $r) }}" class="link">{{ $r->letterType->name }}</a><p class="text-xs text-slate-500">{{ $r->code }} · {{ $r->subject_name }}</p></div>
                            <x-status-badge :status="$r->status" />
                        </li>
                    @empty
                        <li><x-empty>Belum ada pengajuan.</x-empty></li>
                    @endforelse
                </ul>
            </section>
        </div>
        <aside class="space-y-6">
            <section class="card space-y-3 p-5">
                <h3 class="font-semibold">Tindakan</h3>
                <a href="{{ $user->whatsappUrl() }}" target="_blank" rel="noopener" class="btn-secondary w-full">Hubungi via WA</a>
                @if (! $user->isActive())
                    <form method="POST" action="{{ route('staff.citizens.activate', $user) }}">@csrf<button class="btn-primary w-full">Aktifkan akun</button></form>
                @endif
                <form method="POST" action="{{ route('staff.citizens.reset', $user) }}" onsubmit="return confirm('Buat kata sandi sementara untuk {{ $user->name }}?')">
                    @csrf
                    <button class="btn-secondary w-full">Reset kata sandi</button>
                </form>
            </section>
            <section class="card p-5">
                <h3 class="font-semibold">Data tersimpan ({{ $user->savedPersons->count() }})</h3>
                <ul class="mt-2 space-y-1 text-sm">
                    @foreach ($user->savedPersons as $p)
                        <li>{{ $p->name }} <span class="text-xs text-slate-500">({{ $p->relationship->label() }})</span></li>
                    @endforeach
                </ul>
            </section>
        </aside>
    </div>
</x-layouts.staff>
