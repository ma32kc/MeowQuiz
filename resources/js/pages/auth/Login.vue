<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <AuthBase title="Вход в аккаунт" description="Введите почту и пароль, чтобы войти">
        <Head title="Вход" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email">Эл. почта</Label>
                    <Input
                        id="email"
                        type="email"
                        required
                        autofocus
                        tabindex="1"
                        autocomplete="email"
                        v-model="form.email"
                        placeholder="email@example.com"
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="password">Пароль</Label>
                        <TextLink v-if="canResetPassword" :href="route('password.request')" class="text-sm" tabindex="5"> Забыли пароль? </TextLink>
                    </div>
                    <Input
                        id="password"
                        type="password"
                        required
                        tabindex="2"
                        autocomplete="current-password"
                        v-model="form.password"
                        placeholder="Пароль"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="flex items-center justify-between" tabindex="3">
                    <Label for="remember" class="flex items-center space-x-3">
                        <Checkbox id="remember" v-model:checked="form.remember" tabindex="4" />
                        <span>Запомнить меня</span>
                    </Label>
                </div>

                <Button type="submit" class="mt-4 w-full" tabindex="4" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Войти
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
                Войти через VK
            </a>

            <div class="text-center text-sm text-muted-foreground">
                Нет аккаунта?
                <TextLink :href="route('register')" :tabindex="5">Зарегистрироваться</TextLink>
            </div>
        </form>
    </AuthBase>
</template>
