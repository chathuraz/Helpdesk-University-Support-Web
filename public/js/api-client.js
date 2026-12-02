/**
 * University Helpdesk – shared REST client and UI helpers.
 *
 * request() is the single place where the browser talks to the Laravel JSON web service
 * at /api/v1. It uses the Fetch API, sends/receives JSON, attaches the CSRF token for
 * state-changing requests, and reports every request/response pair to any listeners
 * (the admin "Service activity" console subscribes to these).
 */
window.Helpdesk = (() => {
    'use strict';

    const apiBase = '/api/v1';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const exchangeListeners = [];
    const statusTexts = { 200: 'OK', 201: 'Created', 204: 'No Content', 401: 'Unauthorized', 404: 'Not Found', 419: 'Page Expired', 422: 'Unprocessable Content', 429: 'Too Many Requests', 500: 'Server Error' };

    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    /** Pretty-prints a value as JSON and wraps tokens in spans for syntax colouring. */
    const highlightJson = (value) => escapeHtml(JSON.stringify(value, null, 2)).replace(
        /(&quot;(?:\\.|[^\\&]|&(?!quot;))*?&quot;)(\s*:)?|\b(true|false)\b|\bnull\b|-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?/g,
        (match, string, colon, bool) => {
            if (string) {
                return colon ? `<span class="json-key">${string}</span>${colon}` : `<span class="json-string">${string}</span>`;
            }
            if (bool) {
                return `<span class="json-boolean">${match}</span>`;
            }
            if (match === 'null') {
                return '<span class="json-null">null</span>';
            }

            return `<span class="json-number">${match}</span>`;
        },
    );

    const comment = (text) => `<span class="json-comment">// ${escapeHtml(text)}</span>`;

    const dateTimeFormatter = new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    const relativeFormatter = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });

    const formatDateTime = (iso) => (iso ? dateTimeFormatter.format(new Date(iso)) : '—');

    const formatRelative = (iso) => {
        const seconds = Math.round((new Date(iso).getTime() - Date.now()) / 1000);
        const units = [['year', 31536000], ['month', 2592000], ['day', 86400], ['hour', 3600], ['minute', 60]];

        for (const [unit, size] of units) {
            if (Math.abs(seconds) >= size) {
                return relativeFormatter.format(Math.round(seconds / size), unit);
            }
        }

        return 'just now';
    };

    /* ---------- Feedback ---------- */

    const toast = document.getElementById('toast');
    let toastTimer = null;

    const showToast = (message, type = 'success') => {
        toast.classList.toggle('is-error', type === 'error');
        document.getElementById('toastMessage').textContent = message;
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toast.hidden = true; }, 4500);
    };

    document.getElementById('dismissToast').addEventListener('click', () => { toast.hidden = true; });

    const setButtonLoading = (button, loading) => {
        button.classList.toggle('is-loading', loading);
        button.disabled = loading;
    };

    const clearFieldErrors = (form) => {
        form.querySelectorAll('.field-error').forEach((node) => { node.textContent = ''; });
        form.querySelectorAll('[data-invalid]').forEach((node) => node.removeAttribute('data-invalid'));
    };

    /** Shows Laravel's 422 validation messages next to the matching form fields. */
    const applyFieldErrors = (form, errors) => {
        let firstInvalid = null;

        Object.entries(errors || {}).forEach(([field, messages]) => {
            const errorNode = form.querySelector(`[data-error-for="${field}"]`);
            const input = form.querySelector(`[name="${field}"]`);

            if (errorNode) {
                errorNode.textContent = Array.isArray(messages) ? messages[0] : String(messages);
            }
            if (input) {
                input.setAttribute('data-invalid', 'true');
                firstInvalid ??= input;
            }
        });

        firstInvalid?.focus();
    };

    /* ---------- HTTP ---------- */

    const getErrorMessage = (payload, fallback) => {
        const firstError = payload?.errors ? Object.values(payload.errors).flat()[0] : null;

        return firstError || payload?.message || fallback;
    };

    /**
     * Sends an HTTP request to the JSON API and resolves with the decoded JSON body.
     * Rejects with an Error carrying `status` and `payload` for non-2xx responses.
     *
     * @param {string} path   Path relative to /api/v1, e.g. "/tickets?page=1"
     * @param {{method?: string, body?: object|null}} options
     */
    const request = async (path, { method = 'GET', body = null } = {}) => {
        const headers = { Accept: 'application/json' };

        if (method !== 'GET') {
            headers['X-CSRF-TOKEN'] = csrfToken;
        }
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
        }

        const url = `${apiBase}${path}`;
        const startedAt = performance.now();
        let response;

        try {
            response = await fetch(url, {
                method,
                headers,
                body: body !== null ? JSON.stringify(body) : null,
                credentials: 'same-origin',
            });
        } catch {
            const error = new Error('Network error: the web service could not be reached.');
            error.status = 0;
            throw error;
        }

        const contentType = response.headers.get('content-type') || '';
        const payload = contentType.includes('application/json') ? await response.json() : null;

        const exchange = {
            method,
            url,
            requestHeaders: headers,
            requestBody: body,
            status: response.status,
            statusText: response.statusText || statusTexts[response.status] || '',
            contentType,
            responseBody: payload,
            duration: Math.round(performance.now() - startedAt),
            time: new Date(),
        };
        exchangeListeners.forEach((listener) => listener(exchange));

        if (!response.ok) {
            const error = new Error(getErrorMessage(payload, 'The request could not be completed.'));
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return payload;
    };

    const onExchange = (listener) => exchangeListeners.push(listener);

    return {
        request,
        onExchange,
        escapeHtml,
        highlightJson,
        comment,
        formatDateTime,
        formatRelative,
        showToast,
        setButtonLoading,
        clearFieldErrors,
        applyFieldErrors,
    };
})();
