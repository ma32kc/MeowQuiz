<script setup lang="ts">
import CatAvatar from '@/components/CatAvatar.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, LoaderCircle } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{ code?: string | null }>();

const page = usePage();
const authUser = computed(() => (page.props.auth as { user?: { name?: string; avatar?: string | null } } | undefined)?.user ?? null);
const isAuthed = computed(() => !!authUser.value);
const backHref = computed(() => (isAuthed.value ? route('dashboard') : route('home')));

const catAvatars = ['cat-1', 'cat-2', 'cat-3', 'cat-4', 'cat-5', 'cat-6', 'cat-7', 'cat-8'];

// For logged-in users prefill their profile name and cat avatar so they
// don't have to pick them on every join.
const userCatAvatar = authUser.value?.avatar && catAvatars.includes(authUser.value.avatar) ? authUser.value.avatar : null;

const form = useForm({
    code: props.code ?? '',
    nickname: authUser.value?.name ?? '',
    avatar: userCatAvatar ?? catAvatars[Math.floor(Math.random() * catAvatars.length)],
});

const submit = () => {
    form.transform((data) => ({ ...data, code: data.code.toUpperCase() })).post(route('join.store'));
};
</script>

<template>
    <Head title="Присоединиться к квизу" />

    <div class="paw-bg relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-amber-100 via-orange-100 to-rose-100 p-4 dark:from-neutral-950 dark:via-neutral-900 dark:to-neutral-950">
        <div class="pointer-events-none absolute -left-16 top-10 h-56 w-56 rounded-full bg-orange-400/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-16 bottom-10 h-64 w-64 rounded-full bg-rose-400/25 blur-3xl"></div>

        <div class="animate-pop-in relative w-full max-w-sm rounded-[2rem] border-2 border-neutral-900/10 bg-white/90 p-7 shadow-2xl backdrop-blur dark:border-white/10 dark:bg-neutral-900/90">
            <Link
                :href="backHref"
                class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground transition hover:text-orange-600"
            >
                <ArrowLeft class="h-4 w-4" /> {{ isAuthed ? 'В меню' : 'На главную' }}
            </Link>
            <div class="mb-6 text-center">
                <div class="animate-floaty text-6xl">🐱</div>
                <h1 class="font-display mt-2 text-3xl font-bold">MeowQuiz</h1>
                <p class="text-sm text-muted-foreground">Введите код комнаты, чтобы запрыгнуть в игру</p>
            </div>

            <form @submit.prevent="submit" class="flex flex-col gap-4">
                <div class="grid gap-1">
                    <label class="text-sm font-medium">Код комнаты</label>
                    <input
                        v-model="form.code"
                        autofocus
                        maxlength="8"
                        class="box-border w-full rounded-2xl border-2 bg-white px-4 py-3 text-center text-3xl font-black uppercase tracking-[0.25em] outline-none placeholder:tracking-[0.2em] focus:border-orange-500 dark:bg-neutral-800"
                        placeholder="ABC123"
                    />
                    <span v-if="form.errors.code" class="text-sm text-red-600">{{ form.errors.code }}</span>
                </div>
                <div class="grid gap-1">
                    <label class="text-sm font-medium">Ваше кото-имя</label>
                    <input v-model="form.nickname" maxlength="30" class="box-border w-full rounded-2xl border-2 bg-white px-4 py-3 outline-none focus:border-orange-500 dark:bg-neutral-800" placeholder="Например, Барсик" />
                    <span v-if="form.errors.nickname" class="text-sm text-red-600">{{ form.errors.nickname }}</span>
                </div>
                <div class="grid gap-1.5">
                    <label class="text-sm font-medium">Выберите котика</label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="a in catAvatars"
                            :key="a"
                            type="button"
                            @click="form.avatar = a"
                            :class="[
                                'rounded-full p-0.5 transition',
                                form.avatar === a ? 'ring-2 ring-orange-500 ring-offset-2 dark:ring-offset-neutral-900' : 'opacity-60 hover:opacity-100',
                            ]"
                        >
                            <CatAvatar :avatar="a" :size="40" />
                        </button>
                    </div>
                    <span v-if="form.errors.avatar" class="text-sm text-red-600">{{ form.errors.avatar }}</span>
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="shadow-chunky mt-2 inline-flex items-center justify-center gap-2 rounded-2xl bg-orange-500 px-4 py-3.5 text-lg font-bold text-white transition hover:-translate-y-0.5 hover:bg-orange-600 disabled:opacity-50"
                >
                    <LoaderCircle v-if="form.processing" class="h-5 w-5 animate-spin" />
                    Войти в игру 🐾
                </button>
            </form>
        </div>
        <p class="relative mt-6 text-xs text-muted-foreground">Мяу! Готовы к квизу?</p>
    </div>
</template>
