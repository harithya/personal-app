<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowUpRight, ChevronDown, MessageCircle, Users } from '@lucide/vue';
import { Donut } from '@unovis/ts';
import { VisArea, VisAxis, VisDonut, VisLine, VisSingleContainer, VisXYContainer } from '@unovis/vue';
import { computed, ref } from 'vue';
import AppShell from '@/components/AppShell.vue';
import ContactStatusBadge from '@/components/contacts/ContactStatusBadge.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { ChartContainer, ChartCrosshair, ChartTooltip, ChartTooltipContent, componentToString, type ChartConfig } from '@/components/ui/chart';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useWhatsAppFormat } from '@/composables/useWhatsAppFormat';
import { avatarColor } from '@/lib/avatar-color';
import { cn } from 'cn';
import type { ContactStatusItem } from '@/types/contacts';

type DashboardStats = {
    devices_total: number;
    devices_connected: number;
    chats_total: number;
    unread_total: number;
    contacts_total: number;
    organizations_total: number;
    templates_total: number;
    messages_7d_incoming: number;
    messages_7d_outgoing: number;
};

type DailyActivity = {
    date: string;
    label: string;
    incoming: number;
    outgoing: number;
    total: number;
};

type StatusDistributionItem = ContactStatusItem & {
    count: number;
};

type RecentChatItem = {
    id: number;
    jid: string;
    name: string;
    avatar_url: string | null;
    contact_status: ContactStatusItem | null;
    is_group: boolean;
    unread_count: number;
    last_message_preview: string | null;
    last_message_at: string | null;
    device_name: string;
    href: string;
};

const props = defineProps<{
    stats: DashboardStats;
    activity: DailyActivity[];
    statusDistribution: StatusDistributionItem[];
    recentChats: RecentChatItem[];
}>();

const formatter = useWhatsAppFormat();

const selectedChannel = ref<string>('all');
const channelOptions = computed(() => {
    const names = new Set<string>();
    for (const chat of props.recentChats) {
        if (chat.device_name) {
            names.add(chat.device_name);
        }
    }
    return Array.from(names).sort((a, b) => a.localeCompare(b));
});

const filteredRecentChats = computed(() => {
    if (selectedChannel.value === 'all') {
        return props.recentChats;
    }

    return props.recentChats.filter((chat) => chat.device_name === selectedChannel.value);
});

const totalMessages7d = computed(() => props.stats.messages_7d_incoming + props.stats.messages_7d_outgoing);

type TrafficPoint = DailyActivity & {
    index: number;
};

const trafficChartData = computed<TrafficPoint[]>(() =>
    props.activity.map((item, index) => ({
        ...item,
        index,
    })),
);

const trafficChartConfig = {
    incoming: {
        label: 'Masuk',
        color: 'var(--primary)',
    },
    outgoing: {
        label: 'Keluar',
        color: 'var(--chart-2)',
    },
} satisfies ChartConfig;

const trafficSvgDefs = `
  <linearGradient id="fillIncoming" x1="0" y1="0" x2="0" y2="1">
    <stop offset="5%" stop-color="var(--color-incoming)" stop-opacity="0.8" />
    <stop offset="95%" stop-color="var(--color-incoming)" stop-opacity="0.1" />
  </linearGradient>
  <linearGradient id="fillOutgoing" x1="0" y1="0" x2="0" y2="1">
    <stop offset="5%" stop-color="var(--color-outgoing)" stop-opacity="0.8" />
    <stop offset="95%" stop-color="var(--color-outgoing)" stop-opacity="0.1" />
  </linearGradient>
`;

type PipelinePoint = {
    id: number;
    key: string;
    name: string;
    count: number;
    hex: string;
    fill: string;
    [key: string]: number | string;
};

const totalStatusContacts = computed(() => props.statusDistribution.reduce((sum, item) => sum + item.count, 0));

