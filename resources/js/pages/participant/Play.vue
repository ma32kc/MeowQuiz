<script setup lang="ts">
import CatAvatar from '@/components/CatAvatar.vue';
import { Head, router } from '@inertiajs/vue3';
import { useEchoPublic } from '@laravel/echo-vue';
import { LogOut } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

interface Option { id: number; text: string; image_path: string | null }
interface Question { id: number; type: string; text: string; image_path: string | null; time_limit: number; options: Option[] }
interface LeaderRow { rank: number; id: number; nickname: string; avatar: string; score: number }

const props = defineProps<{
    session: { id: number; code: string; status: string };
    me: { id: number; nickname: string; avatar: string; score: number };
    current: null | { index: number; startedAt: string; question: Question; alreadyAnswered: boolean };
    leaderboard: LeaderRow[];
    totalQuestions: number;
}>();

type Phase = 'waiting' | 'question' | 'answered' | 'results' | 'finished';
const phase = ref<Phase>('waiting');
const question = ref<Question | null>(null);
const selected = ref<number[]>([]);
const remaining = ref(0);
const feedback = ref<'correct' | 'wrong' | null>(null);
const correctOptionIds = ref<number[]>([]);
const leaderboard = ref<LeaderRow[]>([...(props.leaderboard ?? [])]);
const myScore = ref(props.me.score);
let timer: number | undefined;

const startTimer = (seconds: number, startedAt: string) => {
    stopTimer();
    const start = new Date(startedAt).getTime();
    const tick = () => {
        remaining.value = Math.max(0, Math.ceil(seconds - (Date.now() - start) / 1000));
        if (remaining.value <= 0 && phase.value === 'question') stopTimer();
    };
    tick();
    timer = window.setInterval(tick, 250);
};
const stopTimer = () => {
    if (timer) window.clearInterval(timer);
    timer = undefined;
};

const applyQuestion = (q: Question, index: number, startedAt: string, already: boolean) => {
    question.value = q;
    selected.value = [];
    feedback.value = null;
    correctOptionIds.value = [];
    phase.value = already ? 'answered' : 'question';
    startTimer(q.time_limit, startedAt);
};

if (props.session.status === 'finished') {
    phase.value = 'finished';
    const mine = leaderboard.value.find((r) => r.id === props.me.id);
    if (mine) myScore.value = mine.score;
} else if (props.current) {
    const startMs = new Date(props.current.startedAt).getTime();
    const expired = Date.now() - startMs > props.current.question.time_limit * 1000;

    // A late joiner (or reconnect after the timer ran out) shouldn't be dropped
    // into an unanswerable question — wait for the next one instead.
    if (expired && !props.current.alreadyAnswered) {
        phase.value = 'waiting';
    } else {
        applyQuestion(props.current.question, props.current.index, props.current.startedAt, props.current.alreadyAnswered);
    }
}

function xsrf(): string {
    const m = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return m ? decodeURIComponent(m[1]) : '';
}

const submitting = ref(false);
const errorMsg = ref<string | null>(null);

async function submit() {
    if (!question.value || selected.value.length === 0 || submitting.value) return;
    submitting.value = true;
    errorMsg.value = null;
    try {
        const res = await fetch(route('play.answer', props.session.id), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrf(), Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ option_ids: selected.value }),
        });
        const json = await res.json();
        if (json.accepted) {
            phase.value = 'answered';
        } else if (json.reason === 'time_expired') {
            errorMsg.value = 'Время вышло';
            phase.value = 'answered';
        } else if (json.reason === 'already_answered') {
            phase.value = 'answered';
        } else {
            errorMsg.value = 'Не удалось отправить ответ';
        }
    } catch {
        errorMsg.value = 'Ошибка сети';
    } finally {
        submitting.value = false;
    }
}

const pick = (id: number) => {
    if (phase.value !== 'question') return;
    if (question.value?.type === 'single') {
        selected.value = [id];
        submit();
    } else {
        const i = selected.value.indexOf(id);
        if (i >= 0) selected.value.splice(i, 1);
        else selected.value.push(id);
    }
};

