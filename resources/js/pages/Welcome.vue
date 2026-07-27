<script setup lang="ts">
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const page = usePage<SharedData>();
const user = computed(() => page.props.auth?.user ?? null);

/* ---- Interactive demo quiz (right banner) ---- */
interface DemoOption {
    text: string;
    correct: boolean;
}
interface DemoQuestion {
    q: string;
    emoji: string;
    options: DemoOption[];
}

const demoQuestions: DemoQuestion[] = [
    {
        q: 'Какой звук издаёт кот?',
        emoji: '🐱',
        options: [
            { text: 'Гав', correct: false },
            { text: 'Мяу', correct: true },
            { text: 'Му-у', correct: false },
            { text: 'Кря', correct: false },
        ],
    },
    {
        q: 'Сколько часов в сутки спит кот?',
        emoji: '😴',
        options: [
            { text: '2–3 часа', correct: false },
            { text: '5–6 часов', correct: false },
            { text: '12–16 часов', correct: true },
            { text: 'Совсем не спит', correct: false },
        ],
    },
    {
        q: 'Как называют группу котят?',
        emoji: '🐾',
        options: [
            { text: 'Стая', correct: false },
            { text: 'Помёт', correct: true },
            { text: 'Прайд', correct: false },
            { text: 'Рой', correct: false },
        ],
    },
];

const optionColors = ['bg-rose-500', 'bg-sky-500', 'bg-amber-500', 'bg-emerald-500'];
const optionShapes = ['▲', '◆', '●', '■'];

const DURATION = 12;
const qi = ref(0);
const picked = ref<number | null>(null);
const remaining = ref(DURATION);
const score = ref(0);
const streak = ref(0);

const current = computed(() => demoQuestions[qi.value]);
const barWidth = computed(() => Math.max(0, (remaining.value / DURATION) * 100));
const seconds = computed(() => Math.ceil(remaining.value));
const shaking = ref(false);

let intervalId: number | undefined;
let advanceId: number | undefined;
let shakeId: number | undefined;

const reveal = (index: number | null) => {
    picked.value = index;
    const correct = index !== null && current.value.options[index].correct;
    if (correct) {
        // more points the faster you answer
        score.value += 500 + Math.round((remaining.value / DURATION) * 500);
        streak.value += 1;
    } else {
        streak.value = 0;
        shaking.value = true;
        shakeId = window.setTimeout(() => (shaking.value = false), 500);
    }
    advanceId = window.setTimeout(next, 3500);
};

const pick = (index: number) => {
    if (picked.value !== null) return;
    reveal(index);
};

const next = () => {
    picked.value = null;
    remaining.value = DURATION;
    qi.value = (qi.value + 1) % demoQuestions.length;
};

const tick = () => {
    if (picked.value !== null) return;
    remaining.value = Math.max(0, remaining.value - 0.05);
    if (remaining.value <= 0) reveal(null);
};

onMounted(() => {
    intervalId = window.setInterval(tick, 50);
});
onBeforeUnmount(() => {
    if (intervalId) window.clearInterval(intervalId);
    if (advanceId) window.clearTimeout(advanceId);
    if (shakeId) window.clearTimeout(shakeId);
});

const optionState = (index: number) => {
    if (picked.value === null) return 'idle';
    if (current.value.options[index].correct) return 'correct';
    if (picked.value === index) return 'wrong';
    return 'dim';
};
</script>

