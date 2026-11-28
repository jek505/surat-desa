<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Submitted = 'submitted';
    case NeedsRevision = 'needs_revision';
    case Approved = 'approved';
    case AwaitingSignature = 'awaiting_signature';
    case Ready = 'ready';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Diajukan',
            self::NeedsRevision => 'Perlu Perbaikan',
            self::Approved => 'Disetujui',
            self::AwaitingSignature => 'Menunggu TTD',
            self::Ready => 'Siap Diambil',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak',
            self::Expired => 'Kedaluwarsa',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'blue',
            self::NeedsRevision => 'amber',
            self::Approved, self::AwaitingSignature => 'indigo',
            self::Ready => 'green',
            self::Completed => 'slate',
            self::Rejected, self::Expired, self::Cancelled => 'red',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Submitted => 'Pengajuan sedang menunggu diperiksa petugas desa.',
            self::NeedsRevision => 'Ada data yang perlu diperbaiki. Baca catatan petugas lalu kirim ulang.',
            self::Approved => 'Pengajuan disetujui dan surat sudah bernomor. Surat akan dicetak.',
            self::AwaitingSignature => 'Surat sudah dicetak dan menunggu tanda tangan Kepala Desa.',
            self::Ready => 'Surat sudah ditandatangani. Silakan ambil di kantor desa dengan menyebut kode pengajuan.',
            self::Completed => 'Surat sudah diserahkan.',
            self::Rejected => 'Pengajuan ditolak.',
            self::Expired => 'Pengajuan kedaluwarsa karena tidak diperbaiki dalam batas waktu.',
            self::Cancelled => 'Pengajuan dibatalkan.',
        };
    }

    /** Langkah progres untuk dashboard warga. */
    public static function progressSteps(): array
    {
        return [self::Submitted, self::Approved, self::AwaitingSignature, self::Ready, self::Completed];
    }

    public function progressIndex(): int
    {
        return match ($this) {
            self::Submitted, self::NeedsRevision => 0,
            self::Approved => 1,
            self::AwaitingSignature => 2,
            self::Ready => 3,
            self::Completed => 4,
            default => -1,
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Rejected, self::Expired, self::Cancelled], true);
    }

    /** Status yang sudah memiliki nomor surat. */
    public function isNumbered(): bool
    {
        return in_array($this, [self::Approved, self::AwaitingSignature, self::Ready, self::Completed], true);
    }

    public function canBeCancelledByCitizen(): bool
    {
        return in_array($this, [self::Submitted, self::NeedsRevision], true);
    }

    /** Data boleh dikoreksi petugas pada status ini. */
    public function isEditableByStaff(): bool
    {
        return in_array($this, [self::Submitted, self::Approved, self::AwaitingSignature], true);
    }
}