useEchoPublic(`game.${props.session.code}`, '.QuestionShown', (e: { index: number; startedAt: string; question: Question }) => {
    applyQuestion(e.question, e.index, e.startedAt, false);
});
useEchoPublic(`game.${props.session.code}`, '.QuestionResults', (e: { correctOptionIds: number[]; leaderboard: LeaderRow[] }) => {
    phase.value = 'results';
    correctOptionIds.value = e.correctOptionIds;
    leaderboard.value = e.leaderboard;
    const mine = e.leaderboard.find((r) => r.id === props.me.id);
    if (mine) {
        feedback.value = mine.score > myScore.value ? 'correct' : 'wrong';
        myScore.value = mine.score;
    }
    stopTimer();
});
useEchoPublic(`game.${props.session.code}`, '.GameFinished', (e: { leaderboard: LeaderRow[] }) => {
    phase.value = 'finished';
    leaderboard.value = e.leaderboard;
    const mine = e.leaderboard.find((r) => r.id === props.me.id);
    if (mine) myScore.value = mine.score;
    stopTimer();
});

onBeforeUnmount(stopTimer);

const leave = () => {
    const msg = phase.value === 'finished' ? 'Выйти из игры?' : 'Точно выйти? Вы покинете текущую игру.';
    if (confirm(msg)) {
        stopTimer();
        router.post(route('play.leave', props.session.id));
    }
};

const myRank = computed(() => leaderboard.value.find((r) => r.id === props.me.id)?.rank);
const optionColors = ['bg-red-500', 'bg-blue-500', 'bg-amber-500', 'bg-green-500', 'bg-purple-500', 'bg-pink-500'];
const optionShapes = ['▲', '◆', '●', '■', '★', '⬟'];
const catTitle = (rank?: number) => (!rank ? '' : rank === 1 ? '👑 Кот-босс' : rank <= 3 ? '🐾 Мурлыка' : '🐱 Котёнок');
</script>