<template>
    <Head title="MeowQuiz — квизы в реальном времени" />

    <div class="paw-bg relative min-h-screen overflow-hidden bg-gradient-to-br from-amber-100 via-orange-100 to-rose-100 text-neutral-900 dark:from-neutral-950 dark:via-neutral-900 dark:to-neutral-950 dark:text-white">
        <!-- decorative blobs -->
        <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-orange-400/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-20 top-40 h-96 w-96 rounded-full bg-rose-400/25 blur-3xl"></div>
        <div class="pointer-events-none absolute bottom-0 left-1/3 h-72 w-72 rounded-full bg-amber-300/30 blur-3xl"></div>

        <header class="relative z-10 mx-auto flex max-w-7xl items-center justify-between gap-2 px-4 py-5 sm:px-6 sm:py-6">
            <div class="font-display flex items-center gap-2 text-xl font-bold sm:text-2xl">
                <span class="text-2xl sm:text-3xl">🐱</span> MeowQuiz
            </div>
            <nav class="flex items-center gap-2 text-sm">
                <Link v-if="!user" :href="route('login')" class="rounded-full px-4 py-2.5 font-semibold hover:bg-white/60 dark:hover:bg-white/10 sm:px-5">Войти</Link>
                <Link
                    v-if="!user"
                    :href="route('register')"
                    class="rounded-full bg-neutral-900 px-4 py-2.5 font-semibold text-white transition hover:-translate-y-0.5 dark:bg-white dark:text-neutral-900 sm:px-5"
                >
                    Регистрация
                </Link>
                <Link
                    v-else
                    :href="route('dashboard')"
                    class="rounded-full bg-neutral-900 px-4 py-2.5 font-semibold text-white dark:bg-white dark:text-neutral-900 sm:px-5"
                >
                    Личный кабинет
                </Link>
            </nav>
        </header>

        <main class="relative z-10 mx-auto grid max-w-7xl items-center gap-12 px-6 pb-8 pt-4 lg:grid-cols-2 lg:pt-14">
            <!-- Left: copy + CTA -->
            <div>
                <span class="animate-fade-up inline-flex items-center gap-2 rounded-full bg-white/70 px-4 py-1.5 text-sm font-semibold text-orange-600 shadow-sm dark:bg-white/10 dark:text-orange-300">
                    🐾 Квизы в реальном времени
                </span>
                <h1 class="animate-fade-up delay-75 font-display mt-5 text-4xl font-bold leading-[1.05] sm:text-6xl xl:text-7xl">
                    Играй, соревнуйся<br />
                    и стань <span class="text-orange-500">Котом-боссом</span>
                </h1>
                <p class="animate-fade-up delay-150 mt-6 max-w-lg text-lg text-neutral-800 dark:text-neutral-200 xl:text-xl">
                    Создавайте викторины, запускайте комнату по коду и отвечайте одновременно со всеми.
                    Баллы за скорость, живой лидерборд и много котиков.
                </p>

                <div class="animate-fade-up delay-300 mt-8 flex flex-col gap-3 sm:flex-row">
                    <Link
                        :href="route('join')"
                        class="shadow-chunky group inline-flex items-center justify-center gap-2 rounded-2xl bg-orange-500 px-7 py-4 text-lg font-bold text-white transition hover:-translate-y-0.5 hover:bg-orange-600"
                    >
                        Ввести код комнаты
                        <span class="transition group-hover:translate-x-1">→</span>
                    </Link>
                    <Link
                        :href="user ? route('dashboard') : route('register')"
                        class="inline-flex items-center justify-center gap-2 rounded-2xl border-2 border-neutral-900 bg-white px-7 py-4 text-lg font-bold text-neutral-900 transition hover:-translate-y-0.5 dark:border-white dark:bg-transparent dark:text-white"
                    >
                        🎬 Создать квиз
                    </Link>
                </div>

                <div class="animate-fade-up delay-500 mt-8 flex items-center gap-3 text-sm text-neutral-600 dark:text-neutral-400">
                    <div class="flex -space-x-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-amber-200">🐱</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-pink-200">😺</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-200">😸</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-green-200">😻</span>
                    </div>
                    Никакой регистрации для участников — просто код и имя
                </div>
            </div>

            <!-- Right: interactive demo quiz -->
            <div class="animate-pop-in delay-300 relative">
                <div
                    :class="[
                        'mx-auto max-w-md rounded-[2rem] border-2 border-neutral-900/10 bg-white/85 p-6 shadow-2xl backdrop-blur dark:border-white/10 dark:bg-neutral-900/70',
                        shaking ? 'animate-shake' : '',
                    ]"
                >
                    <!-- top: try-it badge + score -->
                    <div class="mb-3 flex items-center justify-between">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-orange-100 px-3 py-1 text-xs font-bold text-orange-600 dark:bg-orange-900/40 dark:text-orange-300">
                            <span class="relative flex h-2 w-2">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-orange-400 opacity-75"></span>
                                <span class="relative inline-flex h-2 w-2 rounded-full bg-orange-500"></span>
                            </span>
                            Попробуй прямо тут
                        </span>
                        <div class="flex items-center gap-2 text-sm">
                            <span v-if="streak > 1" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-600 dark:bg-amber-900/40 dark:text-amber-300">🔥 {{ streak }}</span>
                            <span class="font-display font-bold text-neutral-900 dark:text-white">{{ score }}</span>
                        </div>
                    </div>

                    <!-- timer -->
                    <div class="mb-4 flex items-center gap-3">
                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-neutral-200 dark:bg-neutral-700">
                            <div
                                class="h-full rounded-full transition-[width] duration-75 ease-linear"
                                :class="remaining > DURATION * 0.3 ? 'bg-orange-500' : 'bg-rose-500'"
                                :style="{ width: `${barWidth}%` }"
                            ></div>
                        </div>
                        <span class="w-6 text-right font-display text-sm font-bold" :class="remaining > DURATION * 0.3 ? 'text-orange-500' : 'text-rose-500'">{{ seconds }}</span>
                    </div>

                    <Transition name="quiz-swap" mode="out-in">
                        <div :key="qi">
                            <!-- question -->
                            <div class="mb-4 flex items-center gap-3">
                                <span class="text-4xl" :class="picked !== null ? '' : 'animate-floaty'">{{ current.emoji }}</span>
                                <h3 class="text-lg font-bold leading-tight">{{ current.q }}</h3>
                            </div>

                            <!-- options -->
                            <div class="grid grid-cols-2 gap-2.5">
                                <button
                                    v-for="(o, i) in current.options"
                                    :key="i"
                                    type="button"
                                    @click="pick(i)"
                                    :disabled="picked !== null"
                                    :class="[
                                        'relative flex items-center gap-2 rounded-xl px-3 py-3 text-left text-sm font-bold text-white shadow-sm transition',
                                        optionColors[i],
                                        optionState(i) === 'idle' ? 'cursor-pointer hover:-translate-y-0.5 hover:brightness-110' : '',
                                        optionState(i) === 'correct' ? 'ring-4 ring-white scale-[1.03]' : '',
                                        optionState(i) === 'wrong' ? 'opacity-90 ring-4 ring-red-300' : '',
                                        optionState(i) === 'dim' ? 'opacity-40' : '',
                                    ]"
                                >
                                    <span class="text-base opacity-80">{{ optionShapes[i] }}</span>
                                    <span>{{ o.text }}</span>
                                    <span v-if="optionState(i) === 'correct'" class="absolute right-2 top-1/2 -translate-y-1/2 text-lg">✓</span>
                                    <span v-else-if="optionState(i) === 'wrong'" class="absolute right-2 top-1/2 -translate-y-1/2 text-lg">✕</span>
                                </button>
                            </div>
                        </div>
                    </Transition>

                    <!-- feedback -->
                    <div class="mt-4 h-9">
                        <div
                            v-if="picked !== null"
                            class="flex h-full items-center justify-center rounded-xl text-sm font-bold"
                            :class="current.options[picked ?? 0]?.correct ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300'"
                        >
                            <template v-if="picked !== null && current.options[picked].correct">🎉 Правильно! +очки за скорость</template>
                            <template v-else>🙀 Мимо! Следующий вопрос…</template>
                        </div>
                        <div v-else class="flex h-full items-center justify-center text-xs text-neutral-500 dark:text-neutral-400">
                            Выбери ответ, пока идёт время ⏱️
                        </div>
                    </div>
                </div>

                <div class="animate-wiggle absolute -bottom-4 -left-2 text-5xl">🐾</div>
                <div class="absolute -right-2 top-0 text-4xl">✨</div>
            </div>
        </main>

        <!-- Feature strip -->
        <section class="relative z-10 mx-auto mt-6 grid max-w-6xl gap-4 px-6 pb-2 sm:grid-cols-3">
            <div class="animate-fade-up delay-300 rounded-2xl border-2 border-neutral-900/5 bg-white/70 p-5 transition hover:-translate-y-1 hover:shadow-lg dark:border-white/5 dark:bg-white/5">
                <div class="text-3xl">🎬</div>
                <div class="font-display mt-2 text-lg font-semibold">Создавайте</div>
                <p class="text-sm text-neutral-600 dark:text-neutral-400">Вопросы с текстом и картинками, один или несколько ответов</p>
            </div>
            <div class="animate-fade-up delay-500 rounded-2xl border-2 border-neutral-900/5 bg-white/70 p-5 transition hover:-translate-y-1 hover:shadow-lg dark:border-white/5 dark:bg-white/5">
                <div class="text-3xl">⚡</div>
                <div class="font-display mt-2 text-lg font-semibold">Играйте вживую</div>
                <p class="text-sm text-neutral-600 dark:text-neutral-400">Вопросы появляются у всех одновременно через WebSocket</p>
            </div>
            <div class="animate-fade-up delay-700 rounded-2xl border-2 border-neutral-900/5 bg-white/70 p-5 transition hover:-translate-y-1 hover:shadow-lg dark:border-white/5 dark:bg-white/5">
                <div class="text-3xl">🏆</div>
                <div class="font-display mt-2 text-lg font-semibold">Побеждайте</div>
                <p class="text-sm text-neutral-600 dark:text-neutral-400">Баллы за скорость и лидерборд с кото-званиями</p>
            </div>
        </section>

        <!-- How it works -->
        <section class="relative z-10 mx-auto mt-10 max-w-6xl px-6 pb-4">
            <h2 class="font-display text-center text-2xl font-bold sm:text-3xl">Как это работает</h2>
            <p class="mt-2 text-center text-sm text-neutral-700 dark:text-neutral-300">Три шага — и игра пошла</p>
            <div class="mt-8 grid gap-4 sm:grid-cols-3">
                <div class="animate-fade-up relative rounded-2xl border-2 border-neutral-900/5 bg-white/70 p-5 dark:border-white/5 dark:bg-white/5">
                    <div class="font-display flex h-10 w-10 items-center justify-center rounded-full bg-orange-500 text-lg font-bold text-white">1</div>
                    <div class="font-display mt-3 text-lg font-semibold">Создайте квиз 🎬</div>
                    <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Организатор добавляет вопросы, настраивает время и баллы, затем запускает комнату и получает код.</p>
                </div>
                <div class="animate-fade-up delay-150 relative rounded-2xl border-2 border-neutral-900/5 bg-white/70 p-5 dark:border-white/5 dark:bg-white/5">
                    <div class="font-display flex h-10 w-10 items-center justify-center rounded-full bg-rose-500 text-lg font-bold text-white">2</div>
                    <div class="font-display mt-3 text-lg font-semibold">Заходите по коду 🐾</div>
                    <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Участники вводят код и имя, выбирают котика — и попадают в лобби. Регистрация не нужна.</p>
                </div>
                <div class="animate-fade-up delay-300 relative rounded-2xl border-2 border-neutral-900/5 bg-white/70 p-5 dark:border-white/5 dark:bg-white/5">
                    <div class="font-display flex h-10 w-10 items-center justify-center rounded-full bg-emerald-500 text-lg font-bold text-white">3</div>
                    <div class="font-display mt-3 text-lg font-semibold">Играйте вживую 🏆</div>
                    <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Вопросы появляются у всех одновременно. Баллы за скорость, живой лидерборд и кото-звания.</p>
                </div>
            </div>

            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <Link
                    :href="route('join')"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-orange-500 px-7 py-3.5 text-base font-bold text-white transition hover:-translate-y-0.5 hover:bg-orange-600"
                >
                    Присоединиться к игре →
                </Link>
                <Link
                    :href="user ? route('dashboard') : route('register')"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl border-2 border-neutral-900 bg-white px-7 py-3.5 text-base font-bold text-neutral-900 transition hover:-translate-y-0.5 dark:border-white dark:bg-transparent dark:text-white"
                >
                    🎬 Создать свой квиз
                </Link>
                </div>
        </section>

        <footer class="relative z-10 p-6 text-center text-sm text-neutral-500">MeowQuiz · мяу-квизы для всех 🐾</footer>
    </div>
</template>

<style scoped>
.quiz-swap-enter-active {
    transition: opacity 0.45s ease, transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}
.quiz-swap-leave-active {
    transition: opacity 0.3s ease, transform 0.3s ease;
}
.quiz-swap-enter-from {
    opacity: 0;
    transform: translateX(28px);
}
.quiz-swap-leave-to {
    opacity: 0;
    transform: translateX(-28px);
}

@media (prefers-reduced-motion: reduce) {
    .quiz-swap-enter-active,
    .quiz-swap-leave-active {
        transition: none;
    }
}
</style>
