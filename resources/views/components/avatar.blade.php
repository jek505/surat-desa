@props(['user', 'size' => 'size-10', 'text' => 'text-sm'])
@php
    $viewer = auth()->user();
    $src = null;
    if ($user->hasPhoto() && $viewer) {
        $v = substr(md5($user->photo_path), 0, 8);
        $src = $viewer->id === $user->id && ! $viewer->isStaff()
            ? route('citizen.account.photo', ['v' => $v])
            : (in_array($viewer->role->value, ['admin', 'operator'], true) ? route('staff.citizens.photo', ['user' => $user, 'v' => $v]) : null);
    }
@endphp
@if ($src)
    <img src="{{ $src }}" alt="Foto {{ $user->name }}" {{ $attributes->merge(['class' => "$size shrink-0 rounded-full object-cover ring-2 ring-white"]) }} loading="lazy">
@else
    <span {{ $attributes->merge(['class' => "$size $text inline-flex shrink-0 items-center justify-center rounded-full bg-brand-100 font-bold text-brand-800 ring-2 ring-white"]) }} aria-hidden="true">{{ $user->initials() }}</span>
@endif
