{{-- Mockup "Dasbor operator": pekerjaan hari ini per tab, dari yang paling lama menunggu --}}
@php
    use App\Models\User;
    use Illuminate\Support\Str;

    $warnaAvatar = ['bg-brand-200', 'bg-[#FFE9A8]', 'bg-brand-200', 'bg-[#E3DCF3]'];
    $inisial = fn ($nama) => collect(preg_split('/\s+/', trim((string) $nama)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
    $sejak = function ($item, string $tab) {
        if ($item instanceof User) {
            return $item->created_at;
        }
        return $item->histories->sortByDesc('created_at')->first()?->created_at ?? $item->updated_at;
    };
    $umur = function ($t) {
        $jam = (int) $t->diffInHours(now());

        return $jam < 24 ? max(1, $jam).' jam' : (int) floor($jam / 24).' hari';
    };
    $pertama = collect($tabs)->search(fn ($t) => $t['items']->isNotEmpty()) ?: 'periksa';
@endphp
<x-layouts.staff>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="font-mono text-sm text-muted">{{ now()->translatedFormat('l, j F Y') }}</p>
            <h1 class="mt-1 text-[30px] leading-tight font-extrabold tracking-[-0.025em]">Pekerjaan hari ini</h1>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <form method="GET" action="{{ route('staff.requests.index') }}" role="search">
                <label class="flex min-h-11 items-center gap-2 rounded-[10px] border-[1.5px] border-line bg-white px-3 focus-within:border-brand-700">
                    <x-icon name="search" class="size-[18px] text-muted" stroke-width="2" />
                    <span class="sr-only">Cari pengajuan</span>
                    <input type="search" name="q" placeholder="Cari kode atau nama" class="w-[200px] bg-transparent text-[15px] text-ink outline-offset-4 focus:outline-none">
                    <input type="hidden" name="status" value="all">
                </label>
            </form>
            <a href="{{ route('staff.requests.offline') }}" class="tekan inline-flex min-h-11 items-center gap-2 rounded-[10px] bg-brand-700 px-4 text-sm font-bold text-white no-underline hover:bg-brand-800 hover:text-white">
                <x-icon name="plus" class="size-[18px]" stroke-width="2.2" />Pengajuan warga datang langsung
            </a>
        </div>
    </div>

    @if ($issue)
        <x-staff.peringatan-sistem :issue="$issue" class="mt-5" />
    @endif

    <div class="mt-6 flex flex-wrap items-start gap-6">
        <section class="min-w-0 flex-[3_1_620px] rounded-2xl border-[1.5px] border-line bg-white" x-data="{ tab: @js($pertama) }">
            <div role="tablist" aria-label="Saring pekerjaan" class="flex gap-1 overflow-x-auto border-b-[1.5px] border-line px-2.5 pt-1.5">
                @foreach ($tabs as $key => $t)
                    <button type="button" role="tab" id="tab-{{ $key }}" :aria-selected="tab === '{{ $key }}'" aria-controls="panel-{{ $key }}" @click="tab = '{{ $key }}'"
                        class="-mb-[1.5px] inline-flex items-center gap-2 border-b-[3px] px-3 py-3.5 text-sm whitespace-nowrap"
                        :class="tab === '{{ $key }}' ? 'border-brand-700 font-bold text-ink' : 'border-transparent font-medium text-muted hover:text-ink'">
                        {{ $t['label'] }}
                        <span class="rounded-md px-[7px] py-px font-mono text-[13px] font-bold" :class="tab === '{{ $key }}' ? 'bg-brand-700 text-white' : 'bg-[#E8ECE9] text-[#3B4740]'">{{ $t['items']->count() }}</span>
                    </button>
                @endforeach
            </div>

            @foreach ($tabs as $key => $t)
                <div role="tabpanel" id="panel-{{ $key }}" aria-labelledby="tab-{{ $key }}" x-show="tab === '{{ $key }}'" @if ($key !== $pertama) x-cloak @endif>
                    @if ($t['items']->isEmpty())
                        <div class="px-4 py-10 text-center">
                            <div class="mx-auto h-[110px] w-[130px]"><x-pati pose="siap" /></div>
                            <p class="mt-2 text-sm font-semibold">Tidak ada yang menunggu di sini.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[640px] border-collapse text-sm">
                                <thead>
                                    <tr class="text-left text-xs tracking-[0.04em] text-muted uppercase">
                                        <th class="px-4 py-3 font-bold">Pemohon</th>
                                        <th class="px-2 py-3 font-bold">Surat</th>
                                        <th class="px-2 py-3 font-bold">Kode</th>
                                        <th class="px-2 py-3 font-bold">Menunggu</th>
                                        <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($t['items'] as $i => $item)
                                        @php
                                            $akun = $item instanceof User;
                                            $t0 = $sejak($item, $key);
                                            $hari = $t0->diffInDays(now());
                                            $lvl = $hari >= $t['merah'] ? 2 : ($hari >= 1 ? 1 : 0);
                                            $nama = $akun ? $item->name : ($item->user?->name ?? $item->subject_name);
                                            $untuk = match (true) {
                                                $akun => 'mendaftar '.($hari < 1 ? 'hari ini' : $hari.' hari lalu'),
                                                $key === 'ttd' && $item->letter => 'nomor '.$item->letter->number,
                                                $key === 'siap' => 'siap sejak '.($hari < 1 ? 'hari ini' : ($hari === 1 ? 'kemarin' : $hari.' hari lalu')),
                                                $item->relationship->value === 'self' => 'untuk diri sendiri',
                                                default => 'untuk '.$item->subject_name.', '.Str::lower($item->relationship->label()),
                                            };
                                            $url = $akun ? route('staff.citizens.show', $item) : route('staff.requests.show', $item);
                                        @endphp
                                        <tr class="baris border-t border-[#E4E9E5] hover:bg-page" style="animation-delay: {{ min($i, 10) * 40 }}ms">
                                            <td class="px-4 py-3">
                                                <span class="flex items-center gap-2.5">
                                                    <span class="flex size-9 flex-none items-center justify-center rounded-full text-xs font-extrabold text-brand-700 {{ $warnaAvatar[$i % 4] }}">{{ $inisial($nama) }}</span>
                                                    <span><strong class="block text-sm">{{ $nama }}</strong><span class="text-xs text-muted">{{ $untuk }}</span></span>
                                                </span>
                                            </td>
                                            <td class="px-2 py-3">
                                                <span class="flex items-center gap-2">
                                                    @if ($akun)
                                                        <x-icon name="id-card" class="size-[18px] text-brand-700" stroke-width="2" />Akun baru
                                                    @else
                                                        <x-icon :name="'surat-'.$item->letterType->code" class="size-[18px] text-brand-700" stroke-width="2" />{{ Str::after($item->letterType->name, 'Surat ') }}
                                                    @endif
                                                </span>
                                            </td>
                                            <td class="px-2 py-3 font-mono text-sm whitespace-nowrap">{{ $akun ? $item->maskedNik() : $item->code }}</td>
                                            <td class="px-2 py-3">
                                                <span @class([
                                                    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[13px] font-bold whitespace-nowrap',
                                                    'bg-bahaya-50 text-bahaya-800' => $lvl === 2,
                                                    'bg-kuning-50 text-kuning-900' => $lvl === 1,
                                                    'bg-[#E8ECE9] text-[#3B4740]' => $lvl === 0,
                                                ])><x-icon :name="$lvl ? 'alert' : 'clock'" class="size-3.5" stroke-width="2.4" />{{ $umur($t0) }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <a href="{{ $url }}" class="inline-flex min-h-9 items-center rounded-lg border-[1.5px] border-brand-700 px-3.5 text-[13px] font-bold text-brand-700 no-underline hover:bg-brand-50">{{ $t['aksi'] }}</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endforeach
            <p class="border-t border-[#E4E9E5] px-4 py-3.5 text-[13px] text-muted">Diurutkan dari yang paling lama menunggu.</p>
        </section>

        <aside class="flex min-w-0 flex-[1_1_280px] flex-col gap-4">
            <section class="rounded-2xl border-[1.5px] border-line bg-white p-[18px]">
                <h2 class="text-[15px] font-extrabold">Belum diambil lebih dari {{ $reminderDays }} hari</h2>
                @forelse ($notPickedUp as $r)
                    @php $siapSejak = $r->histories->where('to_status', \App\Enums\RequestStatus::Ready)->sortByDesc('created_at')->first()?->created_at; @endphp
                    <div class="mt-3.5 flex items-center gap-2.5">
                        <a href="{{ route('staff.requests.show', $r) }}" class="min-w-0 flex-1 text-ink no-underline hover:text-ink">
                            <strong class="block truncate text-sm">{{ $r->subject_name }}</strong>
                            <span class="text-xs text-muted"><span class="font-mono">{{ $r->code }}</span> · siap {{ $siapSejak ? (int) $siapSejak->diffInDays(now()) : '–' }} hari</span>
                        </a>
                        @if ($r->whatsappUrl())
                            <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" aria-label="Kabari {{ $r->subject_name }} lewat WhatsApp" class="flex size-10 flex-none items-center justify-center rounded-[10px] border-[1.5px] border-line text-brand-700 hover:border-brand-700"><x-icon name="phone" class="size-[18px]" stroke-width="2" /></a>
                        @endif
                    </div>
                @empty
                    <p class="mt-2 text-sm text-muted">Tidak ada. Semua surat sudah diambil tepat waktu.</p>
                @endforelse
            </section>
            <section class="rounded-2xl border-[1.5px] border-line bg-white p-[18px]">
                <h2 class="text-[15px] font-extrabold">{{ now()->translatedFormat('F') }}</h2>
                <dl class="mt-3 grid grid-cols-2 gap-3">
                    <div><dt class="text-xs text-muted">Surat terbit</dt><dd class="mt-0.5 font-mono text-[26px] font-bold">{{ $kpi['issued_this_month'] }}</dd></div>
                    <div><dt class="text-xs text-muted">Rata-rata proses</dt><dd class="mt-0.5 font-mono text-[26px] font-bold">{{ $kpi['avg_days'] !== null ? str_replace('.', ',', $kpi['avg_days']) : '–' }}<span class="font-sans text-[13px] font-medium text-muted"> hari</span></dd></div>
                </dl>
                <a href="{{ route('staff.agenda.index') }}" class="mt-3 inline-block text-[13px] font-bold">Buka buku agenda</a>
            </section>
        </aside>
    </div>
</x-layouts.staff>
