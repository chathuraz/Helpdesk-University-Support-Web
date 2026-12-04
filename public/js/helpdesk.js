/**
 * University Helpdesk – public site.
 *
 * POST /api/v1/tickets        submit a new ticket
 * GET  /api/v1/tickets/track  look up a ticket (and its staff replies) by ticket number + email
 */
(() => {
    'use strict';

    const {
        request, escapeHtml, highlightJson, formatDateTime,
        showToast, setButtonLoading, clearFieldErrors, applyFieldErrors,
    } = window.Helpdesk;
    const $ = (id) => document.getElementById(id);

    /* ---------- Submit a ticket (POST) ---------- */

    const ticketForm = $('ticketForm');
    const descriptionInput = $('description');

    const updateFormPreview = () => {
        const length = descriptionInput.value.length;
        $('descriptionCount').textContent = String(length);
        $('descriptionCountWrap').classList.toggle('is-short', length > 0 && length < 20);
        $('payloadPreview').innerHTML = highlightJson(Object.fromEntries(new FormData(ticketForm).entries()));
    };

    ticketForm.addEventListener('input', updateFormPreview);
    ticketForm.addEventListener('change', updateFormPreview);

    ticketForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFieldErrors(ticketForm);
        $('submitSuccess').hidden = true;

        const submitButton = $('submitTicketButton');
        const payload = Object.fromEntries(new FormData(ticketForm).entries());
        setButtonLoading(submitButton, true);

        try {
            const response = await request('/tickets', { method: 'POST', body: payload });
            const ticket = response.data;

            ticketForm.reset();
            updateFormPreview();

            $('submitReference').textContent = ticket.reference;
            $('submitSuccess').hidden = false;
            $('submitSuccess').scrollIntoView({ behavior: 'smooth', block: 'center' });

            $('track_reference').value = ticket.reference;
            $('track_email').value = ticket.requester_email;
        } catch (error) {
            if (error.status === 422) {
                applyFieldErrors(ticketForm, error.payload?.errors);
            }
            showToast(error.message, 'error');
        } finally {
            setButtonLoading(submitButton, false);
        }
    });

    $('resetTicketForm').addEventListener('click', () => {
        ticketForm.reset();
        clearFieldErrors(ticketForm);
        $('submitSuccess').hidden = true;
        updateFormPreview();
    });

    /* ---------- Help topics & FAQs (GET /help-topics, GET /faqs) ---------- */

    const topicGrid = $('topicGrid');
    if (topicGrid) {
        topicGrid.addEventListener('click', (event) => {
            const topic = event.target.closest('.topic[data-category]');
            if (!topic) return;
            const categorySelect = $('category');
            categorySelect.value = topic.dataset.category;
            categorySelect.dispatchEvent(new Event('change', { bubbles: true }));
            $('new-ticket').scrollIntoView({ behavior: 'smooth', block: 'start' });
            setTimeout(() => $('requester_name').focus({ preventScroll: true }), 500);
        });

        request('/help-topics').then(({ data }) => {
            if (!Array.isArray(data) || !data.length) return;
            const existingIcons = Object.fromEntries(
                Array.from(topicGrid.querySelectorAll('.topic[data-category]')).map((el) => [
                    el.dataset.category,
                    el.querySelector('.topic-icon')?.innerHTML ?? '',
                ]),
            );
            topicGrid.innerHTML = data.map((item) => `
                <button class="topic" type="button" data-category="${escapeHtml(item.category)}">
                    <span class="topic-icon">${existingIcons[item.category] ?? ''}</span>
                    <span class="topic-title">${escapeHtml(item.title)}</span>
                    <span class="topic-text">${escapeHtml(item.description)}</span>
                    <span class="topic-link">Start a ticket →</span>
                </button>`).join('');
        }).catch(() => {});
    }

    const faqList = $('faqList');
    if (faqList) {
        request('/faqs').then(({ data }) => {
            if (!Array.isArray(data) || !data.length) return;
            faqList.innerHTML = data.map((faq) => `
                <details class="faq">
                    <summary>${escapeHtml(faq.question)}</summary>
                    <p>${escapeHtml(faq.answer)}</p>
                </details>`).join('');
        }).catch(() => {});
    }

    /* ---------- Track a ticket (GET) ---------- */

    const trackForm = $('trackForm');
    const statusOrder = ['open', 'in_progress', 'resolved', 'closed'];

    const renderTrackResult = (ticket) => {
        $('trackResultTitle').textContent = `${ticket.reference} · ${ticket.subject}`;

        const currentIndex = statusOrder.indexOf(ticket.status);
        $('trackProgress').querySelectorAll('[data-step]').forEach((step) => {
            const index = statusOrder.indexOf(step.dataset.step);
            step.classList.toggle('is-done', index < currentIndex);
            step.classList.toggle('is-current', index === currentIndex);
        });

        $('trackDetails').innerHTML = `
            <table class="detail-table">
                <tbody>
                    <tr><th scope="row">Status</th><td><span class="status-text status-${escapeHtml(ticket.status)}">${escapeHtml(ticket.status_label)}</span></td></tr>
                    <tr><th scope="row">Category</th><td>${escapeHtml(ticket.category_label)}</td></tr>
                    <tr><th scope="row">Priority</th><td>${escapeHtml(ticket.priority_label)}</td></tr>
                    <tr><th scope="row">Submitted</th><td>${escapeHtml(formatDateTime(ticket.created_at))}</td></tr>
                    <tr><th scope="row">Last updated</th><td>${escapeHtml(formatDateTime(ticket.updated_at))}</td></tr>
                    <tr><th scope="row">Resolved</th><td>${escapeHtml(formatDateTime(ticket.resolved_at))}</td></tr>
                    <tr><th scope="row">Description</th><td class="detail-description">${escapeHtml(ticket.description)}</td></tr>
                </tbody>
            </table>
            ${renderReplies(ticket.comments ?? [])}`;
    };

    /** Staff replies returned inside the tracking response (data.comments). */
    const renderReplies = (comments) => `
        <section class="replies replies-public" aria-label="Replies from the helpdesk">
            <h3>Replies from the helpdesk <span class="muted">(${comments.length})</span></h3>
            <ol class="reply-list">
                ${comments.length
                    ? comments.map((comment) => `
                        <li class="reply">
                            <div class="reply-meta"><strong>${escapeHtml(comment.author_name)}</strong><time>${escapeHtml(formatDateTime(comment.created_at))}</time></div>
                            <p>${escapeHtml(comment.body)}</p>
                        </li>`).join('')
                    : '<li class="reply-empty">No replies yet. Our team will respond here once your ticket has been reviewed.</li>'}
            </ol>
        </section>`;

    let lastTracked = null;

    trackForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFieldErrors(trackForm);
        $('trackError').hidden = true;
        $('trackResult').hidden = true;

        const button = $('trackButton');
        const reference = trackForm.elements.reference.value.trim();
        const email = trackForm.elements.email.value.trim();
        const params = new URLSearchParams({ reference, email });
        const path = `/tickets/track?${params.toString()}`;
        setButtonLoading(button, true);

        try {
            const response = await request(path);
            lastTracked = { reference, email };
            renderTrackResult(response.data);
            $('trackRequestUrl').textContent = `/api/v1${path}`;
            $('trackJson').innerHTML = highlightJson(response);
            $('trackResult').hidden = false;
        } catch (error) {
            if (error.status === 422) {
                applyFieldErrors(trackForm, error.payload?.errors);
            } else {
                $('trackErrorText').textContent = error.message;
                $('trackError').hidden = false;
            }
        } finally {
            setButtonLoading(button, false);
        }
    });

    const followUpForm = $('followUpForm');
    if (followUpForm) {
        followUpForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!lastTracked) return;
            clearFieldErrors(followUpForm);

            const button = $('sendFollowUpButton');
            setButtonLoading(button, true);
            try {
                const response = await request('/tickets/follow-ups', {
                    method: 'POST',
                    body: {
                        reference: lastTracked.reference,
                        email: lastTracked.email,
                        body: followUpForm.elements.body.value,
                    },
                });
                followUpForm.reset();
                showToast(response.message || 'Follow-up added.');
                const refreshed = await request(`/tickets/track?${new URLSearchParams(lastTracked).toString()}`);
                renderTrackResult(refreshed.data);
                $('trackJson').innerHTML = highlightJson(refreshed);
            } catch (error) {
                if (error.status === 422) {
                    applyFieldErrors(followUpForm, error.payload?.errors);
                } else {
                    showToast(error.message, 'error');
                }
            } finally {
                setButtonLoading(button, false);
            }
        });
    }

    updateFormPreview();
})();
