<?php

namespace App\Http\Controllers;

use App\Models\GamePlayer;
use App\Models\GameSession;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        if ($user->isOrganizer()) {
            return Inertia::render('Dashboard', [
                'role' => 'organizer',
                'stats' => [
                    'quizzes' => $user->quizzes()->count(),
                    'sessions' => $user->hostedSessions()->count(),
                    'players' => GamePlayer::whereHas(
                        'gameSession',
                        fn ($q) => $q->where('host_user_id', $user->id)
                    )->count(),
                ],
                'quizzes' => $user->quizzes()
                    ->withCount('questions')
                    ->latest()
                    ->limit(6)
                    ->get()
                    ->map(fn ($q) => [
                        'id' => $q->id,
                        'title' => $q->title,
                        'questions_count' => $q->questions_count,
                        'is_published' => $q->is_published,
                    ]),
                'activeSessions' => $user->hostedSessions()
                    ->whereIn('status', [GameSession::STATUS_LOBBY, GameSession::STATUS_ACTIVE])
                    ->with('quiz:id,title')
                    ->withCount('players')
                    ->latest()
                    ->get()
                    ->map(fn (GameSession $s) => [
                        'id' => $s->id,
                        'code' => $s->code,
                        'status' => $s->status,
                        'quiz' => $s->quiz?->title,
                        'players_count' => $s->players_count,
                    ]),
                'recentSessions' => $user->hostedSessions()
                    ->where('status', GameSession::STATUS_FINISHED)
                    ->with('quiz:id,title')
                    ->withCount('players')
                    ->latest()
                    ->limit(5)
                    ->get()
                    ->map(fn (GameSession $s) => [
                        'id' => $s->id,
                        'code' => $s->code,
                        'status' => $s->status,
                        'quiz' => $s->quiz?->title,
                        'players_count' => $s->players_count,
                        'created_at' => $s->created_at?->toDateTimeString(),
                    ]),
            ]);
        }

        $history = GamePlayer::where('user_id', $user->id)
            ->whereHas('gameSession', fn ($q) => $q->where('status', GameSession::STATUS_FINISHED))
            ->with('gameSession.quiz:id,title')
            ->latest()
            ->get()
            ->map(fn (GamePlayer $p) => [
                'id' => $p->id,
                'quiz' => $p->gameSession->quiz?->title,
                'score' => $p->score,
                'played_at' => ($p->gameSession->finished_at ?? $p->created_at)?->toDateTimeString(),
            ]);

        $ongoing = GamePlayer::where('user_id', $user->id)
            ->whereHas('gameSession', fn ($q) => $q->whereIn('status', [GameSession::STATUS_LOBBY, GameSession::STATUS_ACTIVE]))
            ->with('gameSession.quiz:id,title')
            ->latest()
            ->get()
            ->map(fn (GamePlayer $p) => [
                'session_id' => $p->game_session_id,
                'code' => $p->gameSession->code,
                'status' => $p->gameSession->status,
                'quiz' => $p->gameSession->quiz?->title,
                'nickname' => $p->nickname,
            ]);

        return Inertia::render('Dashboard', [
            'role' => 'participant',
            'history' => $history,
            'ongoing' => $ongoing,
        ]);
    }
}
