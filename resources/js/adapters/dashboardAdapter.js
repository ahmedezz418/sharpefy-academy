const JSON_HEADERS = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
};

export async function fetchDashboardStats() {
    const res = await fetch('/dashboard/stats', {
        method: 'GET',
        credentials: 'same-origin',
        headers: JSON_HEADERS,
    });
    if (!res.ok) {
        throw new Error(`Dashboard stats failed: ${res.status}`);
    }
    return res.json();
}
