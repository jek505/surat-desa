@php
    use App\Enums\RequestStatus;
    use App\Enums\Role;
    $d = $r->data ?? [];
    $canManage = auth()->user()->hasRole(Role::Admin, Role::Operator);
    $s = $r->status;
@endphp
<x-layouts.staff :title="'Pengajuan '.$r->code">
    <a href="{{ route('staff.requests.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="arrow-left" class="size-4" /> Daftar pengajuan</a>

    <div class="mt-3 grid gap-6 xl:grid-cols-[1fr_380px]">
        <div class="space-y-6">
            <section class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-[13px] bg-brand-100 text-brand-700"><x-icon :name="'surat-'.$r->letterType->code" class="size-[26px]" stroke-width="1.8" /></span>
                        <div>
                            <p class="kode text-[13px] text-muted">{{ $r->code }}</p>
                            <h2 class="text-xl font-extrabold leading-tight">{{ $r->letterType->name }}</h2>
                            <p class="mt-0.5 text-sm text-muted">untuk <strong class="text-ink">{{ $r->subject_name }}</strong> · masuk {{ $r->created_at->translatedFormat('j F Y, H:i') }}</p>
                        </div>
                    </div>
                    <x-status-badge :status="$s" class="text-sm" />
                </div>
                @if ($r->letter)
                    <div class="mt-4 rounded-xl border-[1.5px] border-dashed border-line-strong bg-page p-3.5 text-sm">
                        <p>Nomor surat: <strong class="kode">{{ $r->letter->number }}</strong> · Tanggal {{ $r->letter->issued_on->translatedFormat('j F Y') }}</p>
                        <p class="text-muted">Penandatangan: {{ $r->letter->signatory_name }} ({{ $r->letter->signatory_title }})</p>
                        @if ($r->letter->recipient_name)
                            <p class="text-muted">Diterima oleh {{ $r->letter->recipient_name }} pada {{ $r->letter->handed_over_at->translatedFormat('j F Y H:i') }}</p>
                        @endif
                        @if ($r->letter->isCancelled())
                            <p class="text-bahaya">Dibatalkan: {{ $r->letter->cancel_reason }}</p>
                        @endif
                    </div>
                @endif
            </section>

            <section class="card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold">Data pemohon</h3>
                    @if ($canManage && $s->isEditableByStaff() && ! $r->isPurged())
                        <a href="{{ route('staff.requests.edit', $r) }}" class="btn-secondary btn-sm">Koreksi data</a>
                    @endif
                </div>
                @if ($r->isPurged())
                    <p class="mt-3 text-sm text-muted">Data isian sudah dihapus otomatis pada {{ $r->data_purged_at->translatedFormat('j F Y') }} sesuai masa simpan. Buku agenda tetap tersimpan.</p>
                @else
                    <dl class="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[180px_1fr]">
                        <dt class="text-muted">Nama</dt><dd class="font-medium">{{ $d['name'] ?? '' }}</dd>
                        <dt class="text-muted">NIK</dt>
                        <dd x-data="revealNik('{{ route('staff.requests.nik', $r) }}')">
                            <span class="kode" x-text="nik ?? '{{ $r->maskedNik() }}'"></span>
                            @if ($canManage)
                                <button type="button" x-show="! nik" @click="show()" class="ml-2 text-xs link" :disabled="loading">Lihat lengkap</button>
                            @endif
                        </dd>
                        <dt class="text-muted">Tempat, tanggal lahir</dt><dd>{{ $d['birth_place'] ?? '' }}, {{ ! empty($d['birth_date']) ? \Illuminate\Support\Carbon::parse($d['birth_date'])->translatedFormat('j F Y') : '' }}</dd>
                        <dt class="text-muted">Jenis kelamin</dt><dd>{{ $d['gender'] ?? '' }}</dd>
                        <dt class="text-muted">Agama</dt><dd>{{ $d['religion'] ?? '' }}</dd>
                        <dt class="text-muted">Status perkawinan</dt><dd>{{ $d['marital_status'] ?? '' }}</dd>
                        <dt class="text-muted">Pekerjaan</dt><dd>{{ $d['occupation'] ?? '' }}</dd>
                        <dt class="text-muted">Kewarganegaraan</dt><dd>{{ $d['nationality'] ?? '' }}</dd>
                        <dt class="text-muted">Alamat</dt><dd>{{ $d['address'] ?? '' }}</dd>
                        <dt class="text-muted">Keperluan</dt><dd>{{ $d['purpose'] ?? '' }}</dd>
                        @foreach ($r->letterType->fields as $field)
                            <dt class="text-muted">{{ $field->label }}</dt><dd>{{ $d['fields'][$field->key] ?? '-' }}</dd>
                        @endforeach
                        @if ($r->notes)
                            <dt class="text-muted">Keterangan pemohon</dt><dd class="whitespace-pre-line">{{ $r->notes }}</dd>
                        @endif
                    </dl>
                @endif

                @if ($r->attachments->isNotEmpty())
                    <div class="mt-4 border-t border-line pt-4">
                        <p class="text-sm font-medium">Berkas pendukung</p>
                        <ul class="mt-2 space-y-1 text-sm">
                            @foreach ($r->attachments as $a)
                                <li>
                                    @if ($canManage)
                                        <a href="{{ route('staff.attachments.show', $a) }}" target="_blank" class="link">{{ $a->name }}</a>
                                    @else
                                        {{ $a->name }}
                                    @endif
                                    <span class="text-xs text-muted">({{ number_format($a->size / 1024) }} KB)</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @elseif ($r->letterType->needs_attachments)
                    <p class="mt-4 border-t border-line pt-4 text-sm text-muted">Tidak ada berkas pendukung{{ in_array($s, [RequestStatus::Completed, RequestStatus::Rejected, RequestStatus::Expired, RequestStatus::Cancelled], true) ? ' (berkas dihapus otomatis setelah pengajuan selesai)' : '' }}.</p>
                @endif
            </section>

            @unless ($r->isPurged() || in_array($s, [RequestStatus::Rejected, RequestStatus::Cancelled, RequestStatus::Expired], true))
                <section class="card p-5">
                    <h3 class="mb-3 font-semibold">Pratinjau surat</h3>
                    <x-letter-preview :src="route('staff.requests.preview', $r)" :staff="true" />
                </section>
            @endunless
        </div>

        <aside class="space-y-6">
            <section class="card p-5">
                <h3 class="font-semibold">Pemohon</h3>
                @if ($r->user)
                    <div class="mt-3 flex items-center gap-3">
                        <x-avatar :user="$r->user" size="size-14" text="text-lg" />
                        <div class="min-w-0 text-sm">
                            @if ($canManage)
                                <a href="{{ route('staff.citizens.show', $r->user) }}" class="link font-semibold">{{ $r->user->name }}</a>
                            @else
                                <strong>{{ $r->user->name }}</strong>
                            @endif
                            <p class="text-muted">{{ $r->relationship === \App\Enums\Relationship::Self ? 'Mengajukan untuk diri sendiri' : 'Mengajukan untuk '.mb_strtolower($r->relationship->label()) }}</p>
                            <p class="kode text-xs text-muted">{{ \App\Support\Phone::display($r->user->phone) }}</p>
                        </div>
                    </div>
                    @php $notify = in_array($s, [RequestStatus::Ready, RequestStatus::Completed, RequestStatus::NeedsRevision, RequestStatus::Rejected], true); @endphp
                    <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" class="{{ $notify ? 'btn-wa' : 'btn-secondary' }} mt-3 w-full">
                        <x-icon-wa class="size-4" /> {{ $r->whatsappLabel() }}
                    </a>
                    @if ($notify)
                        <p class="mt-2 text-xs text-muted">Membuka WhatsApp dengan pesan yang sudah terisi. Anda bisa mengubahnya sebelum mengirim.</p>
                    @endif
                @else
                    <p class="mt-2 text-sm text-muted">Pengajuan offline, dibuat oleh {{ $r->creator?->name }}.</p>
                @endif
            </section>

            <section class="card space-y-4 p-5">
                <h3 class="font-semibold">Tindakan</h3>

                @if ($s === RequestStatus::Submitted && $canManage)
                    <form method="POST" action="{{ route('staff.requests.approve', $r) }}" onsubmit="return confirm('Setujui dan berikan nomor surat?')">
                        @csrf
                        <button class="btn-primary w-full">Setujui & beri nomor</button>
                    </form>
                    <details class="rounded-xl border-l-4 border-kuning bg-kuning-50 p-3" @if ($errors->has('note')) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold text-kuning-900">Kembalikan untuk perbaikan</summary>
                        <form method="POST" action="{{ route('staff.requests.revision', $r) }}" class="mt-3 space-y-2">
                            @csrf
                            <textarea name="note" rows="3" class="input" placeholder="Contoh: NIK kurang satu angka, mohon diperiksa." required data-required-message="Catatan perbaikan wajib diisi agar warga tahu apa yang harus diperbaiki.">{{ old('note') }}</textarea>
                            @error('note')<p class="text-xs text-bahaya">{{ $message }}</p>@enderror
                            <button class="btn-warning btn-sm w-full">Kirim ke warga</button>
                        </form>
                    </details>
                @endif

                @if (in_array($s, [RequestStatus::Submitted, RequestStatus::NeedsRevision], true) && $canManage)
                    <details class="rounded-xl border-l-4 border-bahaya bg-bahaya-50 p-3" @if ($errors->has('reason')) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold text-bahaya-800">Tolak pengajuan</summary>
                        <form method="POST" action="{{ route('staff.requests.reject', $r) }}" class="mt-3 space-y-2">
                            @csrf
                            <textarea name="reason" rows="3" class="input" placeholder="Alasan penolakan" required data-required-message="Alasan penolakan wajib diisi.">{{ old('reason') }}</textarea>
                            @error('reason')<p class="text-xs text-bahaya">{{ $message }}</p>@enderror
                            <button class="btn-danger btn-sm w-full">Tolak</button>
                        </form>
                    </details>
                @endif

                @if ($s->isNumbered() && $canManage && ! $r->letter?->isCancelled())
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('staff.requests.download', [$r, 'pdf']) }}" class="btn-primary">Unduh PDF</a>
                        <a href="{{ route('staff.requests.download', [$r, 'docx']) }}" class="btn-secondary">Unduh Word</a>
                    </div>
                    @if ($s === RequestStatus::Approved)
                        <p class="text-xs text-muted">Mengunduh pertama kali mengubah status menjadi Menunggu TTD.</p>
                    @endif
                @endif

                @if (in_array($s, [RequestStatus::Approved, RequestStatus::AwaitingSignature], true))
                    <form method="POST" action="{{ route('staff.requests.sign', $r) }}">
                        @csrf
                        <button class="btn-primary w-full">Tandai sudah ditandatangani</button>
                    </form>
                @endif

                @if ($s === RequestStatus::Ready && $canManage)
                    <form method="POST" action="{{ route('staff.requests.handover', $r) }}" id="serahkan" class="scroll-mt-6 space-y-2 rounded-xl border-l-4 border-stempel bg-stempel-50 p-3.5">
                        @csrf
                        <label class="text-sm font-bold text-stempel-700" for="recipient">Serahkan surat</label>
                        <p class="text-xs text-muted">Tanyakan kode pengajuan <strong class="kode text-ink">{{ $r->code }}</strong> kepada yang mengambil.</p>
                        <input id="recipient" name="recipient" class="input" value="{{ $r->subject_name }}" placeholder="Nama penerima" required data-required-message="Nama penerima wajib diisi.">
                        <p class="text-xs text-muted">Ubah nama bila surat diambil oleh anggota keluarga.</p>
                        <button class="btn-primary btn-sm w-full">Catat penyerahan</button>
                    </form>
                @endif

                @if (in_array($s, [RequestStatus::Approved, RequestStatus::AwaitingSignature, RequestStatus::Ready], true) && $canManage)
                    <details class="rounded-lg border border-line p-3">
                        <summary class="cursor-pointer text-sm font-semibold text-bahaya">Batalkan surat bernomor</summary>
                        <form method="POST" action="{{ route('staff.requests.cancel-letter', $r) }}" class="mt-3 space-y-2" onsubmit="return confirm('Nomor surat tidak akan dipakai ulang. Lanjutkan?')">
                            @csrf
                            <textarea name="reason" rows="2" class="input" placeholder="Alasan, misalnya salah data setelah ditandatangani" required data-required-message="Alasan pembatalan wajib diisi."></textarea>
                            <button class="btn-danger btn-sm w-full">Batalkan surat</button>
                        </form>
                    </details>
                @endif

                @if ($s->isFinal())
                    <p class="text-sm text-muted">Tidak ada tindakan lagi untuk status ini.</p>
                @endif
            </section>

            <section class="card p-5">
                <h3 class="font-semibold">Riwayat status</h3>
                <ol class="mt-3 space-y-3 border-l-2 border-brand-200 pl-4 text-sm">
                    @foreach ($r->histories->reverse() as $h)
                        <li>
                            <p class="font-medium">{{ $h->to_status->label() }}</p>
                            <p class="text-xs text-muted">{{ $h->created_at->translatedFormat('j M Y H:i') }} · {{ $h->user?->name ?? 'Sistem' }}</p>
                            @if ($h->note)<p class="mt-0.5 text-muted">{{ $h->note }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>
</x-layouts.staff>
