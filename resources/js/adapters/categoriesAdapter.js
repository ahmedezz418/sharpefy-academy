/**
 * Spec 009 — WP6 Categories Adapter
 * Connects the Admin Category Manager & Course Studio Category Picker to:
 * - GET    /admin/categories
 * - POST   /admin/categories
 * - PUT    /admin/categories/{category}
 * - POST   /admin/categories/reorder
 * - DELETE /admin/categories/{category}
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
    if (res.status === 204) return { deleted: true };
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
 * Fetch the full category tree from GET /admin/categories
 */
export async function fetchCategoryTree() {
    const res = await fetch('/admin/categories', {
        method: 'GET',
        headers: jsonHeaders(),
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

/**
 * Flatten a category tree into a flat list with depth indicator for dropdowns
 */
export function flattenCategoryTree(tree = [], depth = 0, out = []) {
    for (const node of tree || []) {
        out.push({ ...node, depth });
        if (Array.isArray(node.children) && node.children.length > 0) {
            flattenCategoryTree(node.children, depth + 1, out);
        }
    }
    return out;
}

/**
 * Create or update a category. Uses FormData if an image file is attached,
 * otherwise sends JSON.
 */
export async function saveCategory(payload, categoryId = null) {
    const hasFile = typeof File !== 'undefined' && payload.image instanceof File;
    const url = categoryId ? `/admin/categories/${categoryId}` : '/admin/categories';

    if (hasFile) {
        const fd = new FormData();
        if (categoryId) fd.append('_method', 'PUT');
        fd.append('slug', payload.slug || '');
        for (const loc of ['ar', 'en', 'fr']) {
            fd.append(`names[${loc}]`, payload.names?.[loc] || '');
            fd.append(`descriptions[${loc}]`, payload.descriptions?.[loc] || '');
        }
        if (payload.parent_id) fd.append('parent_id', String(payload.parent_id));
        if (payload.icon_key) fd.append('icon_key', payload.icon_key);
        if (payload.colour) fd.append('colour', payload.colour);
        fd.append('active', payload.active ? '1' : '0');
        fd.append('show_on_home', payload.show_on_home ? '1' : '0');
        fd.append('featured', payload.featured ? '1' : '0');
        fd.append('image', payload.image);

        const res = await fetch(url, {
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

    const body = {
        slug: payload.slug,
        names: {
            ar: payload.names?.ar || '',
            en: payload.names?.en || '',
            fr: payload.names?.fr || '',
        },
        descriptions: {
            ar: payload.descriptions?.ar || '',
            en: payload.descriptions?.en || '',
            fr: payload.descriptions?.fr || '',
        },
        parent_id: payload.parent_id || null,
        icon_key: payload.icon_key || null,
        colour: payload.colour || null,
        active: Boolean(payload.active),
        show_on_home: Boolean(payload.show_on_home),
        featured: Boolean(payload.featured),
    };

    const res = await fetch(url, {
        method: categoryId ? 'PUT' : 'POST',
        headers: jsonHeaders(),
        body: JSON.stringify(body),
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

/**
 * Reorder sibling categories sharing the same parent_id
 */
export async function reorderCategories(ids) {
    const res = await fetch('/admin/categories/reorder', {
        method: 'POST',
        headers: jsonHeaders(),
        body: JSON.stringify({ ids }),
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

/**
 * Delete a category (fails with 422 if category has courses or child categories)
 */
export async function deleteCategory(categoryId) {
    const res = await fetch(`/admin/categories/${categoryId}`, {
        method: 'DELETE',
        headers: jsonHeaders(),
        credentials: 'same-origin',
    });
    return handleResponse(res);
}

