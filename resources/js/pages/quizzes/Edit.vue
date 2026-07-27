<script setup lang="ts">
import EmptyState from '@/components/EmptyState.vue';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Slider } from '@/components/ui/slider';
import { Switch } from '@/components/ui/switch';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Copy, ImagePlus, Loader, Plus, Trash2, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Option {
    id?: number;
    text: string;
    image_path: string | null;
    is_correct: boolean;
}
interface Question {
    id?: number;
    type: 'single' | 'multiple';
    text: string;
    image_path: string | null;
    time_limit: number;
    points: number;
    options: Option[];
}
interface Quiz {
    id: number;
    title: string;
    description: string | null;
    category_id: number | null;
    default_time_limit: number;
    default_points: number;
    points_mode: 'speed' | 'fixed';
    shuffle_questions: boolean;
    is_published: boolean;
    questions: Question[];
}

const props = defineProps<{
    quiz: Quiz | null;
    categories: { id: number; name: string }[];
}>();

const isEdit = !!props.quiz;

const form = useForm({
    title: props.quiz?.title ?? '',
    description: props.quiz?.description ?? '',
    category_id: props.quiz?.category_id ?? null,
    default_time_limit: props.quiz?.default_time_limit ?? 20,
    default_points: props.quiz?.default_points ?? 1000,
    points_mode: props.quiz?.points_mode ?? 'speed',
    shuffle_questions: props.quiz?.shuffle_questions ?? false,
    is_published: props.quiz?.is_published ?? false,
    questions: (props.quiz?.questions ?? []).map((q) => ({
        id: q.id,
        type: q.type,
        text: q.text,
        image_path: q.image_path,
        time_limit: q.time_limit,
        points: q.points,
        options: q.options.map((o) => ({ id: o.id, text: o.text, image_path: o.image_path, is_correct: o.is_correct })),
    })) as Question[],
});

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Мои квизы', href: '/quizzes' },
    { title: isEdit ? 'Редактирование' : 'Новый квиз', href: '#' },
];

const activeIndex = ref(0);

const newOption = (): Option => ({ text: '', image_path: null, is_correct: false });

const addQuestion = () => {
    form.questions.push({
        type: 'single',
        text: '',
        image_path: null,
        time_limit: form.default_time_limit,
        points: form.default_points,
        options: [newOption(), newOption()],
    });
    activeIndex.value = form.questions.length - 1;
};

const removeQuestion = (i: number) => {
    form.questions.splice(i, 1);
    if (activeIndex.value >= form.questions.length) {
        activeIndex.value = Math.max(0, form.questions.length - 1);
    }
};

const duplicateQuestion = (i: number) => {
    const q = form.questions[i];
    form.questions.splice(i + 1, 0, {
        type: q.type,
        text: q.text,
        image_path: q.image_path,
        time_limit: q.time_limit,
        points: q.points,
        options: q.options.map((o) => ({ text: o.text, image_path: o.image_path, is_correct: o.is_correct })),
    });
    activeIndex.value = i + 1;
};

const move = (i: number, dir: -1 | 1) => {
    const j = i + dir;
    if (j < 0 || j >= form.questions.length) return;
    const arr = form.questions;
    [arr[i], arr[j]] = [arr[j], arr[i]];
    activeIndex.value = j;
};

const addOption = (q: Question) => {
    if (q.options.length < 6) q.options.push(newOption());
};
const removeOption = (q: Question, oi: number) => {
    if (q.options.length > 2) q.options.splice(oi, 1);
};

const toggleCorrect = (q: Question, oi: number) => {
    if (q.type === 'single') {
        q.options.forEach((o, idx) => (o.is_correct = idx === oi));
    } else {
        q.options[oi].is_correct = !q.options[oi].is_correct;
    }
};

const onTypeChange = (q: Question) => {
    if (q.type === 'single') {
        const first = q.options.findIndex((o) => o.is_correct);
        q.options.forEach((o, idx) => (o.is_correct = idx === first));
    }
};

const uploading = ref<string | null>(null);
const uploadError = ref<string | null>(null);

