export function escaparHtml(
    valor: string | number | boolean | null | undefined,
): string {
    return String(valor ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

export function urlHttpSegura(url?: string | null): string | null {
    if (!url) {
        return null;
    }

    const limpia = url.trim();
    if (!limpia) {
        return null;
    }

    try {
        const analizada = new URL(limpia);
        if (analizada.protocol === 'http:' || analizada.protocol === 'https:') {
            return analizada.href;
        }
    } catch {
        return null;
    }

    return null;
}

export function urlRecursoSeguro(
    url?: string | null,
    origen = '',
): string | null {
    if (!url) {
        return null;
    }

    const limpia = url.trim();
    if (!limpia) {
        return null;
    }

    if (
        limpia.startsWith('/') &&
        !limpia.startsWith('//') &&
        !limpia.startsWith('/\\')
    ) {
        return origen ? `${origen}${limpia}` : limpia;
    }

    if (limpia.startsWith('blob:')) {
        return limpia;
    }

    return urlHttpSegura(limpia);
}

export function colorHexSeguro(
    color?: string | null,
    respaldo = '#1a6b8a',
): string {
    if (!color) {
        return respaldo;
    }

    const limpio = color.trim();
    return /^#[0-9a-fA-F]{6}$/.test(limpio) ? limpio : respaldo;
}
