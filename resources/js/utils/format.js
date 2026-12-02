// Dates arrive from the server as UTC instants. They are shown in the viewer's own time zone,
// always with the zone name, because a session time without its zone is a missed class.
const lang = () => document.documentElement.lang || 'ar';

export const deviceZone = () => Intl.DateTimeFormat().resolvedOptions().timeZone;

export function formatDateTime(iso, zone) {
    return new Intl.DateTimeFormat(lang(), {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
        hour: '2-digit', minute: '2-digit', timeZone: zone, timeZoneName: 'short',
    }).format(new Date(iso));
}

export function formatDate(value) {
    // A plain Y-m-d date has no zone: parse it as that calendar day, not as midnight UTC.
    const [y, m, d] = String(value).split('-').map(Number);
    return new Intl.DateTimeFormat(lang(), { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(y, m - 1, d));
}

export const formatTime = (hhmm) => hhmm;

// Titles are stored per language; fall back to Arabic, the source language.
export const pick = (value) => (typeof value === 'string' ? value : value?.[lang()] || value?.ar || '');

export function formatEur(cents, currency = 'EUR') {
    return new Intl.NumberFormat(lang(), { style: 'currency', currency }).format((Number(cents) || 0) / 100);
}
