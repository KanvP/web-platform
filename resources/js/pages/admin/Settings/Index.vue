<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Bot, CheckCircle2, Globe, Save, Upload, XCircle } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import LanguageTabs from '@/components/admin/LanguageTabs.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { AppLocale } from '@/lib/i18n';
import { getCsrfHeaders } from '@/lib/url';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'ພາບລວມ', href: '/admin' },
            { title: 'ຕັ້ງຄ່າເວັບໄຊ & AI', href: '/admin/settings' },
        ],
    },
});

interface SettingsProps {
    site_name: string;
    site_tagline: string;
    site_description: string;
    site_primary_color: string;
    site_accent_color: string;
    site_footer_text: string;
    site_logo_url: string | null;
    contact_address: string;
    contact_phone: string;
    contact_email: string;
    social_facebook: string;
    social_youtube: string;
    ai_enabled: boolean;
    ai_provider:
        | 'openai'
        | 'gemini'
        | 'deepseek'
        | 'openrouter'
        | 'groq'
        | 'xai'
        | 'mistral'
        | 'together'
        | 'custom';
    ai_base_url: string;
    ai_model: string;
    ai_system_prompt: string;
    ai_temperature: string | number;
    ai_max_tokens: string | number;
    ai_chat_title: string;
    ai_api_key_set: boolean;
    ai_api_key_hint: string;
    site_name_en?: string;
    site_name_zh?: string;
    site_name_vi?: string;
    site_tagline_en?: string;
    site_tagline_zh?: string;
    site_tagline_vi?: string;
    site_description_en?: string;
    site_description_zh?: string;
    site_description_vi?: string;
    site_footer_text_en?: string;
    site_footer_text_zh?: string;
    site_footer_text_vi?: string;
    contact_address_en?: string;
    contact_address_zh?: string;
    contact_address_vi?: string;
    ai_chat_title_en?: string;
    ai_chat_title_zh?: string;
    ai_chat_title_vi?: string;
}

const props = defineProps<{
    settings: SettingsProps;
}>();

const settingsLang = ref<AppLocale>('lo');
const logoPreview = ref<string | null>(props.settings.site_logo_url);
let logoObjectUrl: string | null = null;
const testingAi = ref(false);
const aiTestResult = ref<{ ok: boolean; message: string } | null>(null);

function revokeLogoObjectUrl(): void {
    if (logoObjectUrl) {
        URL.revokeObjectURL(logoObjectUrl);
        logoObjectUrl = null;
    }
}

onBeforeUnmount(() => {
    revokeLogoObjectUrl();
});

const form = useForm({
    site_name: props.settings.site_name || '',
    site_name_en: props.settings.site_name_en || '',
    site_name_zh: props.settings.site_name_zh || '',
    site_name_vi: props.settings.site_name_vi || '',
    site_tagline: props.settings.site_tagline || '',
    site_tagline_en: props.settings.site_tagline_en || '',
    site_tagline_zh: props.settings.site_tagline_zh || '',
    site_tagline_vi: props.settings.site_tagline_vi || '',
    site_description: props.settings.site_description || '',
    site_description_en: props.settings.site_description_en || '',
    site_description_zh: props.settings.site_description_zh || '',
    site_description_vi: props.settings.site_description_vi || '',
    site_primary_color: props.settings.site_primary_color || '#C8102E',
    site_accent_color: props.settings.site_accent_color || '#F2B705',
    site_footer_text: props.settings.site_footer_text || '',
    site_footer_text_en: props.settings.site_footer_text_en || '',
    site_footer_text_zh: props.settings.site_footer_text_zh || '',
    site_footer_text_vi: props.settings.site_footer_text_vi || '',
    contact_address: props.settings.contact_address || '',
    contact_address_en: props.settings.contact_address_en || '',
    contact_address_zh: props.settings.contact_address_zh || '',
    contact_address_vi: props.settings.contact_address_vi || '',
    contact_phone: props.settings.contact_phone || '',
    contact_email: props.settings.contact_email || '',
    social_facebook: props.settings.social_facebook || '',
    social_youtube: props.settings.social_youtube || '',
    ai_enabled: Boolean(props.settings.ai_enabled),
    ai_provider: props.settings.ai_provider || 'openai',
    ai_base_url: props.settings.ai_base_url || 'https://api.openai.com/v1',
    ai_model: props.settings.ai_model || 'gpt-4o-mini',
    ai_api_key: '',
    ai_system_prompt: props.settings.ai_system_prompt || '',
    ai_temperature: Number(props.settings.ai_temperature || 0.4),
    ai_max_tokens: Number(props.settings.ai_max_tokens || 800),
    ai_chat_title: props.settings.ai_chat_title || 'ຜູ້ຊ່ວຍ AI',
    ai_chat_title_en: props.settings.ai_chat_title_en || '',
    ai_chat_title_zh: props.settings.ai_chat_title_zh || '',
    ai_chat_title_vi: props.settings.ai_chat_title_vi || '',
    logo: null as File | null,
    remove_logo: false,
    remove_ai_api_key: false,
});

