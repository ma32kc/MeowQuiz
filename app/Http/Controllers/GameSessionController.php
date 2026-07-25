<?php

namespace App\Http\Controllers;

use App\Models\GameSession;
use App\Models\Quiz;
use App\Services\GameService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GameSessionController extends Controller
{
    public function __construct(private readonly GameService $games) {}

    /**
     * Organizer starts hosting a quiz: create a lobby and go to the host screen.
     */
    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        abort_unless($quiz->user_id === $request->user()->id, 403);
        abort_if($quiz->questions()->count() === 0, 422, 'В квизе нет вопросов');

        $session = $quiz->sessions()->create([
            'host_user_id' => $request->user()->id,
            'code' => $this->games->generateCode(),
            'status' => GameSession::STATUS_LOBBY,
        ]);

        return redirect()->route('host.show', $session);
    }

    public function show(Request $request, GameSession $gameSession): Response
    {
        $this->authorizeHost($request, $gameSession);

        $gameSession->load(['quiz.questions.options', 'players']);

        $current = null;
        if ($gameSession->current_question_id) {
            $index = $this->games->currentIndex($gameSession);
            $answered = $gameSession->answers()
                ->where('question_id', $gameSession->current_question_id)
                ->count();

            $current = [
                'index' => $index,
                'startedAt' => $gameSession->current_question_started_at?->toIso8601String(),
                'questionId' => $gameSession->current_question_id,
                'answered' => $answered,
            ];
        }

        return Inertia::render('host/Show', [
            'session' => [
                'id' => $gameSession->id,
                'code' => $gameSession->code,
                'status' => $gameSession->status,
                'current_question_id' => $gameSession->current_question_id,
            ],
            'quiz' => [
                'id' => $gameSession->quiz->id,
                'title' => $gameSession->quiz->title,
                'questions' => $gameSession->quiz->questions->map(fn ($q) => [
                    'id' => $q->id,
                    'type' => $q->type,
                    'text' => $q->text,
                    'image_path' => $q->image_path,
                    'time_limit' => $q->time_limit,
                    'options' => $q->options->map(fn ($o) => [
                        'id' => $o->id,
                        'text' => $o->text,
                        'image_path' => $o->image_path,
                        'is_correct' => $o->is_correct,
                    ]),
                ]),
            ],
            'players' => $gameSession->players()->orderByDesc('score')->get(['id', 'nickname', 'avatar', 'score']),
            'current' => $current,
            'leaderboard' => $this->games->leaderboard($gameSession),
            'joinUrl' => route('join', ['code' => $gameSession->code]),
        ]);
    }

    public function start(Request $request, GameSession $gameSession): RedirectResponse
    {
        $this->authorizeHost($request, $gameSession);
        abort_if($gameSession->status === GameSession::STATUS_FINISHED, 422, 'Игра уже завершена');
        abort_if($gameSession->status === GameSession::STATUS_ACTIVE, 422, 'Игра уже идёт');
        abort_if($gameSession->players()->count() === 0, 422, 'Нет игроков');

        $this->games->showQuestionAtIndex($gameSession, 0);

        return back();
    }

    public function next(Request $request, GameSession $gameSession): RedirectResponse
    {
        $this->authorizeHost($request, $gameSession);
        abort_unless($gameSession->status === GameSession::STATUS_ACTIVE, 422, 'Игра не активна');

        $index = $this->games->currentIndex($gameSession);
        $shown = $this->games->showQuestionAtIndex($gameSession, $index + 1);

        if (! $shown) {
            $this->games->finish($gameSession);
        }

        return back();
    }

    public function reveal(Request $request, GameSession $gameSession): RedirectResponse
    {
        $this->authorizeHost($request, $gameSession);
        abort_unless(
            $gameSession->status === GameSession::STATUS_ACTIVE && $gameSession->current_question_id,
            422,
            'Нет активного вопроса'
        );

        $this->games->revealResults($gameSession);

        return back();
    }

    public function finish(Request $request, GameSession $gameSession): RedirectResponse
    {
        $this->authorizeHost($request, $gameSession);
        abort_if($gameSession->status === GameSession::STATUS_FINISHED, 422, 'Игра уже завершена');

        $this->games->finish($gameSession);

        return back();
    }

    private function authorizeHost(Request $request, GameSession $gameSession): void
    {
        abort_unless($gameSession->host_user_id === $request->user()?->id, 403);
    }
}
