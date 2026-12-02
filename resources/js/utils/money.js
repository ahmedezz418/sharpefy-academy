// Money is integer cents everywhere; it is turned into text only here, in the viewer's language.
export function formatMoney(cents, currency = 'EUR') {
    return new Intl.NumberFormat(document.documentElement.lang || 'ar', { style: 'currency', currency }).format((cents ?? 0) / 100);
}
