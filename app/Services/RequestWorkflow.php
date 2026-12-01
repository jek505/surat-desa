<?php

namespace App\Services;

use App\Enums\LetterStatus;
use App\Enums\Relationship;
use App\Enums\RequestStatus;
use App\Models\Letter;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/** Semua perpindahan status pengajuan surat ada di sini. */
class RequestWorkflow
{
    public function __construct(private LetterNumberService $numbers) {}

    /**
     * Buat pengajuan baru (oleh warga atau operator untuk jalur offline).
     *
     * @param  array<int|string, UploadedFile>  $files  kunci = id persyaratan
     */
    public function submit(?User $owner, LetterType $type, Relationship $relationship, array $data, ?string $notes, array $files = [], ?User $createdBy = null): LetterRequest
    {
        return DB::transaction(function () use ($owner, $type, $relationship, $data, $notes, $files, $createdBy) {
            $request = LetterRequest::query()->create([
                'code' => LetterRequest::generateCode(),
                'user_id' => $owner?->id,
                'letter_type_id' => $type->id,
                'relationship' => $relationship,
                'subject_name' => $data['name'],
                'data' => $data,
                'notes' => $notes,
                'status' => RequestStatus::Submitted,
                'created_by' => $createdBy?->id ?? $owner?->id,
            ]);

            $this->storeFiles($request, $files);
            $this->history($request, null, RequestStatus::Submitted, $createdBy && $owner === null ? 'Dibuat oleh petugas (jalur offline)' : null, $createdBy ?? $owner);
            ActivityLogger::log('request.submitted', "Pengajuan {$request->code} dibuat", $request);

            return $request;
        });
    }