watch(
    () => props.settings.site_logo_url,
    (next) => {
        if (!form.logo) {
            revokeLogoObjectUrl();
            logoPreview.value = next;
        }
    },
);

const providerPresets: Record<
    string,
    { label: string; baseUrl: string; model: string; models: string[] }
> = {
    openai: {
        label: 'OpenAI (ChatGPT)',
        baseUrl: 'https://api.openai.com/v1',
        model: 'gpt-4o-mini',
        models: ['gpt-4o-mini', 'gpt-4.1-mini', 'gpt-4o'],
    },
    gemini: {
        label: 'Google Gemini',
        baseUrl: 'https://generativelanguage.googleapis.com/v1beta/openai',
        model: 'gemini-2.5-flash',
        models: ['gemini-2.5-flash', 'gemini-2.5-pro', 'gemini-2.0-flash'],
    },
    deepseek: {
        label: 'DeepSeek',
        baseUrl: 'https://api.deepseek.com/v1',
        model: 'deepseek-chat',
        models: ['deepseek-chat', 'deepseek-reasoner'],
    },
    openrouter: {
        label: 'OpenRouter (Claude / GPT / Gemini)',
        baseUrl: 'https://openrouter.ai/api/v1',
        model: 'openai/gpt-4o-mini',
        models: [
            'openai/gpt-4o-mini',
            'anthropic/claude-sonnet-4',
            'google/gemini-2.5-flash',
        ],
    },
    groq: {
        label: 'Groq (Ultra-Fast)',
        baseUrl: 'https://api.groq.com/openai/v1',
        model: 'llama-3.3-70b-versatile',
        models: ['llama-3.3-70b-versatile', 'llama-3.1-8b-instant'],
    },
    xai: {
        label: 'xAI (Grok)',
        baseUrl: 'https://api.x.ai/v1',
        model: 'grok-3-mini',
        models: ['grok-3-mini', 'grok-3'],
    },
    mistral: {
        label: 'Mistral AI',
        baseUrl: 'https://api.mistral.ai/v1',
        model: 'mistral-small-latest',
        models: ['mistral-small-latest', 'mistral-large-latest'],
    },
    together: {
        label: 'Together AI',
        baseUrl: 'https://api.together.xyz/v1',
        model: 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
        models: [
            'meta-llama/Llama-3.3-70B-Instruct-Turbo',
            'Qwen/Qwen2.5-72B-Instruct-Turbo',
        ],
    },
};

const activeProviderModels = computed(
    () => providerPresets[form.ai_provider]?.models ?? [],
);

function isModelSelected(model: string): boolean {
    return form.ai_model === model;
}

function selectModel(model: string): void {
    form.ai_model = model;
}

function onProviderChange(): void {
    const preset = providerPresets[form.ai_provider];
    if (preset) {
        form.ai_base_url = preset.baseUrl;
        form.ai_model = preset.model;
    }
}

function onLogoSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    if (file) {
        revokeLogoObjectUrl();
        form.logo = file;
        form.remove_logo = false;
        logoObjectUrl = URL.createObjectURL(file);
        logoPreview.value = logoObjectUrl;
    }
    input.value = '';
}

function removeLogo(): void {
    revokeLogoObjectUrl();
    form.logo = null;
    form.remove_logo = true;
    logoPreview.value = null;
}

function submit(): void {
    form.transform((data) => ({
        ...data,
        _method: 'put',
    })).post('/admin/settings', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            revokeLogoObjectUrl();
            form.ai_api_key = '';
            form.remove_ai_api_key = false;
            form.logo = null;
            form.remove_logo = false;
            logoPreview.value = props.settings.site_logo_url;
        },
        onError: (errors: Record<string, string>) => {
            if (
                errors.site_name ||
                errors.site_tagline ||
                errors.site_description ||
                errors.site_footer_text ||
                errors.contact_address ||
                errors.ai_chat_title
            ) {
                settingsLang.value = 'lo';
            }
        },
    });
}

