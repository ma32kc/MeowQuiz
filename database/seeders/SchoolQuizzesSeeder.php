<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SchoolQuizzesSeeder extends Seeder
{
    public function run(): void
    {
        $organizer = User::where('email', 'organizer@example.com')->first();

        if (! $organizer) {
            $this->command?->warn('Организатор organizer@example.com не найден, квизы не созданы.');

            return;
        }

        foreach (['Школа', 'Семейные'] as $name) {
            Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        foreach ($this->quizzes() as $data) {
            $this->seedQuiz($organizer, $data);
        }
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
                'type' => $q['type'] ?? Question::TYPE_SINGLE,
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

    private function quizzes(): array
    {
        $s = Question::TYPE_SINGLE;
        $m = Question::TYPE_MULTIPLE;

        return [
            [
                'title' => 'Математика: 5–7 класс',
                'category' => 'Школа',
                'description' => 'Дроби, проценты, уравнения и немного геометрии.',
                'questions' => [
                    ['type' => $s, 'text' => 'Сколько будет 15% от 200?', 'options' => [['20', false], ['25', false], ['30', true], ['35', false]]],
                    ['type' => $s, 'text' => 'Чему равна сумма углов треугольника?', 'options' => [['90°', false], ['180°', true], ['270°', false], ['360°', false]]],
                    ['type' => $s, 'text' => 'Решите уравнение: 3x + 6 = 21', 'options' => [['x = 3', false], ['x = 5', true], ['x = 7', false], ['x = 9', false]]],
                    ['type' => $s, 'text' => 'Какая дробь больше?', 'options' => [['1/3', false], ['2/5', false], ['1/2', true], ['3/8', false]]],
                    ['type' => $s, 'text' => 'Чему равно 7²?', 'options' => [['14', false], ['21', false], ['49', true], ['77', false]]],
                    ['type' => $m, 'text' => 'Какие из этих чисел простые?', 'options' => [['2', true], ['9', false], ['13', true], ['21', false]]],
                    ['type' => $s, 'text' => 'Периметр квадрата со стороной 6 см равен…', 'options' => [['12 см', false], ['24 см', true], ['36 см', false], ['18 см', false]]],
                    ['type' => $s, 'text' => 'Сколько минут в четверти часа?', 'options' => [['10', false], ['15', true], ['20', false], ['25', false]]],
                    ['type' => $s, 'text' => 'НОД чисел 12 и 18 равен…', 'options' => [['2', false], ['3', false], ['6', true], ['9', false]]],
                    ['type' => $s, 'text' => 'Чему равно (-5) + 8?', 'options' => [['-3', false], ['3', true], ['13', false], ['-13', false]]],
                ],
            ],
            [
                'title' => 'Русский язык',
                'category' => 'Школа',
                'description' => 'Орфография, ударения и части речи — проверьте грамотность.',
                'questions' => [
                    ['type' => $s, 'text' => 'В каком слове ударение падает на второй слог?', 'options' => [['звонИт', true], ['тОрты', false], ['бАнты', false], ['крАны', false]]],
                    ['type' => $s, 'text' => 'Как пишется правильно?', 'options' => [['координальный', false], ['кардинальный', true], ['кординальный', false], ['кардинальний', false]]],
                    ['type' => $s, 'text' => 'Какая часть речи слово «быстро»?', 'options' => [['Прилагательное', false], ['Наречие', true], ['Глагол', false], ['Существительное', false]]],
                    ['type' => $s, 'text' => 'Сколько букв в русском алфавите?', 'options' => [['30', false], ['32', false], ['33', true], ['36', false]]],
                    ['type' => $m, 'text' => 'В каких словах пишется «нн»?', 'options' => [['стекля..ый', true], ['ветре..ый', false], ['деревя..ый', true], ['серебря..ый', false]]],
                    ['type' => $s, 'text' => 'Выберите слово с ошибкой:', 'options' => [['прийти', false], ['придти', true], ['идти', false], ['пойти', false]]],
                    ['type' => $s, 'text' => 'Что такое синонимы?', 'options' => [['Слова, противоположные по смыслу', false], ['Слова, близкие по смыслу', true], ['Слова, одинаковые по написанию', false], ['Устаревшие слова', false]]],
                    ['type' => $s, 'text' => 'Как правильно?', 'options' => [['ихний', false], ['их', true], ['ихний и их равнозначны', false], ['евошний', false]]],
                    ['type' => $s, 'text' => 'Сколько падежей в русском языке?', 'options' => [['4', false], ['5', false], ['6', true], ['7', false]]],
                    ['type' => $s, 'text' => 'Правильное написание:', 'options' => [['в течение часа', true], ['в течении часа', false], ['втечение часа', false], ['в-течение часа', false]]],
                ],
            ],
            [
                'title' => 'География мира',
                'category' => 'Школа',
                'description' => 'Страны, столицы, реки и горы нашей планеты.',
                'questions' => [
                    ['type' => $s, 'text' => 'Какой материк самый большой?', 'options' => [['Африка', false], ['Евразия', true], ['Северная Америка', false], ['Антарктида', false]]],
                    ['type' => $s, 'text' => 'Столица Японии — это…', 'options' => [['Киото', false], ['Осака', false], ['Токио', true], ['Сеул', false]]],
                    ['type' => $s, 'text' => 'Самая высокая гора в мире?', 'options' => [['Эльбрус', false], ['Килиманджаро', false], ['Эверест', true], ['Монблан', false]]],
                    ['type' => $s, 'text' => 'Какой океан самый большой?', 'options' => [['Атлантический', false], ['Индийский', false], ['Тихий', true], ['Северный Ледовитый', false]]],
                    ['type' => $s, 'text' => 'Самое глубокое озеро в мире?', 'options' => [['Каспийское', false], ['Байкал', true], ['Виктория', false], ['Онежское', false]]],
                    ['type' => $m, 'text' => 'Какие из этих стран находятся в Европе?', 'options' => [['Португалия', true], ['Марокко', false], ['Австрия', true], ['Таиланд', false]]],
                    ['type' => $s, 'text' => 'Какая пустыня самая большая?', 'options' => [['Гоби', false], ['Сахара', true], ['Каракумы', false], ['Атакама', false]]],
                    ['type' => $s, 'text' => 'Сколько океанов на Земле (по классической версии)?', 'options' => [['3', false], ['4', true], ['5', false], ['6', false]]],
                    ['type' => $s, 'text' => 'Столица Австралии?', 'options' => [['Сидней', false], ['Канберра', true], ['Мельбурн', false], ['Перт', false]]],
                    ['type' => $s, 'text' => 'Какая река протекает через Санкт-Петербург?', 'options' => [['Волга', false], ['Нева', true], ['Дон', false], ['Ока', false]]],
                ],
            ],
            [
                'title' => 'Биология',
                'category' => 'Школа',
                'description' => 'Живая природа: от клеток до экосистем.',
                'questions' => [
                    ['type' => $s, 'text' => 'Какой орган перекачивает кровь?', 'options' => [['Печень', false], ['Сердце', true], ['Лёгкие', false], ['Почки', false]]],
                    ['type' => $s, 'text' => 'Что растения выделяют при фотосинтезе?', 'options' => [['Углекислый газ', false], ['Кислород', true], ['Азот', false], ['Водород', false]]],
                    ['type' => $s, 'text' => 'Сколько камер в сердце человека?', 'options' => [['2', false], ['3', false], ['4', true], ['5', false]]],
                    ['type' => $m, 'text' => 'Кто из этих животных — млекопитающие?', 'options' => [['Дельфин', true], ['Акула', false], ['Летучая мышь', true], ['Пингвин', false]]],
                    ['type' => $s, 'text' => 'Как называется наука о растениях?', 'options' => [['Зоология', false], ['Ботаника', true], ['Экология', false], ['Анатомия', false]]],
                    ['type' => $s, 'text' => 'Что является «энергетической станцией» клетки?', 'options' => [['Ядро', false], ['Митохондрия', true], ['Рибосома', false], ['Мембрана', false]]],
                    ['type' => $s, 'text' => 'Сколько ног у паука?', 'options' => [['6', false], ['8', true], ['10', false], ['12', false]]],
                    ['type' => $s, 'text' => 'Какая группа крови считается универсальным донором?', 'options' => [['I (0)', true], ['II (A)', false], ['III (B)', false], ['IV (AB)', false]]],
                    ['type' => $s, 'text' => 'Что изучает орнитология?', 'options' => [['Рыб', false], ['Птиц', true], ['Насекомых', false], ['Грибы', false]]],
                    ['type' => $s, 'text' => 'Самое крупное животное на Земле?', 'options' => [['Слон', false], ['Синий кит', true], ['Жираф', false], ['Белый медведь', false]]],
                ],
            ],
            [
                'title' => 'Физика вокруг нас',
                'category' => 'Школа',
                'description' => 'Простые законы природы, с которыми мы сталкиваемся каждый день.',
                'questions' => [
                    ['type' => $s, 'text' => 'В каких единицах измеряется сила?', 'options' => [['Джоуль', false], ['Ньютон', true], ['Ватт', false], ['Паскаль', false]]],
                    ['type' => $s, 'text' => 'При какой температуре замерзает вода?', 'options' => [['-10 °C', false], ['0 °C', true], ['+4 °C', false], ['-4 °C', false]]],
                    ['type' => $s, 'text' => 'Кто открыл закон всемирного тяготения?', 'options' => [['Эйнштейн', false], ['Ньютон', true], ['Галилей', false], ['Архимед', false]]],
                    ['type' => $s, 'text' => 'Что быстрее: свет или звук?', 'options' => [['Звук', false], ['Свет', true], ['Одинаково', false], ['Зависит от погоды', false]]],
                    ['type' => $s, 'text' => 'Какой прибор измеряет силу тока?', 'options' => [['Вольтметр', false], ['Амперметр', true], ['Барометр', false], ['Термометр', false]]],
                    ['type' => $m, 'text' => 'Какие из этих материалов проводят электрический ток?', 'options' => [['Медь', true], ['Резина', false], ['Алюминий', true], ['Стекло', false]]],
                    ['type' => $s, 'text' => 'Почему лёд плавает в воде?', 'options' => [['Он легче воды (менее плотный)', true], ['Он холоднее воды', false], ['Из-за пузырьков воздуха', false], ['Из-за формы льдинок', false]]],
                    ['type' => $s, 'text' => 'Чему примерно равно ускорение свободного падения на Земле?', 'options' => [['9,8 м/с²', true], ['5 м/с²', false], ['15 м/с²', false], ['1 м/с²', false]]],
                    ['type' => $s, 'text' => 'Закон Архимеда описывает…', 'options' => [['Выталкивающую силу в жидкости', true], ['Притяжение планет', false], ['Электрический ток', false], ['Распространение света', false]]],
                    ['type' => $s, 'text' => 'При кипении вода превращается в…', 'options' => [['Лёд', false], ['Пар', true], ['Плазму', false], ['Кислород', false]]],
                ],
            ],
            [
                'title' => 'Литература',
                'category' => 'Школа',
                'description' => 'Классика школьной программы: авторы и герои.',
                'questions' => [
                    ['type' => $s, 'text' => 'Кто написал «Евгения Онегина»?', 'options' => [['Лермонтов', false], ['Пушкин', true], ['Гоголь', false], ['Тургенев', false]]],
                    ['type' => $s, 'text' => 'Автор романа «Война и мир»?', 'options' => [['Достоевский', false], ['Толстой', true], ['Чехов', false], ['Горький', false]]],
                    ['type' => $s, 'text' => 'Кто написал «Мёртвые души»?', 'options' => [['Гоголь', true], ['Салтыков-Щедрин', false], ['Островский', false], ['Грибоедов', false]]],
                    ['type' => $s, 'text' => 'Главный герой романа «Преступление и наказание»?', 'options' => [['Обломов', false], ['Раскольников', true], ['Базаров', false], ['Печорин', false]]],
                    ['type' => $s, 'text' => 'Кто автор «Горе от ума»?', 'options' => [['Грибоедов', true], ['Фонвизин', false], ['Крылов', false], ['Жуковский', false]]],
                    ['type' => $m, 'text' => 'Какие произведения написал А. П. Чехов?', 'options' => [['«Вишнёвый сад»', true], ['«Ревизор»', false], ['«Палата № 6»', true], ['«Муму»', false]]],
                    ['type' => $s, 'text' => '«Я помню чудное мгновенье…» — кому посвящены эти строки?', 'options' => [['Анне Керн', true], ['Наталье Гончаровой', false], ['Марине Цветаевой', false], ['Анне Ахматовой', false]]],
                    ['type' => $s, 'text' => 'Кто написал «Мастера и Маргариту»?', 'options' => [['Булгаков', true], ['Пастернак', false], ['Набоков', false], ['Платонов', false]]],
                    ['type' => $s, 'text' => 'Басню «Ворона и Лисица» написал…', 'options' => [['Крылов', true], ['Эзоп', false], ['Михалков', false], ['Толстой', false]]],
                    ['type' => $s, 'text' => 'Печорин — герой произведения…', 'options' => [['«Герой нашего времени»', true], ['«Евгений Онегин»', false], ['«Отцы и дети»', false], ['«Обломов»', false]]],
                ],
            ],
            [
                'title' => 'Английский язык',
                'category' => 'Школа',
                'description' => 'Базовая грамматика и лексика английского.',
                'questions' => [
                    ['type' => $s, 'text' => 'Как переводится слово «библиотека»?', 'options' => [['bookstore', false], ['library', true], ['librarium', false], ['bookshop', false]]],
                    ['type' => $s, 'text' => 'Выберите правильный вариант: «She ___ to school every day».', 'options' => [['go', false], ['goes', true], ['going', false], ['gone', false]]],
                    ['type' => $s, 'text' => 'Прошедшая форма глагола «buy»?', 'options' => [['buyed', false], ['bought', true], ['buys', false], ['buying', false]]],
                    ['type' => $s, 'text' => 'Как сказать «понедельник» по-английски?', 'options' => [['Sunday', false], ['Monday', true], ['Tuesday', false], ['Thursday', false]]],
                    ['type' => $m, 'text' => 'Какие из этих слов — цвета?', 'options' => [['purple', true], ['pupil', false], ['brown', true], ['crown', false]]],
                    ['type' => $s, 'text' => '«How old are you?» означает…', 'options' => [['Как дела?', false], ['Сколько тебе лет?', true], ['Где ты живёшь?', false], ['Как тебя зовут?', false]]],
                    ['type' => $s, 'text' => 'Множественное число слова «child»?', 'options' => [['childs', false], ['children', true], ['childes', false], ['childrens', false]]],
                    ['type' => $s, 'text' => 'Выберите артикль: «___ apple».', 'options' => [['a', false], ['an', true], ['the a', false], ['без артикля', false]]],
                    ['type' => $s, 'text' => 'Как переводится «weather»?', 'options' => [['ветер', false], ['погода', true], ['неделя', false], ['вода', false]]],
                    ['type' => $s, 'text' => 'Антоним слова «big»?', 'options' => [['tall', false], ['small', true], ['long', false], ['high', false]]],
                ],
            ],
            [
                'title' => 'Информатика',
                'category' => 'Школа',
                'description' => 'Компьютеры, интернет и основы программирования.',
                'questions' => [
                    ['type' => $s, 'text' => 'Сколько бит в одном байте?', 'options' => [['4', false], ['8', true], ['16', false], ['32', false]]],
                    ['type' => $s, 'text' => 'Что такое CPU?', 'options' => [['Оперативная память', false], ['Центральный процессор', true], ['Жёсткий диск', false], ['Видеокарта', false]]],
                    ['type' => $s, 'text' => 'Двоичное число 101 в десятичной системе — это…', 'options' => [['3', false], ['5', true], ['7', false], ['101', false]]],
                    ['type' => $m, 'text' => 'Какие из этих программ — браузеры?', 'options' => [['Chrome', true], ['Photoshop', false], ['Firefox', true], ['Excel', false]]],
                    ['type' => $s, 'text' => 'Что означает «www» в адресе сайта?', 'options' => [['World Wide Web', true], ['Web World Wide', false], ['Wide Web World', false], ['World Web Wide', false]]],
                    ['type' => $s, 'text' => 'Какое устройство выводит изображение?', 'options' => [['Клавиатура', false], ['Монитор', true], ['Мышь', false], ['Микрофон', false]]],
                    ['type' => $s, 'text' => 'Что такое алгоритм?', 'options' => [['Последовательность действий для решения задачи', true], ['Компьютерный вирус', false], ['Язык программирования', false], ['Часть процессора', false]]],
                    ['type' => $s, 'text' => '1 гигабайт — это примерно…', 'options' => [['1024 килобайта', false], ['1024 мегабайта', true], ['1024 байта', false], ['1024 терабайта', false]]],
                    ['type' => $s, 'text' => 'Какой из этих языков — язык программирования?', 'options' => [['HTML', false], ['Python', true], ['HTTP', false], ['JPEG', false]]],
                    ['type' => $s, 'text' => 'Как называется вредоносная программа?', 'options' => [['Драйвер', false], ['Вирус', true], ['Архиватор', false], ['Плагин', false]]],
                ],
            ],
            [
                'title' => 'Семейный квиз: советское кино и мультфильмы',
                'category' => 'Семейные',
                'description' => 'Родители вспомнят, дети узнают: любимые фильмы и мультики.',
                'questions' => [
                    ['type' => $s, 'text' => 'Кто говорил: «Ребята, давайте жить дружно!»?', 'options' => [['Чебурашка', false], ['Кот Леопольд', true], ['Матроскин', false], ['Карлсон', false]]],
                    ['type' => $s, 'text' => 'Как звали почтальона из Простоквашино?', 'options' => [['Печкин', true], ['Пузиков', false], ['Пеночкин', false], ['Пёрышкин', false]]],
                    ['type' => $s, 'text' => 'В каком фильме звучит фраза «Штирлиц, а вас я попрошу остаться»?', 'options' => [['«Семнадцать мгновений весны»', true], ['«Место встречи изменить нельзя»', false], ['«Щит и меч»', false], ['«ТАСС уполномочен заявить»', false]]],
                    ['type' => $s, 'text' => 'Что искали герои «Бриллиантовой руки»?', 'options' => [['Клад', false], ['Бриллианты в гипсе', true], ['Золото партии', false], ['Стул с драгоценностями', false]]],
                    ['type' => $s, 'text' => 'Как звали крокодила — друга Чебурашки?', 'options' => [['Гоша', false], ['Гена', true], ['Гриша', false], ['Егор', false]]],
                    ['type' => $m, 'text' => 'Какие фильмы снял Леонид Гайдай?', 'options' => [['«Операция „Ы“»', true], ['«Ирония судьбы»', false], ['«Кавказская пленница»', true], ['«Служебный роман»', false]]],
                    ['type' => $s, 'text' => 'Кто пел «Голубой вагон бежит, качается…»?', 'options' => [['Чебурашка и Гена', true], ['Винни-Пух', false], ['Бременские музыканты', false], ['Львёнок и Черепаха', false]]],
                    ['type' => $s, 'text' => 'Из какого фильма фраза «Красота — страшная сила»?', 'options' => [['«Весна»', true], ['«Девчата»', false], ['«Москва слезам не верит»', false], ['«Карнавальная ночь»', false]]],
                    ['type' => $s, 'text' => 'Как звали домомучительницу из мультика про Карлсона?', 'options' => [['Фрекен Бок', true], ['Фрекен Снорк', false], ['Мадам Грицацуева', false], ['Шапокляк', false]]],
                    ['type' => $s, 'text' => 'Что говорил Волк Зайцу в «Ну, погоди!»?', 'options' => [['«Ну, заяц, погоди!»', true], ['«Я тебя поймаю!»', false], ['«Стой, косой!»', false], ['«Вернись, заяц!»', false]]],
                ],
            ],
            [
                'title' => 'Квиз для всей семьи',
                'category' => 'Семейные',
                'description' => 'Обо всём понемногу — вопросы для детей и родителей.',
                'questions' => [
                    ['type' => $s, 'text' => 'Сколько дней в високосном году?', 'options' => [['364', false], ['365', false], ['366', true], ['367', false]]],
                    ['type' => $s, 'text' => 'Какой праздник отмечают 12 апреля?', 'options' => [['День знаний', false], ['День космонавтики', true], ['День России', false], ['День семьи', false]]],
                    ['type' => $s, 'text' => 'Из чего пекут традиционные блины?', 'options' => [['Из риса', false], ['Из муки, молока и яиц', true], ['Из картофеля', false], ['Из манки и воды', false]]],
                    ['type' => $s, 'text' => 'Какой инструмент имеет 88 клавиш?', 'options' => [['Аккордеон', false], ['Фортепиано', true], ['Орган', false], ['Синтезатор', false]]],
                    ['type' => $m, 'text' => 'Какие из этих игр — настольные?', 'options' => [['Шахматы', true], ['Прятки', false], ['Лото', true], ['Салочки', false]]],
                    ['type' => $s, 'text' => 'Сколько цветов у радуги?', 'options' => [['5', false], ['6', false], ['7', true], ['8', false]]],
                    ['type' => $s, 'text' => 'Кто написал сказку «Золотая рыбка» (о рыбаке и рыбке)?', 'options' => [['Андерсен', false], ['Пушкин', true], ['Братья Гримм', false], ['Бажов', false]]],
                    ['type' => $s, 'text' => 'Какая планета ближе всех к Солнцу?', 'options' => [['Венера', false], ['Меркурий', true], ['Марс', false], ['Земля', false]]],
                    ['type' => $s, 'text' => 'Что кладут в оливье по классическому рецепту?', 'options' => [['Рис', false], ['Зелёный горошек', true], ['Фасоль', false], ['Кукурузу', false]]],
                    ['type' => $s, 'text' => 'Сколько месяцев в году имеют 31 день?', 'options' => [['5', false], ['6', false], ['7', true], ['8', false]]],
                ],
            ],
        ];
    }
}
