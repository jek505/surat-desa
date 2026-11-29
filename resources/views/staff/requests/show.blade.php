{{-- Mockup "Pengajuan · detail & keputusan" --}}
@php
    use App\Enums\Relationship;
    use App\Enums\RequestStatus;
    use App\Enums\Role;
    use App\Models\Setting;
    use App\Services\DocumentRenderer;
    use App\Support\Phone;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Str;

    $d = $r->data ?? [];
    $canManage = auth()->user()->hasRole(Role::Admin, Role::Operator);
    $s = $r->status;
    $closed = in_array($s, [RequestStatus::Rejected, RequestStatus::Cancelled, RequestStatus::Expired], true);
    $hubungan = [
        Relationship::Spouse->value => 'suami/istrinya', Relationship::Child->value => 'anaknya', Relationship::Parent->value => 'orang tuanya',
        Relationship::Sibling->value => 'saudaranya', Relationship::Other->value => 'orang lain',
    ];
    $riwayat = [
        RequestStatus::Submitted->value => 'Diajukan oleh', RequestStatus::NeedsRevision->value => 'Dikembalikan untuk perbaikan oleh',
        RequestStatus::Approved->value => 'Disetujui dan diberi nomor oleh', RequestStatus::AwaitingSignature->value => 'Dicetak oleh',
        RequestStatus::Ready->value => 'Ditandatangani, dicatat oleh', RequestStatus::Completed->value => 'Diserahkan, dicatat oleh',
        RequestStatus::Rejected->value => 'Ditolak oleh', RequestStatus::Expired->value => 'Kedaluwarsa', RequestStatus::Cancelled->value => 'Dibatalkan oleh',
    ];
    $notify = $r->contactPhone() && in_array($s, [RequestStatus::Ready, RequestStatus::Completed, RequestStatus::NeedsRevision, RequestStatus::Rejected], true);
    $pdf = DocumentRenderer::isAvailable();
    $openNote = $errors->has('note') ? 'perbaikan' : ($errors->has('reason') ? 'tolak' : '');
    $txt = 'block w-full rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 py-2.5 text-[15px] font-normal text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
