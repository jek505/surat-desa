@php
    use App\Enums\RequestStatus;
    use App\Enums\Role;
    $d = $r->data ?? [];
    $canManage = auth()->user()->hasRole(Role::Admin, Role::Operator);
    $s = $r->status;
@endphp
<x-layouts.staff :title="'Pengajuan '.$r->code">
    <a href="{{ route('staff.requests.index') }}" class="link text-sm">← Daftar pengajuan</a>

    <div class="mt-3 grid gap-6 xl:grid-cols-[1fr_380px]">
        <div class="space-y-6">
            <section class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-mono text-xs text-slate-500">{{ $r->code }}</p>
                        <h2 class="text-xl font-bold">{{ $r->letterType->name }}</h2>
                        <p class="text-sm text-slate-600">Untuk <strong>{{ $r->subject_name }}</strong></p>
                    </div>
                    <x-status-badge :status="$s" class="text-sm" />
                </div>
                @if ($r->letter)
                    <div class="mt-4 rounded-lg bg-slate-50 p-3 text-sm">
                        <p>Nomor surat: <strong class="font-mono">{{ $r->letter->number }}</strong> · Tanggal {{ $r->letter->issued_on->locale('id')->translatedFormat('j F Y') }}</p>
                        <p class="text-slate-600">Penandatangan: {{ $r->letter->signatory_name }} ({{ $r->letter->signatory_title }})</p>
                        @if ($r->letter->recipient_name)
                            <p class="text-slate-600">Diterima oleh {{ $r->letter->recipient_name }} pada {{ $r->letter->handed_over_at->locale('id')->translatedFormat('j F Y H:i') }}</p>
                        @endif
                        @if ($r->letter->isCancelled())
                            <p class="text-red-700">Dibatalkan: {{ $r->letter->cancel_reason }}</p>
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
                    <p class="mt-3 text-sm text-slate-500">Data isian sudah dihapus otomatis pada {{ $r->data_purged_at->locale('id')->translatedFormat('j F Y') }} sesuai masa simpan. Buku agenda tetap tersimpan.</p>
                @else
                    <dl class="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[180px_1fr]">
                        <dt class="text-slate-500">Nama</dt><dd class="font-medium">{{ $d['name'] ?? '' }}</dd>
                        <dt class="text-slate-500">NIK</dt>
                        <dd x-data="revealNik('{{ route('staff.requests.nik', $r) }}')">
                            <span class="font-mono" x-text="nik ?? '{{ $r->maskedNik() }}'"></span>
                            @if ($canManage)
                                <button type="button" x-show="! nik" @click="show()" class="ml-2 text-xs link" :disabled="loading">Lihat lengkap</button>
                            @endif
                        </dd>
                        <dt class="text-slate-500">Tempat, tanggal lahir</dt><dd>{{ $d['birth_place'] ?? '' }}, {{ ! empty($d['birth_date']) ? \Illuminate\Support\Carbon::parse($d['birth_date'])->locale('id')->translatedFormat('j F Y') : '' }}</dd>
                        <dt class="text-slate-500">Jenis kelamin</dt><dd>{{ $d['gender'] ?? '' }}</dd>
                        <dt class="text-slate-500">Agama</dt><dd>{{ $d['religion'] ?? '' }}</dd>
                        <dt class="text-slate-500">Status perkawinan</dt><dd>{{ $d['marital_status'] ?? '' }}</dd>
                        <dt class="text-slate-500">Pekerjaan</dt><dd>{{ $d['occupation'] ?? '' }}</dd>
                        <dt class="text-slate-500">Kewarganegaraan</dt><dd>{{ $d['nationality'] ?? '' }}</dd>
                        <dt class="text-slate-500">Alamat</dt><dd>{{ $d['address'] ?? '' }}</dd>
                        <dt class="text-slate-500">Keperluan</dt><dd>{{ $d['purpose'] ?? '' }}</dd>
                        @foreach ($r->letterType->fields as $field)
                            <dt class="text-slate-500">{{ $field->label }}</dt><dd>{{ $d['fields'][$field->key] ?? '-' }}</dd>
                        @endforeach
                        @if ($r->notes)
                            <dt class="text-slate-500">Keterangan pemohon</dt><dd class="whitespace-pre-line">{{ $r->notes }}</dd>
                        @endif
                    </dl>
                @endif

                @if ($r->attachments->isNotEmpty())
                    <div class="mt-4 border-t border-slate-100 pt-4">
                        <p class="text-sm font-medium">Berkas pendukung</p>
                        <ul class="mt-2 space-y-1 text-sm">
                            @foreach ($r->attachments as $a)
                                <li>
                                    @if ($canManage)
                                        <a href="{{ route('staff.attachments.show', $a) }}" target="_blank" class="link">{{ $a->name }}</a>
                                    @else
                                        {{ $a->name }}
                                    @endif
                                    <span class="text-xs text-slate-500">({{ number_format($a->size / 1024) }} KB)</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @elseif ($r->letterType->needs_attachments)
                    <p class="mt-4 border-t border-slate-100 pt-4 text-sm text-slate-500">Tidak ada berkas pendukung{{ in_array($s, [RequestStatus::Completed, RequestStatus::Rejected, RequestStatus::Expired, RequestStatus::Cancelled], true) ? ' (berkas dihapus otomatis setelah pengajuan selesai)' : '' }}.</p>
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
                    <p class="mt-2 text-sm"><a href="{{ $canManage ? route('staff.citizens.show', $r->user) : '#' }}" class="link">{{ $r->user->name }}</a></p>
                    <p class="text-sm text-slate-600">Hubungan: {{ $r->relationship->label() }}</p>
                    <p class="text-sm text-slate-600">WA: {{ \App\Support\Phone::display($r->user->phone) }}</p>
                    @php $notify = in_array($s, [RequestStatus::Ready, RequestStatus::Completed, RequestStatus::NeedsRevision, RequestStatus::Rejected], true); @endphp
                    <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" class="{{ $notify ? 'btn bg-[#25D366] text-white hover:bg-[#1ebe5a]' : 'btn-secondary' }} mt-3 w-full">
                        <x-icon-wa class="size-4" /> {{ $r->whatsappLabel() }}
                    </a>
                    @if ($notify)
                        <p class="mt-2 text-xs text-slate-500">Membuka WhatsApp dengan pesan yang sudah terisi. Anda bisa mengubahnya sebelum mengirim.</p>
                    @endif
                @else
                    <p class="mt-2 text-sm text-slate-600">Pengajuan offline, dibuat oleh {{ $r->creator?->name }}.</p>
                @endif
            </section>

            <section class="card space-y-4 p-5">
                <h3 class="font-semibold">Tindakan</h3>

                @if ($s === RequestStatus::Submitted && $canManage)
                    <form method="POST" action="{{ route('staff.requests.approve', $r) }}" onsubmit="return confirm('Setujui dan berikan nomor surat?')">
                        @csrf
                        <button class="btn-primary w-full">Setujui & beri nomor</button>
                    </form>
                    <details class="rounded-lg border border-amber-200 bg-amber-50 p-3" @if ($errors->has('note')) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold text-amber-900">Kembalikan untuk perbaikan</summary>
                        <form method="POST" action="{{ route('staff.requests.revision', $r) }}" class="mt-3 space-y-2">
                            @csrf
                            <textarea name="note" rows="3" class="input" placeholder="Contoh: NIK kurang satu angka, mohon diperiksa." required data-required-message="Catatan perbaikan wajib diisi agar warga tahu apa yang harus diperbaiki.">{{ old('note') }}</textarea>
                            @error('note')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                            <button class="btn-warning btn-sm w-full">Kirim ke warga</button>
                        </form>
                    </details>
                @endif

                @if (in_array($s, [RequestStatus::Submitted, RequestStatus::NeedsRevision], true) && $canManage)
                    <details class="rounded-lg border border-red-200 bg-red-50 p-3" @if ($errors->has('reason')) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold text-red-800">Tolak pengajuan</summary>
                        <form method="POST" action="{{ route('staff.requests.reject', $r) }}" class="mt-3 space-y-2">
                            @csrf
                            <textarea name="reason" rows="3" class="input" placeholder="Alasan penolakan" required data-required-message="Alasan penolakan wajib diisi.">{{ old('reason') }}</textarea>
                            @error('reason')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                            <button class="btn-danger btn-sm w-full">Tolak</button>
                        </form>
                    </details>
                @endif

                @if ($s->isNumbered() && $canManage && ! $r->letter?->isCancelled())
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('staff.requests.download', [$r, 'pdf']) }}" class="btn-primary">Unduh PDF</a>
                        <a href="{{ route('staff.requests.download', [$r, 'docx']) }}" class="btn-secondary">Unduh Word</a>
                    </div>
                    <p class="text-xs text-slate-500">Mengunduh pertama kali mengubah status menjadi Menunggu TTD.</p>
                @endif

                @if (in_array($s, [RequestStatus::Approved, RequestStatus::AwaitingSignature], true))
                    <form method="POST" action="{{ route('staff.requests.sign', $r) }}">
                        @csrf
                        <button class="btn-primary w-full">Tandai sudah ditandatangani</button>
                    </form>
                @endif

                @if ($s === RequestStatus::Ready && $canManage)
                    <form method="POST" action="{{ route('staff.requests.handover', $r) }}" class="space-y-2 rounded-lg border border-green-200 bg-green-50 p-3">
                        @csrf
                        <label class="text-sm font-semibold text-green-900" for="recipient">Serahkan surat</label>
                        <input id="recipient" name="recipient" class="input" value="{{ $r->subject_name }}" placeholder="Nama penerima" required data-required-message="Nama penerima wajib diisi.">
                        <p class="text-xs text-green-900">Ubah nama bila surat diambil oleh anggota keluarga.</p>
                        <button class="btn-primary btn-sm w-full">Catat penyerahan</button>
                    </form>
                @endif

                @if (in_array($s, [RequestStatus::Approved, RequestStatus::AwaitingSignature, RequestStatus::Ready], true) && $canManage)
                    <details class="rounded-lg border border-slate-200 p-3">
                        <summary class="cursor-pointer text-sm font-semibold text-red-700">Batalkan surat bernomor</summary>
                        <form method="POST" action="{{ route('staff.requests.cancel-letter', $r) }}" class="mt-3 space-y-2" onsubmit="return confirm('Nomor surat tidak akan dipakai ulang. Lanjutkan?')">
                            @csrf
                            <textarea name="reason" rows="2" class="input" placeholder="Alasan, misalnya salah data setelah ditandatangani" required data-required-message="Alasan pembatalan wajib diisi."></textarea>
                            <button class="btn-danger btn-sm w-full">Batalkan surat</button>
                        </form>
                    </details>
                @endif

                @if ($s->isFinal())
                    <p class="text-sm text-slate-500">Tidak ada tindakan lagi untuk status ini.</p>
                @endif
            </section>

            <section class="card p-5">
                <h3 class="font-semibold">Riwayat status</h3>
                <ol class="mt-3 space-y-3 border-l-2 border-slate-200 pl-4 text-sm">
                    @foreach ($r->histories->reverse() as $h)
                        <li>
                            <p class="font-medium">{{ $h->to_status->label() }}</p>
                            <p class="text-xs text-slate-500">{{ $h->created_at->locale('id')->translatedFormat('j M Y H:i') }} · {{ $h->user?->name ?? 'Sistem' }}</p>
                            @if ($h->note)<p class="mt-0.5 text-slate-600">{{ $h->note }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>
</x-layouts.staff>
