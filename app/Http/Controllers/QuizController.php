<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class QuizController extends Controller
{
    public function index(Request $request): Response
    {
        $quizzes = $request->user()->quizzes()
            ->withCount(['questions', 'sessions'])
            ->with('category:id,name')
            ->latest()
            ->get();

        return Inertia::render('quizzes/Index', [
            'quizzes' => $quizzes,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('quizzes/Edit', [
            'quiz' => null,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(Request $request, Quiz $quiz): Response
    {
        $this->authorizeQuiz($request, $quiz);

        $quiz->load(['questions.options']);

        return Inertia::render('quizzes/Edit', [
            'quiz' => $quiz,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        $quiz = $request->user()->quizzes()->create($this->quizAttributes($data));
        $this->syncQuestions($quiz, $data['questions'] ?? []);

        return redirect()->route('quizzes.edit', $quiz)->with('success', 'Квиз создан');
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($request, $quiz);

        $data = $this->validateData($request);
        $quiz->update($this->quizAttributes($data));
        $this->syncQuestions($quiz, $data['questions'] ?? []);

        return redirect()->route('quizzes.edit', $quiz)->with('success', 'Изменения сохранены');
    }

    public function destroy(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($request, $quiz);
        $quiz->delete();

        return redirect()->route('quizzes.index')->with('success', 'Квиз удалён');
    }

    private function authorizeQuiz(Request $request, Quiz $quiz): void
    {
        abort_unless($quiz->user_id === $request->user()->id, 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateData(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category_id' => ['nullable', Rule::exists('categories', 'id')],
            'default_time_limit' => ['required', 'integer', 'min:5', 'max:300'],
            'default_points' => ['required', 'integer', 'min:100', 'max:10000'],
            'points_mode' => ['required', 'in:speed,fixed'],
            'shuffle_questions' => ['boolean'],
            'is_published' => ['boolean'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.type' => ['required', 'in:single,multiple'],
            'questions.*.text' => ['required', 'string'],
            'questions.*.image_path' => ['nullable', 'string'],
            'questions.*.time_limit' => ['required', 'integer', 'min:5', 'max:300'],
            'questions.*.points' => ['required', 'integer', 'min:100', 'max:10000'],
            'questions.*.options' => ['array', 'min:2'],
            'questions.*.options.*.id' => ['nullable', 'integer'],
            'questions.*.options.*.text' => ['required', 'string'],
            'questions.*.options.*.image_path' => ['nullable', 'string'],
            'questions.*.options.*.is_correct' => ['boolean'],
        ]);

        $validator->after(function ($validator) use ($request) {
            foreach ((array) $request->input('questions', []) as $i => $q) {
                $correct = collect($q['options'] ?? [])->filter(fn ($o) => ! empty($o['is_correct']))->count();

                if ($correct === 0) {
                    $validator->errors()->add("questions.$i.options", 'Отметьте хотя бы один правильный ответ');
                } elseif (($q['type'] ?? null) === 'single' && $correct !== 1) {
                    $validator->errors()->add("questions.$i.options", 'Для одиночного выбора нужен ровно один правильный ответ');
                }
            }
        });

        return $validator->validate();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function quizAttributes(array $data): array
    {
        return [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'default_time_limit' => $data['default_time_limit'],
            'default_points' => $data['default_points'],
            'points_mode' => $data['points_mode'],
            'shuffle_questions' => $data['shuffle_questions'] ?? false,
            'is_published' => $data['is_published'] ?? false,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $questions
     */
    private function syncQuestions(Quiz $quiz, array $questions): void
    {
        DB::transaction(function () use ($quiz, $questions) {
            $keepQuestionIds = [];

            foreach ($questions as $position => $q) {
                $question = $quiz->questions()->updateOrCreate(
                    ['id' => $q['id'] ?? null],
                    [
                        'type' => $q['type'],
                        'text' => $q['text'],
                        'image_path' => $q['image_path'] ?? null,
                        'time_limit' => $q['time_limit'],
                        'points' => $q['points'],
                        'position' => $position,
                    ],
                );
                $keepQuestionIds[] = $question->id;

                $keepOptionIds = [];
                foreach ($q['options'] as $optPosition => $opt) {
                    $option = $question->options()->updateOrCreate(
                        ['id' => $opt['id'] ?? null],
                        [
                            'text' => $opt['text'],
                            'image_path' => $opt['image_path'] ?? null,
                            'is_correct' => $opt['is_correct'] ?? false,
                            'position' => $optPosition,
                        ],
                    );
                    $keepOptionIds[] = $option->id;
                }

                $question->options()->whereNotIn('id', $keepOptionIds)->delete();
            }

            $quiz->questions()->whereNotIn('id', $keepQuestionIds)->delete();
        });
    }
}
