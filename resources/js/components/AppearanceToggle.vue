<script setup lang="ts">
import { PhCheck, PhMonitor, PhMoon, PhSun } from '@phosphor-icons/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useAppearance, type Appearance } from '@/composables/useAppearance';

const { appearance, resolvedAppearance, updateAppearance } = useAppearance();

const triggerIcon = computed(() => (resolvedAppearance.value === 'dark' ? PhMoon : PhSun));

const options: { value: Appearance; label: string; icon: typeof PhSun }[] = [
    { value: 'light', label: 'Terang', icon: PhSun },
    { value: 'dark', label: 'Gelap', icon: PhMoon },
    { value: 'system', label: 'Ikuti sistem', icon: PhMonitor },
];
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button variant="ghost" size="icon-sm" type="button" aria-label="Ubah tema">
                <component :is="triggerIcon" weight="duotone" />
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-44">
            <DropdownMenuItem v-for="option in options" :key="option.value" class="gap-2" @select="updateAppearance(option.value)">
                <component :is="option.icon" weight="duotone" />
                <span class="flex-1">{{ option.label }}</span>
                <PhCheck v-if="appearance === option.value" weight="bold" class="text-primary" />
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
