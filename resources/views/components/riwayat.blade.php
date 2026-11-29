{{-- Mockup "Detail + pratinjau" bagian Riwayat: langkah selesai (penuh), sedang berjalan (denyut), belum (abu). --}}
@props(['request'])
@php
    use App\Enums\RequestStatus as S;
    $r = $request;
    $s = $r->status;
    $at = fn (S $status) => $r->histories->where('to_status', $status)->sortByDesc('created_at')->first()?->created_at;
    $waktu = function ($t) {
        if (! $t) {
            return '';
        }
        $hari = match (true) {
            $t->isToday() => 'Hari ini',
            $t->isYesterday() => 'Kemarin',
            default => $t->translatedFormat($t->year === now()->year ? 'j M' : 'j M Y'),
        };

        return $hari.', '.$t->format('H.i');
    };

    $langkah = [
        ['Diajukan', $r->created_at],
        [$s === S::NeedsRevision ? 'Perlu perbaikan' : 'Diperiksa petugas', $at(S::Approved)],
        ['Disetujui, nomor keluar', $at(S::Approved)],
        ['Ditandatangani Kepala Desa', $at(S::Ready)],
        ['Siap diambil', $at(S::Ready)],
        ['Surat diserahkan', $at(S::Completed)],
    ];
    // Indeks langkah yang sedang berjalan.
    $now = match ($s) {
        S::Submitted, S::NeedsRevision => 1,
        S::Approved, S::AwaitingSignature => 3,
        S::Ready => 5,
        S::Completed => 6,
        default => -1,
    };
@endphp
<ol class="m-0 list-none p-0">
    @foreach ($langkah as $i => [$judul, $t])
        @php
            $state = $i < $now ? 'done' : ($i === $now ? 'now' : 'todo');
            $warn = $state === 'now' && $s === S::NeedsRevision;
            $ket = match (true) {
                $state === 'done' => $waktu($t),
                $warn => 'Menunggu perbaikan Anda',
                $state === 'now' => 'Sedang berjalan',
                default => '',
            };
        @endphp
        <li class="flex gap-3" @if ($state === 'now') aria-current="step" @endif>
            <span class="flex flex-col items-center">
                <span @class([
                    'size-3.5 flex-none rounded-full border-2',
                    'border-brand-700 bg-brand-700' => $state === 'done',
                    'aktif-denyut border-brand-700 bg-white' => $state === 'now' && ! $warn,
                    'border-kuning-700 bg-kuning' => $warn,
                    'border-[#9AA59F] bg-white' => $state === 'todo',
                ])></span>
                <span @class(['min-h-4 w-0.5 flex-1', 'bg-transparent' => $loop->last, 'bg-brand-700' => ! $loop->last && $state === 'done', 'bg-line' => ! $loop->last && $state !== 'done'])></span>
            </span>
            <span class="-mt-[3px] pb-3">
                <span @class(['block text-[15px]', 'font-bold' => $state === 'now', 'font-medium' => $state !== 'now', 'text-muted' => $state === 'todo'])>{{ $judul }}</span>
                @if ($ket)<span class="block text-[13px] text-muted">{{ $ket }}</span>@endif
            </span>
        </li>
    @endforeach
</ol>
