export function isExternalUrl(url?: string | null): boolean {
    if (!url) return false;
    const trimmed = url.trim();
    if (/^(mailto:|tel:)/i.test(trimmed)) {
        return true;
    }
    if (!/^https?:\/\//i.test(trimmed)) {
        return false;
    }
    if (typeof window === 'undefined') {
        return true;
    }
    try {
        return new URL(trimmed).origin !== window.location.origin;
    } catch {
        return true;
    }
}

export function safeUrl(url?: string | null, fallback = '#'): string {
    if (!url) return fallback;
    const trimmed = url.trim();
    if (trimmed === '') return fallback;

    if (trimmed.startsWith('/') && !trimmed.startsWith('//')) {
        return trimmed;
    }

    if (trimmed.startsWith('#')) {
        return trimmed;
    }

    if (/^(https?:\/\/|mailto:|tel:)/i.test(trimmed)) {
        return trimmed;
    }

    return fallback;
}

export function normalizeEditorLink(raw: string): string | null {
    const trimmed = raw.trim();
    if (trimmed === '') return '';

    const compact = trimmed.replace(/[\u0000-\u0020]+/g, '').toLowerCase();
    if (
        compact.startsWith('javascript:') ||
        compact.startsWith('vbscript:') ||
        compact.startsWith('data:')
    ) {
        return null;
    }

    if (
        (trimmed.startsWith('/') && !trimmed.startsWith('//')) ||
        trimmed.startsWith('#') ||
        /^(https?:\/\/|mailto:|tel:)/i.test(trimmed)
    ) {
        return trimmed;
    }

    if (/^[a-z0-9.-]+\.[a-z]{2,}(\/.*)?$/i.test(trimmed)) {
        return `https://${trimmed}`;
    }

    return null;
}

export function getCsrfHeaders(): Record<string, string> {
    const headers: Record<string, string> = {};

    const xsrfMatch = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    if (xsrfMatch?.[1]) {
        try {
            headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrfMatch[1]);
        } catch {
            // Fall through to meta tag
        }
    }

    const metaToken = document
        .querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
        ?.getAttribute('content');

    if (metaToken) {
        headers['X-CSRF-TOKEN'] = metaToken;
    }

    return headers;
}

export function collectFieldErrors(
    errors: Record<string, string | undefined>,
    field: string,
): string | undefined {
    const prefix = `${field}.`;
    const list: string[] = [];

    for (const [key, value] of Object.entries(errors)) {
        if ((key === field || key.startsWith(prefix)) && value) {
            if (!list.includes(value)) {
                list.push(value);
            }
        }
    }

    return list.length > 0 ? list.join(' ') : undefined;
}

export function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}
