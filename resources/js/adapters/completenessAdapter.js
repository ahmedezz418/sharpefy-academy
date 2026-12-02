/**
 * Spec 010 — Platform Completeness Adapter
 * Connects frontend components to the 010 community, editor, and operations endpoints:
 *
 * 1. Community & Learning:
 *    - GET  /saved-courses
 *    - PUT  /saved-courses/{program}
 *    - GET  /continue-learning
 *    - POST /courses/{program}/reviews
 *    - GET  /courses/{program}/questions
 *    - POST /courses/{program}/questions
 *    - PUT  /course-questions/{question}
 *
 * 2. Admin Moderation & Operations:
 *    - GET  /admin/reviews
 *    - POST /admin/reviews/{review}/moderate
 *    - GET/PUT /admin/settings
 *    - GET/PUT /admin/home-sections
 *    - GET  /admin/pages
 *    - POST /admin/pages/{slug}/drafts
 *    - POST /admin/pages/{page}/publish
 *    - GET/PUT /admin/notification-templates
 *    - GET  /admin/reports
 *    - GET  /admin/audit
 *    - GET/POST/PUT /admin/roles
 *    - PUT  /admin/staff/{user}/role
 *    - GET  /admin/users/export
 *    - POST /admin/users/import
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

// --- 1. Saved Courses & Continue Learning ---
export async function fetchSavedCourses() {
    const res = await fetch('/saved-courses', {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

export async function toggleSavedCourse(programId, saved = true) {
    const res = await fetch(`/saved-courses/${programId}`, {
        method: 'PUT',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ saved }),
    });
    return handleResponse(res);
}

export async function fetchContinueLearning() {
    const res = await fetch('/continue-learning', {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

// --- 2. Reviews & Moderation ---
export async function submitCourseReview(programId, { rating, body, comment }) {
    const reviewBody = body || comment || '';
    const res = await fetch(`/courses/${programId}/reviews`, {
        method: 'POST',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ rating: Number(rating), body: reviewBody }),
    });
    return handleResponse(res);
}

export async function fetchAdminReviews(params = {}) {
    const q = new URLSearchParams(params).toString();
    const res = await fetch(`/admin/reviews${q ? `?${q}` : ''}`, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

export async function moderateReview(reviewId, action) {
    const res = await fetch(`/admin/reviews/${reviewId}/moderate`, {
        method: 'POST',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ action }),
    });
    return handleResponse(res);
}

// --- 3. Course Q&A ---
export async function fetchCourseQuestions(programId) {
    const res = await fetch(`/courses/${programId}/questions`, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

export async function askCourseQuestion(programId, { question }) {
    const res = await fetch(`/courses/${programId}/questions`, {
        method: 'POST',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ question }),
    });
    return handleResponse(res);
}

export async function answerCourseQuestion(questionId, { answer, publish = false, faq = null }) {
    const res = await fetch(`/course-questions/${questionId}`, {
        method: 'PUT',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ answer, publish, faq }),
    });
    return handleResponse(res);
}

// --- 4. Admin Settings & Home Sections ---
export async function fetchAdminSettings() {
    const res = await fetch('/admin/settings', {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

export async function saveAdminSettings(values) {
    const res = await fetch('/admin/settings', {
        method: 'PUT',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ values }),
    });
    return handleResponse(res);
}

export async function fetchHomeSections() {
    const res = await fetch('/admin/home-sections', {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

export async function saveHomeSections(sections) {
    const res = await fetch('/admin/home-sections', {
        method: 'PUT',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ sections }),
    });
    return handleResponse(res);
}

// --- 5. Reports & Audit Log ---
export async function fetchAdminReports(params = {}) {
    const q = new URLSearchParams(params).toString();
    const res = await fetch(`/admin/reports${q ? `?${q}` : ''}`, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

export async function fetchAdminAudit(params = {}) {
    const q = new URLSearchParams(params).toString();
    const res = await fetch(`/admin/audit${q ? `?${q}` : ''}`, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

// --- 6. Roles & Staff Permissions ---
export async function fetchAdminRoles() {
    const res = await fetch('/admin/roles', {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

export async function createAdminRole({ name, permissions }) {
    const res = await fetch('/admin/roles', {
        method: 'POST',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ name, permissions }),
    });
    return handleResponse(res);
}

export async function updateAdminRole(roleId, { permissions }) {
    const res = await fetch(`/admin/roles/${roleId}`, {
        method: 'PUT',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ permissions }),
    });
    return handleResponse(res);
}

export async function assignStaffRole(userId, roleId) {
    const res = await fetch(`/admin/staff/${userId}/role`, {
        method: 'PUT',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ role_id: roleId }),
    });
    return handleResponse(res);
}

// --- 7. Notification Templates & Pages ---
export async function fetchNotificationTemplates() {
    const res = await fetch('/admin/notification-templates', {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

export async function saveNotificationTemplate(payload) {
    const res = await fetch('/admin/notification-templates', {
        method: 'PUT',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify(payload),
    });
    return handleResponse(res);
}

export async function previewNotificationTemplate(payload) {
    const res = await fetch('/admin/notification-templates/preview', {
        method: 'POST',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify(payload),
    });
    return handleResponse(res);
}

export async function resetNotificationTemplate(templateId) {
    const res = await fetch(`/admin/notification-templates/${templateId}`, {
        method: 'DELETE',
        headers: jsonHeaders(),
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

export async function fetchAdminPages(params = {}) {
    const q = new URLSearchParams(params).toString();
    const res = await fetch(`/admin/pages${q ? `?${q}` : ''}`, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

export async function createPageDraft(slug, { titles, bodies }) {
    const res = await fetch(`/admin/pages/${slug}/drafts`, {
        method: 'POST',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ titles, bodies }),
    });
    return handleResponse(res);
}

export async function publishPage(pageId, ownerApproved = true) {
    const res = await fetch(`/admin/pages/${pageId}/publish`, {
        method: 'POST',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ owner_approved: ownerApproved }),
    });
    return handleResponse(res);
}

// --- 8. Users Import & Export ---
export async function importUsersCsv(csvString, dryRun = true) {
    const res = await fetch('/admin/users/import', {
        method: 'POST',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify({ csv: csvString, dry_run: Boolean(dryRun) }),
    });
    return handleResponse(res);
}

export function exportUsersCsvUrl(role = '') {
    return `/admin/users/export${role ? `?role=${role}` : ''}`;
}
