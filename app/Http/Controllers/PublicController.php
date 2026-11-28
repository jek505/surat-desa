<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\LetterType;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        return view('public.home', ['types' => LetterType::query()->active()->get()]);
    }

    public function requirements(): View
    {
        return view('public.requirements', [
            'types' => LetterType::query()->active()->with(['fields', 'requirements'])->get(),
        ]);
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    public function verifyForm(): View
    {
        return view('public.verify');
    }

    public function verify(Request $request): View
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:100'],
            'issued_on' => ['required', 'date'],
        ], [], ['number' => 'nomor surat', 'issued_on' => 'tanggal surat']);

        $letter = Letter::query()->with('letterType')
            ->where('number', trim($data['number']))
            ->whereDate('issued_on', $data['issued_on'])
            ->first();

        return view('public.verify', ['letter' => $letter, 'checked' => true]);
    }
}