const pipelineChartData = computed<PipelinePoint[]>(() =>
    props.statusDistribution
        .filter((item) => item.count > 0)
        .map((item) => {
            const key = `status_${item.id}`;

            return {
                id: item.id,
                key,
                name: item.name,
                count: item.count,
                hex: item.hex,
                fill: item.hex,
                [key]: item.count,
            };
        }),
);

const pipelineChartConfig = computed<ChartConfig>(() =>
    Object.fromEntries(
        props.statusDistribution.map((item) => [
            `status_${item.id}`,
            {
                label: item.name,
                color: item.hex,
            },
        ]),
    ),
);
</script>

<template>
    <Head title="Dashboard" />

    <AppShell title="Dashboard">
        <div class="mt-6 flex flex-col gap-6">
            <div class="grid gap-4 *:data-[slot=card]:bg-linear-to-t *:data-[slot=card]:from-primary/5 *:data-[slot=card]:to-card *:data-[slot=card]:shadow-xs sm:grid-cols-2 xl:grid-cols-4 dark:*:data-[slot=card]:from-primary/10 dark:*:data-[slot=card]:to-card">
                <Card size="sm" class="justify-between">
                    <CardHeader>
                        <CardDescription>Perangkat WhatsApp</CardDescription>
                        <CardTitle class="text-2xl font-semibold tabular-nums">
                            {{ stats.devices_connected }} / {{ stats.devices_total }}
                        </CardTitle>
                    </CardHeader>
                    <CardFooter class="text-xs text-muted-foreground">
                        {{ stats.devices_connected > 0 ? `${stats.devices_connected} perangkat terhubung` : 'Belum ada perangkat aktif' }}
                    </CardFooter>
                </Card>

                <Card size="sm" class="justify-between">
                    <CardHeader>
                        <CardDescription>Pesan Belum Dibaca</CardDescription>
                        <CardTitle class="text-2xl font-semibold tabular-nums">
                            {{ stats.unread_total }}
                        </CardTitle>
                    </CardHeader>
                    <CardFooter class="text-xs text-muted-foreground">
                        Dari {{ stats.chats_total }} percakapan aktif
                    </CardFooter>
                </Card>

                <Card size="sm" class="justify-between">
                    <CardHeader>
                        <CardDescription>Kontak Tersimpan</CardDescription>
                        <CardTitle class="text-2xl font-semibold tabular-nums">
                            {{ stats.contacts_total }}
                        </CardTitle>
                    </CardHeader>
                    <CardFooter class="text-xs text-muted-foreground">
                        {{ stats.organizations_total }} organisasi terdaftar
                    </CardFooter>
                </Card>

                <Card size="sm" class="justify-between">
                    <CardHeader>
                        <CardDescription>Aktivitas 7 Hari</CardDescription>
                        <CardTitle class="text-2xl font-semibold tabular-nums">
                            {{ totalMessages7d }}
                        </CardTitle>
                    </CardHeader>
                    <CardFooter class="text-xs text-muted-foreground">
                        {{ stats.messages_7d_incoming }} masuk · {{ stats.messages_7d_outgoing }} keluar
                    </CardFooter>
                </Card>
            </div>

            <div class="grid gap-6 lg:grid-cols-3 *:data-[slot=card]:shadow-none">
                <Card class="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Lalu Lintas Pesan</CardTitle>
                        <CardDescription>Ringkasan pesan masuk dan keluar dalam 7 hari terakhir.</CardDescription>
                        <CardAction>
                            <div class="flex items-center gap-3 text-xs text-muted-foreground">
                                <span class="flex items-center gap-1.5">
                                    <span class="size-2.5 rounded-full bg-primary" aria-hidden="true" />
                                    Masuk
                                </span>
                                <span class="flex items-center gap-1.5">
                                    <span class="size-2.5 rounded-full bg-chart-2" aria-hidden="true" />
                                    Keluar
                                </span>
                            </div>
                        </CardAction>
                    </CardHeader>
                    <CardContent>
                        <ChartContainer :config="trafficChartConfig" class="h-60 w-full">
                            <VisXYContainer :data="trafficChartData" :svg-defs="trafficSvgDefs">
                                <VisArea
                                    :x="(d: TrafficPoint) => d.index"
                                    :y="[(d: TrafficPoint) => d.outgoing, (d: TrafficPoint) => d.incoming]"
                                    :color="(_d: TrafficPoint, i: number) => ['url(#fillOutgoing)', 'url(#fillIncoming)'][i]"
                                    :opacity="0.4" />
                                <VisLine
                                    :x="(d: TrafficPoint) => d.index"
                                    :y="[(d: TrafficPoint) => d.outgoing, (d: TrafficPoint) => d.outgoing + d.incoming]"
                                    :color="(_d: TrafficPoint, i: number) => [trafficChartConfig.outgoing.color, trafficChartConfig.incoming.color][i]"
                                    :line-width="1.5" />
                                <VisAxis
                                    type="x"
                                    :x="(d: TrafficPoint) => d.index"
                                    :tick-line="false"
                                    :domain-line="false"
                                    :grid-line="false"
                                    :num-ticks="7"
                                    :tick-format="(_d: number, index: number) => trafficChartData[index]?.label ?? ''" />
                                <VisAxis
                                    type="y"
                                    :num-ticks="4"
                                    :tick-line="false"
                                    :domain-line="false"
                                    :tick-format="(d: number) => String(Math.round(d))" />
                                <ChartTooltip />
                                <ChartCrosshair
                                    :template="componentToString(trafficChartConfig, ChartTooltipContent, { labelKey: 'label' })"
                                    :color="(_d: TrafficPoint, i: number) => [trafficChartConfig.outgoing.color, trafficChartConfig.incoming.color][i % 2]" />
                            </VisXYContainer>
                        </ChartContainer>
                    </CardContent>
                </Card>

                <Card class="flex flex-col lg:col-span-1">
                    <CardHeader>
                        <CardTitle>Pipeline Kontak</CardTitle>
                        <CardDescription>Distribusi status kontak.</CardDescription>
                        <CardAction>
                            <Button variant="ghost" size="icon-sm" as-child>
                                <Link href="/app/contacts" aria-label="Kelola kontak">
                                    <ArrowUpRight />
                                </Link>
                            </Button>
                        </CardAction>
                    </CardHeader>
                    <CardContent class="flex flex-1 flex-col justify-between gap-4">
                        <template v-if="statusDistribution.length > 0 && totalStatusContacts > 0">
                            <ChartContainer
                                :config="pipelineChartConfig"
                                class="mx-auto aspect-square max-h-48"
                                :style="{
                                    '--vis-donut-central-label-font-size': 'var(--text-2xl)',
                                    '--vis-donut-central-label-font-weight': 'var(--font-weight-bold)',
                                    '--vis-donut-central-label-text-color': 'var(--foreground)',
                                    '--vis-donut-central-sub-label-text-color': 'var(--muted-foreground)',
                                }">
                                <VisSingleContainer :data="pipelineChartData" :margin="{ top: 8, bottom: 8 }">
                                    <VisDonut
                                        :value="(d: PipelinePoint) => d.count"
                                        :color="(d: PipelinePoint) => d.hex"
                                        :arc-width="28"
                                        :central-label-offset-y="6"
                                        :central-label="totalStatusContacts.toLocaleString('id-ID')"
                                        central-sub-label="Kontak" />
                                    <ChartTooltip
                                        :triggers="{
                                            [Donut.selectors.segment]: componentToString(pipelineChartConfig, ChartTooltipContent, { hideLabel: true })!,
                                        }" />
                                </VisSingleContainer>
                            </ChartContainer>

                            <div class="mx-auto flex max-w-xs flex-wrap items-center justify-center gap-x-4 gap-y-2 pt-2 text-xs">
                                <div
                                    v-for="status in statusDistribution"
                                    :key="status.id"
                                    :class="cn('flex items-center gap-1.5', status.count === 0 && 'opacity-45')">
                                    <span class="size-2 shrink-0 rounded-full" :style="{ backgroundColor: status.hex }" aria-hidden="true" />
                                    <span class="text-muted-foreground">{{ status.name }}</span>
                                </div>
                            </div>
                        </template>

                        <Empty v-else class="border-0 p-4">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <Users />
                                </EmptyMedia>
                                <EmptyTitle>Belum ada kontak</EmptyTitle>
                                <EmptyDescription>Tambahkan atau import kontak untuk melihat distribusinya.</EmptyDescription>
                            </EmptyHeader>
                            <EmptyContent>
                                <Button variant="outline" size="sm" as-child>
                                    <Link href="/app/contacts">Tambah kontak</Link>
                                </Button>
                            </EmptyContent>
                        </Empty>
                    </CardContent>
                </Card>
            </div>

            <Card class="shadow-none">
                <CardHeader class="flex flex-row items-start justify-between gap-4">
                    <div>
                        <CardTitle>Percakapan Terbaru</CardTitle>
                        <CardDescription>Pantau percakapan masuk terbaru dari seluruh channel WhatsApp.</CardDescription>
                    </div>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button variant="secondary" size="sm" class="h-8 shrink-0 gap-1.5 text-xs">
                                <span>{{ selectedChannel === 'all' ? 'Semua Channel' : selectedChannel }}</span>
                                <ChevronDown class="size-3.5 text-muted-foreground" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-44 rounded-xl">
                            <DropdownMenuItem :class="selectedChannel === 'all' ? 'bg-accent' : ''" @select="selectedChannel = 'all'">
                                Semua Channel
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                v-for="channel in channelOptions"
                                :key="channel"
                                :class="selectedChannel === channel ? 'bg-accent' : ''"
                                @select="selectedChannel = channel">
                                {{ channel }}
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </CardHeader>

                <CardContent>
                    <Table v-if="filteredRecentChats.length > 0">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Kontak / Grup</TableHead>
                                <TableHead>Pesan Terakhir</TableHead>
                                <TableHead>Channel</TableHead>
                                <TableHead class="text-right">Waktu</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="chat in filteredRecentChats" :key="chat.id" class="cursor-pointer" @click="router.visit(chat.href)">
                                <TableCell>
                                    <div class="flex items-center gap-3">
                                        <Avatar class="size-9 shrink-0">
                                            <AvatarImage v-if="chat.avatar_url" :src="chat.avatar_url" alt="" class="object-cover" />
                                            <AvatarFallback :class="cn('text-xs font-semibold text-white', avatarColor(chat.jid))">
                                                {{ formatter.initials(chat.name) }}
                                            </AvatarFallback>
                                        </Avatar>
                                        <div class="flex min-w-0 items-center gap-2">
                                            <span class="truncate font-medium">{{ chat.name }}</span>
                                            <ContactStatusBadge v-if="chat.contact_status" :status="chat.contact_status" />
                                            <Badge v-if="chat.unread_count > 0" class="tabular-nums">{{ chat.unread_count }}</Badge>
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell class="max-w-xs truncate text-muted-foreground">
                                    {{ chat.last_message_preview ?? '—' }}
                                </TableCell>
                                <TableCell class="text-muted-foreground">
                                    {{ chat.device_name }}
                                </TableCell>
                                <TableCell class="text-right text-xs tabular-nums text-muted-foreground">
                                    {{ formatter.chatTime(chat.last_message_at) }}
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>

                    <Empty v-else class="border-0 py-8">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <MessageCircle />
                            </EmptyMedia>
                            <EmptyTitle>Belum ada percakapan</EmptyTitle>
                            <EmptyDescription>Hubungkan perangkat WhatsApp untuk mulai menerima pesan.</EmptyDescription>
                        </EmptyHeader>
                        <EmptyContent>
                            <Button size="sm" as-child>
                                <Link href="/app/whatsapp">Buka WhatsApp</Link>
                            </Button>
                        </EmptyContent>
                    </Empty>
                </CardContent>
            </Card>
        </div>
    </AppShell>
</template>
