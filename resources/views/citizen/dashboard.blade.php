<x-layouts.app title="Beranda">
    @if (! $user->isActive())
        <div class="card border-amber-200 bg-amber-50 p-6">
            <h1 class="text-lg font-bold text-amber-900">Akun Anda sedang menunggu aktivasi</h1>
            <p class="mt-2 text-sm text-amber-900">Petugas desa akan memeriksa nama dan NIK Anda. Setelah akun aktif, Anda bisa langsung mengajukan surat. Bila perlu, petugas akan menghubungi Anda lewat WhatsApp {{ \App\Support\Phone::display($user->phone) }}.</p>
            <p class="mt-3 text-sm text-amber-900">Sambil menunggu, Anda bisa melihat <a href="{{ route('public.requirements') }}" class="font-semibold underline">syarat surat</a>.</p>
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">Halo, {{ $user->name }}</h1>
                <p class="text-sm text-slate-600">Pantau pengajuan surat Anda di sini.</p>
            </div>
            <a href="{{ route('citizen.requests.choose') }}" class="btn-primary">+ Ajukan surat</a>
        </div>

        @foreach ($announcements as $a)
            <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                <p class="font-semibold">📢 {{ $a->title }}</p>
                <p class="mt-1 whitespace-pre-line">{{ $a->body }}</p>
            </div>
        @endforeach

        <h2 class="mt-8 text-lg font-semibold">Pengajuan saya</h2>
        <div class="mt-3 space-y-3">
            @forelse ($requests as $r)
                <a href="{{ route('citizen.requests.show', $r) }}" class="card block p-4 transition hover:border-brand-500">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold">{{ $r->letterType->name }}</p>
                            <p class="text-sm text-slate-600">Untuk: {{ $r->subject_name }} · <span class="font-mono text-xs">{{ $r->code }}</span></p>
                        </div>
                        <x-status-badge :status="$r->status" />
                    </div>
                    @if ($r->status->progressIndex() >= 0)
                        <div class="mt-4"><x-progress :status="$r->status" /></div>
                    @endif
                    @if ($r->status === \App\Enums\RequestStatus::NeedsRevision)
                        <p class="mt-3 text-sm font-medium text-amber-700">Perlu diperbaiki sebelum {{ $r->expires_at?->locale('id')->translatedFormat('j F Y') }}. Ketuk untuk melihat catatan.</p>
                    @elseif ($r->status === \App\Enums\RequestStatus::Ready)
                        <p class="mt-3 text-sm font-medium text-green-700">Silakan ambil di kantor desa dengan menyebut kode {{ $r->code }}.</p>
                    @endif
                </a>
            @empty
                <div class="card"><x-empty>Belum ada pengajuan. Tekan <strong>Ajukan surat</strong> untuk memulai.</x-empty></div>
            @endforelse
        </div>
        <div class="mt-4">{{ $requests->links() }}</div>
    @endif
</x-layouts.app>
