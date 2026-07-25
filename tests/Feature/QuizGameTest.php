<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\User;
use App\Services\GameService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizGameTest extends TestCase
{
    use RefreshDatabase;

    private function quizPayload(): array
    {
        return [
            'title' => 'Тестовый квиз',
            'description' => 'Описание',
            'category_id' => null,
            'default_time_limit' => 20,
            'default_points' => 1000,
            'points_mode' => 'speed',
            'shuffle_questions' => false,
            'is_published' => true,
            'questions' => [
                [
                    'type' => 'single',
                    'text' => '2 + 2 = ?',
                    'image_path' => null,
                    'time_limit' => 20,
                    'points' => 1000,
                    'options' => [
                        ['text' => '3', 'is_correct' => false],
                        ['text' => '4', 'is_correct' => true],
                        ['text' => '5', 'is_correct' => false],
                    ],
                ],
            ],
        ];
    }

    public function test_organizer_can_create_a_quiz_with_questions(): void
    {
        $organizer = User::factory()->create(['role' => User::ROLE_ORGANIZER]);

        $this->actingAs($organizer)
            ->post(route('quizzes.store'), $this->quizPayload())
            ->assertRedirect();

        $quiz = Quiz::first();
        $this->assertNotNull($quiz);
        $this->assertSame('Тестовый квиз', $quiz->title);
        $this->assertCount(1, $quiz->questions);
        $this->assertCount(3, $quiz->questions->first()->options);
    }

    public function test_full_game_awards_points_for_correct_answer(): void
    {
        $organizer = User::factory()->create(['role' => User::ROLE_ORGANIZER]);
        $this->actingAs($organizer)->post(route('quizzes.store'), $this->quizPayload());
        $quiz = Quiz::first();

        $this->actingAs($organizer)->post(route('host.store', $quiz))->assertRedirect();
        $session = GameSession::first();
        $this->assertSame(GameSession::STATUS_LOBBY, $session->status);

        $this->post(route('join.store'), ['code' => $session->code, 'nickname' => 'Барсик'])
            ->assertRedirect(route('play', $session));
        $this->assertSame(1, $session->players()->count());

        $this->actingAs($organizer)->post(route('host.start', $session));
        $session->refresh();
        $this->assertSame(GameSession::STATUS_ACTIVE, $session->status);
        $this->assertNotNull($session->current_question_id);

        $correctOptionId = $session->currentQuestion->correctOptionIds()[0];
        $this->postJson(route('play.answer', $session), ['option_ids' => [$correctOptionId]])
            ->assertOk()
            ->assertJson(['accepted' => true]);

        $this->assertGreaterThan(0, $session->players()->first()->score);

        app(GameService::class)->finish($session->refresh());
        $leaderboard = app(GameService::class)->leaderboard($session);
        $this->assertSame('Барсик', $leaderboard[0]['nickname']);
        $this->assertSame(1, $leaderboard[0]['rank']);
        $this->assertSame(GameSession::STATUS_FINISHED, $session->refresh()->status);
    }

    public function test_wrong_answer_scores_zero(): void
    {
        $organizer = User::factory()->create(['role' => User::ROLE_ORGANIZER]);
        $this->actingAs($organizer)->post(route('quizzes.store'), $this->quizPayload());

        $session = Quiz::first()->sessions()->create([
            'host_user_id' => $organizer->id,
            'code' => app(GameService::class)->generateCode(),
            'status' => GameSession::STATUS_LOBBY,
        ]);

        $this->post(route('join.store'), ['code' => $session->code, 'nickname' => 'Мурзик']);
        $this->actingAs($organizer)->post(route('host.start', $session));
        $session->refresh();

        $wrongOptionId = $session->currentQuestion->options->firstWhere('is_correct', false)->id;
        $this->postJson(route('play.answer', $session), ['option_ids' => [$wrongOptionId]])
            ->assertOk()
            ->assertJson(['accepted' => true]);

        $this->assertSame(0, $session->players()->first()->score);
    }
}
