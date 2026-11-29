<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('staff.announcements', ['announcements' => Announcement::query()->latest()->paginate(20)]);
    }

    public function store(Request $request): RedirectResponse
    {
        Announcement::query()->create($this->validated($request) + ['created_by' => $request->user()->id]);

        return back()->with('success', 'Pengumuman diterbitkan.');
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->validated($request));

        return back()->with('success', 'Pengumuman diperbarui.');
    }

    /** Sakelar tampil/sembunyi dari daftar (mockup Pengumuman). */
    public function toggle(Announcement $announcement): RedirectResponse
    {
        $announcement->update(['is_active' => ! $announcement->is_active]);

        return back()->with('success', $announcement->is_active ? 'Pengumuman ditampilkan.' : 'Pengumuman disembunyikan.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Pengumuman dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
            'ends_on' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ], [], ['title' => 'judul', 'body' => 'isi', 'ends_on' => 'tanggal berakhir']) + ['is_active' => false];
    }
}
