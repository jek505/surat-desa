{{-- Penilaian layanan (IKM) untuk pengajuan yang sudah selesai. --}}
@props(['request'])
@php
    use App\Models\SatisfactionSurvey;
    $survey = $request->survey;
@endphp
@if ($survey)
    <section aria-label="Penilaian Anda" class="rounded-2xl border-[1.5px] border-line bg-white p-4">
        <p class="text-[15px] font-extrabold">Terima kasih atas penilaian Anda</p>
        <div class="mt-2 flex items-center gap-1" aria-label="{{ $survey->rating }} dari 5 bintang">
            @for ($i = 1; $i <= 5; $i++)
                <x-icon name="star" class="size-6 {{ $i <= $survey->rating ? 'fill-kuning text-kuning' : 'text-line-strong' }}" stroke-width="1.6" />
            @endfor
            <span class="ml-2 text-sm font-semibold text-muted">{{ SatisfactionSurvey::LABELS[$survey->rating] }}</span>
        </div>
        @if ($survey->comment)
            <p class="mt-2 text-sm whitespace-pre-line text-muted">"{{ $survey->comment }}"</p>
        @endif
    </section>
@else
    <section aria-label="Nilai pelayanan" class="rounded-2xl border-[1.5px] border-brand-700 bg-brand-50 p-4"
        x-data="{ rating: {{ (int) old('rating', 0) }}, hover: 0, labels: @js(SatisfactionSurvey::LABELS) }">
        <p class="text-[15px] font-extrabold">Bagaimana pelayanan kami?</p>
        <p class="mt-0.5 text-sm text-muted">Penilaian Anda membantu desa memperbaiki layanan. Hanya butuh beberapa detik.</p>
        <form method="POST" action="{{ route('citizen.requests.survey', $request) }}" class="mt-3">
            @csrf
            <fieldset>
                <legend class="sr-only">Pilih 1 sampai 5 bintang</legend>
                <div class="flex items-center gap-1" @mouseleave="hover = 0">
                    @for ($i = 1; $i <= 5; $i++)
                        <label class="cursor-pointer rounded-lg p-1 focus-within:ring-3 focus-within:ring-kuning" @mouseenter="hover = {{ $i }}">
                            <input type="radio" name="rating" value="{{ $i }}" class="sr-only" x-model.number="rating" required data-required-message="Pilih jumlah bintang terlebih dahulu.">
                            <span class="sr-only">{{ $i }} bintang, {{ SatisfactionSurvey::LABELS[$i] }}</span>
                            <x-icon name="star" class="size-9 transition" stroke-width="1.6"
                                x-bind:class="(hover || rating) >= {{ $i }} ? 'fill-kuning text-kuning' : 'text-line-strong'" />
                        </label>
                    @endfor
                </div>
                <p class="mt-1 min-h-5 text-sm font-semibold text-ink" x-text="labels[hover || rating] ?? ''"></p>
                @error('rating')<p class="text-xs text-bahaya-800">{{ $message }}</p>@enderror
            </fieldset>
            <label class="mt-2 block text-sm font-semibold">Saran (opsional)
                <textarea name="comment" rows="2" maxlength="1000" class="input mt-1.5 resize-y" placeholder="Apa yang bisa kami perbaiki?">{{ old('comment') }}</textarea>
            </label>
            <button class="btn-primary mt-3 w-full sm:w-auto" x-bind:disabled="! rating">Kirim penilaian</button>
        </form>
    </section>
@endif
