<script setup lang="ts">
import AppearanceToggle from '@/components/AppearanceToggle.vue';
import { Card, CardContent } from '@/components/ui/card';

withDefaults(
    defineProps<{
        image?: string;
        imageAlt?: string;
    }>(),
    {
        image: 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1200&q=80',
        imageAlt: 'Gedung perkantoran',
    },
);
</script>

<template>
    <div class="relative flex min-h-svh flex-col items-center justify-center bg-muted p-6 md:p-10">
        <div class="absolute top-4 right-4">
            <AppearanceToggle />
        </div>
        <div class="w-full max-w-sm md:max-w-4xl">
            <div class="flex flex-col gap-6">
                <Card class="overflow-hidden p-0">
                    <CardContent class="grid p-0 md:grid-cols-2">
                        <form class="p-6 md:p-8">
                            <slot />
                        </form>
                        <div class="relative hidden bg-muted md:block">
                            <img :src="image" :alt="imageAlt" class="absolute inset-0 h-full w-full object-cover dark:brightness-[0.2] dark:grayscale" />
                        </div>
                    </CardContent>
                </Card>
                <slot name="footer" />
            </div>
        </div>
    </div>
</template>
