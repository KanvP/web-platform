<script setup lang="ts">
import { Bot, MessageCircle, Send, Sparkles, X } from '@lucide/vue';
import { nextTick, ref } from 'vue';

interface ChatMessage {
    role: 'user' | 'assistant';
    content: string;
}

const props = defineProps<{
    enabled: boolean;
    title: string;
}>();

const open = ref(false);
const input = ref('');
const loading = ref(false);
const scrollContainer = ref<HTMLElement | null>(null);

const messages = ref<ChatMessage[]>([
    {
        role: 'assistant',
        content:
            'ສະບາຍດີ! ຂ້ອຍແມ່ນຜູ້ຊ່ວຍ AI ຂອງເວັບໄຊຂ່າວສານ. ທ່ານສາມາດສອບຖາມຂໍ້ມູນຂ່າວສານ ຫຼື ແຈ້ງການຕ່າງໆໄດ້ເລີຍ.',
    },
]);

function getCsrfToken(): string {
    return (
        document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content') ?? ''
    );
}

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
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                message: text,
                history,
            }),
        });

        const data = (await response.json()) as { reply?: string };
        messages.value.push({
            role: 'assistant',
            content:
                data.reply ||
                'ຂໍອະໄພ, ບໍ່ສາມາດຮັບຄຳຕອບໄດ້ໃນຂະນະນີ້. ກະລຸນາລອງໃໝ່.',
        });
    } catch {
        messages.value.push({
            role: 'assistant',
            content: 'ເກີດຂໍ້ຜິດພາດໃນການເຊື່ອມຕໍ່. ກະລຸນາລອງໃໝ່ພາຍຫຼັງ.',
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
                            {{ props.title || 'ຜູ້ຊ່ວຍ AI' }}
                        </p>
                        <p class="text-[11px] text-white/80">
                            ພ້ອມໃຫ້ບໍລິການ 24 ຊົ່ວໂມງ
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-white/80 transition hover:bg-white/15 hover:text-white"
                    aria-label="ປິດ"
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
                    :class="msg.role === 'user' ? 'justify-end' : 'justify-start'"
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
                                ? { backgroundColor: 'var(--site-primary, #C8102E)' }
                                : undefined
                        "
                    >
                        {{ msg.content }}
                    </div>
                </div>

                <div v-if="loading" class="flex items-center gap-2 text-xs text-muted-foreground">
                    <Bot class="h-4 w-4 animate-pulse" />
                    <span>ກຳລັງຄິດຄຳຕອບ...</span>
                </div>
            </div>

            <form
                class="flex items-center gap-2 border-t border-border bg-card p-3"
                @submit.prevent="sendMessage"
            >
                <input
                    v-model="input"
                    type="text"
                    placeholder="ພິມຄຳຖາມຂອງທ່ານ..."
                    class="flex-1 rounded-xl border border-input bg-background px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-[var(--site-primary,#C8102E)]/30"
                    :disabled="loading"
                />
                <button
                    type="submit"
                    :disabled="loading || !input.trim()"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-white transition disabled:opacity-50"
                    style="background-color: var(--site-primary, #C8102E)"
                    aria-label="ສົ່ງ"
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
            @click="open = true"
        >
            <MessageCircle class="h-5 w-5" />
            <span class="hidden sm:inline">{{ props.title || 'ຜູ້ຊ່ວຍ AI' }}</span>
        </button>
    </div>
</template>