    /** @param  array<int|string, UploadedFile>  $files */
    public function storeFiles(LetterRequest $request, array $files): void
    {
        foreach ($files as $requirementId => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $existing = $request->attachments()->where('letter_type_requirement_id', $requirementId)->first();
            if ($existing) {
                Storage::disk('local')->delete($existing->path);
                $existing->delete();
            }

            $requirement = $request->letterType->requirements()->find($requirementId);
            $request->attachments()->create([
                'letter_type_requirement_id' => $requirement?->id,
                'name' => $requirement?->name ?? $file->getClientOriginalName(),
                'path' => $file->store('attachments/'.$request->id, 'local'),
                'mime' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        }
    }

    public function requestRevision(LetterRequest $request, User $staff, string $note): void
    {
        $this->assertStatus($request, [RequestStatus::Submitted]);
        $days = min(7, max(3, Setting::int('revision_expiry_days')));

        $this->transition($request, RequestStatus::NeedsRevision, $staff, $note, [
            'revision_note' => $note,
            'expires_at' => now()->addDays($days),
        ]);
    }

    public function resubmit(LetterRequest $request, User $owner, array $data, ?string $notes, array $files = []): void
    {
        $this->assertStatus($request, [RequestStatus::NeedsRevision]);

        DB::transaction(function () use ($request, $owner, $data, $notes, $files) {
            $request->update([
                'data' => $data,
                'subject_name' => $data['name'],
                'notes' => $notes,
            ]);
            $this->storeFiles($request, $files);
            $this->transition($request, RequestStatus::Submitted, $owner, 'Diperbaiki dan dikirim ulang', [
                'expires_at' => null,
            ]);
        });
    }

    public function reject(LetterRequest $request, User $staff, string $reason): void
    {
        $this->assertStatus($request, [RequestStatus::Submitted, RequestStatus::NeedsRevision]);
        $this->transition($request, RequestStatus::Rejected, $staff, $reason, [
            'rejection_reason' => $reason,
            'expires_at' => null,
        ]);
    }

    public function cancelByCitizen(LetterRequest $request, User $owner): void
    {
        if (! $request->status->canBeCancelledByCitizen()) {
            throw new InvalidArgumentException('Pengajuan ini tidak dapat dibatalkan.');
        }

        $this->transition($request, RequestStatus::Cancelled, $owner, 'Dibatalkan oleh pemohon', ['expires_at' => null]);
    }

    /** Setujui pengajuan dan berikan nomor surat. */
    public function approve(LetterRequest $request, User $staff): Letter
    {
        return DB::transaction(function () use ($request, $staff) {
            $request = LetterRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertStatus($request, [RequestStatus::Submitted]);

            $type = $request->letterType;
            if (! $type->current_version_id) {
                throw new InvalidArgumentException('Jenis surat ini belum memiliki template.');
            }

            $date = now();
            $number = $this->numbers->next($type, $date);
            $signatory = $type->signatory;
            $secondSignatory = $type->secondSignatory;

            $letter = Letter::query()->create([
                'letter_request_id' => $request->id,
                'letter_type_id' => $type->id,
                'number' => $number['number'],
                'sequence' => $number['sequence'],
                'year' => $number['year'],
                'issued_on' => $date->toDateString(),
                'subject_name' => $request->subject_name,
                'signatory_name' => $signatory?->name,
                'signatory_title' => $signatory?->title,
                'second_signatory_name' => $secondSignatory?->name,
                'second_signatory_title' => $secondSignatory?->title,
                'status' => LetterStatus::Active,
                'created_by' => $staff->id,
            ]);

            $this->transition($request, RequestStatus::Approved, $staff, 'Nomor surat: '.$letter->number, [
                'letter_type_version_id' => $type->current_version_id,
                'approved_by' => $staff->id,
                'approved_at' => $date,
            ]);

            return $letter;
        });
    }

    /** Dipanggil saat surat final pertama kali diunduh/dicetak. */
    public function markPrinted(LetterRequest $request, User $staff): void
    {
        $letter = $request->letter;
        if (! $letter->printed_at) {
            $letter->update(['printed_at' => now()]);
        }

        if ($request->status === RequestStatus::Approved) {
            $this->transition($request, RequestStatus::AwaitingSignature, $staff, 'Surat dicetak');
        }
    }

    public function markSigned(LetterRequest $request, User $staff): void
    {
        // Tanda tangan dilakukan di kertas: surat harus sudah dicetak (status Menunggu TTD).
        if ($request->status === RequestStatus::Approved) {
            throw new InvalidArgumentException('Surat '.$request->letter->number.' belum dicetak. Cetak dulu, baru tandai sudah ditandatangani.');
        }
        $this->assertStatus($request, [RequestStatus::AwaitingSignature]);
        $request->letter->update(['signed_at' => now(), 'signed_by' => $staff->id]);
        $this->transition($request, RequestStatus::Ready, $staff, 'Surat sudah ditandatangani');
    }

    public function handOver(LetterRequest $request, User $staff, string $recipient): void
    {
        $this->assertStatus($request, [RequestStatus::Ready]);
        $request->letter->update([
            'handed_over_at' => now(),
            'recipient_name' => $recipient,
            'handed_over_by' => $staff->id,
        ]);
        $this->transition($request, RequestStatus::Completed, $staff, 'Diterima oleh '.$recipient, ['completed_at' => now()]);
    }

    /** Batalkan surat yang sudah bernomor. Nomor tidak dipakai ulang. */
    public function cancelLetter(LetterRequest $request, User $staff, string $reason): void
    {
        $this->assertStatus($request, [RequestStatus::Approved, RequestStatus::AwaitingSignature, RequestStatus::Ready]);
        $request->letter->update([
            'status' => LetterStatus::Cancelled,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
        ]);
        $this->transition($request, RequestStatus::Cancelled, $staff, 'Surat dibatalkan: '.$reason);
    }

    /** Koreksi data oleh petugas. */
    public function updateData(LetterRequest $request, User $staff, array $data, ?string $notes): void
    {
        if (! $request->status->isEditableByStaff()) {
            throw new InvalidArgumentException('Data pada status ini tidak dapat diubah.');
        }

        $changed = collect($data)->except('fields')->filter(fn ($v, $k) => ($request->data[$k] ?? null) != $v)->keys()
            ->merge(collect($data['fields'] ?? [])->filter(fn ($v, $k) => ($request->data['fields'][$k] ?? null) != $v)->keys())
            ->values()->all();

        $request->update(['data' => $data, 'subject_name' => $data['name'], 'notes' => $notes]);
        $request->letter?->update(['subject_name' => $data['name']]);

        ActivityLogger::log('request.corrected', "Data pengajuan {$request->code} dikoreksi", $request, ['kolom' => $changed]);
    }

    public function expire(LetterRequest $request): void
    {
        $this->transition($request, RequestStatus::Expired, null, 'Tidak diperbaiki dalam batas waktu', ['expires_at' => null]);
    }

    private function assertStatus(LetterRequest $request, array $allowed): void
    {
        if (! in_array($request->status, $allowed, true)) {
            throw new InvalidArgumentException('Aksi ini tidak dapat dilakukan pada status '.$request->status->label().'.');
        }
    }

    private function transition(LetterRequest $request, RequestStatus $to, ?User $by, ?string $note = null, array $extra = []): void
    {
        $from = $request->status;
        $request->update(['status' => $to] + $extra);
        $this->history($request, $from, $to, $note, $by);
        ActivityLogger::log('request.'.$to->value, "Pengajuan {$request->code}: {$from->label()} → {$to->label()}", $request);
    }

    private function history(LetterRequest $request, ?RequestStatus $from, RequestStatus $to, ?string $note = null, ?User $by = null): void
    {
        $request->histories()->create([
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => $by?->id ?? auth()->id(),
            'note' => $note,
        ]);
    }
}
