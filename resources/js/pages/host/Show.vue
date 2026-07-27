<script setup lang="ts">
import CatAvatar from '@/components/CatAvatar.vue';
import { Head, router } from '@inertiajs/vue3';
import { useEchoPublic } from '@laravel/echo-vue';
import QRCode from 'qrcode';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

interface Option { id: number; text: string; image_path: string | null; is_correct: boolean }
interface Question { id: number; type: string; text: string; image_path: string | null; time_limit: number; options: Option[] }
interface Player { id: number; nickname: string; avatar: string; score: number }
interface LeaderRow { rank: number; id: number; nickname: string; avatar: string; score: number }

const props = defineProps<{
    session: { id: number; code: string; status: string; current_question_id: number | null };
    quiz: { id: number; title: string; questions: Question[] };
    players: Player[];
    current: { index: number; startedAt: string | null; questionId: number; answered: number } | null;
    leaderboard: LeaderRow[];
    joinUrl: string;
}>();

type Phase = 'lobby' | 'question' | 'results' | 'finished';

const initialPhase = (): Phase => {
    if (props.session.status === 'finished') return 'finished';
    if (props.session.status === 'active' && props.current) return 'question';
    return 'lobby';
};

const phase = ref<Phase>(initialPhase());
const players = ref<Player[]>([...props.players]);
const currentQuestion = ref<Question | null>(
    props.current ? (props.quiz.questions.find((q) => q.id === props.current!.questionId) ?? null) : null,
);
const currentIndex = ref(props.current?.index ?? 0);
const total = ref(props.quiz.questions.length);
const answered = ref(props.current?.answered ?? 0);
const optionCounts = ref<Record<number, number>>({});
const correctOptionIds = ref<number[]>([]);
const leaderboard = ref<LeaderRow[]>([...(props.leaderboard ?? [])]);
const remaining = ref(0);
let timer: number | undefined;

const startTimer = (seconds: number, startedAt: string | null) => {
    stopTimer();
    const start = startedAt ? new Date(startedAt).getTime() : Date.now();
    const tick = () => {
        const elapsed = (Date.now() - start) / 1000;
        remaining.value = Math.max(0, Math.ceil(seconds - elapsed));
    };
    tick();
    timer = window.setInterval(tick, 250);
};
const stopTimer = () => {
    if (timer) window.clearInterval(timer);
    timer = undefined;
};

useEchoPublic(`game.${props.session.code}`, '.PlayerJoined', (e: { player: Player }) => {
    if (!players.value.some((p) => p.id === e.player.id)) players.value.push(e.player);
});
useEchoPublic(`game.${props.session.code}`, '.PlayerLeft', (e: { playerId: number }) => {
    players.value = players.value.filter((p) => p.id !== e.playerId);
});
useEchoPublic(`game.${props.session.code}`, '.AnswerReceived', (e: { answered: number }) => {
    answered.value = e.answered;
});
useEchoPublic(`game.${props.session.code}`, '.QuestionShown', (e: { index: number; total: number; startedAt: string; question: Question }) => {
    phase.value = 'question';
    currentQuestion.value = props.quiz.questions.find((q) => q.id === e.question.id) ?? (e.question as Question);
    currentIndex.value = e.index;
    total.value = e.total;
    answered.value = 0;
    optionCounts.value = {};
    startTimer(e.question.time_limit, e.startedAt);
});
useEchoPublic(`game.${props.session.code}`, '.QuestionResults', (e: { optionCounts: Record<number, number>; correctOptionIds: number[]; leaderboard: LeaderRow[] }) => {
    phase.value = 'results';
    optionCounts.value = e.optionCounts;
    correctOptionIds.value = e.correctOptionIds;
    leaderboard.value = e.leaderboard;
    stopTimer();
});
useEchoPublic(`game.${props.session.code}`, '.GameFinished', (e: { leaderboard: LeaderRow[] }) => {
    phase.value = 'finished';
    leaderboard.value = e.leaderboard;
    stopTimer();
});

onMounted(() => {
    if (phase.value === 'question' && currentQuestion.value && props.current) {
        startTimer(currentQuestion.value.time_limit, props.current.startedAt);
    }
});

onBeforeUnmount(stopTimer);

const post = (name: string) => router.post(route(name, props.session.id), {}, { preserveScroll: true, preserveState: true });

const finishGame = () => {
    if (confirm('Завершить игру для всех участников? Действие нельзя отменить.')) {
        post('host.finish');
    }
};

const statusLabel = computed(() => {
    if (phase.value === 'lobby') return 'Ожидание игроков';
    if (phase.value === 'finished') return 'Завершён';
    return `Вопрос ${currentIndex.value + 1} из ${total.value}`;
});

