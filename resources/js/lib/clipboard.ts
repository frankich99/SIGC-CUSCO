import { notify } from '@/lib/notify';

export interface CopyClipboardOptions {
    title?: string;
    description?: string;
    duration?: number;
    fallbackTitle?: string;
}

/**
 * Copies text to the clipboard using Clipboard API with a textarea fallback for non-HTTPS contexts.
 */
export async function copyToClipboard(
    text: string,
    options: CopyClipboardOptions = {},
): Promise<boolean> {
    const cleanText = text.trim();
    if (!cleanText || typeof window === 'undefined') {
        return false;
    }

    let copied = false;

    if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
        try {
            await navigator.clipboard.writeText(cleanText);
            copied = true;
        } catch {
            copied = false;
        }
    }

    if (!copied && typeof document !== 'undefined') {
        try {
            const textarea = document.createElement('textarea');
            textarea.value = cleanText;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.left = '-9999px';
            document.body.appendChild(textarea);
            textarea.select();
            copied = document.execCommand('copy');
            document.body.removeChild(textarea);
        } catch {
            copied = false;
        }
    }

    if (copied) {
        notify.success(
            options.title ?? 'Copiado al portapapeles',
            options.description ?? cleanText,
            options.duration ?? 1500,
        );
    } else {
        notify.info(
            options.fallbackTitle ?? 'Texto disponible',
            cleanText,
            2500,
        );
    }

    return copied;
}