@endphp
<x-layouts.staff :title="$r->letterType->name.' '.$r->code" :kepala="false">
    <a href="{{ route('staff.requests.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold no-underline hover:text-ink"><x-icon name="arrow-left" class="size-4" stroke-width="2.2" />Pengajuan</a>
    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-[28px] leading-tight font-extrabold tracking-[-0.02em]">{{ Str::after($r->letterType->name, 'Surat ') }}</h1>
            <span class="font-mono text-lg font-bold text-[#3B4740]">{{ $r->code }}</span>
            <x-status-badge :status="$s" />
        </div>
        @if ($r->contactPhone())
            <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" @class([
                'tekan inline-flex min-h-11 items-center gap-2 rounded-[10px] px-3.5 text-sm font-bold no-underline',
                'bg-[#1A7F45] text-white hover:bg-[#156B3A] hover:text-white' => $notify,
                'border-[1.5px] border-brand-700 text-brand-700 hover:bg-brand-50' => ! $notify,
            ])><x-icon-wa class="size-[18px]" />{{ $notify ? $r->whatsappLabel() : 'Hubungi pemohon via WA' }}</a>
        @endif
    </div>

    <div class="mt-5 flex flex-wrap items-start gap-5">
        <div class="flex min-w-0 flex-[3_1_520px] flex-col gap-4">
            {{-- Data pemohon --}}
            <section class="rounded-2xl border-[1.5px] border-line bg-white p-5">
                <div class="flex items-center gap-3.5 border-b border-[#E4E9E5] pb-4">
                    @if ($r->user)
                        <x-avatar :user="$r->user" size="size-[52px]" text="text-base" />
                        <div class="min-w-0 flex-1">
                            <span class="block text-[13px] text-muted">Diajukan oleh pemilik akun</span>
                            @if ($canManage)
                                <a href="{{ route('staff.citizens.show', $r->user) }}" class="text-base font-bold text-ink hover:underline">{{ $r->user->name }}</a>
                            @else
                                <strong class="text-base">{{ $r->user->name }}</strong>
                            @endif
                            <span class="text-sm text-[#3B4740]">{{ $r->relationship === Relationship::Self ? 'untuk dirinya sendiri' : 'untuk '.($hubungan[$r->relationship->value] ?? 'orang lain') }}</span>
                            <span class="block font-mono text-xs text-muted">{{ Phone::display($r->user->phone) }}</span>
                        </div>
                    @else
                        <span class="flex size-[52px] flex-none items-center justify-center rounded-full bg-brand-200 text-brand-700"><x-icon name="building" class="size-6" stroke-width="2" /></span>
                        <div class="min-w-0 flex-1">
                            <span class="block text-[13px] text-muted">Warga datang langsung</span>
                            <strong class="text-base">Dicatat oleh {{ $r->creator?->name ?? 'petugas' }}</strong>
                        </div>
                    @endif
                    <span class="text-[13px] whitespace-nowrap text-muted">{{ $r->created_at->translatedFormat('j M Y, H.i') }}</span>
                </div>

                @if ($r->letter)
                    <div class="mt-4 rounded-xl border-[1.5px] border-dashed border-[#9AA59F] bg-page px-4 py-3 text-sm">
                        <p>Nomor surat <strong class="font-mono text-base">{{ $r->letter->number }}</strong> · {{ $r->letter->issued_on->translatedFormat('j F Y') }}</p>
                        <p class="text-muted">Penandatangan: {{ $r->letter->signatory_name }} ({{ $r->letter->signatory_title }})</p>
                        @if ($r->letter->recipient_name)
                            <p class="text-muted">Diterima {{ $r->letter->recipient_name }} pada {{ $r->letter->handed_over_at->translatedFormat('j F Y H.i') }}</p>
                        @endif
                        @if ($r->letter->isCancelled())
                            <p class="font-semibold text-bahaya-800">Dibatalkan: {{ $r->letter->cancel_reason }}</p>
                        @endif
                    </div>
                @endif

                @if ($r->isPurged())
                    <p class="mt-4 text-sm text-muted">Data isian sudah dihapus otomatis pada {{ $r->data_purged_at->translatedFormat('j F Y') }} sesuai masa simpan. Buku agenda tetap tersimpan.</p>
                @else
                    <dl class="mt-4 grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-x-6 gap-y-3.5 text-[15px]">
                        <div><dt class="text-xs text-muted">Nama</dt><dd class="mt-0.5 font-semibold">{{ $d['name'] ?? '' }}</dd></div>
                        <div x-data="revealNik('{{ route('staff.requests.nik', $r) }}')">
                            <dt class="text-xs text-muted">NIK</dt>
                            <dd class="mt-0.5 flex items-center gap-2.5">
                                <span class="font-mono text-base font-bold" x-text="nik ?? '{{ $r->maskedNik() }}'">{{ $r->maskedNik() }}</span>
                                @if ($canManage)
                                    <button type="button" x-show="! nik" @click="show()" :disabled="loading" class="min-h-8 rounded-lg border-[1.5px] border-line bg-white px-2.5 text-[13px] font-bold text-brand-700 hover:border-brand-700">Lihat</button>
                                    <button type="button" x-show="nik" x-cloak @click="nik = null" class="min-h-8 rounded-lg border-[1.5px] border-line bg-white px-2.5 text-[13px] font-bold text-brand-700 hover:border-brand-700">Sembunyikan</button>
                                @endif
                            </dd>
                            <dd x-show="nik" x-cloak class="buka mt-1 text-xs text-kuning-900">Tercatat di log: {{ auth()->user()->name }} melihat NIK penuh.</dd>
                        </div>
                        <div><dt class="text-xs text-muted">Tempat, tanggal lahir</dt><dd class="mt-0.5">{{ $d['birth_place'] ?? '' }}{{ ! empty($d['birth_date']) ? ', '.Carbon::parse($d['birth_date'])->translatedFormat('j F Y') : '' }}</dd></div>
                        <div><dt class="text-xs text-muted">Jenis kelamin · agama</dt><dd class="mt-0.5">{{ $d['gender'] ?? '' }} · {{ $d['religion'] ?? '' }}</dd></div>
                        <div><dt class="text-xs text-muted">Status perkawinan</dt><dd class="mt-0.5">{{ $d['marital_status'] ?? '' }}</dd></div>
                        <div><dt class="text-xs text-muted">Pekerjaan</dt><dd class="mt-0.5">{{ $d['occupation'] ?? '' }}</dd></div>
                        <div><dt class="text-xs text-muted">Kewarganegaraan</dt><dd class="mt-0.5">{{ $d['nationality'] ?? '' }}</dd></div>
                        <div><dt class="text-xs text-muted">Alamat</dt><dd class="mt-0.5">{{ $d['address'] ?? '' }}</dd></div>
                        @foreach ($r->letterType->fields as $field)
                            <div><dt class="text-xs text-muted">{{ $field->label }}</dt><dd class="mt-0.5">{{ $d['fields'][$field->key] ?? '–' }}</dd></div>
                        @endforeach
                        <div><dt class="text-xs text-muted">Keperluan</dt><dd class="mt-0.5">{{ $d['purpose'] ?? '' }}</dd></div>
                        @if ($r->notes)
                            <div class="col-span-full"><dt class="text-xs text-muted">Keterangan dari pemohon</dt><dd class="mt-0.5 whitespace-pre-line">{{ $r->notes }}</dd></div>
                        @endif
                    </dl>

                    @if ($r->attachments->isNotEmpty())
                        <div class="mt-4 flex flex-wrap gap-2 border-t border-[#E4E9E5] pt-4">
                            @foreach ($r->attachments as $a)
                                @if ($canManage)
                                    <a href="{{ route('staff.attachments.show', $a) }}" target="_blank" class="inline-flex min-h-10 items-center gap-2 rounded-[10px] border-[1.5px] border-line px-3 text-sm font-semibold no-underline hover:border-brand-700"><x-icon name="paperclip" class="size-4" />{{ $a->name }} <span class="font-normal text-muted">{{ number_format($a->size / 1024) }} KB</span></a>
                                @else
                                    <span class="inline-flex min-h-10 items-center gap-2 rounded-[10px] border-[1.5px] border-line px-3 text-sm"><x-icon name="paperclip" class="size-4" />{{ $a->name }}</span>
                                @endif
                            @endforeach
                        </div>
                    @elseif ($r->letterType->needs_attachments)
                        <p class="mt-4 border-t border-[#E4E9E5] pt-4 text-sm text-muted">Tidak ada berkas pendukung{{ $s->isFinal() ? ' (berkas dihapus otomatis setelah pengajuan selesai)' : '' }}.</p>
                    @endif

                    @if ($canManage && $s->isEditableByStaff())
                        <a href="{{ route('staff.requests.edit', $r) }}" class="mt-4 inline-flex min-h-10 items-center gap-2 rounded-[10px] border-[1.5px] border-line px-3 text-sm font-bold no-underline hover:border-brand-700"><x-icon name="edit" class="size-4" stroke-width="2" />Koreksi data</a>
                    @endif
                @endif
            </section>

            <section class="rounded-2xl border-[1.5px] border-line bg-white p-5">
                <h2 class="text-base font-extrabold">Riwayat</h2>
                <ol class="mt-3 flex flex-col gap-2.5 text-sm">
                    @foreach ($r->histories->sortBy('created_at') as $h)
                        <li class="flex gap-2.5">
                            <span class="w-[110px] flex-none font-mono text-muted">{{ $h->created_at->translatedFormat('j M H.i') }}</span>
                            <span>
                                {{ $riwayat[$h->to_status->value] ?? $h->to_status->label() }}
                                @if ($h->to_status !== RequestStatus::Expired)<strong>{{ $h->user?->name ?? 'sistem' }}</strong>@endif
                                @if ($h->note)<span class="block text-[13px] text-muted">{{ $h->note }}</span>@endif
                            </span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <aside class="flex min-w-0 flex-[2_1_320px] flex-col gap-4">
            {{-- Keputusan / tindakan sesuai status --}}
            <section class="rounded-2xl border-2 border-ink bg-white p-5" x-data="{ catatan: @js($openNote) }">
                @if ($s === RequestStatus::Submitted && $canManage)
                    <h2 class="text-base font-extrabold">Keputusan</h2>
                    <p class="mt-1.5 text-sm text-muted">Nomor surat diberikan saat disetujui.</p>
                    <div class="mt-3.5 flex flex-col gap-2">
                        <form method="POST" action="{{ route('staff.requests.approve', $r) }}" onsubmit="return confirm('Setujui dan berikan nomor surat? Nomor tidak bisa dipakai ulang.')">
                            @csrf
                            <button class="tekan inline-flex min-h-[50px] w-full items-center justify-center gap-2 rounded-xl bg-brand-700 text-[15px] font-bold text-white hover:bg-brand-800"><x-icon name="check" class="size-[18px]" stroke-width="2.4" />Setujui dan beri nomor</button>
                        </form>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="catatan = catatan === 'perbaikan' ? '' : 'perbaikan'" :aria-pressed="catatan === 'perbaikan'" class="tekan min-h-[46px] rounded-xl border-[1.5px] border-[#C98F00] text-sm font-bold text-kuning-900" :class="catatan === 'perbaikan' ? 'bg-kuning-50' : 'bg-white'">Minta perbaikan</button>
                            <button type="button" @click="catatan = catatan === 'tolak' ? '' : 'tolak'" :aria-pressed="catatan === 'tolak'" class="tekan min-h-[46px] rounded-xl border-[1.5px] border-bahaya text-sm font-bold text-bahaya-800" :class="catatan === 'tolak' ? 'bg-bahaya-50' : 'bg-white'">Tolak</button>
                        </div>
                    </div>
                @elseif ($s === RequestStatus::NeedsRevision && $canManage)
                    <h2 class="text-base font-extrabold">Menunggu perbaikan warga</h2>
                    <p class="mt-1.5 text-sm text-muted">Catatan: “{{ $r->revision_note }}”@if ($r->expires_at) Kedaluwarsa {{ $r->expires_at->translatedFormat('j F Y H.i') }}.@endif</p>
                    <button type="button" @click="catatan = catatan === 'tolak' ? '' : 'tolak'" class="tekan mt-3.5 min-h-[46px] w-full rounded-xl border-[1.5px] border-bahaya text-sm font-bold text-bahaya-800" :class="catatan === 'tolak' ? 'bg-bahaya-50' : 'bg-white'">Tolak pengajuan</button>
                @elseif (in_array($s, [RequestStatus::Approved, RequestStatus::AwaitingSignature], true))
                    <h2 class="text-base font-extrabold">{{ $s === RequestStatus::Approved ? 'Cetak surat' : 'Menunggu tanda tangan' }}</h2>
                    <p class="mt-1.5 text-sm text-muted">
                        @if ($s === RequestStatus::AwaitingSignature)
                            Surat sudah dicetak. Setelah Kepala Desa menandatangani, tandai di sini atau di Antrean TTD.
                        @elseif ($canManage)
                            Tanda tangan dilakukan di kertas, jadi cetak dulu. Mengunduh pertama kali mengubah status menjadi Menunggu TTD.
                        @else
                            Surat belum dicetak petugas. Tanda tangan bisa dicatat setelah surat dicetak.
                        @endif
                    </p>
                    <div class="mt-3.5 flex flex-col gap-2">
                        @if ($canManage && ! $r->letter?->isCancelled())
                            <div class="grid grid-cols-2 gap-2">
                                @if ($pdf)
                                    <a href="{{ route('staff.requests.download', [$r, 'pdf']) }}" class="tekan inline-flex min-h-[46px] items-center justify-center gap-2 rounded-xl bg-brand-700 text-sm font-bold text-white no-underline hover:bg-brand-800 hover:text-white"><x-icon name="printer" class="size-[18px]" stroke-width="2" />Unduh PDF</a>
                                @else
                                    <span class="inline-flex min-h-[46px] items-center justify-center rounded-xl bg-[#E4E9E5] text-sm font-bold text-muted" title="LibreOffice belum terpasang">PDF belum bisa</span>
                                @endif
                                <a href="{{ route('staff.requests.download', [$r, 'docx']) }}" class="tekan inline-flex min-h-[46px] items-center justify-center gap-2 rounded-xl border-[1.5px] border-brand-700 text-sm font-bold no-underline hover:bg-brand-50"><x-icon name="download" class="size-[18px]" stroke-width="2" />Unduh Word</a>
                            </div>
                        @endif
                        @if ($s === RequestStatus::AwaitingSignature)
                            <form method="POST" action="{{ route('staff.requests.sign', $r) }}">
                                @csrf
                                <button class="tekan inline-flex min-h-[50px] w-full items-center justify-center gap-2 rounded-xl {{ $canManage ? 'border-[1.5px] border-brand-700 bg-white text-brand-700 hover:bg-brand-50' : 'bg-brand-700 text-white hover:bg-brand-800' }} text-[15px] font-bold"><x-icon name="signature" class="size-[18px]" stroke-width="2" />Tandai sudah ditandatangani</button>
                            </form>
                        @endif
                    </div>
                @elseif ($s === RequestStatus::Ready && $canManage)
                    <h2 class="text-base font-extrabold">Serahkan surat</h2>
                    <p class="mt-1.5 text-sm text-muted">Tanyakan kode pengajuan <strong class="font-mono text-ink">{{ $r->code }}</strong> kepada yang mengambil.</p>
                    <form method="POST" action="{{ route('staff.requests.handover', $r) }}" id="serahkan" class="mt-3.5 flex scroll-mt-6 flex-col gap-2">
                        @csrf
                        <label class="flex flex-col gap-1.5 text-sm font-semibold">Nama penerima
                            <input name="recipient" value="{{ $r->subject_name }}" class="{{ $txt }}" required data-label="Nama penerima">
                        </label>
                        <label class="flex flex-col gap-1.5 text-sm font-semibold">Hubungan <span class="sr-only">penerima</span>
                            <input name="relation" placeholder="Kosongkan bila diambil sendiri" class="{{ $txt }}">
                        </label>
                        <button class="tekan min-h-[50px] rounded-xl bg-brand-700 text-[15px] font-bold text-white hover:bg-brand-800">Catat penyerahan</button>
                    </form>
                @else
                    <h2 class="text-base font-extrabold">Keputusan</h2>
                    <p class="mt-1.5 text-sm text-muted">
                        @if ($s->isFinal()) Tidak ada tindakan lagi untuk status ini.
                        @else Pengajuan ini diproses oleh operator desa.
                        @endif
                    </p>
                @endif

                {{-- Catatan perbaikan / penolakan --}}
                @if ($canManage && in_array($s, [RequestStatus::Submitted, RequestStatus::NeedsRevision], true))
                    <form method="POST" action="{{ route('staff.requests.revision', $r) }}" x-show="catatan === 'perbaikan'" x-cloak class="buka mt-3.5 flex flex-col gap-1.5 text-sm font-semibold">
                        @csrf
                        <label for="note">Yang perlu diperbaiki warga</label>
                        <textarea id="note" name="note" rows="3" class="{{ $txt }} resize-y" placeholder="Contoh: Lengkapi RT/RW pada alamat." required data-required-message="Catatan perbaikan wajib diisi agar warga tahu apa yang harus diperbaiki.">{{ old('note') }}</textarea>
                        @error('note')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
                        <span class="text-xs font-normal text-muted">Ditampilkan ke warga. Kedaluwarsa bila tidak diperbaiki dalam {{ min(7, max(3, Setting::int('revision_expiry_days'))) }} hari.</span>
                        <button class="tekan min-h-11 rounded-[10px] bg-kuning-700 text-sm font-bold text-white hover:bg-kuning-900">Kirim ke warga</button>
                    </form>
                    <form method="POST" action="{{ route('staff.requests.reject', $r) }}" x-show="catatan === 'tolak'" x-cloak class="buka mt-3.5 flex flex-col gap-1.5 text-sm font-semibold">
                        @csrf
                        <label for="reason">Alasan penolakan</label>
                        <textarea id="reason" name="reason" rows="3" class="{{ $txt }} resize-y" required data-required-message="Alasan penolakan wajib diisi.">{{ old('reason') }}</textarea>
                        @error('reason')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
                        <span class="text-xs font-normal text-muted">Ditampilkan ke warga. Pengajuan tidak bisa dilanjutkan.</span>
                        <button class="tekan min-h-11 rounded-[10px] bg-bahaya text-sm font-bold text-white hover:bg-bahaya-800">Tolak pengajuan</button>
                    </form>
                @endif

                {{-- Cetak ulang: surat rusak/hilang atau perlu salinan. Nomor tetap sama, tercatat di log. --}}
                @if ($canManage && in_array($s, [RequestStatus::Ready, RequestStatus::Completed], true) && $r->letter && ! $r->letter->isCancelled() && ! $r->isPurged())
                    <div class="mt-4 border-t border-[#E4E9E5] pt-3.5">
                        <p class="text-sm font-bold">Cetak ulang</p>
                        <p class="mt-0.5 text-[13px] text-muted">Untuk surat rusak atau hilang. Nomor tetap {{ $r->letter->number }}; unduhan tercatat di log.</p>
                        <div class="mt-2.5 grid grid-cols-2 gap-2">
                            @if ($pdf)
                                <a href="{{ route('staff.requests.download', [$r, 'pdf']) }}" class="tekan inline-flex min-h-11 items-center justify-center gap-2 rounded-[10px] border-[1.5px] border-brand-700 text-sm font-bold no-underline hover:bg-brand-50"><x-icon name="printer" class="size-[18px]" stroke-width="2" />PDF</a>
                            @else
                                <span class="inline-flex min-h-11 items-center justify-center rounded-[10px] bg-[#E4E9E5] text-sm font-bold text-muted" title="LibreOffice belum terpasang">PDF belum bisa</span>
                            @endif
                            <a href="{{ route('staff.requests.download', [$r, 'docx']) }}" class="tekan inline-flex min-h-11 items-center justify-center gap-2 rounded-[10px] border-[1.5px] border-brand-700 text-sm font-bold no-underline hover:bg-brand-50"><x-icon name="download" class="size-[18px]" stroke-width="2" />Word</a>
                        </div>
                    </div>
                @endif

                @if ($canManage && in_array($s, [RequestStatus::Approved, RequestStatus::AwaitingSignature, RequestStatus::Ready], true))
                    <div class="mt-4 border-t border-[#E4E9E5] pt-3" x-data="{ batal: false }">
                        <button type="button" x-show="! batal" @click="batal = true" class="min-h-9 text-sm font-bold text-bahaya-800 underline underline-offset-4">Batalkan surat bernomor</button>
                        <form method="POST" action="{{ route('staff.requests.cancel-letter', $r) }}" x-show="batal" x-cloak class="buka flex flex-col gap-1.5 text-sm font-semibold">
                            @csrf
                            <label for="cancel_reason">Alasan pembatalan</label>
                            <textarea id="cancel_reason" name="reason" rows="2" class="{{ $txt }}" placeholder="Misalnya salah data setelah ditandatangani" required data-required-message="Alasan pembatalan wajib diisi."></textarea>
                            <span class="text-xs font-normal text-muted">Nomor surat tidak dipakai ulang dan tercatat batal di buku agenda.</span>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="batal = false" class="min-h-11 rounded-[10px] border-[1.5px] border-line bg-white font-bold">Tidak jadi</button>
                                <button class="min-h-11 rounded-[10px] bg-bahaya font-bold text-white hover:bg-bahaya-800">Batalkan surat</button>
                            </div>
                        </form>
                    </div>
                @endif
            </section>

            @unless ($r->isPurged() || $closed)
                <section class="rounded-2xl border-[1.5px] border-line bg-white p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-[15px] font-extrabold">Pratinjau surat</h2>
                        @unless ($pdf)<span class="text-xs font-semibold text-bahaya-800">LibreOffice belum terpasang</span>@endunless
                    </div>
                    @if ($pdf)
                        <div class="mt-2.5"><x-letter-preview :src="route('staff.requests.preview', $r)" :staff="true" /></div>
                    @else
                        <div class="mt-2.5 flex h-[180px] flex-col items-center justify-center gap-1.5 rounded-lg border-[1.5px] border-dashed border-line-strong bg-[#F7F9F7] p-3 text-center">
                            <div class="h-[76px] w-[90px]"><x-pati pose="bingung" /></div>
                            <span class="text-[13px] text-[#3B4740]">Pratinjau belum bisa dibuat. Data pengajuan tetap aman.</span>
                        </div>
                    @endif
                </section>
            @endunless
        </aside>
    </div>
</x-layouts.staff>
