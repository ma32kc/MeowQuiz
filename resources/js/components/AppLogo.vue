<script setup lang="ts">
interface Props {
    class?: string;
}

defineProps<Props>();
</script>

<template>
    <div class="flex aspect-square size-8 items-center justify-center rounded-xl bg-orange-500 text-lg shadow-sm">
        🐱
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="font-display mb-0.5 truncate text-base font-bold leading-none">MeowQuiz</span>
    </div>
</template>
