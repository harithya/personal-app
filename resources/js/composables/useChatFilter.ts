import { computed, ref, type Ref } from 'vue';
import type { WhatsAppChat } from '@/types/whatsapp';

export type ChatFilter = 'all' | 'unread' | 'groups';

export const chatFilterOptions: { value: ChatFilter; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'unread', label: 'Belum dibaca' },
    { value: 'groups', label: 'Grup' },
];

export function useChatFilter(chats: Ref<WhatsAppChat[]>) {
    const filter = ref<ChatFilter>('all');
    const search = ref('');
    const label = ref<number | null>(null);
    const archived = ref(false);

    const filtered = computed(() => {
        const query = search.value.trim().toLowerCase();

        const matches = chats.value.filter((chat) => {
            if (archived.value !== Boolean(chat.is_archived)) {
                return false;
            }

            if (query !== '') {
                const haystack =
                    `${chat.name} ${chat.last_message_preview ?? ''}`.toLowerCase();

                if (!haystack.includes(query)) {
                    return false;
                }
            }

            if (
                label.value !== null &&
                !chat.labels.some((item) => item.id === label.value)
            ) {
                return false;
            }

            if (filter.value === 'unread') {
                return chat.unread_count > 0;
            }

            if (filter.value === 'groups') {
                return chat.is_group;
            }

            return true;
        });

        return matches.sort((a, b) => {
            if (a.is_pinned !== b.is_pinned) {
                return a.is_pinned ? -1 : 1;
            }

            if (a.is_pinned && b.is_pinned) {
                return (b.pinned_at ?? '').localeCompare(a.pinned_at ?? '');
            }

            return 0;
        });
    });

    function setFilter(value: unknown): void {
        filter.value = String(value) as ChatFilter;
    }

    function setArchived(value: boolean): void {
        archived.value = value;
    }

    return {
        filter,
        search,
        label,
        archived,
        filtered,
        setFilter,
        setArchived,
    };
}