<template>
    <Head title="Игра" />

    <div class="flex min-h-screen flex-col bg-gradient-to-b from-orange-50 to-amber-100 dark:from-neutral-900 dark:to-neutral-950">
        <header class="flex items-center justify-between gap-2 border-b bg-white/70 p-3 backdrop-blur dark:bg-neutral-900/70">
            <div class="flex min-w-0 items-center gap-2">
                <CatAvatar :avatar="me.avatar" :size="32" class="shrink-0" />
                <div class="min-w-0 leading-tight">
                    <span class="block truncate font-semibold">{{ me.nickname }}</span>
                    <span class="block text-xs text-muted-foreground">Комната {{ session.code }}</span>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <div class="whitespace-nowrap rounded-lg bg-orange-100 px-2.5 py-1.5 text-sm font-bold text-orange-700 dark:bg-orange-900/30 dark:text-orange-300 sm:px-3">
                    <span class="hidden sm:inline">Счёт: </span>{{ myScore }}
                </div>
                <button
                    @click="leave"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-2.5 py-1.5 text-sm font-semibold text-red-600 transition hover:bg-red-50 dark:border-red-900 dark:hover:bg-red-950/40 sm:px-3"
                    title="Выйти в меню"
                >
                    <LogOut class="h-4 w-4" /> <span class="hidden sm:inline">В меню</span>
                </button>
            </div>
        </header>

        <main class="flex flex-1 flex-col items-center justify-center p-4">
            <!-- WAITING -->
            <div v-if="phase === 'waiting'" class="text-center">
                <div class="animate-bounce text-6xl">🐱</div>
                <p class="mt-4 text-lg font-medium">Ждём начала квиза...</p>
                <p class="text-sm text-muted-foreground">Комната {{ session.code }}</p>
            </div>

            <!-- QUESTION -->
            <div v-else-if="phase === 'question' && question" class="w-full max-w-lg">
                <div class="mb-2 flex justify-center">
                    <span class="rounded-full bg-orange-500 px-4 py-1 text-2xl font-black text-white">{{ remaining }}</span>
                </div>
                <h2 class="text-center text-xl font-bold">{{ question.text }}</h2>
                <img v-if="question.image_path" :src="question.image_path" class="mx-auto my-3 max-h-48 rounded-xl object-contain" />
                <p v-if="question.type === 'multiple'" class="mt-1 text-center text-xs text-muted-foreground">Можно выбрать несколько</p>
                <div class="mt-4 grid gap-3">
                    <button
                        v-for="(o, i) in question.options"
                        :key="o.id"
                        @click="pick(o.id)"
                        :style="{ animationDelay: `${i * 70}ms` }"
                        :class="[
                            'animate-pop-in flex items-center gap-3 rounded-2xl p-4 text-left text-lg font-bold text-white shadow-md transition active:scale-95',
                            optionColors[i % optionColors.length],
                            selected.includes(o.id) ? 'scale-[1.02] ring-4 ring-white' : 'opacity-95 hover:-translate-y-0.5 hover:opacity-100',
                        ]"
                    >
                        <span class="text-2xl opacity-80">{{ optionShapes[i % optionShapes.length] }}</span>
                        <img v-if="o.image_path" :src="o.image_path" class="h-12 w-12 rounded-lg bg-white/20 object-cover" />
                        <span>{{ o.text }}</span>
                    </button>
                </div>
                <button
                    v-if="question.type === 'multiple'"
                    @click="submit"
                    :disabled="selected.length === 0 || submitting"
                    class="mt-4 w-full rounded-xl bg-neutral-900 py-3 font-bold text-white disabled:opacity-40 dark:bg-white dark:text-neutral-900"
                >
                    Ответить
                </button>
                <p v-if="errorMsg" class="mt-2 text-center text-sm text-red-600">{{ errorMsg }}</p>
            </div>

            <!-- ANSWERED -->
            <div v-else-if="phase === 'answered'" class="animate-pop-in text-center">
                <div class="text-6xl">😻</div>
                <p class="mt-4 text-lg font-medium">Ответ принят!</p>
                <p class="text-sm text-muted-foreground">Ждём остальных игроков...</p>
                <p v-if="errorMsg" class="mt-2 text-sm text-amber-600">{{ errorMsg }}</p>
            </div>

            <!-- RESULTS -->
            <div v-else-if="phase === 'results'" class="animate-pop-in w-full max-w-sm text-center">
                <div class="text-6xl">{{ feedback === 'correct' ? '🎉' : '🙀' }}</div>
                <p class="mt-2 text-xl font-bold">{{ feedback === 'correct' ? 'Правильно!' : 'Мимо!' }}</p>
                <div class="mt-4 rounded-xl bg-white p-4 shadow dark:bg-neutral-800">
                    <div class="text-sm text-muted-foreground">Ваше место</div>
                    <div class="text-3xl font-black text-orange-500">{{ myRank ?? '—' }}</div>
                    <div class="text-sm">{{ catTitle(myRank) }}</div>
                    <div class="mt-1 font-bold">{{ myScore }} очков</div>
                </div>
            </div>

            <!-- FINISHED -->
            <div v-else-if="phase === 'finished'" class="animate-pop-in w-full max-w-sm text-center">
                <div class="text-6xl">🏆</div>
                <p class="mt-2 text-2xl font-black">Финиш!</p>
                <div class="mt-2 rounded-xl bg-white p-4 shadow dark:bg-neutral-800">
                    <div class="text-sm text-muted-foreground">Итоговое место</div>
                    <div class="text-4xl font-black text-orange-500">{{ myRank ?? '—' }}</div>
                    <div>{{ catTitle(myRank) }}</div>
                    <div class="mt-1 text-lg font-bold">{{ myScore }} очков</div>
                </div>
                <TransitionGroup tag="div" name="board" class="mt-6 space-y-2 text-left">
                    <div
                        v-for="row in leaderboard.slice(0, 5)"
                        :key="row.id"
                        :class="[
                            'flex items-center gap-2 rounded-lg p-2',
                            row.id === me.id
                                ? 'bg-orange-100 ring-2 ring-orange-400 dark:bg-orange-900/40'
                                : 'bg-white/70 dark:bg-neutral-800/70',
                        ]"
                    >
                        <span class="w-5 text-center font-bold text-orange-500">{{ row.rank }}</span>
                        <CatAvatar :avatar="row.avatar" :size="24" />
                        <span class="flex-1 text-sm font-medium">{{ row.nickname }}<span v-if="row.id === me.id" class="ml-1 text-xs text-orange-600">(вы)</span></span>
                        <span class="text-sm font-bold">{{ row.score }}</span>
                    </div>
                </TransitionGroup>
            </div>
        </main>
    </div>
</template>

<style scoped>
.board-move {
    transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
}
.board-enter-active,
.board-leave-active {
    transition: all 0.4s ease;
}
.board-enter-from,
.board-leave-to {
    opacity: 0;
    transform: translateY(12px);
}
.board-leave-active {
    position: absolute;
}
</style>