const catTitle = (rank: number) => (rank === 1 ? '👑 Кот-босс' : rank <= 3 ? '🐾 Мурлыка' : '🐱 Котёнок');

const qrDataUrl = ref<string | null>(null);
QRCode.toDataURL(props.joinUrl, { width: 480, margin: 1, color: { dark: '#171717', light: '#ffffff' } })
    .then((url) => (qrDataUrl.value = url))
    .catch(() => (qrDataUrl.value = null));

const optionColors = ['bg-red-500', 'bg-blue-500', 'bg-amber-500', 'bg-green-500', 'bg-purple-500', 'bg-pink-500'];
const optionShapes = ['▲', '◆', '●', '■', '★', '⬟'];
</script>

<template>
    <Head :title="`Хост: ${quiz.title}`" />

    <div class="min-h-screen bg-neutral-950 p-3 text-white sm:p-6">
        <div class="mx-auto max-w-5xl">
            <!-- TOP BAR -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/10 bg-white/5 px-4 py-3">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="text-2xl">🎬</span>
                    <div class="min-w-0">
                        <div class="truncate font-semibold leading-tight">{{ quiz.title }}</div>
                        <div class="text-xs text-neutral-400">{{ statusLabel }}</div>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="rounded-lg bg-white/10 px-3 py-1.5 text-sm">
                        Код <span class="font-mono text-base font-bold text-orange-400">{{ session.code }}</span>
                    </div>
                    <div class="rounded-lg bg-white/10 px-3 py-1.5 text-sm">🐾 {{ players.length }}</div>
                    <button
                        v-if="phase !== 'finished'"
                        @click="finishGame"
                        class="rounded-lg bg-red-500/90 px-3 py-1.5 text-sm font-semibold hover:bg-red-500"
                    >
                        Завершить
                    </button>
                    <a href="/dashboard" class="rounded-lg border border-white/20 px-3 py-1.5 text-sm hover:bg-white/10" title="Свернуть игру и вернуться в меню">В меню</a>
                </div>
            </div>

            <!-- Progress bar -->
            <div v-if="phase === 'question' || phase === 'results'" class="mb-6 h-1.5 overflow-hidden rounded-full bg-white/10">
                <div class="h-full bg-orange-500 transition-all duration-500" :style="{ width: `${total ? ((currentIndex + 1) / total) * 100 : 0}%` }"></div>
            </div>

            <!-- LOBBY -->
            <template v-if="phase === 'lobby'">
                <div class="text-center">
                    <h1 class="text-xl text-neutral-400">{{ quiz.title }}</h1>
                    <p class="mt-6 text-neutral-400">Код комнаты</p>
                    <div class="font-display my-2 text-6xl font-bold tracking-widest text-orange-400 sm:text-8xl">{{ session.code }}</div>
                    <p class="break-all text-sm text-neutral-500">Зайдите на <span class="font-mono">{{ joinUrl }}</span></p>

                    <div v-if="qrDataUrl" class="animate-pop-in mt-6 flex flex-col items-center gap-2">
                        <img :src="qrDataUrl" alt="QR-код для входа в игру" class="h-44 w-44 rounded-2xl border-4 border-white bg-white shadow-lg sm:h-52 sm:w-52" />
                        <p class="text-xs text-neutral-500">Или наведите камеру на QR-код 📱</p>
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">Игроки: {{ players.length }}</h2>
                    <button
                        @click="post('host.start')"
                        :disabled="players.length === 0"
                        class="rounded-xl bg-orange-500 px-6 py-3 font-bold hover:bg-orange-600 disabled:opacity-40"
                    >
                        Начать квиз →
                    </button>
                </div>
                <div class="mt-4 flex flex-wrap gap-3">
                    <div v-for="p in players" :key="p.id" class="animate-pop-in flex items-center gap-2 rounded-full bg-neutral-800 py-1.5 pl-1.5 pr-4">
                        <CatAvatar :avatar="p.avatar" :size="32" />
                        <span class="text-sm font-medium">{{ p.nickname }}</span>
                    </div>
                    <p v-if="players.length === 0" class="text-neutral-500">Ждём участников...</p>
                </div>
            </template>

            <!-- QUESTION -->
            <template v-else-if="phase === 'question' && currentQuestion">
                <div class="flex items-center justify-between gap-2 text-sm text-neutral-400 sm:text-base">
                    <span>Вопрос {{ currentIndex + 1 }} / {{ total }}</span>
                    <span class="text-2xl font-black text-orange-400 sm:text-3xl">{{ remaining }}</span>
                    <span>Ответили: {{ answered }} / {{ players.length }}</span>
                </div>
                <h2 class="mt-6 text-center text-2xl font-bold sm:text-3xl">{{ currentQuestion.text }}</h2>
                <img v-if="currentQuestion.image_path" :src="currentQuestion.image_path" class="mx-auto mt-4 max-h-64 rounded-xl object-contain" />
                <div class="mt-6 grid gap-3 sm:mt-8 sm:grid-cols-2">
                    <div v-for="(o, i) in currentQuestion.options" :key="o.id" :style="{ animationDelay: `${i * 80}ms` }" :class="['animate-pop-in flex items-center gap-3 rounded-2xl p-4 text-lg font-bold shadow-md sm:p-5 sm:text-xl', optionColors[i % optionColors.length]]">
                        <span class="text-2xl opacity-80">{{ optionShapes[i % optionShapes.length] }}</span>
                        <img v-if="o.image_path" :src="o.image_path" class="h-14 w-14 rounded-lg bg-white/20 object-cover" />
                        {{ o.text }}
                    </div>
                </div>
                <div class="mt-8 text-center">
                    <button @click="post('host.reveal')" class="rounded-xl bg-white px-6 py-3 font-bold text-neutral-900 hover:bg-neutral-200">
                        Показать ответы
                    </button>
                </div>
            </template>

            <!-- RESULTS -->
            <template v-else-if="phase === 'results' && currentQuestion">
                <h2 class="text-center text-2xl font-bold">Результаты вопроса {{ currentIndex + 1 }}</h2>
                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                    <div
                        v-for="(o, i) in currentQuestion.options"
                        :key="o.id"
                        :class="[
                            'flex items-center justify-between rounded-xl p-4 text-lg font-semibold',
                            correctOptionIds.includes(o.id) ? 'bg-green-600 ring-2 ring-green-300' : 'bg-neutral-800 opacity-70',
                        ]"
                    >
                        <span class="flex items-center gap-2"><span class="opacity-70">{{ optionShapes[i % optionShapes.length] }}</span>{{ o.text }} <span v-if="correctOptionIds.includes(o.id)">✓</span></span>
                        <span class="rounded-full bg-black/30 px-3 py-1 text-sm">{{ optionCounts[o.id] ?? 0 }}</span>
                    </div>
                </div>

                <h3 class="mt-8 text-lg font-semibold">Лидерборд</h3>
                <TransitionGroup tag="div" name="board" class="mt-3 space-y-2">
                    <div v-for="row in leaderboard.slice(0, 8)" :key="row.id" class="flex items-center gap-3 rounded-xl bg-neutral-800 p-3">
                        <span class="w-6 text-center font-bold text-orange-400">{{ row.rank }}</span>
                        <CatAvatar :avatar="row.avatar" :size="32" />
                        <span class="flex-1 font-medium">{{ row.nickname }}</span>
                        <span class="hidden text-sm text-neutral-400 sm:inline">{{ catTitle(row.rank) }}</span>
                        <span class="font-bold">{{ row.score }}</span>
                    </div>
                </TransitionGroup>

                <div class="mt-8 text-center">
                    <button @click="post('host.next')" class="rounded-xl bg-orange-500 px-6 py-3 font-bold hover:bg-orange-600">
                        {{ currentIndex + 1 >= total ? 'Завершить квиз' : 'Следующий вопрос →' }}
                    </button>
                </div>
            </template>

            <!-- FINISHED -->
            <template v-else-if="phase === 'finished'">
                <div class="animate-pop-in text-center">
                    <div class="animate-floaty text-6xl">🏆</div>
                    <h2 class="font-display mt-2 text-4xl font-bold">Квиз завершён!</h2>
                </div>
                <TransitionGroup tag="div" name="board" class="mx-auto mt-8 max-w-lg space-y-2">
                    <div
                        v-for="row in leaderboard"
                        :key="row.id"
                        :class="['flex items-center gap-3 rounded-xl p-4', row.rank === 1 ? 'bg-yellow-500/20 ring-2 ring-yellow-400' : 'bg-neutral-800']"
                    >
                        <span class="w-8 text-center text-xl font-black text-orange-400">{{ row.rank }}</span>
                        <CatAvatar :avatar="row.avatar" :size="40" />
                        <span class="flex-1 text-lg font-semibold">{{ row.nickname }}</span>
                        <span class="hidden text-sm text-neutral-400 sm:inline">{{ catTitle(row.rank) }}</span>
                        <span class="text-xl font-bold">{{ row.score }}</span>
                    </div>
                </TransitionGroup>
                <div class="mt-8 text-center">
                    <a href="/quizzes" class="rounded-xl bg-white px-6 py-3 font-bold text-neutral-900 hover:bg-neutral-200">К моим квизам</a>
                </div>
            </template>
        </div>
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
