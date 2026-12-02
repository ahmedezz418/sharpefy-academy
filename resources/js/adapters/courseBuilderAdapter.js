function getCsrfToken() {
    if (typeof document === 'undefined') return '';
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function jsonHeaders() {
    return {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': getCsrfToken(),
    };
}

async function handleJson(res) {
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const err = new Error(data.message || `Request failed (${res.status})`);
        err.status = res.status;
        err.data = data;
        throw err;
    }
    return data;
}

export async function fetchBuilderTemplates() {
    const res = await fetch('/admin/course-builder/templates', {
        method: 'GET',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    return handleJson(res);
}

export async function createBuilderDraft(payload) {
    const res = await fetch('/admin/course-builder', {
        method: 'POST',
        credentials: 'same-origin',
        headers: jsonHeaders(),
        body: JSON.stringify(payload),
    });
    return handleJson(res);
}

export async function fetchBuilderProgram(programId) {
    const res = await fetch(`/admin/course-builder/${programId}`, {
        method: 'GET',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    return handleJson(res);
}

export async function autosaveBuilderBasics(programId, payload) {
    const res = await fetch(`/admin/course-builder/${programId}`, {
        method: 'PATCH',
        credentials: 'same-origin',
        headers: jsonHeaders(),
        body: JSON.stringify(payload),
    });
    return handleJson(res);
}

export async function saveBuilderStructure(programId, payload) {
    const res = await fetch(`/admin/course-builder/${programId}/structure`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: jsonHeaders(),
        body: JSON.stringify(payload),
    });
    return handleJson(res);
}

export function saveBuilderLesson(programId, lessonId, formData, onProgress = null) {
    const url = lessonId
        ? `/admin/course-builder/${programId}/lessons/${lessonId}`
        : `/admin/course-builder/${programId}/lessons`;

    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.withCredentials = true;
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('X-CSRF-TOKEN', getCsrfToken());

        if (xhr.upload && typeof onProgress === 'function') {
            xhr.upload.onprogress = (evt) => {
                if (evt.lengthComputable) {
                    onProgress(Math.round((evt.loaded / evt.total) * 100));
                }
            };
        }

        xhr.onload = () => {
            let parsed = {};
            try {
                parsed = JSON.parse(xhr.responseText || '{}');
            } catch {
                // ignore
            }
            if (xhr.status >= 200 && xhr.status < 300) {
                resolve(parsed);
            } else {
                const err = new Error(parsed.message || `Upload failed (${xhr.status})`);
                err.status = xhr.status;
                err.data = parsed;
                reject(err);
            }
        };

        xhr.onerror = () => reject(new Error('Network upload error'));
        xhr.send(formData);
    });
}

export function uploadBuilderCover(programId, revision, file, onProgress = null) {
    const fd = new FormData();
    fd.append('revision', String(revision));
    fd.append('upload', file);

    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', `/admin/course-builder/${programId}/cover`, true);
        xhr.withCredentials = true;
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('X-CSRF-TOKEN', getCsrfToken());

        if (xhr.upload && typeof onProgress === 'function') {
            xhr.upload.onprogress = (evt) => {
                if (evt.lengthComputable) {
                    onProgress(Math.round((evt.loaded / evt.total) * 100));
                }
            };
        }

        xhr.onload = () => {
            let parsed = {};
            try {
                parsed = JSON.parse(xhr.responseText || '{}');
            } catch {
                // ignore
            }
            if (xhr.status >= 200 && xhr.status < 300) {
                resolve(parsed);
            } else {
                const err = new Error(parsed.message || `Cover upload failed (${xhr.status})`);
                err.status = xhr.status;
                err.data = parsed;
                reject(err);
            }
        };

        xhr.onerror = () => reject(new Error('Network error during cover upload'));
        xhr.send(fd);
    });
}

export async function generateBuilderSchedule(programId, payload) {
    const res = await fetch(`/admin/course-builder/${programId}/schedule`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: jsonHeaders(),
        body: JSON.stringify(payload),
    });
    return handleJson(res);
}

export async function saveBuilderPricing(programId, payload) {
    const res = await fetch(`/admin/course-builder/${programId}/pricing`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: jsonHeaders(),
        body: JSON.stringify(payload),
    });
    return handleJson(res);
}

export async function transitionBuilderWorkflow(programId, revision, action) {
    const res = await fetch(`/admin/course-builder/${programId}/transition`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: jsonHeaders(),
        body: JSON.stringify({ revision, action }),
    });
    return handleJson(res);
}

export async function duplicateBuilderCourse(programId) {
    const res = await fetch(`/admin/course-builder/${programId}/duplicate`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: jsonHeaders(),
    });
    return handleJson(res);
}

export async function fetchBuilderPreview(programId) {
    const res = await fetch(`/admin/course-builder/${programId}/preview`, {
        method: 'GET',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    return handleJson(res);
}

/**
 * Spec 009 — WP5 Course Studio Extras & SEO
 * PATCH /admin/course-builder/{program}/extras
 */
export async function saveBuilderExtras(programId, payload) {
    const res = await fetch(`/admin/course-builder/${programId}/extras`, {
        method: 'PATCH',
        credentials: 'same-origin',
        headers: jsonHeaders(),
        body: JSON.stringify(payload),
    });
    return handleJson(res);
}

/**
 * Spec 009 — WP5 Upload additional lesson attachment
 * POST /admin/course-builder/{program}/attachments/{lesson}
 */
export async function uploadLessonAttachment(programId, lessonId, revision, kind, file) {
    const fd = new FormData();
    fd.append('revision', String(revision));
    fd.append('kind', kind);
    fd.append('upload', file);
    const res = await fetch(`/admin/course-builder/${programId}/attachments/${lessonId}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: fd,
    });
    return handleJson(res);
}

/**
 * Spec 009 — WP5 Delete lesson attachment
 * DELETE /admin/course-builder/{program}/attachments/{lesson}/{file}
 */
export async function deleteLessonAttachment(programId, lessonId, fileId, revision) {
    const res = await fetch(`/admin/course-builder/${programId}/attachments/${lessonId}/${fileId}`, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: jsonHeaders(),
        body: JSON.stringify({ revision }),
    });
    return handleJson(res);
}

/**
 * Spec 009 — WP5 Upload share_image or gallery image
 * POST /admin/course-builder/{program}/images
 */
export async function uploadBuilderImage(programId, revision, slot, file) {
    const fd = new FormData();
    fd.append('revision', String(revision));
    fd.append('slot', slot);
    fd.append('upload', file);
    const res = await fetch(`/admin/course-builder/${programId}/images`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: fd,
    });
    return handleJson(res);
}