function xsrf(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

async function uploadImage(file: File, target: { image_path: string | null }, key: string) {
    uploading.value = key;
    uploadError.value = null;
    try {
        const data = new FormData();
        data.append('image', file);
        const res = await fetch(route('uploads.image'), {
            method: 'POST',
            headers: { 'X-XSRF-TOKEN': xsrf(), Accept: 'application/json' },
            credentials: 'same-origin',
            body: data,
        });
        if (res.ok) {
            const json = await res.json();
            target.image_path = json.path;
        } else if (res.status === 422) {
            uploadError.value = 'Неверный файл: нужен рисунок до 4 МБ (jpg, png, webp, gif)';
        } else {
            uploadError.value = 'Не удалось загрузить изображение. Попробуйте ещё раз';
        }
    } catch {
        uploadError.value = 'Ошибка сети при загрузке изображения';
    } finally {
        uploading.value = null;
    }
}

const onQuestionImage = (e: Event, q: Question, i: number) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) uploadImage(file, q, `q-${i}`);
};

const onOptionImage = (e: Event, o: Option, qi: number, oi: number) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) uploadImage(file, o, `q-${qi}-o-${oi}`);
};

const validationHint = (q: Question): string | null => {
    if (!q.text.trim()) return 'Введите текст вопроса';
    if (q.options.some((o) => !o.text.trim())) return 'Заполните все варианты ответа';
    if (!q.options.some((o) => o.is_correct)) return 'Отметьте хотя бы один правильный ответ';
    return null;
};

const optionColors = ['bg-rose-500', 'bg-sky-500', 'bg-amber-500', 'bg-emerald-500', 'bg-violet-500', 'bg-pink-500'];
const optionLetter = (i: number) => String.fromCharCode(65 + i);

const readyCount = computed(() => form.questions.filter((q) => !validationHint(q)).length);
const totalTime = computed(() => form.questions.reduce((s, q) => s + (q.time_limit || 0), 0));
const activeQuestion = computed(() => form.questions[activeIndex.value]);

const addOptionOnEnter = (q: Question, oi: number) => {
    if (oi === q.options.length - 1) addOption(q);
};

