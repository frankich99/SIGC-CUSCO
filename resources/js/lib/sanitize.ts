/**
 * Escapa caracteres HTML peligrosos antes de interpolar cadenas en plantillas HTML impresas.
 */
export function escapeHtml(
    value: string | number | boolean | null | undefined,
): string {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

/**
 * Permite únicamente URLs con esquema HTTP o HTTPS para evitar enlaces `javascript:` o `data:`.
 */
export function safeHttpUrl(url?: string | null): string | null {
    if (!url) {
        return null;
    }

    const trimmed = url.trim();
    if (!trimmed) {
        return null;
    }

    try {
        const parsed = new URL(trimmed);
        if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
            return parsed.href;
        }
    } catch {
        return null;
    }

    return null;
}

/**
 * Permite URLs seguras para recursos visuales (rutas internas `/...`, `http(s):` o `blob:`),
 * bloqueando esquemas peligrosos como `javascript:` o `data:text/html`.
 */
export function safeAssetUrl(url?: string | null, origin = ''): string | null {
    if (!url) {
        return null;
    }

    const trimmed = url.trim();
    if (!trimmed) {
        return null;
    }

    if (trimmed.startsWith('/') && !trimmed.startsWith('//')) {
        return origin ? `${origin}${trimmed}` : trimmed;
    }

    if (trimmed.startsWith('blob:')) {
        return trimmed;
    }

    return safeHttpUrl(trimmed);
}

/**
 * Normaliza un color hexadecimal `#RRGGBB` devolviendo un respaldo seguro si es inválido.
 */
export function safeHexColor(
    color?: string | null,
    fallback = '#1a6b8a',
): string {
    if (!color) {
        return fallback;
    }

    const trimmed = color.trim();
    return /^#[0-9a-fA-F]{6}$/.test(trimmed) ? trimmed : fallback;
}
