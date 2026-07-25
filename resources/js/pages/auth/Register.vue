<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'participant',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <AuthBase title="Создание аккаунта" description="Заполните данные, чтобы создать аккаунт">
        <Head title="Регистрация" />

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label>Я хочу</Label>
                    <div class="grid grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="form.role = 'participant'"
                            :class="[
                                'rounded-lg border p-3 text-left text-sm transition',
                                form.role === 'participant' ? 'border-primary ring-2 ring-primary/40' : 'border-input hover:border-primary/50',
                            ]"
                        >
                            <div class="text-lg">🐱 Участвовать</div>
                            <div class="text-muted-foreground">Проходить квизы по коду комнаты</div>
                        </button>
                        <button
                            type="button"
                            @click="form.role = 'organizer'"
                            :class="[
                                'rounded-lg border p-3 text-left text-sm transition',
                                form.role === 'organizer' ? 'border-primary ring-2 ring-primary/40' : 'border-input hover:border-primary/50',
                            ]"
                        >
                            <div class="text-lg">🎬 Проводить</div>
                            <div class="text-muted-foreground">Создавать и запускать квизы</div>
                        </button>
                    </div>
                    <InputError :message="form.errors.role" />
                </div>

                <div class="grid gap-2">
                    <Label for="name">Имя</Label>
                    <Input id="name" type="text" required autofocus tabindex="1" autocomplete="name" v-model="form.name" placeholder="Полное имя" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">Эл. почта</Label>
                    <Input id="email" type="email" required tabindex="2" autocomplete="email" v-model="form.email" placeholder="email@example.com" />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Пароль</Label>
                    <Input
                        id="password"
                        type="password"
                        required
                        tabindex="3"
                        autocomplete="new-password"
                        v-model="form.password"
                        placeholder="Пароль"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">Подтверждение пароля</Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        required
                        tabindex="4"
                        autocomplete="new-password"
                        v-model="form.password_confirmation"
                        placeholder="Повторите пароль"
                    />
                    <InputError :message="form.errors.password_confirmation" />
                </div>

                <Button type="submit" class="mt-2 w-full" tabindex="5" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Создать аккаунт
                </Button>
            </div>

            <div class="relative flex items-center gap-3 text-xs text-muted-foreground">
                <span class="h-px flex-1 bg-border"></span>
                или
                <span class="h-px flex-1 bg-border"></span>
            </div>

            <a
                :href="route('auth.vkontakte.redirect')"
                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#0077FF] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0068df]"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M13.16 18.06c-6.16 0-9.98-4.28-10.14-11.4h3.1c.11 5.23 2.5 7.46 4.35 7.92V6.66h2.96v4.4c1.85-.2 3.79-2.35 4.44-4.4h2.9c-.5 2.53-2.6 4.68-4.1 5.56 1.5.72 3.9 2.6 4.82 5.84h-3.2c-.72-2.27-2.5-4.03-4.86-4.27v4.27h-.27z" />
                </svg>
                Зарегистрироваться через VK
            </a>

            <div class="text-center text-sm text-muted-foreground">
                Уже есть аккаунт?
                <TextLink :href="route('login')" class="underline underline-offset-4" tabindex="6">Войти</TextLink>
            </div>
        </form>
    </AuthBase>
</template>
