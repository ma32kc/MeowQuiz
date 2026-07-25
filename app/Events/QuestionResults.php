<?php

namespace App\Events;

use App\Models\GameSession;
use App\Models\Question;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QuestionResults implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<int, int>  $optionCounts  option_id => count
     * @param  array<int, array<string, mixed>>  $leaderboard
     */
    public function __construct(
        public GameSession $session,
        public Question $question,
        public array $optionCounts,
        public array $leaderboard,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('game.'.$this->session->code);
    }

    public function broadcastAs(): string
    {
        return 'QuestionResults';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'questionId' => $this->question->id,
            'correctOptionIds' => $this->question->correctOptionIds(),
            'optionCounts' => $this->optionCounts,
            'leaderboard' => $this->leaderboard,
        ];
    }
}
