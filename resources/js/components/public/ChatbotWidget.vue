<script setup lang="ts">
import { Bot, MessageCircle, Send, Sparkles, X } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import { useI18n } from '@/lib/i18n';
import { getCsrfHeaders } from '@/lib/url';

interface ChatMessage {
    role: 'user' | 'assistant';
    content: string;
}

const props = defineProps<{
    enabled: boolean;
    title?: string;
}>();

const { locale, t } = useI18n();

const open = ref(false);
const input = ref('');
const loading = ref(false);
const scrollContainer = ref<HTMLElement | null>(null);

const displayTitle = computed(() => props.title?.trim() || 'AI Assistant');

const messages = ref<ChatMessage[]>([
    {
        role: 'assistant',
        content: t('chatGreeting'),
    },
]);

watch(locale, () => {
    if (messages.value.length === 1 && messages.value[0].role === 'assistant') {
        messages.value[0].content = t('chatGreeting');
    }
});

async function scrollToBottom(): Promise<void> {
    await nextTick();
    if (scrollContainer.value) {
        scrollContainer.value.scrollTop = scrollContainer.value.scrollHeight;
    }
}

async function sendMessage(): Promise<void> {
    const text = input.value.trim();
    if (!text || loading.value) {
        return;
    }

    const history = messages.value.slice(-8);
    messages.value.push({ role: 'user', content: text });
    input.value = '';
    loading.value = true;
    await scrollToBottom();

    try {
        const response = await fetch('/chat', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                ...getCsrfHeaders(),
            },
            body: JSON.stringify({
                message: text,
                history,
            }),
        });

        if (response.status === 429) {
            messages.value.push({
                role: 'assistant',
                content: t('chatTooManyRequests'),
            });
            return;
        }

        if (!response.ok) {
            messages.value.push({
                role: 'assistant',
                content: t('chatNetworkError'),
            });
            return;
        }

        const data = (await response.json()) as { reply?: string };
        messages.value.push({
            role: 'assistant',
            content: data.reply || t('chatNoReply'),
        });
    } catch {
        messages.value.push({
            role: 'assistant',
            content: t('chatNetworkError'),
        });
    } finally {
        loading.value = false;
        await scrollToBottom();
    }
}
</script>

<template>
    <div v-if="enabled" class="fixed right-5 bottom-5 z-50">
        <div
            v-if="open"
            class="flex h-[480px] w-[350px] max-w-[calc(100vw-2.5rem)] flex-col overflow-hidden rounded-2xl border border-border bg-card shadow-2xl"
        >
            <div
                class="flex items-center justify-between px-4 py-3 text-white"
                style="background-color: var(--site-primary, #C8102E)"
            >
                <div class="flex items-center gap-2.5">
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15"
                    >
                        <Sparkles class="h-4 w-4" />
                    </div>
                    <div>
                        <p class="text-sm font-bold leading-tight">
                            {{ displayTitle }}
                        </p>
                        <p class="text-[11px] text-white/80">
                            {{ t('chatSubtitle') }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-white/80 transition hover:bg-white/15 hover:text-white"
                    :aria-label="t('chatCloseLabel')"
                    @click="open = false"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <div
                ref="scrollContainer"
                class="flex-1 space-y-3 overflow-y-auto bg-muted/30 p-4"
            >
                <div
                    v-for="(msg, idx) in messages"
                    :key="idx"
                    class="flex"
                    :class="
                        msg.role === 'user' ? 'justify-end' : 'justify-start'
                    "
                >
                    <div
                        class="max-w-[85%] rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed whitespace-pre-wrap shadow-xs"
                        :class="
                            msg.role === 'user'
                                ? 'rounded-br-sm text-white'
                                : 'rounded-bl-sm border border-border bg-card text-foreground'
                        "
                        :style="
                            msg.role === 'user'
                                ? {
                                      backgroundColor:
                                          'var(--site-primary, #C8102E)',
                                  }
                                : undefined
                        "
                    >
                        {{ msg.content }}
                    </div>
                </div>

                <div
                    v-if="loading"
                    class="flex items-center gap-2 text-xs text-muted-foreground"
                >
                    <Bot class="h-4 w-4 animate-pulse" />
                    <span>{{ t('chatThinking') }}</span>
                </div>
            </div>

            <form
                class="flex items-center gap-2 border-t border-border bg-card p-3"
                @submit.prevent="sendMessage"
            >
                <input
                    v-model="input"
                    type="text"
                    :placeholder="t('chatPlaceholder')"
                    class="flex-1 rounded-xl border border-input bg-background px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-[var(--site-primary,#C8102E)]/30"
                    :disabled="loading"
                />
                <button
                    type="submit"
                    :disabled="loading || !input.trim()"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-white transition disabled:opacity-50"
                    style="background-color: var(--site-primary, #C8102E)"
                    :aria-label="t('chatSendLabel')"
                >
                    <Send class="h-4 w-4" />
                </button>
            </form>
        </div>

        <button
            v-else
            type="button"
            class="flex h-14 items-center gap-2.5 rounded-full px-5 text-sm font-semibold text-white shadow-lg transition hover:scale-105 hover:shadow-xl"
            style="background-color: var(--site-primary, #C8102E)"
            :aria-label="t('chatOpenLabel')"
            @click="open = true"
        >
            <MessageCircle class="h-5 w-5" />
            <span class="hidden sm:inline">{{ displayTitle }}</span>
        </button>
    </div>
</template>
