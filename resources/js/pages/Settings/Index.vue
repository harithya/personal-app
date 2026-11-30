<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { LogOut } from '@lucide/vue';
import { PhMonitor, PhMoon, PhRectangle, PhSidebarSimple, PhSquareSplitHorizontal, PhSun } from '@phosphor-icons/vue';
import AppShell from '@/components/AppShell.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import SettingOptionButton from '@/components/SettingOptionButton.vue';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';
import { useAppearance, type Appearance } from '@/composables/useAppearance';
import { useSidebarVariant, type SidebarVariant } from '@/composables/useSidebarVariant';
import { appearance as appearanceRoute, password as passwordRoute, profile as profileRoute } from '@/routes/settings';
import { update as updatePassword } from '@/routes/settings/password';
import { update as updateProfile } from '@/routes/settings/profile';

const props = defineProps<{
    tab: 'profile' | 'password' | 'appearance';
}>();

const { appearance, updateAppearance } = useAppearance();
const { sidebarVariant, updateSidebarVariant } = useSidebarVariant();

const appearanceOptions: { value: Appearance; label: string; description: string; icon: typeof PhSun }[] = [
    { value: 'light', label: 'Terang', description: 'Selalu tampil terang', icon: PhSun },
    { value: 'dark', label: 'Gelap', description: 'Selalu tampil gelap', icon: PhMoon },
    { value: 'system', label: 'Ikuti sistem', description: 'Menyesuaikan pengaturan perangkat', icon: PhMonitor },
];

const sidebarOptions: { value: SidebarVariant; label: string; description: string; icon: typeof PhSun }[] = [
    { value: 'sidebar', label: 'Default', description: 'Sidebar menempel di tepi', icon: PhSidebarSimple },
    { value: 'floating', label: 'Mengambang', description: 'Sidebar terpisah dari konten', icon: PhRectangle },
    { value: 'inset', label: 'Inset', description: 'Sidebar menyatu dengan konten', icon: PhSquareSplitHorizontal },
];

const page = usePage();
const user = computed(() => page.props.auth.user);
const status = computed(() => page.props.flash?.status ?? null);

const profileForm = useForm({
    name: user.value.name,
    email: user.value.email,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function submitProfile(): void {
    profileForm.patch(updateProfile.url(), {
        preserveScroll: true,
    });
}

function submitPassword(): void {
    passwordForm.put(updatePassword.url(), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
        onError: () => passwordForm.reset('current_password', 'password', 'password_confirmation'),
    });
}

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <Head title="Pengaturan" />

    <AppShell title="Pengaturan">
        <div class="mx-auto w-full max-w-5xl px-4 py-6 lg:px-6">
            <div class="flex flex-col gap-8 lg:flex-row lg:gap-12">
                <nav class="flex w-full flex-col gap-1 lg:w-48 lg:shrink-0" aria-label="Pengaturan">
                    <Button :variant="props.tab === 'profile' ? 'secondary' : 'ghost'" as-child class="w-full justify-start">
                        <Link :href="profileRoute.url()">Profil</Link>
                    </Button>
                    <Button :variant="props.tab === 'password' ? 'secondary' : 'ghost'" as-child class="w-full justify-start">
                        <Link :href="passwordRoute.url()">Kata Sandi</Link>
                    </Button>
                    <Button :variant="props.tab === 'appearance' ? 'secondary' : 'ghost'" as-child class="w-full justify-start">
                        <Link :href="appearanceRoute.url()">Tampilan</Link>
                    </Button>
                    <Button variant="ghost" class="w-full justify-start text-destructive hover:text-destructive" @click="logout">
                        <LogOut class="size-4" />
                        Keluar
                    </Button>
                </nav>

                <Separator class="lg:hidden" />

                <div class="min-w-0 flex-1">
                    <section v-if="props.tab === 'profile'" class="max-w-xl space-y-6">
                        <header class="space-y-1">
                            <h2 class="text-lg font-medium">Informasi Profil</h2>
                            <p class="text-sm text-muted-foreground">Perbarui nama dan alamat email Anda</p>
                        </header>

                        <form class="space-y-4" @submit.prevent="submitProfile">
                            <FieldGroup class="gap-2">
                                <Field>
                                    <FieldLabel for="name">Nama</FieldLabel>
                                    <Input id="name" v-model="profileForm.name" type="text" autocomplete="name" :aria-invalid="!!profileForm.errors.name" />
                                    <FieldError :errors="[profileForm.errors.name]" />
                                </Field>

                                <Field>
                                    <FieldLabel for="email">Alamat Email</FieldLabel>
                                    <Input id="email" v-model="profileForm.email" type="email" autocomplete="email" :aria-invalid="!!profileForm.errors.email" />
                                    <FieldError :errors="[profileForm.errors.email]" />
                                </Field>

                                <Field orientation="horizontal" class="items-center gap-4">
                                    <Button type="submit" :disabled="profileForm.processing">Simpan</Button>
                                    <p v-if="status === 'profile-updated'" class="text-sm text-muted-foreground">Tersimpan.</p>
                                </Field>
                            </FieldGroup>
                        </form>
                    </section>

                    <section v-else-if="props.tab === 'password'" class="max-w-xl space-y-6">
                        <header class="space-y-1">
                            <h2 class="text-lg font-medium">Perbarui kata sandi</h2>
                            <p class="text-sm text-muted-foreground">Gunakan kata sandi yang panjang dan acak agar akun Anda tetap aman</p>
                        </header>

                        <form class="space-y-4" @submit.prevent="submitPassword">
                            <FieldGroup class="gap-2">
                                <Field>
                                    <FieldLabel for="current-password">Kata sandi saat ini</FieldLabel>
                                    <PasswordInput
                                        id="current-password"
                                        v-model="passwordForm.current_password"
                                        autocomplete="current-password"
                                        :aria-invalid="!!passwordForm.errors.current_password" />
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
                                    <Button type="submit" :disabled="passwordForm.processing">Simpan kata sandi</Button>
                                    <p v-if="status === 'password-updated'" class="text-sm text-muted-foreground">Tersimpan.</p>
                                </Field>
                            </FieldGroup>
                        </form>
                    </section>

                    <section v-else class="max-w-xl space-y-8">
                        <header class="space-y-1">
                            <h2 class="text-lg font-medium">Tampilan</h2>
                            <p class="text-sm text-muted-foreground">Pilih tema aplikasi. Pilihan disimpan di perangkat ini.</p>
                        </header>

                        <div class="flex flex-col gap-2">
                            <SettingOptionButton
                                v-for="option in appearanceOptions"
                                :key="option.value"
                                :selected="appearance === option.value"
                                :label="option.label"
                                :description="option.description"
                                :icon="option.icon"
                                @select="updateAppearance(option.value)" />
                        </div>

                        <div class="space-y-3">
                            <div class="space-y-1">
                                <h3 class="text-sm font-medium">Tipe sidebar</h3>
                                <p class="text-sm text-muted-foreground">Pilih tampilan sidebar. Pilihan disimpan di perangkat ini.</p>
                            </div>

                            <div class="flex flex-col gap-2">
                                <SettingOptionButton
                                    v-for="option in sidebarOptions"
                                    :key="option.value"
                                    :selected="sidebarVariant === option.value"
                                    :label="option.label"
                                    :description="option.description"
                                    :icon="option.icon"
                                    @select="updateSidebarVariant(option.value)" />
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </AppShell>
</template>
