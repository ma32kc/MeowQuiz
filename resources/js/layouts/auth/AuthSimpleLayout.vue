<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="paw-bg relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-amber-100 via-orange-100 to-rose-100 p-6 md:p-10 dark:from-neutral-950 dark:via-neutral-900 dark:to-neutral-950">
        <div class="pointer-events-none absolute -left-16 top-10 h-56 w-56 rounded-full bg-orange-400/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-16 bottom-10 h-64 w-64 rounded-full bg-rose-400/25 blur-3xl"></div>

        <div class="relative w-full max-w-sm">
            <div class="rounded-[2rem] border-2 border-neutral-900/10 bg-white/90 p-8 shadow-2xl backdrop-blur dark:border-white/10 dark:bg-neutral-900/90">
                <div class="flex flex-col gap-6">
                    <div class="flex flex-col items-center gap-3">
                        <Link :href="route('home')" class="flex flex-col items-center gap-2">
                            <div class="animate-floaty text-5xl">🐱</div>
                            <span class="font-display text-2xl font-bold">MeowQuiz</span>
                        </Link>
                        <div class="space-y-1 text-center">
                            <h1 class="font-display text-xl font-semibold">{{ title }}</h1>
                            <p class="text-center text-sm text-muted-foreground">{{ description }}</p>
                        </div>
                    </div>
                    <slot />
                </div>
            </div>
            <div class="animate-wiggle absolute -bottom-4 -left-3 text-4xl">🐾</div>
        </div>
    </div>
</template>
