<script setup lang="ts">
import EmptyState from '@/components/EmptyState.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Play, Plus, Trash2 } from 'lucide-vue-next';

interface QuizItem {
    id: number;
    title: string;
    description: string | null;
    is_published: boolean;
    questions_count: number;
    sessions_count: number;
    category?: { id: number; name: string } | null;
}

defineProps<{ quizzes: QuizItem[] }>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Мои квизы', href: '/quizzes' }];

const host = (quiz: QuizItem) => {
    router.post(route('host.store', quiz.id));
};

const destroy = (quiz: QuizItem) => {
    if (confirm(`Удалить квиз «${quiz.title}»?`)) {
        router.delete(route('quizzes.destroy', quiz.id));
    }
};
</script>

<template>
    <Head title="Мои квизы" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="animate-fade-up font-display text-2xl font-bold sm:text-3xl">🐱 Мои квизы</h1>
                <Link
                    :href="route('quizzes.create')"
                    class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm transition hover:-translate-y-0.5 hover:opacity-90"
                >
                    <Plus class="h-4 w-4" /> Новый квиз
                </Link>
            </div>

            <EmptyState v-if="quizzes.length === 0" title="Пока нет ни одного квиза" description="Создайте первый квиз, чтобы начать">
                <Link :href="route('quizzes.create')" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground transition hover:-translate-y-0.5 hover:opacity-90">
                    <Plus class="h-4 w-4" /> Создать квиз
                </Link>
            </EmptyState>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="(quiz, idx) in quizzes"
                    :key="quiz.id"
                    class="animate-fade-up flex flex-col rounded-2xl border-2 border-orange-100 bg-white/80 p-4 shadow-sm backdrop-blur transition hover:-translate-y-0.5 hover:shadow-md dark:border-white/5 dark:bg-white/5"
                    :style="{ animationDelay: `${idx * 60}ms` }"
                >
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="font-semibold">{{ quiz.title }}</h2>
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 text-xs',
                                quiz.is_published ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300' : 'bg-muted text-muted-foreground',
                            ]"
                        >
                            {{ quiz.is_published ? 'Опубликован' : 'Черновик' }}
                        </span>
                    </div>
                    <p class="mt-1 line-clamp-2 text-sm text-muted-foreground">{{ quiz.description || 'Без описания' }}</p>
                    <div class="mt-2 text-xs text-muted-foreground">
                        {{ quiz.category?.name ?? 'Без категории' }} · {{ quiz.questions_count }} вопр. · {{ quiz.sessions_count }} игр
                    </div>

                    <div class="mt-4 flex gap-2">
                        <button
                            @click="host(quiz)"
                            :disabled="quiz.questions_count === 0"
                            class="inline-flex flex-1 items-center justify-center gap-1 rounded-lg bg-primary px-3 py-2 text-sm font-medium text-primary-foreground hover:opacity-90 disabled:opacity-40"
                        >
                            <Play class="h-4 w-4" /> Запустить
                        </button>
                        <Link
                            :href="route('quizzes.edit', quiz.id)"
                            class="inline-flex items-center justify-center rounded-lg border px-3 py-2 text-sm hover:bg-muted"
                        >
                            <Pencil class="h-4 w-4" />
                        </Link>
                        <button
                            @click="destroy(quiz)"
                            class="inline-flex items-center justify-center rounded-lg border px-3 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
