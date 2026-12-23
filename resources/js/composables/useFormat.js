import { usePage } from '@inertiajs/vue3';

export function useFormat() {
    const page = usePage();

    function assetUrl(path = '') {
        if (!path) return '';
        if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('data:')) {
            return path;
        }
        const base = (page.props.assetBase || '').replace(/\/+$/, '');
        return `${base}/${path.replace(/^\/+/, '')}`;
    }

    function cmsImage(path, fallback = 'index/welcome/logo.png') {
        return assetUrl(path || fallback);
    }

    function formatPkr(amount) {
        const num = Number(amount || 0);
        return 'PKR ' + num.toLocaleString('en-US', { maximumFractionDigits: 0 });
    }

    function appLink(path = '/') {
        const base = (page.props.appUrl || '').replace(/\/+$/, '');
        if (!path || path === '/') return base || '/';
        if (path.startsWith('http://') || path.startsWith('https://')) return path;
        return `${base}/${path.replace(/^\/+/, '')}`;
    }

    /**
     * Converts HTML-formatted strings (e.g. "<p>Para 1</p><p>Para 2</p>") into
     * clean plain-text paragraphs with ZERO visible HTML tags.
     */
    function toCleanParagraphs(raw = '') {
        if (!raw) return [];
        const normalized = String(raw)
            .replace(/<\s*\/p\s*>\s*<\s*p[^>]*>/gi, '\n\n')
            .replace(/<\s*br\s*\/?>/gi, '\n')
            .replace(/<\/?(p|div|li|ul|ol|strong|b|em|i|span|h[1-6])[^>]*>/gi, '')
            .replace(/<[^>]+>/g, '')
            .replace(/&nbsp;/gi, ' ')
            .replace(/&amp;/gi, '&')
            .replace(/&lt;/gi, '<')
            .replace(/&gt;/gi, '>')
            .replace(/&quot;/gi, '"')
            .replace(/&#039;/gi, "'");

        return normalized
            .split(/\r?\n\s*\r?\n+/)
            .map((p) => p.trim())
            .filter(Boolean);
    }

    function stripHtml(raw = '') {
        return toCleanParagraphs(raw).join('\n\n');
    }

    return { assetUrl, cmsImage, formatPkr, appLink, toCleanParagraphs, stripHtml };
}
