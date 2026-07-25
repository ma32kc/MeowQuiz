<?php

namespace App\Events;

use App\Models\GameSession;
use App\Models\Question;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QuestionShown implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public GameSession $session,
        public Question $question,
        public int $index,
        public int $total,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('game.'.$this->session->code);
    }

    public function broadcastAs(): string
    {
        return 'QuestionShown';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'index' => $this->index,
            'total' => $this->total,
            'startedAt' => $this->session->current_question_started_at?->toIso8601String(),
            'question' => [
                'id' => $this->question->id,
                'type' => $this->question->type,
                'text' => $this->question->text,
                'image_path' => $this->question->image_path,
                'time_limit' => $this->question->time_limit,
                // Correct answers are intentionally omitted here.
                'options' => $this->question->options->map(fn ($o) => [
                    'id' => $o->id,
                    'text' => $o->text,
                    'image_path' => $o->image_path,
                ])->values(),
            ],
        ];
    }
}
