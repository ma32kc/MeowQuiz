<?php

namespace App\Services;

use App\Events\GameFinished;
use App\Events\QuestionResults;
use App\Events\QuestionShown;
use App\Models\GamePlayer;
use App\Models\GameSession;
use App\Models\Question;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class GameService
{
    /**
     * Generate a unique, human-friendly room code.
     */
    public function generateCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (GameSession::where('code', $code)->exists());

        return $code;
    }

    /**
     * Move the session to a specific question and broadcast it.
     */
    public function showQuestionAtIndex(GameSession $session, int $index): ?Question
    {
        // On the first question, freeze the question order for this session
        // (shuffled when the quiz requests it) so it stays stable across reloads.
        if ($index === 0 && empty($session->question_order)) {
            $ids = $session->quiz->questions()->orderBy('position')->pluck('id')->all();

            if ($session->quiz->shuffle_questions) {
                shuffle($ids);
            }

            $session->forceFill(['question_order' => $ids])->save();
        }

        $questions = $this->orderedQuestions($session);

        if ($index < 0 || $index >= $questions->count()) {
            return null;
        }

        /** @var Question $question */
        $question = $questions[$index];

        $session->forceFill([
            'status' => GameSession::STATUS_ACTIVE,
            'current_question_id' => $question->id,
            'current_question_started_at' => Carbon::now(),
            'started_at' => $session->started_at ?? Carbon::now(),
        ])->save();

        broadcast(new QuestionShown($session, $question, $index, $questions->count()));

        return $question;
    }

    /**
     * Questions in the order they should be presented for this session.
     *
     * @return \Illuminate\Support\Collection<int, Question>
     */
    public function orderedQuestions(GameSession $session): \Illuminate\Support\Collection
    {
        $questions = $session->quiz->questions()->with('options')->get();
        $order = $session->question_order;

        if (empty($order)) {
            return $questions->sortBy('position')->values();
        }

        $byId = $questions->keyBy('id');

        return collect($order)
            ->map(fn ($id) => $byId->get($id))
            ->filter()
            ->values();
    }

    public function currentIndex(GameSession $session): int
    {
        if (! $session->current_question_id) {
            return -1;
        }

        $position = $this->orderedQuestions($session)
            ->search(fn (Question $q) => $q->id === $session->current_question_id);

        return $position === false ? -1 : $position;
    }

    /**
     * Record a player's answer with server-side time validation and scoring.
     *
     * @param  list<int>  $selectedOptionIds
     * @return array{accepted: bool, reason?: string}
     */
    public function submitAnswer(GameSession $session, GamePlayer $player, array $selectedOptionIds): array
    {
        $question = $session->currentQuestion()->with('options')->first();

        if (! $question || $session->status !== GameSession::STATUS_ACTIVE) {
            return ['accepted' => false, 'reason' => 'no_active_question'];
        }

        $startedAt = $session->current_question_started_at;
        $elapsedMs = $startedAt ? (int) $startedAt->diffInMilliseconds(Carbon::now()) : 0;

        // Reject answers submitted after the time limit (small grace for latency).
        if ($elapsedMs > ($question->time_limit * 1000) + 750) {
            return ['accepted' => false, 'reason' => 'time_expired'];
        }

        // One answer per player per question.
        if ($player->answers()->where('question_id', $question->id)->exists()) {
            return ['accepted' => false, 'reason' => 'already_answered'];
        }

        // Keep only option ids that actually belong to this question.
        $validOptionIds = $question->options->pluck('id')->all();
        $selected = array_values(array_intersect(
            array_unique(array_map('intval', $selectedOptionIds)),
            $validOptionIds
        ));
        sort($selected);

        if ($selected === []) {
            return ['accepted' => false, 'reason' => 'invalid_options'];
        }

        // Single-choice questions accept exactly one option.
        if ($question->type === 'single' && count($selected) !== 1) {
            return ['accepted' => false, 'reason' => 'invalid_options'];
        }

        $sortedCorrect = $question->correctOptionIds();
        sort($sortedCorrect);

        $isCorrect = $selected === $sortedCorrect;

        $points = $isCorrect
            ? $this->calculatePoints($session, $question, $elapsedMs)
            : 0;

        try {
            $player->answers()->create([
                'game_session_id' => $session->id,
                'question_id' => $question->id,
                'selected_option_ids' => $selected,
                'is_correct' => $isCorrect,
                'response_time_ms' => $elapsedMs,
                'points_awarded' => $points,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Concurrent double-submit hit the unique (player, question) index.
            return ['accepted' => false, 'reason' => 'already_answered'];
        }

        if ($points > 0) {
            $player->increment('score', $points);
        }

        return ['accepted' => true];
    }

    private function calculatePoints(GameSession $session, Question $question, int $elapsedMs): int
    {
        if ($session->quiz->points_mode === 'fixed') {
            return $question->points;
        }

        // Speed mode: keep at least half the points, reward faster answers.
        $limitMs = max(1, $question->time_limit * 1000);
        $ratio = max(0.0, 1.0 - ($elapsedMs / $limitMs));

        return (int) round($question->points * (0.5 + 0.5 * $ratio));
    }

    /**
     * Reveal current question results and broadcast leaderboard.
     */
    public function revealResults(GameSession $session): void
    {
        $question = $session->currentQuestion()->with('options')->first();

        if (! $question) {
            return;
        }

        $counts = [];
        foreach ($question->options as $option) {
            $counts[$option->id] = 0;
        }

        $answers = $session->answers()->where('question_id', $question->id)->get();
        foreach ($answers as $answer) {
            foreach ((array) $answer->selected_option_ids as $optionId) {
                if (array_key_exists($optionId, $counts)) {
                    $counts[$optionId]++;
                }
            }
        }

        broadcast(new QuestionResults($session, $question, $counts, $this->leaderboard($session)));
    }

    public function finish(GameSession $session): void
    {
        $session->forceFill([
            'status' => GameSession::STATUS_FINISHED,
            'finished_at' => Carbon::now(),
            'current_question_id' => null,
            'current_question_started_at' => null,
        ])->save();

        broadcast(new GameFinished($session, $this->leaderboard($session)));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function leaderboard(GameSession $session): array
    {
        return $session->players()
            ->orderByDesc('score')
            ->orderBy('id')
            ->get()
            ->map(fn (GamePlayer $p, int $i) => [
                'rank' => $i + 1,
                'id' => $p->id,
                'nickname' => $p->nickname,
                'avatar' => $p->avatar,
                'score' => $p->score,
            ])
            ->all();
    }
}
