<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(defineProps<{ avatar?: string; size?: number }>(), {
    avatar: 'cat-1',
    size: 40,
});

const palette: Record<string, { bg: string; emoji: string }> = {
    'cat-1': { bg: '#FDE68A', emoji: '🐱' },
    'cat-2': { bg: '#FBCFE8', emoji: '😺' },
    'cat-3': { bg: '#BFDBFE', emoji: '😸' },
    'cat-4': { bg: '#BBF7D0', emoji: '😻' },
    'cat-5': { bg: '#DDD6FE', emoji: '🐈' },
    'cat-6': { bg: '#FED7AA', emoji: '🐈‍⬛' },
    'cat-7': { bg: '#A7F3D0', emoji: '😼' },
    'cat-8': { bg: '#FECACA', emoji: '🙀' },
};

const style = computed(() => palette[props.avatar] ?? palette['cat-1']);
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center justify-center rounded-full"
        :style="{ width: size + 'px', height: size + 'px', backgroundColor: style.bg, fontSize: size * 0.55 + 'px' }"
    >
        {{ style.emoji }}
    </span>
</template>
