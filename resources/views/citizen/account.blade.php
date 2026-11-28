@php $user = auth()->user(); @endphp
<x-layouts.app title="Akun saya">
    <div class="card overflow-hidden">
        <div class="flex items-center gap-4 bg-gradient-to-br from-brand-500 to-brand-700 p-5 text-white">
            <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-white/20 text-xl font-bold">{{ mb_substr($user->name, 0, 1) }}</span>
            <div class="min-w-0">
                <p class="truncate text-lg font-semibold">{{ $user->name }}</p>
                <p class="text-sm text-brand-100">{{ $user->status->label() }}</p>
            </div>
        </div>
        <dl class="divide-y divide-slate-100 text-sm">
            <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-slate-500">NIK</dt><dd class="font-mono">{{ $user->maskedNik() }}</dd></div>
            <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-slate-500">WhatsApp</dt><dd>{{ \App\Support\Phone::display($user->phone) }}</dd></div>
        </dl>
    </div>

    <div class="mt-4 card divide-y divide-slate-100">
        @foreach ([
            [route('password.edit'), 'key', 'Ganti kata sandi'],
            [route('public.requirements'), 'doc', 'Syarat surat'],
            [route('public.verify'), 'shield', 'Cek keaslian surat'],
            [route('public.privacy'), 'shield', 'Kebijakan privasi'],
        ] as [$url, $icon, $label])
            <a href="{{ $url }}" class="flex items-center gap-3 px-5 py-4 text-sm hover:bg-slate-50">
                <x-icon :name="$icon" class="size-5 text-slate-400" />
                <span class="flex-1 font-medium">{{ $label }}</span>
                <x-icon name="chevron" class="size-4 text-slate-400" />
            </a>
        @endforeach
    </div>

    <div class="mt-4 card p-5 text-sm text-slate-600">
        <p class="flex items-center gap-2 font-medium text-slate-800"><x-icon name="pin" class="size-4" /> {{ \App\Models\Setting::get('village_name') }}</p>
        <p class="mt-1">{{ \App\Models\Setting::get('village_address') }}</p>
        <p class="mt-1">Jam layanan: {{ \App\Models\Setting::get('service_hours') }}</p>
        <p class="mt-3 text-xs">Untuk mengubah nama atau NIK akun, hubungi kantor desa.</p>
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-4">
        @csrf
        <button class="btn-secondary w-full text-red-700"><x-icon name="logout" /> Keluar</button>
    </form>
</x-layouts.app>