const submit = () => {
    const firstInvalid = form.questions.findIndex((q) => validationHint(q));
    if (firstInvalid !== -1) {
        activeIndex.value = firstInvalid;
        return;
    }
    if (isEdit) {
        form.put(route('quizzes.update', props.quiz!.id), { preserveScroll: true });
    } else {
        form.post(route('quizzes.store'), { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="isEdit ? 'Редактирование квиза' : 'Новый квиз'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
            <!-- Quiz meta -->
            <section class="rounded-2xl border-2 border-orange-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-neutral-900">
                <h2 class="mb-3 text-lg font-semibold">Настройки квиза</h2>
                <div class="grid gap-4">
                    <div class="grid gap-1">
                        <label class="text-sm font-medium">Название</label>
                        <input v-model="form.title" class="rounded-lg border border-input bg-background px-3 py-2 shadow-sm outline-none transition focus:border-orange-400 focus:ring-2 focus:ring-orange-400/40" placeholder="Например: Викторина о котах" />
                        <span v-if="form.errors.title" class="text-sm text-red-600">{{ form.errors.title }}</span>
                    </div>
                    <div class="grid gap-1">
                        <label class="text-sm font-medium">Описание</label>
                        <textarea v-model="form.description" rows="2" class="rounded-lg border border-input bg-background px-3 py-2 shadow-sm outline-none transition focus:border-orange-400 focus:ring-2 focus:ring-orange-400/40" />
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <div class="flex items-center justify-between">
                                <Label>Категория</Label>
                                <button
                                    v-if="form.category_id !== null"
                                    type="button"
                                    @click="form.category_id = null"
                                    class="text-xs text-muted-foreground hover:text-foreground hover:underline"
                                >
                                    Сбросить
                                </button>
                            </div>
                            <Select v-model="form.category_id">
                                <SelectTrigger>
                                    <SelectValue placeholder="Без категории" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Начисление баллов</Label>
                            <Select v-model="form.points_mode">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="speed">За скорость ответа</SelectItem>
                                    <SelectItem value="fixed">Фиксированные баллы</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-2">
                            <div class="flex items-center justify-between">
                                <Label>Время по умолчанию</Label>
                                <span class="rounded-md bg-orange-100 px-2 py-0.5 text-sm font-semibold text-orange-700 dark:bg-orange-900/30 dark:text-orange-300">{{ form.default_time_limit }} сек</span>
                            </div>
                            <Slider
                                :model-value="[form.default_time_limit]"
                                :min="5"
                                :max="300"
                                :step="5"
                                @update:model-value="(v) => (form.default_time_limit = v?.[0] ?? 20)"
                            />
                        </div>
                        <div class="grid gap-2">
                            <div class="flex items-center justify-between">
                                <Label>Баллы по умолчанию</Label>
                                <span class="rounded-md bg-orange-100 px-2 py-0.5 text-sm font-semibold text-orange-700 dark:bg-orange-900/30 dark:text-orange-300">{{ form.default_points }}</span>
                            </div>
                            <Slider
                                :model-value="[form.default_points]"
                                :min="100"
                                :max="10000"
                                :step="100"
                                @update:model-value="(v) => (form.default_points = v?.[0] ?? 1000)"
                            />
                        </div>
                    </div>
                    <div class="flex flex-col gap-3 sm:flex-row sm:gap-8">
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-input bg-background px-3 py-2 sm:justify-start">
                            <Label class="cursor-pointer">Перемешивать вопросы</Label>
                            <Switch v-model:checked="form.shuffle_questions" />
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-input bg-background px-3 py-2 sm:justify-start">
                            <Label class="cursor-pointer">Опубликован</Label>
                            <Switch v-model:checked="form.is_published" />
                        </div>
                    </div>
                </div>
            </section>

            <!-- Questions -->
            <section class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">Вопросы ({{ form.questions.length }})</h2>
                    <div v-if="form.questions.length" class="flex items-center gap-3 text-sm">
                        <span :class="readyCount === form.questions.length ? 'text-emerald-600' : 'text-amber-600'">
                            Готово {{ readyCount }} из {{ form.questions.length }}
                        </span>
                        <span class="text-muted-foreground">≈ {{ totalTime }} сек</span>
                    </div>
                </div>

                <!-- Tabs -->
                <div v-if="form.questions.length" class="flex flex-wrap items-center gap-1.5 border-b border-orange-100 pb-3 dark:border-white/10">
                    <button
                        v-for="(q, i) in form.questions"
                        :key="'tab-' + i"
                        type="button"
                        @click="activeIndex = i"
                        :class="[
                            'flex h-9 min-w-9 items-center justify-center gap-1.5 rounded-lg border px-2.5 text-sm font-semibold transition',
                            i === activeIndex
                                ? 'border-orange-500 bg-orange-500 text-white shadow-sm'
                                : validationHint(q)
                                  ? 'border-amber-300 bg-amber-50 text-amber-600 hover:bg-amber-100 dark:bg-amber-900/20'
                                  : 'border-emerald-300 bg-emerald-50 text-emerald-600 hover:bg-emerald-100 dark:bg-emerald-900/20',
                        ]"
                        :title="validationHint(q) ?? 'Готов'"
                    >
                        {{ i + 1 }}
                        <span v-if="i !== activeIndex" :class="['h-1.5 w-1.5 rounded-full', validationHint(q) ? 'bg-amber-500' : 'bg-emerald-500']"></span>
                    </button>
                    <button
                        type="button"
                        @click="addQuestion"
                        class="flex h-9 items-center gap-1 rounded-lg border-2 border-dashed border-orange-300 px-3 text-sm font-semibold text-orange-600 transition hover:bg-orange-50 dark:hover:bg-white/5"
                    >
                        <Plus class="h-4 w-4" /> Вопрос
                    </button>
                </div>

                <!-- Active question -->
                <div
                    v-if="form.questions.length && activeQuestion"
                    :key="activeIndex"
                    class="animate-fade-in rounded-2xl border-2 border-orange-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-neutral-900"
                >
                    <div class="mb-3 flex items-center justify-between">
                        <span class="font-medium">Вопрос {{ activeIndex + 1 }} из {{ form.questions.length }}</span>
                        <div class="flex gap-1">
                            <button type="button" @click="move(activeIndex, -1)" :disabled="activeIndex === 0" class="rounded p-1.5 hover:bg-muted disabled:opacity-30" title="Выше"><ArrowUp class="h-4 w-4" /></button>
                            <button type="button" @click="move(activeIndex, 1)" :disabled="activeIndex === form.questions.length - 1" class="rounded p-1.5 hover:bg-muted disabled:opacity-30" title="Ниже"><ArrowDown class="h-4 w-4" /></button>
                            <button type="button" @click="duplicateQuestion(activeIndex)" class="rounded p-1.5 hover:bg-muted" title="Дублировать"><Copy class="h-4 w-4" /></button>
                            <button type="button" @click="removeQuestion(activeIndex)" class="rounded p-1.5 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30" title="Удалить"><Trash2 class="h-4 w-4" /></button>
                        </div>
                    </div>

                    <div class="grid gap-3">
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="grid gap-1.5">
                                <Label class="text-xs text-muted-foreground">Тип вопроса</Label>
                                <Select :model-value="activeQuestion.type" @update:model-value="(val) => { activeQuestion.type = val as 'single' | 'multiple'; onTypeChange(activeQuestion); }">
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="single">Один правильный ответ</SelectItem>
                                        <SelectItem value="multiple">Несколько правильных</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div class="grid gap-2">
                                <div class="flex items-center justify-between">
                                    <Label class="text-xs text-muted-foreground">Время</Label>
                                    <span class="text-xs font-semibold text-orange-600">{{ activeQuestion.time_limit }} сек</span>
                                </div>
                                <Slider :model-value="[activeQuestion.time_limit]" :min="5" :max="300" :step="5" @update:model-value="(v) => (activeQuestion.time_limit = v?.[0] ?? 20)" />
                            </div>
                            <div class="grid gap-2">
                                <div class="flex items-center justify-between">
                                    <Label class="text-xs text-muted-foreground">Баллы</Label>
                                    <span class="text-xs font-semibold text-orange-600">{{ activeQuestion.points }}</span>
                                </div>
                                <Slider :model-value="[activeQuestion.points]" :min="100" :max="10000" :step="100" @update:model-value="(v) => (activeQuestion.points = v?.[0] ?? 1000)" />
                            </div>
                        </div>

                        <div class="grid gap-1">
                            <label class="text-xs font-medium text-muted-foreground">Текст вопроса</label>
                            <textarea v-model="activeQuestion.text" rows="2" class="rounded-lg border border-input bg-background px-3 py-2 shadow-sm outline-none transition focus:border-orange-400 focus:ring-2 focus:ring-orange-400/40" />
                        </div>

                        <div class="flex items-center gap-3">
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-input bg-background px-3 py-2 text-sm shadow-sm outline-none transition hover:bg-muted focus:border-orange-400 focus:ring-2 focus:ring-orange-400/40">
                                <Loader v-if="uploading === `q-${activeIndex}`" class="h-4 w-4 animate-spin" />
                                <ImagePlus v-else class="h-4 w-4" />
                                Изображение
                                <input type="file" accept="image/*" class="hidden" @change="(e) => onQuestionImage(e, activeQuestion, activeIndex)" />
                            </label>
                            <div v-if="activeQuestion.image_path" class="flex items-center gap-2">
                                <img :src="activeQuestion.image_path" class="h-12 w-12 rounded object-cover" />
                                <button type="button" @click="activeQuestion.image_path = null" class="text-red-600"><X class="h-4 w-4" /></button>
                            </div>
                        </div>

                        <p v-if="uploadError" class="text-sm text-red-600">{{ uploadError }}</p>

                        <!-- Options -->
                        <div class="grid gap-2">
                            <label class="text-xs font-medium text-muted-foreground">Варианты ответа (отметьте правильные)</label>
                            <div v-for="(o, oi) in activeQuestion.options" :key="oi" class="flex items-center gap-2">
                                <span
                                    :class="[
                                        'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg font-bold text-white shadow-sm transition',
                                        optionColors[oi % optionColors.length],
                                        o.is_correct ? 'ring-2 ring-emerald-600 ring-offset-2 dark:ring-offset-neutral-900' : '',
                                    ]"
                                >
                                    {{ o.is_correct ? '✓' : optionLetter(oi) }}
                                </span>
                                <input
                                    v-model="o.text"
                                    class="min-w-0 flex-1 rounded-lg border border-input bg-background px-3 py-2 shadow-sm outline-none transition focus:border-orange-400 focus:ring-2 focus:ring-orange-400/40"
                                    :placeholder="`Вариант ${optionLetter(oi)}`"
                                    @keydown.enter.prevent="addOptionOnEnter(activeQuestion, oi)"
                                />
                                <template v-if="o.image_path">
                                    <img :src="o.image_path" class="h-9 w-9 shrink-0 rounded object-cover" />
                                    <button type="button" @click="o.image_path = null" class="shrink-0 rounded p-1.5 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30" title="Убрать изображение">
                                        <X class="h-4 w-4" />
                                    </button>
                                </template>
                                <label
                                    v-else
                                    class="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-input text-muted-foreground shadow-sm transition hover:bg-muted"
                                    title="Добавить изображение к варианту"
                                >
                                    <Loader v-if="uploading === `q-${activeIndex}-o-${oi}`" class="h-4 w-4 animate-spin" />
                                    <ImagePlus v-else class="h-4 w-4" />
                                    <input type="file" accept="image/*" class="hidden" @change="(e) => onOptionImage(e, o, activeIndex, oi)" />
                                </label>
                                <button
                                    type="button"
                                    @click="toggleCorrect(activeQuestion, oi)"
                                    :class="[
                                        'flex h-9 shrink-0 items-center gap-1 rounded-lg border px-2.5 text-sm font-medium transition',
                                        o.is_correct ? 'border-green-500 bg-green-500 text-white' : 'border-input text-muted-foreground hover:bg-muted',
                                    ]"
                                    :title="o.is_correct ? 'Правильный ответ' : 'Отметить правильным'"
                                >
                                    ✓ <span class="hidden sm:inline">{{ o.is_correct ? 'Верный' : 'Отметить' }}</span>
                                </button>
                                <button
                                    type="button"
                                    @click="removeOption(activeQuestion, oi)"
                                    :disabled="activeQuestion.options.length <= 2"
                                    class="rounded p-1.5 text-red-600 hover:bg-red-50 disabled:opacity-30 dark:hover:bg-red-900/30"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>
                            <button
                                type="button"
                                @click="addOption(activeQuestion)"
                                :disabled="activeQuestion.options.length >= 6"
                                class="mt-1 inline-flex w-fit items-center gap-1 rounded-lg border px-3 py-1.5 text-sm hover:bg-muted disabled:opacity-40"
                            >
                                <Plus class="h-4 w-4" /> Добавить вариант
                            </button>
                        </div>

                        <p v-if="validationHint(activeQuestion)" class="text-sm text-amber-600">⚠ {{ validationHint(activeQuestion) }}</p>
                    </div>
                </div>

                <EmptyState v-else emoji="🐾" title="Пока нет ни одного вопроса" description="Добавьте первый вопрос, чтобы запустить квиз">
                    <button
                        type="button"
                        @click="addQuestion"
                        class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground transition hover:-translate-y-0.5 hover:opacity-90"
                    >
                        <Plus class="h-4 w-4" /> Добавить вопрос
                    </button>
                </EmptyState>
            </section>

            <div class="sticky bottom-0 flex items-center justify-end gap-3 border-t bg-background/80 py-3 backdrop-blur">
                <span v-if="form.recentlySuccessful" class="text-sm text-green-600">Сохранено</span>
                <button
                    type="submit"
                    :disabled="form.processing || form.questions.length === 0"
                    class="rounded-lg bg-primary px-6 py-2 font-medium text-primary-foreground hover:opacity-90 disabled:opacity-40"
                >
                    {{ isEdit ? 'Сохранить изменения' : 'Создать квиз' }}
                </button>
            </div>
        </form>
    </AppLayout>
</template>
