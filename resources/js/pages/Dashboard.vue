<script setup lang="ts">
import EmptyState from '@/components/EmptyState.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ListChecks, Pencil, Play, Plus } from 'lucide-vue-next';
import { computed } from 'vue';

interface RecentSession { id: number; code: string; status: string; quiz: string | null; players_count: number; created_at: string }
interface ActiveSession { id: number; code: string; status: string; quiz: string | null; players_count: number }
interface HistoryRow { id: number; quiz: string | null; score: number; played_at: string }
interface OngoingRow { session_id: number; code: string; status: string; quiz: string | null; nickname: string }
interface QuizRow { id: number; title: string; questions_count: number; is_published: boolean }

defineProps<{
    role: 'organizer' | 'participant';
    stats?: { quizzes: number; sessions: number; players: number };
    quizzes?: QuizRow[];
    activeSessions?: ActiveSession[];
    recentSessions?: RecentSession[];
    history?: HistoryRow[];
    ongoing?: OngoingRow[];
}>();

const page = usePage<SharedData>();
const userName = computed(() => page.props.auth?.user?.name ?? '');

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Дашборд', href: '/dashboard' }];

const statusLabel: Record<string, string> = { lobby: 'Лобби', active: 'Идёт', finished: 'Завершён' };

const dateFmt = new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const formatDate = (value?: string | null) => {
    if (!value) return '—';
    const d = new Date(value.replace(' ', 'T'));
    return isNaN(d.getTime()) ? value : dateFmt.format(d);
};

const launch = (id: number) => router.post(route('host.store', id));
</script>

