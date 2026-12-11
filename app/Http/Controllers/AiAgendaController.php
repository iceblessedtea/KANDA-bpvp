<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAiAgendaRequest;
use App\Jobs\GenerateAgendaFromAi;
use App\Models\Agenda;
use App\Models\AiRequest;
use App\Services\Ai\GroqService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AiAgendaController extends Controller
{
    public function create(GroqService $groq): View
    {
        Gate::authorize('create', Agenda::class);

        return view('agendas.ai-create', [
            'isConfigured' => $groq->isConfigured(),
            'maxImages' => (int) config('ai.limits.max_images', 3),
            'maxAudioMb' => (int) round(((int) config('ai.limits.max_audio_kb', 25600)) / 1024),
        ]);
    }

    public function store(StoreAiAgendaRequest $request, GroqService $groq): RedirectResponse
    {
        Gate::authorize('create', Agenda::class);

        if (! $groq->isConfigured()) {
            return back()
                ->withInput()
                ->withErrors(['general' => 'Fitur AI belum aktif karena GROQ_API_KEY belum dikonfigurasi di server.']);
        }

        $user = $request->user();
        $limitKey = 'ai-agenda:'.$user->id;
        $maxPerHour = (int) config('ai.limits.requests_per_hour', 10);

        if (RateLimiter::tooManyAttempts($limitKey, $maxPerHour)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($limitKey) / 60));

            return back()
                ->withInput()
                ->withErrors(['general' => "Batas pemakaian AI ({$maxPerHour} kali/jam) tercapai. Coba lagi dalam {$minutes} menit."]);
        }

        RateLimiter::hit($limitKey, 3600);

        $disk = Storage::disk('local');
        $storedFiles = [];

        foreach ($request->file('images', []) as $image) {
            $path = $disk->putFile('ai-uploads/'.$user->id, $image);
            $storedFiles[] = [
                'type' => 'image',
                'path' => $path,
                'name' => $image->getClientOriginalName(),
            ];
        }

        if ($request->hasFile('audio')) {
            $audio = $request->file('audio');
            $path = $disk->putFile('ai-uploads/'.$user->id, $audio);
            $storedFiles[] = [
                'type' => 'audio',
                'path' => $path,
                'name' => $audio->getClientOriginalName(),
            ];
        }

        $aiRequest = AiRequest::create([
            'user_id' => $user->id,
            'status' => AiRequest::PENDING,
            'input_text' => $request->input('input_text'),
            'files' => $storedFiles,
        ]);

        if (config('ai.use_queue')) {
            GenerateAgendaFromAi::dispatch($aiRequest->id);

            return redirect()->route('agendas.ai.show', $aiRequest);
        }

        GenerateAgendaFromAi::dispatchSync($aiRequest->id);
        $aiRequest->refresh();

        if ($aiRequest->status === AiRequest::DONE && $aiRequest->agenda_id) {
            return redirect()
                ->route('agendas.show', $aiRequest->agenda_id)
                ->with('status', 'Agenda berhasil dibuat sebagai Draf AI. Silakan periksa lalu klik Konfirmasi.');
        }

        return redirect()->route('agendas.ai.show', $aiRequest);
    }

    public function show(Request $request, AiRequest $aiRequest): View|RedirectResponse
    {
        abort_unless($aiRequest->user_id === $request->user()->id, 403);

        if ($aiRequest->status === AiRequest::DONE && $aiRequest->agenda_id) {
            return redirect()
                ->route('agendas.show', $aiRequest->agenda_id)
                ->with('status', 'Agenda berhasil dibuat sebagai Draf AI. Silakan periksa lalu klik Konfirmasi.');
        }

        return view('agendas.ai-status', [
            'aiRequest' => $aiRequest,
        ]);
    }

    public function status(Request $request, AiRequest $aiRequest): JsonResponse
    {
        abort_unless($aiRequest->user_id === $request->user()->id, 403);

        return response()->json([
            'status' => $aiRequest->status,
            'error' => $aiRequest->error,
            'redirect_url' => $aiRequest->status === AiRequest::DONE && $aiRequest->agenda_id
                ? route('agendas.show', $aiRequest->agenda_id)
                : null,
        ]);
    }

    public function confirm(Request $request, Agenda $agenda): RedirectResponse
    {
        Gate::authorize('update', $agenda);

        $agenda->forceFill([
            'is_ai_draft' => false,
            'updated_by' => $request->user()->id,
        ])->save();

        return redirect()
            ->route('agendas.show', $agenda)
            ->with('status', 'Draf AI telah dikonfirmasi.');
    }
}
