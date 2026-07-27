<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $categories = ['Общее', 'Наука', 'История', 'Кино', 'Спорт', 'Всё о котах', 'Аниме'];
        foreach ($categories as $name) {
            Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }

        $organizer = User::updateOrCreate(
            ['email' => 'organizer@example.com'],
            [
                'name' => 'Демо Организатор',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ORGANIZER,
                'email_verified_at' => now(),
            ],
        );

        User::updateOrCreate(
            ['email' => 'participant@example.com'],
            [
                'name' => 'Демо Участник',
                'password' => Hash::make('password'),
                'role' => User::ROLE_PARTICIPANT,
                'email_verified_at' => now(),
            ],
        );

        foreach ($this->quizzes() as $quiz) {
            $this->seedQuiz($organizer, $quiz);
        }

        $this->call(AnimeQuizSeeder::class);
        $this->call(SchoolQuizzesSeeder::class);
    }

    private function quizzes(): array
    {
        return [
            [
                'title' => 'Всё о котах',
                'category' => 'Всё о котах',
                'description' => 'Демонстрационный квиз про котиков для проверки возможностей платформы.',
                'questions' => [
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Сколько часов в сутки в среднем спит взрослый кот?', 'options' => [
                        ['4–6 часов', false], ['12–16 часов', true], ['20–22 часа', false], ['8 часов', false],
                    ]],
                    ['type' => Question::TYPE_MULTIPLE, 'text' => 'Какие из этих звуков обычно издают коты?', 'options' => [
                        ['Мурлыканье', true], ['Мяуканье', true], ['Кваканье', false], ['Шипение', true],
                    ]],
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Как называется группа котят, рождённых у одной кошки?', 'options' => [
                        ['Стая', false], ['Помёт', true], ['Прайд', false], ['Косяк', false],
                    ]],
                ],
            ],
            [
                'title' => 'Занимательная наука',
                'category' => 'Наука',
                'description' => 'Проверь свои знания об окружающем мире и науке.',
                'questions' => [
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Какой газ преобладает в атмосфере Земли?', 'options' => [
                        ['Кислород', false], ['Азот', true], ['Углекислый газ', false], ['Водород', false],
                    ]],
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Сколько планет в Солнечной системе?', 'options' => [
                        ['7', false], ['8', true], ['9', false], ['10', false],
                    ]],
                    ['type' => Question::TYPE_MULTIPLE, 'text' => 'Что из перечисленного является химическим элементом?', 'options' => [
                        ['Железо', true], ['Вода', false], ['Кислород', true], ['Воздух', false],
                    ]],
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Скорость света в вакууме примерно равна…', 'options' => [
                        ['300 000 км/с', true], ['150 000 км/с', false], ['1 000 км/с', false], ['3 000 км/с', false],
                    ]],
                ],
            ],
            [
                'title' => 'Мировая история',
                'category' => 'История',
                'description' => 'Ключевые события и даты из истории человечества.',
                'questions' => [
                    ['type' => Question::TYPE_SINGLE, 'text' => 'В каком году человек впервые высадился на Луну?', 'options' => [
                        ['1965', false], ['1969', true], ['1972', false], ['1959', false],
                    ]],
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Кто был первым президентом США?', 'options' => [
                        ['Авраам Линкольн', false], ['Джордж Вашингтон', true], ['Томас Джефферсон', false], ['Бенджамин Франклин', false],
                    ]],
                    ['type' => Question::TYPE_SINGLE, 'text' => 'В каком веке началась Первая мировая война?', 'options' => [
                        ['XIX век', false], ['XX век', true], ['XVIII век', false], ['XXI век', false],
                    ]],
                ],
            ],
            [
                'title' => 'Мир кино',
                'category' => 'Кино',
                'description' => 'Насколько хорошо ты знаешь культовые фильмы?',
                'questions' => [
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Кто режиссёр фильма «Титаник» (1997)?', 'options' => [
                        ['Стивен Спилберг', false], ['Джеймс Кэмерон', true], ['Кристофер Нолан', false], ['Мартин Скорсезе', false],
                    ]],
                    ['type' => Question::TYPE_MULTIPLE, 'text' => 'Какие из этих фильмов сняты Кристофером Ноланом?', 'options' => [
                        ['Начало', true], ['Интерстеллар', true], ['Аватар', false], ['Дюнкерк', true],
                    ]],
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Как зовут главного героя трилогии «Матрица»?', 'options' => [
                        ['Морфеус', false], ['Нео', true], ['Тринити', false], ['Смит', false],
                    ]],
                ],
            ],
            [
                'title' => 'Спортивная викторина',
                'category' => 'Спорт',
                'description' => 'Вопросы о спорте, чемпионатах и рекордах.',
                'questions' => [
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Сколько игроков одной команды находятся на поле в футболе?', 'options' => [
                        ['9', false], ['10', false], ['11', true], ['12', false],
                    ]],
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Как часто проходят летние Олимпийские игры?', 'options' => [
                        ['Каждый год', false], ['Раз в 2 года', false], ['Раз в 4 года', true], ['Раз в 5 лет', false],
                    ]],
                    ['type' => Question::TYPE_MULTIPLE, 'text' => 'Какие из этих видов спорта входят в летнюю Олимпиаду?', 'options' => [
                        ['Плавание', true], ['Хоккей на льду', false], ['Лёгкая атлетика', true], ['Фехтование', true],
                    ]],
                ],
            ],
            [
                'title' => 'Общая эрудиция',
                'category' => 'Общее',
                'description' => 'Разнообразные вопросы на общую эрудицию — разминка перед игрой.',
                'questions' => [
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Столица Австралии — это…', 'options' => [
                        ['Сидней', false], ['Мельбурн', false], ['Канберра', true], ['Брисбен', false],
                    ]],
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Сколько цветов в радуге по классической традиции?', 'options' => [
                        ['5', false], ['6', false], ['7', true], ['8', false],
                    ]],
                    ['type' => Question::TYPE_SINGLE, 'text' => 'Какая река самая длинная в мире?', 'options' => [
                        ['Амазонка', false], ['Нил', true], ['Янцзы', false], ['Миссисипи', false],
                    ]],
                ],
            ],
        ];
    }

    private function seedQuiz(User $organizer, array $data): void
    {
        $category = Category::where('slug', Str::slug($data['category']))->first();

        $quiz = Quiz::updateOrCreate(
            ['user_id' => $organizer->id, 'title' => $data['title']],
            [
                'category_id' => $category?->id,
                'description' => $data['description'],
                'default_time_limit' => 20,
                'default_points' => 1000,
                'points_mode' => 'speed',
                'shuffle_questions' => false,
                'is_published' => true,
            ],
        );

        // Reset questions to keep seed idempotent.
        $quiz->questions()->delete();

        foreach ($data['questions'] as $index => $q) {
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
}
