export async function workspaceRequest(path, options = {}) {
    const cookie = document.cookie.split('; ').find(value => value.startsWith('XSRF-TOKEN='));
    const token = cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
    const csrf = token ? { 'X-XSRF-TOKEN': token } : { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '' };
    const response = await fetch(path, {
        credentials: 'same-origin', ...options,
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...csrf, ...options.headers },
        body: options.body === undefined ? undefined : JSON.stringify(options.body),
    });
    if (response.status === 204) return null;
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const error = new Error([409, 422].includes(response.status) ? (Object.values(data.errors ?? {}).flat()[0] ?? data.message ?? '') : '');
        error.status = response.status; throw error;
    }
    return data;
}