<template>
    <Head title="Дашборд" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-4">
            <!-- ORGANIZER -->
            <template v-if="role === 'organizer'">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="animate-fade-up font-display text-2xl font-bold sm:text-3xl">🎬 Привет, {{ userName }}!</h1>
                        <p class="text-sm text-muted-foreground">Кабинет организатора — создавайте и запускайте квизы</p>
                    </div>
                    <Link :href="route('quizzes.create')" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm transition hover:-translate-y-0.5 hover:opacity-90">
                        <Plus class="h-4 w-4" /> Новый квиз
                    </Link>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="animate-pop-in rounded-2xl border-2 border-orange-200/60 bg-white/80 p-5 backdrop-blur dark:border-white/5 dark:bg-white/5">
                        <div class="flex items-center gap-2 text-sm text-muted-foreground"><span class="text-lg">🗂️</span> Всего квизов</div>
                        <div class="font-display text-4xl font-bold text-orange-500">{{ stats?.quizzes ?? 0 }}</div>
                        <Link :href="route('quizzes.index')" class="mt-2 inline-flex items-center gap-1 text-sm text-primary hover:underline">
                            <ListChecks class="h-4 w-4" /> К списку
                        </Link>
                    </div>
                    <div class="animate-pop-in delay-75 rounded-2xl border-2 border-rose-200/60 bg-white/80 p-5 backdrop-blur dark:border-white/5 dark:bg-white/5">
                        <div class="flex items-center gap-2 text-sm text-muted-foreground"><span class="text-lg">🎉</span> Проведено игр</div>
                        <div class="font-display text-4xl font-bold text-rose-500">{{ stats?.sessions ?? 0 }}</div>
                    </div>
                    <div class="animate-pop-in delay-150 rounded-2xl border-2 border-amber-200/60 bg-white/80 p-5 backdrop-blur dark:border-white/5 dark:bg-white/5">
                        <div class="flex items-center gap-2 text-sm text-muted-foreground"><span class="text-lg">🐾</span> Участников всего</div>
                        <div class="font-display text-4xl font-bold text-amber-500">{{ stats?.players ?? 0 }}</div>
                    </div>
                </div>

                <div v-if="activeSessions && activeSessions.length">
                    <h2 class="font-display mb-2 flex items-center gap-2 text-lg font-semibold">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                            <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-green-500"></span>
                        </span>
                        Идущие игры
                    </h2>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div v-for="(s, idx) in activeSessions" :key="s.id" class="animate-fade-up flex flex-col justify-between rounded-2xl border-2 border-green-300 bg-white p-4 shadow-sm dark:border-green-900 dark:bg-neutral-900" :style="{ animationDelay: `${idx * 60}ms` }">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold">{{ s.quiz ?? '—' }}</span>
                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900/40 dark:text-green-300">{{ statusLabel[s.status] ?? s.status }}</span>
                                </div>
                                <div class="mt-1 flex items-center gap-3 text-sm text-muted-foreground">
                                    <span>Код: <span class="font-mono font-bold text-foreground">{{ s.code }}</span></span>
                                    <span>🐾 {{ s.players_count }}</span>
                                </div>
                            </div>
                            <Link :href="route('host.show', s.id)" class="mt-3 inline-flex items-center justify-center gap-1 rounded-lg bg-green-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-green-700">
                                <Play class="h-4 w-4" /> Вернуться к игре
                            </Link>
                        </div>
                    </div>
                </div>

                <div v-if="quizzes && quizzes.length">
                    <h2 class="font-display mb-2 text-lg font-semibold">Быстрый запуск</h2>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div v-for="(q, idx) in quizzes" :key="q.id" class="animate-fade-up flex flex-col justify-between rounded-2xl border-2 border-orange-100 bg-white/80 p-4 backdrop-blur dark:border-white/5 dark:bg-white/5" :style="{ animationDelay: `${idx * 60}ms` }">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-semibold">{{ q.title }}</span>
                                    <span v-if="!q.is_published" class="rounded-full bg-muted px-2 py-0.5 text-xs text-muted-foreground">черновик</span>
                                </div>
                                <div class="mt-1 text-xs text-muted-foreground">{{ q.questions_count }} вопросов</div>
                            </div>
                            <div class="mt-3 flex gap-2">
                                <button
                                    @click="launch(q.id)"
                                    :disabled="q.questions_count === 0"
                                    class="inline-flex flex-1 items-center justify-center gap-1 rounded-lg bg-orange-500 px-3 py-2 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:opacity-40"
                                >
                                    <Play class="h-4 w-4" /> Запустить
                                </button>
                                <Link :href="route('quizzes.edit', q.id)" class="inline-flex items-center justify-center rounded-lg border px-3 py-2 text-sm hover:bg-muted">
                                    <Pencil class="h-4 w-4" />
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <EmptyState v-else title="У вас пока нет квизов" description="Создайте первый квиз и запустите игру за пару минут">
                    <Link :href="route('quizzes.create')" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground transition hover:-translate-y-0.5 hover:opacity-90">
                        <Plus class="h-4 w-4" /> Создать первый квиз
                    </Link>
                </EmptyState>

                <div>
                    <h2 class="mb-2 text-lg font-semibold">Недавние игры</h2>
                    <div v-if="recentSessions && recentSessions.length" class="overflow-x-auto rounded-2xl border-2 border-orange-100 bg-white/80 backdrop-blur dark:border-white/5 dark:bg-white/5">
                        <table class="w-full min-w-[32rem] text-sm">
                            <thead class="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th class="p-3">Квиз</th>
                                    <th class="p-3">Код</th>
                                    <th class="p-3">Игроки</th>
                                    <th class="p-3">Статус</th>
                                    <th class="p-3">Дата</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="s in recentSessions" :key="s.id" class="border-t">
                                    <td class="p-3 font-medium">{{ s.quiz ?? '—' }}</td>
                                    <td class="p-3 font-mono">{{ s.code }}</td>
                                    <td class="p-3">{{ s.players_count }}</td>
                                    <td class="p-3">
                                        <span class="rounded-full bg-muted px-2 py-0.5 text-xs">{{ statusLabel[s.status] ?? s.status }}</span>
                                    </td>
                                    <td class="p-3 text-muted-foreground">{{ formatDate(s.created_at) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <EmptyState v-else emoji="🎉" title="Пока не проводили игр" description="Запустите любой квиз — и он появится здесь" />

                </div>
            </template>

            <!-- PARTICIPANT -->
            <template v-else>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="animate-fade-up font-display text-2xl font-bold sm:text-3xl">🐱 Привет, {{ userName }}!</h1>
                        <p class="text-sm text-muted-foreground">Кабинет участника — присоединяйтесь к квизам по коду</p>
                    </div>
                    <Link :href="route('join')" class="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-orange-600">
                        Присоединиться к квизу
                    </Link>
                </div>

                <div v-if="ongoing && ongoing.length">
                    <h2 class="font-display mb-2 flex items-center gap-2 text-lg font-semibold">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                            <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-green-500"></span>
                        </span>
                        Активные игры
                    </h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div v-for="(o, idx) in ongoing" :key="o.session_id" class="animate-fade-up flex flex-col justify-between rounded-2xl border-2 border-green-300 bg-white p-4 shadow-sm dark:border-green-900 dark:bg-neutral-900" :style="{ animationDelay: `${idx * 60}ms` }">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold">{{ o.quiz ?? '—' }}</span>
                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900/40 dark:text-green-300">{{ statusLabel[o.status] ?? o.status }}</span>
                                </div>
                                <div class="mt-1 text-sm text-muted-foreground">Вы играете как <span class="font-medium text-foreground">{{ o.nickname }}</span></div>
                            </div>
                            <Link :href="route('play', o.session_id)" class="mt-3 inline-flex items-center justify-center gap-1 rounded-lg bg-green-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-green-700">
                                <Play class="h-4 w-4" /> Вернуться в игру
                            </Link>
                        </div>
                    </div>
                </div>

                <div>
                    <h2 class="mb-2 text-lg font-semibold">История участия</h2>
                    <div v-if="history && history.length" class="overflow-x-auto rounded-2xl border-2 border-orange-100 bg-white/80 backdrop-blur dark:border-white/5 dark:bg-white/5">
                        <table class="w-full min-w-[22rem] text-sm">
                            <thead class="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th class="p-3">Квиз</th>
                                    <th class="p-3">Очки</th>
                                    <th class="p-3">Дата</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="h in history" :key="h.id" class="border-t">
                                    <td class="p-3 font-medium">{{ h.quiz ?? '—' }}</td>
                                    <td class="p-3 font-bold">{{ h.score }}</td>
                                    <td class="p-3 text-muted-foreground">{{ formatDate(h.played_at) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <EmptyState v-else emoji="🐾" title="Вы ещё не участвовали в квизах" description="Присоединитесь к игре по коду комнаты" />

                </div>
            </template>
        </div>
    </AppLayout>
</template>