async function testAiConnection(): Promise<void> {
    testingAi.value = true;
    aiTestResult.value = null;
    try {
        const res = await fetch('/admin/settings/test-ai', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                ...getCsrfHeaders(),
            },
        });
        if (!res.ok) {
            const payload = (await res.json().catch(() => null)) as {
                message?: string;
            } | null;
            aiTestResult.value = {
                ok: false,
                message:
                    payload?.message ||
                    `ເກີດຂໍ້ຜິດພາດ (${res.status}) ໃນການທົດສອບການເຊື່ອມຕໍ່.`,
            };
            return;
        }
        aiTestResult.value = (await res.json()) as {
            ok: boolean;
            message: string;
        };
    } catch {
        aiTestResult.value = {
            ok: false,
            message: 'ເກີດຂໍ້ຜິດພາດໃນການທົດສອບການເຊື່ອມຕໍ່.',
        };
    } finally {
        testingAi.value = false;
    }
}
</script>

<template>
    <Head title="ຕັ້ງຄ່າເວັບໄຊ & AI - Admin" />

    <form
        class="flex flex-1 flex-col gap-6 p-4 md:p-6"
        @submit.prevent="submit"
    >
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    ຕັ້ງຄ່າເວັບໄຊ & ລະບົບ AI
                </h1>
                <p class="text-sm text-muted-foreground">
                    ປັບແຕ່ງຂໍ້ມູນເວັບໄຊ, ສີປະຈຳອົງກອນ, ຂໍ້ມູນຕິດຕໍ່ ແລະ ຜູ້ຊ່ວຍ AI Chatbot
                </p>
            </div>
            <Button type="submit" :disabled="form.processing">
                <Save class="mr-1.5 h-4 w-4" />
                ບັນທຶກການຕັ້ງຄ່າ
            </Button>
        </div>

        <!-- 4-Language Switcher Bar for Translatable Site Settings -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-card px-4 py-3">
            <span class="text-sm font-medium text-muted-foreground">
                ເລືອກພາສາເພື່ອແກ້ໄຂຂໍ້ມູນເວັບໄຊ (ຊື່, ຄຳຂວັນ, ລາຍລະອຽດ, ລິຂະສິດ, ທີ່ຢູ່, ຊື່ AI Chat):
            </span>
            <LanguageTabs v-model="settingsLang" />
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <!-- General & Branding -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Globe class="h-5 w-5" />
                        ຂໍ້ມູນທົ່ວໄປ & ຮູບລັກສະນະ ({{ settingsLang.toUpperCase() }})
                    </CardTitle>
                    <CardDescription>
                        ຊື່ເວັບໄຊ, ໂລໂກ້ ແລະ ສີຫຼັກທີ່ສະແດງໃນໜ້າ Public
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <template v-if="settingsLang === 'lo'">
                        <div class="space-y-2">
                            <Label for="site_name">ຊື່ເວັບໄຊ (ລາວ) *</Label>
                            <Input id="site_name" v-model="form.site_name" required />
                            <InputError :message="form.errors.site_name" />
                        </div>
                        <div class="space-y-2">
                            <Label for="site_tagline">ຄຳຂວັນ (ລາວ)</Label>
                            <Input id="site_tagline" v-model="form.site_tagline" />
                        </div>
                        <div class="space-y-2">
                            <Label for="site_description">ລາຍລະອຽດເວັບໄຊ (ລາວ)</Label>
                            <textarea
                                id="site_description"
                                v-model="form.site_description"
                                rows="3"
                                class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            />
                        </div>
                    </template>

                    <template v-else-if="settingsLang === 'en'">
                        <div class="space-y-2">
                            <Label for="site_name_en">Site Name (EN)</Label>
                            <Input id="site_name_en" v-model="form.site_name_en" :placeholder="form.site_name" />
                        </div>
                        <div class="space-y-2">
                            <Label for="site_tagline_en">Tagline (EN)</Label>
                            <Input id="site_tagline_en" v-model="form.site_tagline_en" :placeholder="form.site_tagline" />
                        </div>
                        <div class="space-y-2">
                            <Label for="site_description_en">Description (EN)</Label>
                            <textarea
                                id="site_description_en"
                                v-model="form.site_description_en"
                                rows="3"
                                class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            />
                        </div>
                    </template>

                    <template v-else-if="settingsLang === 'zh'">
                        <div class="space-y-2">
                            <Label for="site_name_zh">网站名称 (ZH)</Label>
                            <Input id="site_name_zh" v-model="form.site_name_zh" :placeholder="form.site_name" />
                        </div>
                        <div class="space-y-2">
                            <Label for="site_tagline_zh">副标题 (ZH)</Label>
                            <Input id="site_tagline_zh" v-model="form.site_tagline_zh" :placeholder="form.site_tagline" />
                        </div>
                        <div class="space-y-2">
                            <Label for="site_description_zh">网站简介 (ZH)</Label>
                            <textarea
                                id="site_description_zh"
                                v-model="form.site_description_zh"
                                rows="3"
                                class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            />
                        </div>
                    </template>

                    <template v-else>
                        <div class="space-y-2">
                            <Label for="site_name_vi">Tên trang web (VI)</Label>
                            <Input id="site_name_vi" v-model="form.site_name_vi" :placeholder="form.site_name" />
                        </div>
                        <div class="space-y-2">
                            <Label for="site_tagline_vi">Khẩu hiệu (VI)</Label>
                            <Input id="site_tagline_vi" v-model="form.site_tagline_vi" :placeholder="form.site_tagline" />
                        </div>
                        <div class="space-y-2">
                            <Label for="site_description_vi">Mô tả (VI)</Label>
                            <textarea
                                id="site_description_vi"
                                v-model="form.site_description_vi"
                                rows="3"
                                class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            />
                        </div>
                    </template>

                    <div class="space-y-2">
                        <Label>ໂລໂກ້ເວັບໄຊ</Label>
                        <div class="flex items-center gap-4">
                            <img
                                v-if="logoPreview"
                                :src="logoPreview"
                                alt="Site logo"
                                class="h-14 w-14 rounded-lg border object-contain p-1"
                            />
                            <label
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-input px-3 py-2 text-xs font-medium hover:bg-muted"
                            >
                                <Upload class="h-3.5 w-3.5" />
                                ອັບໂຫຼດໂລໂກ້
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="hidden"
                                    @change="onLogoSelected"
                                />
                            </label>
                            <Button
                                v-if="logoPreview"
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="text-destructive"
                                @click="removeLogo"
                            >
                                ລຶບໂລໂກ້
                            </Button>
                        </div>
                        <InputError :message="form.errors.logo" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label for="primary_color">ສີຫຼັກ (Primary)</Label>
                            <div class="flex items-center gap-2">
                                <input
                                    id="primary_color"
                                    v-model="form.site_primary_color"
                                    type="color"
                                    class="h-9 w-12 cursor-pointer rounded border border-input p-1"
                                />
                                <Input
                                    v-model="form.site_primary_color"
                                    class="font-mono"
                                />
                            </div>
                            <InputError :message="form.errors.site_primary_color" />
                        </div>
                        <div class="space-y-2">
                            <Label for="accent_color">ສີເສີມ (Accent)</Label>
                            <div class="flex items-center gap-2">
                                <input
                                    id="accent_color"
                                    v-model="form.site_accent_color"
                                    type="color"
                                    class="h-9 w-12 cursor-pointer rounded border border-input p-1"
                                />
                                <Input
                                    v-model="form.site_accent_color"
                                    class="font-mono"
                                />
                            </div>
                            <InputError :message="form.errors.site_accent_color" />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label for="footer_text">
                            ຂໍ້ຄວາມລິຂະສິດ (Footer · {{ settingsLang.toUpperCase() }})
                        </Label>
                        <Input
                            v-if="settingsLang === 'lo'"
                            id="footer_text"
                            v-model="form.site_footer_text"
                        />
                        <Input
                            v-else-if="settingsLang === 'en'"
                            id="footer_text_en"
                            v-model="form.site_footer_text_en"
                            :placeholder="form.site_footer_text"
                        />
                        <Input
                            v-else-if="settingsLang === 'zh'"
                            id="footer_text_zh"
                            v-model="form.site_footer_text_zh"
                            :placeholder="form.site_footer_text"
                        />
                        <Input
                            v-else
                            id="footer_text_vi"
                            v-model="form.site_footer_text_vi"
                            :placeholder="form.site_footer_text"
                        />
                    </div>
                </CardContent>
            </Card>

            <!-- Contact & Social -->
            <Card>
                <CardHeader>
                    <CardTitle>ຂໍ້ມູນຕິດຕໍ່ & ສື່ສັງຄົມອອນລາຍ</CardTitle>
                    <CardDescription>
                        ສະແດງໃນແຖບດ້ານເທິງ ແລະ ສ່ວນທ້າຍຂອງເວັບໄຊ
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="space-y-2">
                        <Label for="contact_address">
                            ທີ່ຢູ່ສຳນັກງານ ({{ settingsLang.toUpperCase() }})
                        </Label>
                        <Input
                            v-if="settingsLang === 'lo'"
                            id="contact_address"
                            v-model="form.contact_address"
                        />
                        <Input
                            v-else-if="settingsLang === 'en'"
                            id="contact_address_en"
                            v-model="form.contact_address_en"
                            :placeholder="form.contact_address"
                        />
                        <Input
                            v-else-if="settingsLang === 'zh'"
                            id="contact_address_zh"
                            v-model="form.contact_address_zh"
                            :placeholder="form.contact_address"
                        />
                        <Input
                            v-else
                            id="contact_address_vi"
                            v-model="form.contact_address_vi"
                            :placeholder="form.contact_address"
                        />
                    </div>
                    <div class="space-y-2">
                        <Label for="contact_phone">ເບີໂທລະສັບ / ສາຍດ່ວນ</Label>
                        <Input id="contact_phone" v-model="form.contact_phone" />
                    </div>
                    <div class="space-y-2">
                        <Label for="contact_email">ອີເມວຕິດຕໍ່</Label>
                        <Input
                            id="contact_email"
                            v-model="form.contact_email"
                            type="email"
                        />
                        <InputError :message="form.errors.contact_email" />
                    </div>
                    <div class="space-y-2">
                        <Label for="social_facebook">Facebook URL</Label>
                        <Input
                            id="social_facebook"
                            v-model="form.social_facebook"
                            type="url"
                            placeholder="https://facebook.com/page"
                        />
                        <InputError :message="form.errors.social_facebook" />
                    </div>
                    <div class="space-y-2">
                        <Label for="social_youtube">YouTube URL</Label>
                        <Input
                            id="social_youtube"
                            v-model="form.social_youtube"
                            type="url"
                            placeholder="https://youtube.com/@channel"
                        />
                        <InputError :message="form.errors.social_youtube" />
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- AI Chatbot Configuration -->
        <Card>
            <CardHeader>
                <CardTitle class="flex items-center gap-2">
                    <Bot class="h-5 w-5" />
                    ຕັ້ງຄ່າຜູ້ຊ່ວຍ AI Chatbot
                </CardTitle>
                <CardDescription>
                    ເຊື່ອມຕໍ່ OpenAI, Google Gemini, DeepSeek, OpenRouter (Claude), Groq, xAI Grok, Mistral, Together AI ຫຼື Custom API ເພື່ອຕອບຄຳຖາມປະຊາຊົນ
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-5">
                <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium">
                    <input
                        v-model="form.ai_enabled"
                        type="checkbox"
                        class="h-4 w-4 rounded border-input"
                    />
                    <span>ເປີດໃຊ້ງານປຸ່ມແຊັດ AI ໃນໜ້າເວັບໄຊ Public</span>
                </label>

                <div class="grid gap-4 md:grid-cols-3">
                    <div class="space-y-2">
                        <Label for="ai_provider">ຜູ້ໃຫ້ບໍລິການ (Provider)</Label>
                        <select
                            id="ai_provider"
                            v-model="form.ai_provider"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            @change="onProviderChange"
                        >
                            <option value="openai">OpenAI (ChatGPT)</option>
                            <option value="gemini">Google Gemini</option>
                            <option value="deepseek">DeepSeek</option>
                            <option value="openrouter">OpenRouter (Claude / GPT / Gemini)</option>
                            <option value="groq">Groq (Ultra-Fast)</option>
                            <option value="xai">xAI (Grok)</option>
                            <option value="mistral">Mistral AI</option>
                            <option value="together">Together AI</option>
                            <option value="custom">Custom (Ollama / OpenAI-compatible)</option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <Label for="ai_base_url">API Base URL *</Label>
                        <Input
                            id="ai_base_url"
                            v-model="form.ai_base_url"
                            required
                        />
                        <InputError :message="form.errors.ai_base_url" />
                    </div>

                    <div class="space-y-2">
                        <Label for="ai_model">Model Name *</Label>
                        <Input id="ai_model" v-model="form.ai_model" required />
                        <div
                            v-if="activeProviderModels.length > 0"
                            class="flex flex-wrap gap-1 pt-0.5"
                        >
                            <button
                                v-for="m in activeProviderModels"
                                :key="m"
                                type="button"
                                class="rounded-md border px-2 py-0.5 font-mono text-[11px] transition"
                                :class="
                                    isModelSelected(m)
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'border-border text-muted-foreground hover:bg-muted'
                                "
                                @click="selectModel(m)"
                            >
                                {{ m }}
                            </button>
                        </div>
                        <InputError :message="form.errors.ai_model" />
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <div class="space-y-2">
                        <Label for="ai_api_key">
                            API Key
                            <span
                                v-if="settings.ai_api_key_set"
                                class="text-xs font-normal text-muted-foreground"
                            >
                                (ຕັ້ງໄວ້ແລ້ວ: {{ settings.ai_api_key_hint }})
                            </span>
                        </Label>
                        <Input
                            id="ai_api_key"
                            v-model="form.ai_api_key"
                            type="password"
                            autocomplete="off"
                            placeholder="ປ້ອນ API Key ໃໝ່ (ປະຫວ່າງຖ້າບໍ່ປ່ຽນ)"
                        />
                        <label
                            v-if="settings.ai_api_key_set"
                            class="flex items-center gap-2 text-xs text-destructive"
                        >
                            <input
                                v-model="form.remove_ai_api_key"
                                type="checkbox"
                            />
                            ລຶບ API Key ທີ່ບັນທຶກໄວ້
                        </label>
                    </div>

                    <div class="space-y-2">
                        <Label for="ai_chat_title">
                            ຊື່ຫົວຂໍ້ກ່ອງແຊັດ ({{ settingsLang.toUpperCase() }})
                        </Label>
                        <Input
                            v-if="settingsLang === 'lo'"
                            id="ai_chat_title"
                            v-model="form.ai_chat_title"
                        />
                        <Input
                            v-else-if="settingsLang === 'en'"
                            id="ai_chat_title_en"
                            v-model="form.ai_chat_title_en"
                            :placeholder="form.ai_chat_title"
                        />
                        <Input
                            v-else-if="settingsLang === 'zh'"
                            id="ai_chat_title_zh"
                            v-model="form.ai_chat_title_zh"
                            :placeholder="form.ai_chat_title"
                        />
                        <Input
                            v-else
                            id="ai_chat_title_vi"
                            v-model="form.ai_chat_title_vi"
                            :placeholder="form.ai_chat_title"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-2">
                            <Label for="ai_temperature">Temperature</Label>
                            <Input
                                id="ai_temperature"
                                v-model.number="form.ai_temperature"
                                type="number"
                                step="0.1"
                                min="0"
                                max="2"
                            />
                            <InputError :message="form.errors.ai_temperature" />
                        </div>
                        <div class="space-y-2">
                            <Label for="ai_max_tokens">Max Tokens</Label>
                            <Input
                                id="ai_max_tokens"
                                v-model.number="form.ai_max_tokens"
                                type="number"
                                min="100"
                                max="4000"
                            />
                            <InputError :message="form.errors.ai_max_tokens" />
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <Label for="ai_system_prompt">
                        ຄຳສັ່ງເພີ່ມເຕີມສຳລັບ AI (System Prompt)
                    </Label>
                    <textarea
                        id="ai_system_prompt"
                        v-model="form.ai_system_prompt"
                        rows="3"
                        placeholder="ລະບຸຄຳແນະນຳເພີ່ມເຕີມເຊັ່ນ: ໂມງລັດຖະການ, ຂໍ້ມູນສະເພາະຂອງໜ່ວຍງານ..."
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="testingAi"
                        @click="testAiConnection"
                    >
                        <Bot class="mr-1.5 h-4 w-4" />
                        {{
                            testingAi
                                ? 'ກຳລັງທົດສອບ...'
                                : 'ທົດສອບການເຊື່ອມຕໍ່ AI'
                        }}
                    </Button>

                    <div
                        v-if="aiTestResult"
                        class="inline-flex items-center gap-1.5 text-sm font-medium"
                        :class="
                            aiTestResult.ok
                                ? 'text-emerald-600'
                                : 'text-destructive'
                        "
                    >
                        <CheckCircle2
                            v-if="aiTestResult.ok"
                            class="h-4 w-4"
                        />
                        <XCircle v-else class="h-4 w-4" />
                        <span>{{ aiTestResult.message }}</span>
                    </div>
                </div>
            </CardContent>
        </Card>
    </form>
</template>
