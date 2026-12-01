{{-- Mockup "Antrean TTD & pengambilan" (petugas) dan "Kepala Desa · antrean TTD (HP)" --}}
@php
    use App\Enums\RequestStatus;
    use App\Enums\Role;
    use App\Models\Setting;
    use Illuminate\Support\Str;
    $user = auth()->user();
    $isKades = $user->role === Role::Kades;
    $canManage = $user->hasRole(Role::Admin, Role::Operator);
    $semua = $requests->pluck('id')->map(fn ($id) => (string) $id)->values();
    // Tanda tangan dilakukan di kertas: hanya surat yang sudah dicetak (Menunggu TTD) yang bisa ditandai.
    $dicetak = $requests->where('status', RequestStatus::AwaitingSignature)->values();
    $belumDicetak = $requests->where('status', RequestStatus::Approved)->values();
    $idDicetak = $dicetak->pluck('id')->map(fn ($id) => (string) $id)->values();
    $reminder = Setting::int('pickup_reminder_days');
    $txt = 'block w-full rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 py-[11px] text-[15px] font-normal text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
@endphp

@if ($isKades)
    <x-layouts.staff title="Menunggu tanda tangan" :kepala="false">
        <div class="mx-auto max-w-[560px] lg:max-w-3xl" x-data="{ dipilih: [], semua: @js($idDicetak) }">
            <header class="-mx-4 -mt-6 bg-brand-700 px-[18px] pt-[18px] pb-5 text-white lg:mx-0 lg:mt-0 lg:rounded-2xl">
                <p class="text-[13px] text-brand-200">Kepala {{ Setting::get('village_name') }}</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-[-0.02em]">Menunggu tanda tangan</h1>
                <p class="mt-1.5 text-sm text-[#DCE8E0]">Setelah surat ditandatangani dan distempel, tandai di sini agar warga tahu suratnya siap diambil.</p>
            </header>

            <form method="POST" action="{{ route('staff.signatures.sign') }}" class="mt-4 flex flex-col gap-2.5">
                @csrf
                @error('ids')<p class="rounded-xl bg-bahaya-50 px-4 py-2.5 text-sm font-semibold text-bahaya-800">{{ $message }}</p>@enderror
                @if ($dicetak->isEmpty())
                    <div class="py-8 text-center">
                        <div class="mx-auto h-[130px] w-[150px]"><x-pati pose="siap" /></div>
                        <p class="mt-2 font-bold">Tidak ada surat yang menunggu tanda tangan.</p>
                        <p class="text-sm text-muted">Surat yang sudah disetujui petugas akan muncul di sini.</p>
                    </div>
                @else
                    <button type="button" @click="dipilih = dipilih.length === semua.length ? [] : [...semua]"
                        class="min-h-10 self-start px-1 text-sm font-bold text-brand-700"
                        x-text="dipilih.length === semua.length ? 'Batalkan semua pilihan' : 'Pilih semua ({{ $dicetak->count() }})'">Pilih semua</button>
                    <div class="grid gap-2.5 lg:grid-cols-2">
                        @foreach ($dicetak as $r)
                            <label class="kartu-garis flex cursor-pointer items-center gap-3 rounded-[14px] border-2 p-3.5 has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-kuning"
                                :class="dipilih.includes('{{ $r->id }}') ? 'border-brand-700 bg-brand-50' : 'border-line bg-white'">
                                <input type="checkbox" name="ids[]" value="{{ $r->id }}" x-model="dipilih" class="sr-only">
                                <span class="flex size-[26px] flex-none items-center justify-center rounded-[7px] border-2 text-white"
                                    :class="dipilih.includes('{{ $r->id }}') ? 'border-brand-700 bg-brand-700' : 'border-line-strong bg-white'">
                                    <span x-show="dipilih.includes('{{ $r->id }}')" x-cloak class="cek-masuk"><x-icon name="check" class="size-4" stroke-width="3" /></span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <strong class="block text-[15px]">{{ Str::after($r->letterType->name, 'Surat ') }}</strong>
                                    <span class="block text-[13px] text-[#3B4740]">{{ $r->subject_name }}</span>
                                    <span class="block truncate font-mono text-[13px] text-muted">{{ $r->letter?->number ?? 'belum bernomor' }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div class="sticky bottom-0 -mx-4 mt-2 border-t-[1.5px] border-line bg-white px-[18px] pt-3 pb-[max(18px,env(safe-area-inset-bottom))] lg:mx-0 lg:rounded-2xl lg:border-[1.5px]">
                        <button class="tekan min-h-14 w-full rounded-[14px] text-base font-bold transition-colors" :disabled="! dipilih.length"
                            :class="dipilih.length ? 'bg-brand-700 text-white hover:bg-brand-800' : 'bg-[#E8ECE9] text-[#3B4740]'"
                            x-text="dipilih.length ? 'Tandai ' + dipilih.length + ' surat sudah ditandatangani' : 'Pilih surat yang sudah ditandatangani'">Pilih surat yang sudah ditandatangani</button>
                    </div>
                @endif
                @if ($requests->hasPages())
                    <div class="mt-2">{{ $requests->links() }}</div>
                @endif
            </form>

            @if ($belumDicetak->isNotEmpty())
                <p class="mt-4 rounded-xl bg-kuning-50 px-4 py-3 text-sm text-[#3D3300]">{{ $belumDicetak->count() }} surat sudah disetujui tetapi belum dicetak petugas. Surat itu muncul di sini setelah dicetak.</p>
            @endif
            @if ($ready->isNotEmpty())
                <p class="mt-6 text-sm text-muted">{{ $ready->count() }} surat sudah siap diambil warga.</p>
            @endif
        </div>
    </x-layouts.staff>
@else
    <x-layouts.staff title="Antrean TTD & pengambilan">
        <div class="flex flex-col gap-6">
            {{-- Menunggu tanda tangan --}}
            <section class="overflow-hidden rounded-2xl border-[1.5px] border-line bg-white" x-data="{ dipilih: [], semua: @js($semua), dicetak: @js($idDicetak), get siapTtd() { return this.dipilih.filter(id => this.dicetak.includes(id)) } }">
                <form method="POST" action="{{ route('staff.signatures.sign') }}" id="form-ttd">@csrf</form>
                <form method="POST" action="{{ route('staff.signatures.print') }}" id="form-cetak">@csrf</form>
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E4E9E5] px-[18px] py-4">
                    <div>
                        <h2 class="text-[17px] font-extrabold">Menunggu tanda tangan</h2>
                        <p class="mt-0.5 text-[13px] text-muted">Cetak, bawa ke Kepala Desa, lalu tandai setelah ditandatangani dan distempel. Surat yang belum dicetak tidak bisa ditandai.</p>
                    </div>
                    @if ($requests->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            <template x-for="id in dipilih" :key="'c' + id"><input type="hidden" name="ids[]" :value="id" form="form-cetak"></template>
                            <template x-for="id in siapTtd" :key="'t' + id"><input type="hidden" name="ids[]" :value="id" form="form-ttd"></template>
                            @if ($canManage)
                                <button form="form-cetak" :disabled="! dipilih.length" class="tekan inline-flex min-h-[42px] items-center gap-2 rounded-[10px] border-[1.5px] border-brand-700 bg-white px-3.5 text-sm font-bold text-brand-700 hover:bg-brand-50 disabled:opacity-50">
                                    <x-icon name="printer" class="size-[18px]" stroke-width="2" /><span x-text="dipilih.length ? 'Cetak ' + dipilih.length + ' surat' : 'Cetak surat'">Cetak surat</span>
                                </button>
                            @endif
                            <button form="form-ttd" :disabled="! siapTtd.length" :title="dipilih.length && ! siapTtd.length ? 'Surat yang dipilih belum dicetak' : ''" class="tekan min-h-[42px] rounded-[10px] bg-brand-700 px-3.5 text-sm font-bold text-white hover:bg-brand-800 disabled:opacity-50"
                                x-text="siapTtd.length ? 'Tandai ' + siapTtd.length + ' sudah ditandatangani' : 'Tandai sudah ditandatangani'">Tandai sudah ditandatangani</button>
                        </div>
                    @endif
                </div>
                @error('ids')<p class="border-b border-[#E4E9E5] bg-bahaya-50 px-[18px] py-2.5 text-sm font-semibold text-bahaya-800">{{ $message }}</p>@enderror
                @if ($requests->isEmpty())
                    <p class="px-[18px] py-6 text-sm text-muted">Tidak ada surat yang menunggu tanda tangan. Surat yang sudah disetujui akan muncul di sini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[680px] border-collapse text-sm">
                            <thead>
                                <tr class="bg-[#F7F9F7] text-left text-xs tracking-[0.04em] text-muted uppercase">
                                    <th class="w-9 py-2.5 pr-2 pl-[18px]">
                                        <input type="checkbox" aria-label="Pilih semua" class="size-5 accent-brand-700" :checked="dipilih.length === semua.length" @change="dipilih = $event.target.checked ? [...semua] : []">
                                    </th>
                                    <th class="px-2 py-2.5 font-bold">Nomor surat</th>
                                    <th class="px-2 py-2.5 font-bold">Jenis</th>
                                    <th class="px-2 py-2.5 font-bold">Nama</th>
                                    <th class="py-2.5 pr-[18px] pl-2 font-bold">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($requests as $r)
                                    <tr class="border-t border-[#E4E9E5]" :class="dipilih.includes('{{ $r->id }}') ? 'bg-[#F3F8F4]' : 'bg-white'">
                                        <td class="py-3 pr-2 pl-[18px]"><input type="checkbox" value="{{ $r->id }}" x-model="dipilih" aria-label="Pilih {{ $r->letter?->number ?? $r->code }}" class="size-5 accent-brand-700"></td>
                                        <td class="px-2 py-3"><a href="{{ route('staff.requests.show', $r) }}" class="font-mono font-bold whitespace-nowrap text-ink">{{ $r->letter?->number ?? 'belum bernomor' }}</a></td>
                                        <td class="px-2 py-3">{{ Str::after($r->letterType->name, 'Surat ') }}</td>
                                        <td class="px-2 py-3"><strong>{{ $r->subject_name }}</strong></td>
                                        <td class="py-3 pr-[18px] pl-2">
                                            @if ($r->status === RequestStatus::Approved)
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-kuning-50 py-1 pr-2.5 pl-2 text-[13px] font-bold whitespace-nowrap text-kuning-900"><x-icon name="printer" class="size-3.5" stroke-width="2.4" />Belum dicetak</span>
                                            @else
                                                <x-status-badge :status="$r->status" />
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @if ($requests->hasPages())
                    <div class="border-t border-[#E4E9E5] px-[18px] py-3">{{ $requests->links() }}</div>
                @endif
            </section>

            {{-- Siap diambil --}}
            <section class="overflow-hidden rounded-2xl border-[1.5px] border-line bg-white" x-data="{ buka: null }">
                <div class="border-b border-[#E4E9E5] px-[18px] py-4">
                    <h2 class="text-[17px] font-extrabold">Siap diambil</h2>
                    <p class="mt-0.5 text-[13px] text-muted">Tanyakan kode pengajuan kepada yang mengambil. Boleh diwakilkan keluarga.</p>
                </div>
                @forelse ($ready as $r)
                    @php
                        $sejak = $r->histories()->where('to_status', RequestStatus::Ready)->latest()->value('created_at') ?? $r->updated_at;
                        $hari = (int) \Illuminate\Support\Carbon::parse($sejak)->startOfDay()->diffInDays(today());
                        $lama = $hari >= $reminder;
                    @endphp
                    <div class="border-t border-[#E4E9E5] first:border-t-0">
                        <div class="flex flex-wrap items-center gap-3.5 px-[18px] py-3.5">
                            <a href="{{ route('staff.requests.show', $r) }}" class="w-[150px] font-mono text-[15px] font-bold text-ink">{{ $r->code }}</a>
                            <span class="min-w-[180px] flex-1"><strong class="block">{{ $r->subject_name }}</strong><span class="text-[13px] text-muted">{{ Str::after($r->letterType->name, 'Surat ') }}</span></span>
                            <span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[13px] font-bold', 'bg-bahaya-50 text-bahaya-800' => $lama, 'bg-[#E8ECE9] text-[#3B4740]' => ! $lama])>
                                {{ $lama ? $hari.' hari, belum diambil' : ($hari === 0 ? 'Siap sejak hari ini' : ($hari === 1 ? 'Siap sejak kemarin' : 'Siap sejak '.$hari.' hari lalu')) }}
                            </span>
                            @if ($r->contactPhone())
                                <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" class="tekan inline-flex min-h-10 items-center gap-1.5 rounded-[10px] border-[1.5px] border-line px-3 text-sm font-bold text-[#1A7F45] no-underline hover:border-[#1A7F45]"><x-icon-wa class="size-4" />Kabari</a>
                            @endif
                            @if ($canManage)
                                <button type="button" @click="buka = buka === {{ $r->id }} ? null : {{ $r->id }}" :aria-expanded="buka === {{ $r->id }}"
                                    class="tekan min-h-10 rounded-[10px] border-[1.5px] border-brand-700 px-3.5 text-sm font-bold"
                                    :class="buka === {{ $r->id }} ? 'bg-brand-700 text-white' : 'bg-white text-brand-700'">Serahkan</button>
                            @endif
                        </div>
                        @if ($canManage)
                            <form method="POST" action="{{ route('staff.requests.handover', $r) }}" x-show="buka === {{ $r->id }}" x-cloak class="buka mx-[18px] mb-4 flex flex-wrap items-end gap-3 rounded-xl bg-page p-4">
                                @csrf
                                <label class="flex flex-[1_1_200px] flex-col gap-1.5 text-sm font-semibold">Nama penerima
                                    <input name="recipient" value="{{ $r->subject_name }}" class="{{ $txt }}" required data-label="Nama penerima">
                                </label>
                                <label class="flex flex-[1_1_160px] flex-col gap-1.5 text-sm font-semibold">Hubungan
                                    <input name="relation" placeholder="Misalnya istri pemohon" class="{{ $txt }}">
                                </label>
                                <button class="tekan min-h-[46px] rounded-[10px] bg-brand-700 px-[18px] text-sm font-bold text-white hover:bg-brand-800">Catat penyerahan</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="px-[18px] py-6 text-sm text-muted">Belum ada surat yang siap diambil.</p>
                @endforelse
                @if ($ready->hasPages())
                    <div class="border-t border-[#E4E9E5] px-[18px] py-3">{{ $ready->links() }}</div>
                @endif
            </section>
        </div>
    </x-layouts.staff>
@endif
