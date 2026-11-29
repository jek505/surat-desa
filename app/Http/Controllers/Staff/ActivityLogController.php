<?php

namespace App\Http\Controllers\Staff;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    /** Kelompok aksi untuk saringan (awalan kode aksi). */
    public const GROUPS = [
        'nik.viewed' => 'Lihat NIK penuh',
        'letter.downloaded' => 'Unduh surat',
        'request.' => 'Pengajuan',
        'account.' => 'Akun warga & staf',
        'template.' => 'Template',
        'letter.' => 'Buku agenda',
        'settings.' => 'Pengaturan',
    ];

    public function __invoke(Request $request): View
    {
        $group = (string) $request->query('aksi');

        return view('staff.logs', [
            'logs' => ActivityLog::query()->with('user')
                ->when(trim((string) $request->query('q')), fn ($q, $s) => $q->where('description', 'like', "%{$s}%"))
                ->when($request->query('petugas'), fn ($q, $id) => $q->where('user_id', $id))
                ->when(array_key_exists($group, self::GROUPS), fn ($q) => str_ends_with($group, '.')
                    ? $q->where('action', 'like', $group.'%')
                    : $q->where('action', $group))
                ->when($request->query('tanggal'), fn ($q, $d) => $q->whereDate('created_at', $d))
                ->latest('id')->paginate(50)->withQueryString(),
            'staff' => User::query()->where('role', '!=', Role::Warga)->orderBy('name')->get(['id', 'name']),
            'groups' => self::GROUPS,
        ]);
    }
}
