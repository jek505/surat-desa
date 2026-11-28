<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffUserController extends Controller
{
    public function index(): View
    {
        return view('staff.users', [
            'users' => User::query()->whereIn('role', Role::staff())->orderBy('role')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'regex:/^628\d{7,12}$/', 'unique:users,phone'],
            'role' => ['required', Rule::in(array_map(fn ($r) => $r->value, Role::staff()))],
        ], ['phone.regex' => 'Nomor WhatsApp tidak valid.'], ['name' => 'nama', 'phone' => 'nomor WhatsApp', 'role' => 'peran']);

        $temporary = Str::upper(Str::random(4)).random_int(1000, 9999);
        $user = User::query()->create($data + [
            'status' => AccountStatus::Active,
            'password' => $temporary,
            'must_change_password' => true,
            'activated_at' => now(),
            'activated_by' => $request->user()->id,
        ]);
        ActivityLogger::log('staff.created', "Akun staf {$user->name} dibuat", $user);

        return back()->with('temporary_password', ['name' => $user->name, 'password' => $temporary, 'wa' => $user->whatsappUrl()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isStaff(), 404);
        $data = $request->validate([
            'role' => ['required', Rule::in(array_map(fn ($r) => $r->value, Role::staff()))],
            'active' => ['boolean'],
        ]);

        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat mengubah peran atau menonaktifkan akun sendiri.');
        }

        $user->update([
            'role' => $data['role'],
            'status' => ($data['active'] ?? false) ? AccountStatus::Active : AccountStatus::Rejected,
        ]);
        ActivityLogger::log('staff.updated', "Akun staf {$user->name} diubah", $user);

        return back()->with('success', 'Akun staf diperbarui.');
    }

    public function resetPassword(User $user): RedirectResponse
    {
        abort_unless($user->isStaff(), 404);
        $temporary = Str::upper(Str::random(4)).random_int(1000, 9999);
        $user->update(['password' => $temporary, 'must_change_password' => true]);
        ActivityLogger::log('account.password_reset', "Kata sandi staf {$user->name} direset", $user);

        return back()->with('temporary_password', ['name' => $user->name, 'password' => $temporary, 'wa' => $user->whatsappUrl()]);
    }
}
