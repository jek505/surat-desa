<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Models\LetterRequest;
use App\Models\RequestAttachment;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/** Tugas terjadwal: kedaluwarsa, hapus berkas, hapus data surat. */
class RetentionService
{
    public function __construct(private RequestWorkflow $workflow) {}

    public function expireRevisions(): int
    {
        $count = 0;
        LetterRequest::query()
            ->where('status', RequestStatus::NeedsRevision)
            ->where('expires_at', '<=', now())
            ->each(function (LetterRequest $request) use (&$count) {
                $this->workflow->expire($request);
                $count++;
            });

        return $count;
    }

    /** Hapus berkas pendukung dari pengajuan yang sudah selesai diproses. */
    public function purgeAttachments(): int
    {
        $final = [RequestStatus::Completed, RequestStatus::Rejected, RequestStatus::Expired, RequestStatus::Cancelled];
        $count = 0;

        RequestAttachment::query()
            ->whereHas('letterRequest', fn ($q) => $q->whereIn('status', $final))
            ->each(function (RequestAttachment $attachment) use (&$count) {
                Storage::disk('local')->delete($attachment->path);
                $attachment->delete();
                $count++;
            });

        return $count;
    }

    /** Hapus data isian (termasuk NIK) N hari setelah surat selesai. Buku agenda tetap. */
    public function purgeData(): int
    {
        $days = max(1, Setting::int('data_retention_days'));
        $count = 0;

        LetterRequest::query()
            ->whereNull('data_purged_at')
            ->where(function ($q) use ($days) {
                $q->where(fn ($q) => $q->where('status', RequestStatus::Completed)->where('completed_at', '<=', now()->subDays($days)))
                    ->orWhere(fn ($q) => $q->whereIn('status', [RequestStatus::Rejected, RequestStatus::Expired, RequestStatus::Cancelled])
                        ->where('updated_at', '<=', now()->subDays($days)));
            })
            ->each(function (LetterRequest $request) use (&$count) {
                $request->forceFill(['data' => null, 'data_purged_at' => now()])->save();
                $count++;
            });

        return $count;
    }
}
