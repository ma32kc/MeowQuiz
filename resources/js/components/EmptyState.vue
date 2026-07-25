<script setup lang="ts">
withDefaults(defineProps<{ emoji?: string; title: string; description?: string }>(), {
    emoji: '🐱',
});
</script>

<template>
    <div class="animate-fade-up rounded-2xl border-2 border-dashed border-orange-200 bg-white/60 p-10 text-center dark:border-white/10 dark:bg-white/5">
        <div class="animate-floaty mb-2 text-4xl">{{ emoji }}</div>
        <p class="font-medium">{{ title }}</p>
        <p v-if="description" class="mb-3 text-sm text-muted-foreground">{{ description }}</p>
        <div v-if="$slots.default" class="mt-3 flex justify-center">
            <slot />
        </div>
    </div>
</template>
