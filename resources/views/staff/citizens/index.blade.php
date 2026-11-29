{{-- Mockup "Akun warga · aktivasi" --}}
@php
    use App\Enums\AccountStatus;
    use App\Models\Setting;
    use App\Support\Phone;
    $tabs = [[AccountStatus::Pending->value, 'Menunggu aktivasi'], [AccountStatus::Active->value, 'Aktif'], [AccountStatus::Rejected->value, 'Ditolak'], ['all', 'Semua']];
@endphp
<x-layouts.staff title="Akun warga">
    <div class="-mt-1 flex flex-wrap items-center justify-between gap-3 border-b-[1.5px] border-line">
        <nav aria-label="Status akun" class="flex gap-1 overflow-x-auto">
            @foreach ($tabs as [$value, $label])
                @php $on = $status === $value; $n = $value === 'all' ? $counts->sum() : ($counts[$value] ?? 0); @endphp
                <a href="{{ route('staff.citizens.index', ['status' => $value, 'q' => $search ?: null]) }}" @if ($on) aria-current="page" @endif @class([
                    '-mb-[1.5px] inline-flex items-center gap-2 border-b-[3px] p-3 text-sm whitespace-nowrap no-underline',
                    'border-brand-700 font-bold text-ink' => $on,
                    'border-transparent font-medium text-muted hover:text-ink' => ! $on,
                ])>
                    {{ $label }}
                    @if ($value === AccountStatus::Pending->value && $n)
                        <span @class(['rounded-md px-[7px] py-px font-mono text-[13px] font-bold', 'bg-brand-700 text-white' => $on, 'bg-[#E8ECE9] text-[#3B4740]' => ! $on])>{{ $n }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <form class="mb-2" role="search">
            <input type="hidden" name="status" value="{{ $status }}">
            <label class="flex min-h-10 items-center gap-2 rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 focus-within:border-brand-700">
                <x-icon name="search" class="size-4 text-muted" stroke-width="2" />
                <input type="search" name="q" value="{{ $search }}" aria-label="Cari warga" placeholder="Cari nama, nomor WA, atau NIK" class="w-[220px] bg-transparent text-sm text-ink focus:outline-none">
            </label>
        </form>
    </div>

    @if ($status === AccountStatus::Pending->value)
        <p class="mt-3.5 text-sm text-muted">Cocokkan nama dan NIK dengan buku induk penduduk. Foto profil membantu mengenali warga.</p>
    @endif

    @if ($users->isEmpty())
        <div class="mt-8 text-center">
            <div class="mx-auto h-[120px] w-[140px]"><x-pati pose="siap" /></div>
            <p class="mt-2 font-semibold">{{ $search ? 'Tidak ada warga yang cocok.' : 'Tidak ada akun di sini.' }}</p>
        </div>
    @else
        <div class="mt-3.5 grid grid-cols-[repeat(auto-fill,minmax(340px,1fr))] gap-3.5">
            @foreach ($users as $i => $u)
                <article class="baris rounded-2xl border-[1.5px] border-line bg-white p-[18px]" style="animation-delay: {{ min($i, 10) * 40 }}ms" x-data="{ tolak: false }">
                    <div class="flex items-center gap-3.5">
                        <x-avatar :user="$u" size="size-16" text="text-xl" class="ring-0!" />
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('staff.citizens.show', $u) }}" class="text-[17px] font-extrabold text-ink no-underline hover:underline">{{ $u->name }}</a>
                            <span class="block font-mono text-[15px] text-[#3B4740]" x-data="revealNik('{{ route('staff.citizens.nik', $u) }}')">
                                <span x-text="nik ?? '{{ $u->maskedNik() }}'">{{ $u->maskedNik() }}</span>
                                <button type="button" x-show="! nik" @click="show()" class="ml-1 font-sans text-xs font-bold text-brand-700 hover:underline">Lihat</button>
                            </span>
                            <span class="block text-[13px] text-muted">{{ Phone::display($u->phone) }} · daftar {{ $u->created_at->diffForHumans() }}</span>
                        </div>
                        @if ($u->status !== AccountStatus::Pending)
                            <span @class(['self-start rounded-full px-2.5 py-0.5 text-xs font-bold', 'bg-brand-100 text-brand-700' => $u->status === AccountStatus::Active, 'bg-bahaya-50 text-bahaya-800' => $u->status === AccountStatus::Rejected])>{{ $u->status->label() }}</span>
                        @endif
                    </div>

                    <div class="mt-3.5 flex gap-2">
                        @if ($u->status !== AccountStatus::Active)
                            <form method="POST" action="{{ route('staff.citizens.activate', $u) }}" class="flex-1">@csrf<button class="tekan min-h-11 w-full rounded-[10px] bg-brand-700 text-sm font-bold text-white hover:bg-brand-800">Aktifkan</button></form>
                        @else
                            <a href="{{ route('staff.citizens.show', $u) }}" class="tekan flex min-h-11 flex-1 items-center justify-center rounded-[10px] border-[1.5px] border-brand-700 text-sm font-bold no-underline hover:bg-brand-50">Buka akun · {{ $u->letter_requests_count }} pengajuan</a>
                        @endif
                        @if ($u->status === AccountStatus::Pending)
                            <button type="button" @click="tolak = ! tolak" :aria-expanded="tolak" class="tekan min-h-11 flex-1 rounded-[10px] border-[1.5px] border-bahaya text-sm font-bold text-bahaya-800" :class="tolak ? 'bg-bahaya-50' : 'bg-white'">Tolak</button>
                        @endif
                        <a href="{{ $u->whatsappUrl('Halo '.$u->name.', kami dari kantor '.Setting::get('village_name').' terkait pendaftaran akun layanan surat Anda.') }}" target="_blank" rel="noopener" aria-label="Hubungi {{ $u->name }} via WhatsApp"
                            class="flex size-11 flex-none items-center justify-center rounded-[10px] border-[1.5px] border-line text-[#1A7F45] hover:border-[#1A7F45]"><x-icon-wa class="size-5" /></a>
                    </div>
                    @if ($u->status === AccountStatus::Pending)
                        <form x-show="tolak" x-cloak method="POST" action="{{ route('staff.citizens.reject', $u) }}" class="buka mt-3 flex flex-col gap-2">
                            @csrf
                            <label class="text-sm font-semibold" for="alasan-{{ $u->id }}">Alasan penolakan</label>
                            <input id="alasan-{{ $u->id }}" name="reason" class="block w-full rounded-[10px] border-[1.5px] border-line-strong px-3 py-2.5 text-[15px] focus:border-brand-700 focus:outline-none" placeholder="Misalnya NIK tidak terdaftar di desa" required data-label="Alasan penolakan">
                            <button class="tekan min-h-11 rounded-[10px] bg-bahaya text-sm font-bold text-white hover:bg-bahaya-800">Tolak pendaftaran</button>
                        </form>
                    @elseif ($u->status === AccountStatus::Rejected && $u->rejection_reason)
                        <p class="mt-3 rounded-[10px] bg-bahaya-50 px-3 py-2 text-[13px] text-bahaya-800">Alasan: {{ $u->rejection_reason }}</p>
                    @endif
                </article>
            @endforeach
        </div>
        @if ($users->hasPages())
            <div class="mt-4">{{ $users->links() }}</div>
        @endif
    @endif
</x-layouts.staff>
