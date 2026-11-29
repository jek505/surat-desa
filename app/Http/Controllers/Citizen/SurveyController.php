<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Models\LetterRequest;
use App\Services\SatisfactionSurveyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class SurveyController extends Controller
{
    public function store(Request $request, LetterRequest $letterRequest, SatisfactionSurveyService $surveys): RedirectResponse
    {
        abort_unless($letterRequest->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], ['rating.required' => 'Pilih jumlah bintang terlebih dahulu.'], ['rating' => 'penilaian', 'comment' => 'saran']);

        try {
            $surveys->submit($letterRequest, $request->user(), (int) $data['rating'], $data['comment'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('citizen.requests.show', $letterRequest)->with('success', 'Terima kasih atas penilaian Anda.');
    }
}
