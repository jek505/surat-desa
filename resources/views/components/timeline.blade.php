@props(['status'])
@php
    use App\Enums\RequestStatus;
    $steps = [
        [RequestStatus::Submitted, 'Diperiksa petugas', 'Petugas memeriksa data Anda.'],
        [RequestStatus::Approved, 'Disetujui', 'Surat mendapat nomor resmi.'],
        [RequestStatus::AwaitingSignature, 'Ditandatangani', 'Menunggu tanda tangan Kepala Desa.'],
        [RequestStatus::Ready, 'Siap diambil', 'Ambil di kantor desa dengan kode pengajuan.'],
        [RequestStatus::Completed, 'Selesai', 'Surat sudah diterima.'],
    ];
    $current = $status->progressIndex();
@endphp
<ol class="relative space-y-5">
    @foreach ($steps as $i => [$step, $label, $desc])
        @php
            $done = $i < $current || $status === RequestStatus::Completed;
            $now = $i === $current && $status !== RequestStatus::Completed;
            $warn = $now && $status === RequestStatus::NeedsRevision;
        @endphp
        <li class="relative flex gap-3">
            @unless ($loop->last)
                <span class="absolute top-8 left-[15px] h-[calc(100%-0.75rem)] w-0.5 {{ $done ? 'bg-brand-700' : 'bg-line' }}" aria-hidden="true"></span>
            @endunless
            <span class="relative z-10 flex size-8 shrink-0 items-center justify-center rounded-full text-xs font-bold
                {{ $done ? 'bg-brand-700 text-white' : ($warn ? 'bg-kuning text-white ring-4 ring-kuning/50' : ($now ? 'bg-brand-700 text-white ring-4 ring-brand-100' : 'bg-line text-muted')) }}">
                @if ($done)<x-icon name="check" class="size-4" />@elseif ($warn)!@else{{ $i + 1 }}@endif
            </span>
            <div class="pt-1">
                <p class="text-sm {{ $now ? 'font-semibold text-ink' : ($done ? 'text-ink' : 'text-line-strong') }}">{{ $warn ? 'Perlu perbaikan' : $label }}</p>
                @if ($now)<p class="text-xs text-muted">{{ $warn ? 'Perbaiki data sesuai catatan petugas.' : $desc }}</p>@endif
            </div>
        </li>
    @endforeach
</ol>
