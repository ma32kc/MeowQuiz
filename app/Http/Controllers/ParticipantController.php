<?php

namespace App\Http\Controllers;

use App\Events\AnswerReceived;
use App\Events\PlayerJoined;
use App\Events\PlayerLeft;
use App\Models\GamePlayer;
use App\Models\GameSession;
use App\Services\GameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ParticipantController extends Controller
{
    private const AVATARS = ['cat-1', 'cat-2', 'cat-3', 'cat-4', 'cat-5', 'cat-6', 'cat-7', 'cat-8'];

    public function __construct(private readonly GameService $games) {}

    public function showJoin(Request $request): Response
    {
        return Inertia::render('participant/Join', [
            'code' => $request->query('code'),
        ]);
    }

    public function join(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
            'nickname' => ['required', 'string', 'max:30'],
            'avatar' => ['nullable', 'string', 'in:'.implode(',', self::AVATARS)],
        ]);

        $session = GameSession::where('code', strtoupper($data['code']))->first();

        if (! $session) {
            throw ValidationException::withMessages(['code' => 'Комната с таким кодом не найдена']);
        }

        if ($session->status === GameSession::STATUS_FINISHED) {
            throw ValidationException::withMessages(['code' => 'Этот квиз уже завершён']);
        }

        if ($session->players()->where('nickname', $data['nickname'])->exists()) {
            throw ValidationException::withMessages(['nickname' => 'Это имя уже занято в комнате']);
        }

        $player = $session->players()->create([
            'user_id' => $request->user()?->id,
            'nickname' => $data['nickname'],
            'avatar' => $data['avatar'] ?? self::AVATARS[array_rand(self::AVATARS)],
            'session_token' => Str::random(40),
        ]);

        $request->session()->put('game_player_'.$session->id, $player->id);

        broadcast(new PlayerJoined($player));

        return redirect()->route('play', $session);
    }

    public function play(Request $request, GameSession $gameSession): Response
    {
        $player = $this->resolvePlayer($request, $gameSession);
        abort_unless($player, 403, 'Вы не подключены к этой комнате');

        $current = null;
        if ($gameSession->current_question_id) {
            $q = $gameSession->currentQuestion()->with('options')->first();
            $index = $this->games->currentIndex($gameSession);
            $current = [
                'index' => $index,
                'startedAt' => $gameSession->current_question_started_at?->toIso8601String(),
                'question' => [
                    'id' => $q->id,
                    'type' => $q->type,
                    'text' => $q->text,
                    'image_path' => $q->image_path,
                    'time_limit' => $q->time_limit,
                    'options' => $q->options->map(fn ($o) => [
                        'id' => $o->id,
                        'text' => $o->text,
                        'image_path' => $o->image_path,
                    ])->values(),
                ],
                'alreadyAnswered' => $player->answers()->where('question_id', $q->id)->exists(),
            ];
        }

        return Inertia::render('participant/Play', [
            'session' => [
                'id' => $gameSession->id,
                'code' => $gameSession->code,
                'status' => $gameSession->status,
            ],
            'me' => [
                'id' => $player->id,
                'nickname' => $player->nickname,
                'avatar' => $player->avatar,
                'score' => $player->score,
            ],
            'current' => $current,
            'leaderboard' => $gameSession->status === GameSession::STATUS_FINISHED
                ? $this->games->leaderboard($gameSession)
                : [],
            'totalQuestions' => $gameSession->quiz->questions()->count(),
        ]);
    }

    public function answer(Request $request, GameSession $gameSession): JsonResponse
    {
        $player = $this->resolvePlayer($request, $gameSession);
        abort_unless($player, 403);

        $data = $request->validate([
            'option_ids' => ['required', 'array', 'min:1'],
            'option_ids.*' => ['integer'],
        ]);

        $result = $this->games->submitAnswer($gameSession, $player, $data['option_ids']);

        if ($result['accepted']) {
            $answered = $gameSession->answers()
                ->where('question_id', $gameSession->current_question_id)
                ->count();

            broadcast(new AnswerReceived($gameSession, $answered, $gameSession->players()->count()));
        }

        return response()->json($result);
    }

    public function leave(Request $request, GameSession $gameSession): RedirectResponse
    {
        $player = $this->resolvePlayer($request, $gameSession);

        if ($player) {
            $request->session()->forget('game_player_'.$gameSession->id);

            // Remove the player entirely only while waiting in the lobby, so
            // scores and history from an ongoing/finished game are preserved.
            if ($gameSession->status === GameSession::STATUS_LOBBY) {
                $code = $gameSession->code;
                $playerId = $player->id;
                $player->delete();
                broadcast(new PlayerLeft($code, $playerId));
            }
        }

        return redirect()->route($request->user() ? 'dashboard' : 'join');
    }

    private function resolvePlayer(Request $request, GameSession $gameSession): ?GamePlayer
    {
        $playerId = $request->session()->get('game_player_'.$gameSession->id);

        if ($playerId) {
            $player = $gameSession->players()->find($playerId);
            if ($player) {
                return $player;
            }
        }

        // Logged-in participants can rejoin an ongoing game from their cabinet
        // even if the browser session lost the local player reference.
        if ($request->user()) {
            $player = $gameSession->players()->where('user_id', $request->user()->id)->latest()->first();
            if ($player) {
                $request->session()->put('game_player_'.$gameSession->id, $player->id);

                return $player;
            }
        }

        return null;
    }
}
