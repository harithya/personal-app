<script setup lang="ts">
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import PasswordInput from '@/components/PasswordInput.vue';
import SettingsLayout from '@/components/settings/SettingsLayout.vue';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { useEscapeNavigation } from '@/composables/useEscapeNavigation';
import { update } from '@/routes/app/settings/password';

const page = usePage();
const status = computed(() => page.props.flash?.status ?? null);

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function submitPassword(): void {
    passwordForm.put(update.url(), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
        onError: () => passwordForm.reset('current_password', 'password', 'password_confirmation'),
    });
}

useEscapeNavigation('/app/settings');
</script>

<template>
    <Head title="Kata Sandi" />

    <SettingsLayout title="Kata Sandi">
        <section class="mx-auto w-full max-w-6xl space-y-6">
            <header class="space-y-1">
                <h1 class="text-lg font-semibold">Perbarui kata sandi</h1>
                <p class="text-sm text-muted-foreground">Gunakan kata sandi yang panjang dan acak agar akun Anda tetap aman.</p>
            </header>

            <form class="max-w-xl space-y-4" @submit.prevent="submitPassword">
                <FieldGroup class="gap-2">
                    <Field>
                        <FieldLabel for="current-password">Kata sandi saat ini</FieldLabel>
                        <PasswordInput id="current-password" v-model="passwordForm.current_password" autocomplete="current-password" :aria-invalid="!!passwordForm.errors.current_password" />
                        <FieldError :errors="[passwordForm.errors.current_password]" />
                    </Field>

                    <Field>
                        <FieldLabel for="new-password">Kata sandi baru</FieldLabel>
                        <PasswordInput id="new-password" v-model="passwordForm.password" autocomplete="new-password" :aria-invalid="!!passwordForm.errors.password" />
                        <FieldError :errors="[passwordForm.errors.password]" />
                    </Field>

                    <Field>
                        <FieldLabel for="new-password-confirmation">Konfirmasi kata sandi</FieldLabel>
                        <PasswordInput id="new-password-confirmation" v-model="passwordForm.password_confirmation" autocomplete="new-password" />
                        <FieldError :errors="[passwordForm.errors.password_confirmation]" />
                    </Field>

                    <Field orientation="horizontal" class="items-center gap-4">
                        <Button type="submit" :disabled="passwordForm.processing">Simpan perubahan</Button>
                        <p v-if="status === 'password-updated'" class="text-sm text-muted-foreground">Tersimpan.</p>
                    </Field>
                </FieldGroup>
            </form>
        </section>
    </SettingsLayout>
</template>
