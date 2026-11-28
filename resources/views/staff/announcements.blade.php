<x-layouts.staff title="Pengumuman layanan">
    <p class="text-sm text-slate-600">Pengumuman aktif tampil di beranda warga, misalnya "Kepala Desa dinas luar, tanda tangan tertunda sampai Kamis".</p>
    <form method="POST" action="{{ route('staff.announcements.store') }}" class="mt-4 max-w-3xl card space-y-3 p-5">
        @csrf
        <input type="hidden" name="is_active" value="1">
        <x-field label="Judul" name="title" required><input id="title" name="title" value="{{ old('title') }}" class="input" required></x-field>
        <x-field label="Isi" name="body" required><textarea id="body" name="body" rows="3" class="input" required>{{ old('body') }}</textarea></x-field>
        <x-field label="Tampil sampai tanggal (opsional)" name="ends_on"><input id="ends_on" name="ends_on" type="date" value="{{ old('ends_on') }}" class="input max-w-xs"></x-field>
        <div class="flex justify-end"><button class="btn-primary">Terbitkan</button></div>
    </form>
    <div class="mt-6 max-w-3xl space-y-3">
        @foreach ($announcements as $a)
            <div class="card p-4" x-data="{ edit: false }">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ $a->title }} @unless ($a->is_active)<span class="text-xs font-normal text-slate-500">(nonaktif)</span>@endunless</p>
                        <p class="text-xs text-slate-500">{{ $a->created_at->locale('id')->translatedFormat('j M Y') }}{{ $a->ends_on ? ' · sampai '.$a->ends_on->locale('id')->translatedFormat('j M Y') : '' }}</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="edit = ! edit" class="btn-secondary btn-sm">Ubah</button>
                        <form method="POST" action="{{ route('staff.announcements.destroy', $a) }}" onsubmit="return confirm('Hapus pengumuman?')">@csrf @method('DELETE')<button class="btn-secondary btn-sm text-red-700">Hapus</button></form>
                    </div>
                </div>
                <p x-show="! edit" class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $a->body }}</p>
                <form x-show="edit" x-cloak method="POST" action="{{ route('staff.announcements.update', $a) }}" class="mt-3 space-y-2">
                    @csrf @method('PUT')
                    <input name="title" value="{{ $a->title }}" class="input" required>
                    <textarea name="body" rows="3" class="input" required>{{ $a->body }}</textarea>
                    <div class="flex flex-wrap items-center gap-3">
                        <input name="ends_on" type="date" value="{{ $a->ends_on?->toDateString() }}" class="input max-w-xs">
                        <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="is_active" value="1" @checked($a->is_active) class="rounded"> Aktif</label>
                        <button class="btn-primary btn-sm">Simpan</button>
                    </div>
                </form>
            </div>
        @endforeach
        {{ $announcements->links() }}
    </div>
</x-layouts.staff>
