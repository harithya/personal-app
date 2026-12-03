<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { store as login } from '@/actions/App/Http/Controllers/Auth/LoginController';
import AuthHeader from '@/components/AuthHeader.vue';
import AuthSplitLayout from '@/components/AuthSplitLayout.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const form = useForm({
    email: '',
    password: '',
});

function submit(): void {
    form.post(login.url(), {
        onFinish: () => form.reset('password'),
    });
}

function handleComingSoon(): void {
    alert('Segera hadir');
}
</script>

<template>
    <Head title="Masuk" />

    <AuthSplitLayout>
        <form @submit.prevent="submit">
            <FieldGroup class="gap-2">
                <AuthHeader title="Selamat datang kembali" description="Masuk ke akun Anda" />
                <Field>
                    <FieldLabel for="email">Email</FieldLabel>
                    <Input id="email" v-model="form.email" type="email" placeholder="m@example.com" autocomplete="email" :aria-invalid="!!form.errors.email" />
                    <FieldError :errors="[form.errors.email]" />
                </Field>
                <Field>
                    <div class="flex items-center">
                        <FieldLabel for="password">Kata sandi</FieldLabel>
                        <a class="ml-auto text-sm underline-offset-2 hover:underline" href="/forgot-password" @click.prevent="handleComingSoon">Lupa kata sandi?</a>
                    </div>
                    <PasswordInput id="password" v-model="form.password" autocomplete="current-password" :aria-invalid="!!form.errors.password" />
                    <FieldError :errors="[form.errors.password]" />
                </Field>
                <Field>
                    <Button type="submit" :disabled="form.processing">Masuk</Button>
                </Field>
                <FieldDescription v-if="$page.props.registrationEnabled" class="pt-2 text-center"> Belum punya akun? <a href="/register">Daftar</a> </FieldDescription>
            </FieldGroup>
        </form>
        <template #footer>
            <FieldDescription class="px-6 text-center"> Dengan melanjutkan, Anda menyetujui <a href="#">Ketentuan Layanan</a> dan <a href="#">Kebijakan Privasi</a> kami. </FieldDescription>
        </template>
    </AuthSplitLayout>
</template>
