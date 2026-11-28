@php
    use App\Enums\RequestStatus;
    $needAction = $requests->getCollection()->filter(fn ($r) => in_array($r->status, [RequestStatus::NeedsRevision, RequestStatus::Ready], true));
@endphp
<x-layouts.app title="Beranda">
    @if (! $user->isActive())
        <div class="card overflow-hidden">
            <div class="bg-amber-50 p-5">
                <span class="flex size-12 items-center justify-center rounded-full bg-amber-100 text-amber-700"><x-icon name="clock" class="size-6" /></span>
                <h1 class="mt-3 text-lg font-bold text-amber-900">Akun sedang menunggu aktivasi</h1>
                <p class="mt-1 text-sm text-amber-900">Petugas desa akan memeriksa nama dan NIK Anda. Setelah aktif, Anda bisa langsung mengajukan surat.</p>
            </div>
            <div class="space-y-2 p-5 text-sm text-slate-600">
                <p>Bila perlu, petugas akan menghubungi Anda lewat WhatsApp <strong>{{ \App\Support\Phone::display($user->phone) }}</strong>.</p>
                <a href="{{ route('public.requirements') }}" class="btn-secondary w-full">Lihat syarat surat</a>
            </div>
        </div>
    @else
        <section class="rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 p-5 text-white shadow-sm">
            <p class="text-sm text-brand-100">Halo,</p>
            <h1 class="text-xl font-bold">{{ $user->name }}</h1>
            <a href="{{ route('citizen.requests.choose') }}" class="mt-4 flex items-center justify-between rounded-xl bg-white px-4 py-3.5 text-brand-800 shadow-sm active:scale-[0.99]">
                <span class="flex items-center gap-3 font-semibold"><span class="flex size-9 items-center justify-center rounded-full bg-brand-100"><x-icon name="plus" /></span> Ajukan surat baru</span>
                <x-icon name="chevron" class="size-4" />
            </a>
        </section>

        @foreach ($announcements as $a)
            <div class="mt-4 flex gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                <x-icon name="megaphone" class="size-5 shrink-0" />
                <div><p class="font-semibold">{{ $a->title }}</p><p class="mt-0.5 whitespace-pre-line">{{ $a->body }}</p></div>
            </div>
        @endforeach

        @if ($needAction->isNotEmpty())
            <h2 class="mt-6 text-sm font-semibold uppercase tracking-wide text-slate-500">Perlu perhatian</h2>
            <div class="mt-2 space-y-2">
                @foreach ($needAction as $r)
                    @php $ready = $r->status === RequestStatus::Ready; @endphp
                    <a href="{{ route('citizen.requests.show', $r) }}" class="flex items-center gap-3 rounded-xl border p-4 {{ $ready ? 'border-green-200 bg-green-50' : 'border-amber-200 bg-amber-50' }}">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full {{ $ready ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}"><x-icon :name="$ready ? 'check' : 'alert'" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold {{ $ready ? 'text-green-900' : 'text-amber-900' }}">{{ $ready ? 'Surat siap diambil' : 'Perlu diperbaiki' }}</span>
                            <span class="block truncate text-xs {{ $ready ? 'text-green-800' : 'text-amber-800' }}">{{ $r->letterType->name }} · {{ $r->subject_name }}</span>
                        </span>
                        <x-icon name="chevron" class="size-4 text-slate-400" />
                    </a>
                @endforeach
            </div>
        @endif

        <h2 class="mt-6 text-sm font-semibold uppercase tracking-wide text-slate-500">Pengajuan saya</h2>
        <div class="mt-2 space-y-3">
            @forelse ($requests as $r)
                <a href="{{ route('citizen.requests.show', $r) }}" class="card block p-4 active:bg-slate-50">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold leading-snug">{{ $r->letterType->name }}</p>
                            <p class="mt-0.5 truncate text-sm text-slate-500">{{ $r->subject_name }}</p>
                        </div>
                        <x-status-badge :status="$r->status" />
                    </div>
                    <div class="mt-3"><x-progress-mini :status="$r->status" /></div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-400">
                        <span class="font-mono">{{ $r->code }}</span>
                        <span>{{ $r->created_at->translatedFormat('j M Y') }}</span>
                    </div>
                </a>
            @empty
                <div class="card p-8 text-center">
                    <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-icon name="doc" class="size-6" /></span>
                    <p class="mt-3 font-medium">Belum ada pengajuan</p>
                    <p class="mt-1 text-sm text-slate-500">Tekan tombol <strong>Ajukan</strong> untuk membuat surat pertama Anda.</p>
                </div>
            @endforelse
        </div>
        <div class="mt-4">{{ $requests->links() }}</div>
    @endif
</x-layouts.app>
