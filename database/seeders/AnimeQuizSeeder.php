<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AnimeQuizSeeder extends Seeder
{
    public function run(): void
    {
        $organizer = User::where('email', 'organizer@example.com')->first();

        if (! $organizer) {
            $this->command?->warn('Организатор organizer@example.com не найден, квиз не создан.');

            return;
        }

        $category = Category::firstOrCreate(
            ['slug' => Str::slug('Аниме')],
            ['name' => 'Аниме'],
        );

        $quiz = Quiz::updateOrCreate(
            ['user_id' => $organizer->id, 'title' => 'Знаток аниме'],
            [
                'category_id' => $category->id,
                'description' => 'Десять вопросов для настоящих отаку: от классики до современных хитов.',
                'default_time_limit' => 20,
                'default_points' => 1000,
                'points_mode' => 'speed',
                'shuffle_questions' => false,
                'is_published' => true,
            ],
        );

        // Reset questions to keep seed idempotent.
        $quiz->questions()->delete();

        foreach ($this->questions() as $index => $q) {
            $question = $quiz->questions()->create([
                'type' => $q['type'],
                'text' => $q['text'],
                'time_limit' => 20,
                'points' => 1000,
                'position' => $index,
            ]);

            foreach ($q['options'] as $optIndex => [$text, $isCorrect]) {
                $question->options()->create([
                    'text' => $text,
                    'is_correct' => $isCorrect,
                    'position' => $optIndex,
                ]);
            }
        }
    }

    private function questions(): array
    {
        return [
            ['type' => Question::TYPE_SINGLE, 'text' => 'Как называется тетрадь смерти в аниме «Death Note»?', 'options' => [
                ['Тетрадь Судьбы', false], ['Тетрадь Смерти', true], ['Книга Теней', false], ['Свиток Синигами', false],
            ]],
            ['type' => Question::TYPE_SINGLE, 'text' => 'Кем мечтает стать Наруто Узумаки?', 'options' => [
                ['Хокаге', true], ['Каге Тумана', false], ['Джонином', false], ['Саннином', false],
            ]],
            ['type' => Question::TYPE_SINGLE, 'text' => 'Какая студия сняла «Унесённые призраками»?', 'options' => [
                ['Kyoto Animation', false], ['Studio Ghibli', true], ['Madhouse', false], ['Toei Animation', false],
            ]],
            ['type' => Question::TYPE_MULTIPLE, 'text' => 'Кто из этих персонажей — из «Атаки титанов»?', 'options' => [
                ['Эрен Йегер', true], ['Микаса Аккерман', true], ['Эдвард Элрик', false], ['Леви Аккерман', true],
            ]],
            ['type' => Question::TYPE_SINGLE, 'text' => 'Как зовут главного героя «Ван-Пис», мечтающего стать королём пиратов?', 'options' => [
                ['Зоро', false], ['Луффи', true], ['Санджи', false], ['Шанкс', false],
            ]],
            ['type' => Question::TYPE_SINGLE, 'text' => 'Что означает термин «сэйю»?', 'options' => [
                ['Автор манги', false], ['Актёр озвучивания', true], ['Жанр аниме', false], ['Фанат аниме', false],
            ]],
            ['type' => Question::TYPE_MULTIPLE, 'text' => 'Какие из этих аниме сняты по манге?', 'options' => [
                ['Берсерк', true], ['Наруто', true], ['Евангелион', false], ['Клинок, рассекающий демонов', true],
            ]],
            ['type' => Question::TYPE_SINGLE, 'text' => 'Каким «дыханием» владеет Танджиро в «Клинке, рассекающем демонов»?', 'options' => [
                ['Дыхание грома', false], ['Дыхание воды', true], ['Дыхание пламени', false], ['Дыхание ветра', false],
            ]],
            ['type' => Question::TYPE_SINGLE, 'text' => 'Как называется закон, который нарушили братья Элрики в «Стальном алхимике»?', 'options' => [
                ['Закон эквивалентного обмена', true], ['Закон философского камня', false], ['Закон трансмутации душ', false], ['Закон гомункулов', false],
            ]],
            ['type' => Question::TYPE_SINGLE, 'text' => 'Кто режиссёр аниме-фильма «Твоё имя» (Kimi no Na wa)?', 'options' => [
                ['Хаяо Миядзаки', false], ['Макото Синкай', true], ['Мамору Хосода', false], ['Сатоси Кон', false],
            ]],
        ];
    }
}
