/**
 * Spec 009 — WP7 Instructor Profile & Moderation Adapter
 * Connects Teacher Profile Editor & Admin Moderation UI to:
 * - GET  /account/teacher-profile
 * - PUT  /account/teacher-profile
 * - POST /account/teacher-profile/photo
 * - GET  /account/teacher-profile/cities
 * - GET  /admin/instructor-profiles
 * - POST /admin/instructor-profiles/{profile}/moderate
 */

function csrfToken() {
    if (typeof document === 'undefined') return '';
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function jsonHeaders(extra = {}) {
    return {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken(),
        ...extra,
    };
}

async function handleResponse(res) {
    if (res.status === 204) return { ok: true };
    const text = await res.text();
    let data = null;
    try {
        data = text ? JSON.parse(text) : null;
    } catch {
        data = { message: text };
    }
    if (!res.ok) {
        const firstError = data?.errors
            ? Object.values(data.errors).flat()[0]
            : null;
        const err = new Error(firstError || data?.message || `HTTP ${res.status}`);
        err.status = res.status;
        err.errors = data?.errors || {};
        err.payload = data;
        throw err;
    }
    return data;
}

/**
 * Fetch the signed-in teacher's profile and completeness status
 */
export async function fetchMyTeacherProfile() {
    const res = await fetch('/account/teacher-profile', {
        method: 'GET',
        headers: jsonHeaders(),
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

/**
 * Save the signed-in teacher's profile
 */
export async function saveMyTeacherProfile(payload) {
    const res = await fetch('/account/teacher-profile', {
        method: 'PUT',
        headers: jsonHeaders(),
        body: JSON.stringify(payload),
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

/**
 * Upload the signed-in teacher's profile photo (JPEG/PNG/WebP <= 2MB)
 */
export async function uploadMyTeacherPhoto(file) {
    const fd = new FormData();
    fd.append('photo', file);
    const res = await fetch('/account/teacher-profile/photo', {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: fd,
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

/**
 * Search bundled cities from GET /account/teacher-profile/cities
 */
export async function searchTeacherCities(q = '', country = '') {
    const params = new URLSearchParams();
    if (q) params.set('q', q);
    if (country) params.set('country', country);
    const qs = params.toString();
    const res = await fetch(`/account/teacher-profile/cities${qs ? `?${qs}` : ''}`, {
        method: 'GET',
        headers: jsonHeaders(),
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

/**
 * Admin: fetch paginated instructor profiles for moderation
 */
export async function fetchAdminInstructorProfiles(page = 1) {
    const res = await fetch(`/admin/instructor-profiles?page=${page}`, {
        method: 'GET',
        headers: jsonHeaders(),
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

/**
 * Admin: moderate an instructor profile ('approve' | 'hide')
 */
export async function moderateInstructorProfile(profileId, action) {
    const res = await fetch(`/admin/instructor-profiles/${profileId}/moderate`, {
        method: 'POST',
        headers: jsonHeaders(),
        body: JSON.stringify({ action }),
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

