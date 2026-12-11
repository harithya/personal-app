import { nextTick, onBeforeUnmount, onMounted, ref, watch, type Ref } from 'vue';

export function useChatScroll(
    container: Ref<HTMLElement | null>,
    messageCount: () => number,
) {
    const stickToBottom = ref(true);
    let resizeObserver: ResizeObserver | null = null;

    function disconnectObserver(): void {
        resizeObserver?.disconnect();
        resizeObserver = null;
    }

    async function scrollToBottom(): Promise<void> {
        await nextTick();

        const element = container.value;

        if (element) {
            element.scrollTop = element.scrollHeight;
            stickToBottom.value = true;
        }
    }

    function onChatScroll(): void {
        const element = container.value;

        if (!element) {
            return;
        }

        stickToBottom.value =
            element.scrollHeight - element.scrollTop - element.clientHeight <
            120;
    }

    watch(
        container,
        (element) => {
            disconnectObserver();

            if (!element || typeof ResizeObserver === 'undefined') {
                return;
            }

            resizeObserver = new ResizeObserver(() => {
                if (stickToBottom.value && container.value) {
                    container.value.scrollTop = container.value.scrollHeight;
                }
            });

            resizeObserver.observe(element.firstElementChild ?? element);
        },
        { immediate: true, flush: 'post' },
    );

    watch(messageCount, () => {
        if (stickToBottom.value) {
            void scrollToBottom();
        }
    });

    onMounted(() => void scrollToBottom());
    onBeforeUnmount(disconnectObserver);

    return { scrollToBottom, onChatScroll };
}
