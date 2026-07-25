<script setup lang="ts">
import CatAvatar from '@/components/CatAvatar.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';
import { computed } from 'vue';

interface Props {
    user: User;
    showEmail?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    showEmail: false,
});

const { getInitials } = useInitials();

const isCatAvatar = computed(() => /^cat-\d+$/.test(props.user.avatar ?? ''));
const isImageAvatar = computed(() => !!props.user.avatar && /^https?:\/\//.test(props.user.avatar));
</script>

<template>
    <CatAvatar v-if="isCatAvatar" :avatar="user.avatar" :size="32" />
    <Avatar v-else class="h-8 w-8 overflow-hidden rounded-lg">
        <AvatarImage v-if="isImageAvatar" :src="user.avatar" :alt="user.name" referrerpolicy="no-referrer" />
        <AvatarFallback class="rounded-lg text-black dark:text-white">
            {{ getInitials(user.name) }}
        </AvatarFallback>
    </Avatar>

    <div class="grid flex-1 text-left text-sm leading-tight">
        <span class="truncate font-medium">{{ user.name }}</span>
        <span v-if="showEmail" class="truncate text-xs text-muted-foreground">{{ user.email }}</span>
    </div>
</template>
