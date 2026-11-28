@php use App\Enums\Role; @endphp
<x-layouts.staff title="Akun staf">
    <div class="max-w-4xl card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Nama</th><th>WhatsApp</th><th>Peran & status</th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $u)
                    <tr>
                        <td class="font-medium">{{ $u->name }} @if ($u->is(auth()->user()))<span class="text-xs text-slate-500">(Anda)</span>@endif</td>
                        <td>{{ \App\Support\Phone::display($u->phone) }}</td>
                        <td>
                            <form method="POST" action="{{ route('staff.users.update', $u) }}" class="flex flex-wrap items-center gap-2">
                                @csrf @method('PUT')
                                <select name="role" class="input w-auto py-1.5" @disabled($u->is(auth()->user()))>
                                    @foreach (Role::staff() as $role)<option value="{{ $role->value }}" @selected($u->role === $role)>{{ $role->label() }}</option>@endforeach
                                </select>
                                <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="active" value="1" @checked($u->isActive()) @disabled($u->is(auth()->user())) class="rounded"> Aktif</label>
                                @unless ($u->is(auth()->user()))<button class="btn-secondary btn-sm">Simpan</button>@endunless
                            </form>
                        </td>
                        <td class="text-right">
                            <form method="POST" action="{{ route('staff.users.reset', $u) }}" onsubmit="return confirm('Reset kata sandi {{ $u->name }}?')">@csrf<button class="btn-secondary btn-sm">Reset sandi</button></form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <form method="POST" action="{{ route('staff.users.store') }}" class="mt-6 max-w-4xl card grid gap-3 p-5 sm:grid-cols-[1fr_1fr_200px_auto] sm:items-end">
        @csrf
        <x-field label="Nama" name="name"><input id="name" name="name" value="{{ old('name') }}" class="input" required></x-field>
        <x-field label="Nomor WhatsApp" name="phone"><input id="phone" name="phone" value="{{ old('phone') }}" class="input" required></x-field>
        <x-field label="Peran" name="role">
            <select id="role" name="role" class="input">@foreach (Role::staff() as $role)<option value="{{ $role->value }}">{{ $role->label() }}</option>@endforeach</select>
        </x-field>
        <button class="btn-primary">Tambah staf</button>
    </form>
    <div class="mt-4 max-w-4xl text-sm text-slate-600">
        <p><strong>Admin:</strong> semua fitur termasuk jenis surat, template, dan pengaturan. <strong>Operator:</strong> akun warga, pengajuan, cetak, penyerahan, buku agenda, pengumuman. <strong>Kepala Desa/Sekretaris:</strong> melihat pengajuan, antrean tanda tangan, dan buku agenda.</p>
    </div>
</x-layouts.staff>
