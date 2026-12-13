<script setup lang="ts">
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import ImagePicker from '@/components/ImagePicker.vue';
import SettingsLayout from '@/components/settings/SettingsLayout.vue';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { useEscapeNavigation } from '@/composables/useEscapeNavigation';
import { update } from '@/routes/app/settings/profile';

const page = usePage();
const user = computed(() => page.props.auth.user);
const status = computed(() => page.props.flash?.status ?? null);

const profileForm = useForm({
    name: user.value.name,
    email: user.value.email,
    avatar_url: (user.value as { avatar_url?: string | null }).avatar_url ?? null,
});

const initials = computed(() =>
    user.value.name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('') || '?',
);

function submitProfile(): void {
    profileForm.patch(update.url(), {
        preserveScroll: true,
    });
}

useEscapeNavigation('/app/settings');
</script>

<template>
    <Head title="Profil" />

    <SettingsLayout title="Profil">
        <section class="mx-auto w-full max-w-6xl space-y-6">
            <header class="space-y-1">
                <h1 class="text-lg font-semibold">Informasi profil</h1>
                <p class="text-sm text-muted-foreground">Perbarui nama dan alamat email Anda.</p>
            </header>

            <form class="max-w-xl space-y-4" @submit.prevent="submitProfile">
                <ImagePicker v-model="profileForm.avatar_url" :aspect-ratio="1" folder="avatars" :fallback-text="initials" :disabled="profileForm.processing" />

                <FieldGroup class="gap-2">
                    <Field>
                        <FieldLabel for="name">Nama</FieldLabel>
                        <Input id="name" v-model="profileForm.name" type="text" autocomplete="name" :aria-invalid="!!profileForm.errors.name" />
                        <FieldError :errors="[profileForm.errors.name]" />
                    </Field>

                    <Field>
                        <FieldLabel for="email">Alamat email</FieldLabel>
                        <Input id="email" v-model="profileForm.email" type="email" autocomplete="email" :aria-invalid="!!profileForm.errors.email" />
                        <FieldError :errors="[profileForm.errors.email]" />
                    </Field>

                    <Field orientation="horizontal" class="items-center gap-4">
                        <Button type="submit" :disabled="profileForm.processing">Simpan perubahan</Button>
                        <p v-if="status === 'profile-updated'" class="text-sm text-muted-foreground">Tersimpan.</p>
                    </Field>
                </FieldGroup>
            </form>
        </section>
    </SettingsLayout>
</template>
