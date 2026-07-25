<script setup lang="ts">
import { TransitionRoot } from '@headlessui/vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

import CatAvatar from '@/components/CatAvatar.vue';
import DeleteUser from '@/components/DeleteUser.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem, type SharedData, type User } from '@/types';

const catAvatars = ['cat-1', 'cat-2', 'cat-3', 'cat-4', 'cat-5', 'cat-6', 'cat-7', 'cat-8'];

interface Props {
    mustVerifyEmail: boolean;
    status?: string;
    className?: string;
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Настройки профиля',
        href: '/settings/profile',
    },
];

const page = usePage<SharedData>();
const user = page.props.auth.user as User;

const isCatAvatar = (value?: string | null) => /^cat-\d+$/.test(value ?? '');
const isPhotoUrl = (value?: string | null) => /^https?:\/\//.test(value ?? '');

// An external photo (e.g. from VK) that we let the user keep.
const photoUrl = isPhotoUrl(user.avatar) ? (user.avatar as string) : null;

const form = useForm({
    name: user.name,
    email: user.email,
    avatar: user.avatar ?? null,
});

const submit = () => {
    form.patch(route('profile.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Настройки профиля" />

        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <HeadingSmall title="Данные профиля" description="Измените имя, адрес электронной почты и аватар" />

                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid gap-3">
                        <Label>Аватар</Label>
                        <div class="flex items-center gap-4">
                            <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl border-2 border-orange-200 bg-orange-50 dark:border-white/10 dark:bg-white/5">
                                <img v-if="isPhotoUrl(form.avatar)" :src="form.avatar!" alt="Аватар" referrerpolicy="no-referrer" class="h-full w-full object-cover" />
                                <CatAvatar v-else-if="form.avatar" :avatar="form.avatar" :size="64" />
                                <span v-else class="text-2xl font-bold text-muted-foreground">{{ (user.name?.[0] ?? '?').toUpperCase() }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    v-if="photoUrl"
                                    type="button"
                                    @click="form.avatar = photoUrl"
                                    :class="[
                                        'rounded-full p-0.5 transition',
                                        form.avatar === photoUrl ? 'ring-2 ring-primary ring-offset-2 ring-offset-background' : 'opacity-70 hover:opacity-100',
                                    ]"
                                    title="Фото из VK"
                                >
                                    <img :src="photoUrl" alt="Фото VK" referrerpolicy="no-referrer" class="h-10 w-10 rounded-full object-cover" />
                                </button>
                                <button
                                    v-for="a in catAvatars"
                                    :key="a"
                                    type="button"
                                    @click="form.avatar = a"
                                    :class="[
                                        'rounded-full p-0.5 transition',
                                        form.avatar === a ? 'ring-2 ring-primary ring-offset-2 ring-offset-background' : 'opacity-70 hover:opacity-100',
                                    ]"
                                    title="Выбрать аватар"
                                >
                                    <CatAvatar :avatar="a" :size="40" />
                                </button>
                            </div>
                        </div>
                        <button
                            v-if="form.avatar"
                            type="button"
                            @click="form.avatar = null"
                            class="w-fit text-xs text-muted-foreground hover:text-foreground hover:underline"
                        >
                            Убрать аватар (показывать инициалы)
                        </button>
                        <InputError class="mt-1" :message="form.errors.avatar" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="name">Имя</Label>
                        <Input id="name" class="mt-1 block w-full" v-model="form.name" required autocomplete="name" placeholder="Полное имя" />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email">Эл. почта</Label>
                        <Input
                            id="email"
                            type="email"
                            class="mt-1 block w-full"
                            v-model="form.email"
                            required
                            autocomplete="username"
                            placeholder="Эл. почта"
                        />
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div v-if="mustVerifyEmail && !user.email_verified_at">
                        <p class="mt-2 text-sm text-neutral-800">
                            Ваш адрес почты не подтверждён.
                            <Link
                                :href="route('verification.send')"
                                method="post"
                                as="button"
                                class="focus:outline-hidden rounded-md text-sm text-neutral-600 underline hover:text-neutral-900 focus:ring-2 focus:ring-offset-2"
                            >
                                Нажмите здесь, чтобы отправить письмо повторно.
                            </Link>
                        </p>

                        <div v-if="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-600">
                            Новая ссылка для подтверждения отправлена на вашу почту.
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <Button :disabled="form.processing">Сохранить</Button>

                        <TransitionRoot
                            :show="form.recentlySuccessful"
                            enter="transition ease-in-out"
                            enter-from="opacity-0"
                            leave="transition ease-in-out"
                            leave-to="opacity-0"
                        >
                            <p class="text-sm text-neutral-600">Сохранено.</p>
                        </TransitionRoot>
                    </div>
                </form>
            </div>

            <DeleteUser />
        </SettingsLayout>
    </AppLayout>
</template>
