<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppShell from '@/components/AppShell.vue';
import { Button } from '@/components/ui/button';
</script>

<template>
    <Head title="Dashboard" />

    <AppShell title="Dashboard" :padded="false">
        <div class="flex flex-1 items-center justify-center px-6 py-10">
            <div class="flex w-full max-w-xl flex-col items-center text-center">
                <img src="/illustrations/setup.svg" alt="Ilustrasi memulai" class="h-64 w-auto sm:h-72 dark:invert" loading="eager" decoding="async" />

                <h2 class="mt-10 text-2xl font-semibold tracking-tight text-balance sm:text-3xl">Selamat datang, semangat!</h2>
                <p class="mt-3 max-w-lg text-sm leading-relaxed text-pretty text-muted-foreground sm:text-base">
                    Hari ini masih kosong, dan itu kesempatan bagus buat mulai. Kerjakan satu hal kecil dulu, sisanya bakal mengikuti.
                </p>

                <Button class="mt-6">Getting Started</Button>
            </div>
        </div>
    </AppShell>
</template>
