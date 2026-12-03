<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { store as register } from '@/actions/App/Http/Controllers/Auth/RegisterController';
import AuthHeader from '@/components/AuthHeader.vue';
import AuthSplitLayout from '@/components/AuthSplitLayout.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post(register.url(), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Daftar" />

    <AuthSplitLayout>
        <form @submit.prevent="submit">
            <FieldGroup class="gap-2">
                <AuthHeader class="pb-2" title="Buat akun" description="Masukkan detail Anda di bawah untuk membuat akun" />
                <Field>
                    <FieldLabel for="name">Nama</FieldLabel>
                    <Input id="name" v-model="form.name" type="text" placeholder="John Doe" autocomplete="name" :aria-invalid="!!form.errors.name" />
                    <FieldError :errors="[form.errors.name]" />
                </Field>
                <Field>
                    <FieldLabel for="email">Email</FieldLabel>
                    <Input id="email" v-model="form.email" type="email" placeholder="m@example.com" autocomplete="email" :aria-invalid="!!form.errors.email" />
                    <FieldError :errors="[form.errors.email]" />
                </Field>
                <Field>
                    <FieldLabel for="password">Kata sandi</FieldLabel>
                    <PasswordInput id="password" v-model="form.password" autocomplete="new-password" :aria-invalid="!!form.errors.password" />
                    <FieldError :errors="[form.errors.password]" />
                </Field>
                <Field>
                    <FieldLabel for="password-confirmation">Konfirmasi kata sandi</FieldLabel>
                    <PasswordInput id="password-confirmation" v-model="form.password_confirmation" autocomplete="new-password" />
                </Field>
                <Field class="pt-3">
                    <Button type="submit" :disabled="form.processing">Buat akun</Button>
                </Field>
                <FieldDescription class="pt-2 text-center"> Sudah punya akun? <a href="/">Masuk</a> </FieldDescription>
            </FieldGroup>
        </form>
        <template #footer>
            <FieldDescription class="px-6 text-center"> Dengan melanjutkan, Anda menyetujui <a href="#">Ketentuan Layanan</a> dan <a href="#">Kebijakan Privasi</a> kami. </FieldDescription>
        </template>
    </AuthSplitLayout>
</template>
