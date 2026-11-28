<?php

use App\Services\DocumentRenderer;
use App\Services\RetentionService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('suratdesa:perawatan', function (RetentionService $retention) {
    $this->info('Pengajuan kedaluwarsa: '.$retention->expireRevisions());
    $this->info('Berkas pendukung dihapus: '.$retention->purgeAttachments());
    $this->info('Data isian surat dihapus: '.$retention->purgeData());
    DocumentRenderer::cleanup();
})->purpose('Kedaluwarsa pengajuan, hapus berkas pendukung dan data surat sesuai masa simpan');

Schedule::command('suratdesa:perawatan')->hourly()->withoutOverlapping();
