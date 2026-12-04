/**
 * University Helpdesk – admin dashboard.
 *
 * GET    /api/v1/tickets         list, search, filter, sort, paginate
 * GET    /api/v1/tickets/stats   counts by status
 * GET    /api/v1/tickets/{id}    ticket details
 * PUT    /api/v1/tickets/{id}    full update (edit form)
 * PATCH  /api/v1/tickets/{id}    partial update (status dropdown)
 * DELETE /api/v1/tickets/{id}    delete
 * GET    /api/v1/tickets/{id}/comments   list staff replies (nested resource)
 * POST   /api/v1/tickets/{id}/comments   add a staff reply
 *
 * These endpoints are protected by the admin session; a 401/419 sends the user back to the login page.
 */
(() => {
    'use strict';

    const Helpdesk = window.Helpdesk;
    const {
        escapeHtml, highlightJson, comment, formatDateTime, formatRelative,
        showToast, setButtonLoading, clearFieldErrors, applyFieldErrors,
    } = Helpdesk;
    const $ = (id) => document.getElementById(id);

    const ticketRows = $('ticketRows');
    const tableWrap = $('tableWrap');
    const emptyState = $('emptyState');
    const listError = $('listError');
    const ticketDialog = $('ticketDialog');
    const deleteDialog = $('deleteDialog');
    const editTicketForm = $('editTicketForm');
    const ticketDetailsView = $('ticketDetailsView');
    const ticketViewPane = $('ticketViewPane');
    const replyForm = $('replyForm');
    const replyList = $('replyList');
    const ticketDetailActions = $('ticketDetailActions');
    const activityLog = $('activityLog');

    const searchInput = $('ticketSearch');
    const categoryFilter = $('categoryFilter');
    const priorityFilter = $('priorityFilter');
    const sortSelect = $('sortSelect');
    const statusTabs = document.querySelectorAll('.status-tab');
    const statusOptions = [...$('edit_status').options].map((option) => ({ value: option.value, label: option.textContent.trim() }));
    const defaultFilters = { search: '', status: '', category: '', priority: '', sort: 'created_at', direction: 'desc' };

    const state = {
        page: 1,
        lastPage: 1,
        perPage: 10,
        tickets: new Map(),
        selectedTicket: null,
        ticketToDelete: null,
        flashTicketId: null,
        filters: { ...defaultFilters },
        log: [],
        selectedLogId: null,
        inspectorPane: 'response',
    };

    let searchTimer = null;
    let logSequence = 0;

    /** Admin requests: same REST client, but an expired session returns the user to the login page. */
    const request = async (path, options) => {
        try {
            return await Helpdesk.request(path, options);
        } catch (error) {
            if (error.status === 401 || error.status === 419) {
                window.location.href = '/admin/login';
            }
            throw error;
        }
    };

    /* ---------- Service activity console ---------- */

    const timeFormatter = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    const statusClass = (status) => `status-${String(status).charAt(0)}xx`;

    const renderLog = () => {
        if (state.log.length === 0) {
            activityLog.innerHTML = '<li class="activity-empty">Waiting for the next request…</li>';
            return;
        }

        activityLog.innerHTML = state.log.map((entry) => `
            <li class="activity-item ${entry.id === state.selectedLogId ? 'is-selected' : ''}">
                <button type="button" data-log-id="${entry.id}">
                    <span class="method method-${entry.method.toLowerCase()}">${entry.method}</span>
                    <span class="activity-path">${escapeHtml(entry.url)}</span>
                    <span class="activity-meta">
                        <span class="status-code ${statusClass(entry.status)}">${entry.status}</span>
                        <time>${escapeHtml(timeFormatter.format(entry.time))}</time>
                    </span>
                </button>
            </li>`).join('');
    };

    const renderInspector = () => {
        const entry = state.log.find((item) => item.id === state.selectedLogId);
        const statusNode = $('inspectorStatus');
        const meta = $('inspectorMeta');
        const body = $('inspectorBody');

        document.querySelectorAll('.inspector-tab').forEach((tab) => {
            const active = tab.dataset.pane === state.inspectorPane;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
        });

        if (!entry) {
            $('inspectorLine').innerHTML = '<span class="method method-get">GET</span><code>Select a request</code>';
            statusNode.hidden = true;
            meta.textContent = 'Headers and JSON bodies appear here.';
            body.innerHTML = comment('No request selected');
            return;
        }

        $('inspectorLine').innerHTML = `<span class="method method-${entry.method.toLowerCase()}">${entry.method}</span><code>${escapeHtml(entry.url)}</code>`;
        statusNode.hidden = false;
        statusNode.className = `http-status ${statusClass(entry.status)}`;
        statusNode.textContent = `${entry.status} ${entry.statusText}`;

        if (state.inspectorPane === 'request') {
            const headerLines = Object.entries(entry.requestHeaders).map(([key, value]) => `${key}: ${key === 'X-CSRF-TOKEN' ? `${value.slice(0, 8)}…` : value}`);
            meta.textContent = [`${entry.method} ${entry.url} HTTP/1.1`, ...headerLines].join('\n');
            body.innerHTML = entry.requestBody !== null
                ? highlightJson(entry.requestBody)
                : comment(`${entry.method} request has no body; parameters are sent in the URL`);
            return;
        }

        meta.textContent = [
            `HTTP/1.1 ${entry.status} ${entry.statusText}`,
            `Content-Type: ${entry.contentType || '(none)'}`,
            `Response time: ${entry.duration} ms`,
        ].join('\n');
        body.innerHTML = entry.responseBody !== null
            ? highlightJson(entry.responseBody)
            : comment(entry.status === 204 ? '204 No Content: the ticket was deleted and the body is empty' : 'Empty response body');
    };

    Helpdesk.onExchange((exchange) => {
        const entry = { ...exchange, id: ++logSequence };
        state.log.unshift(entry);
        state.log.length = Math.min(state.log.length, 30);
        state.selectedLogId = entry.id;
        renderLog();
        renderInspector();
    });

    activityLog.addEventListener('click', (event) => {
        const button = event.target.closest('[data-log-id]');
        if (button) {
            state.selectedLogId = Number(button.dataset.logId);
            renderLog();
            renderInspector();
        }
    });

    document.querySelectorAll('.inspector-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
            state.inspectorPane = tab.dataset.pane;
            renderInspector();
        });
    });

    $('clearActivity').addEventListener('click', () => {
        state.log = [];
        state.selectedLogId = null;
        renderLog();
        renderInspector();
    });

    /* ---------- Stats ---------- */

    const updateStats = async () => {
        const { data } = await request('/tickets/stats');

        document.querySelectorAll('[data-count-for]').forEach((node) => {
            node.textContent = data[node.dataset.countFor] ?? 0;
        });

        const urgentCount = data.urgent_open;
        $('urgentAlert').hidden = urgentCount === 0;
        $('urgentAlertText').textContent = `${urgentCount} urgent ${urgentCount === 1 ? 'ticket is' : 'tickets are'} still waiting to be resolved.`;
    };

    /* ---------- Ticket list (GET) ---------- */

    const buildTicketsPath = () => {
        const params = new URLSearchParams({
            page: String(state.page),
            per_page: String(state.perPage),
            sort: state.filters.sort,
            direction: state.filters.direction,
        });

        ['search', 'status', 'category', 'priority'].forEach((key) => {
            if (state.filters[key]) {
                params.set(key, state.filters[key]);
            }
        });

        return `/tickets?${params.toString()}`;
    };

    const priorityLabel = (ticket) => `<span class="priority-${escapeHtml(ticket.priority)}">${escapeHtml(ticket.priority_label)}</span>`;
    const statusLabel = (ticket) => `<span class="status-text status-${escapeHtml(ticket.status)}">${escapeHtml(ticket.status_label)}</span>`;

    const statusSelect = (ticket) => `
        <label class="sr-only" for="status-${ticket.id}">Change status of ${escapeHtml(ticket.reference)}</label>
        <select class="status-select status-${escapeHtml(ticket.status)}" id="status-${ticket.id}" data-ticket-id="${ticket.id}">
            ${statusOptions.map((option) => `<option value="${option.value}" ${option.value === ticket.status ? 'selected' : ''}>${escapeHtml(option.label)}</option>`).join('')}
        </select>`;

    const renderTickets = (tickets) => {
        ticketRows.innerHTML = tickets.map((ticket) => `
            <tr class="${String(ticket.id) === String(state.flashTicketId) ? 'row-flash' : ''}">
                <td data-label="Ticket No."><button class="reference" type="button" data-action="view-ticket" data-ticket-id="${ticket.id}">${escapeHtml(ticket.reference)}</button></td>
                <td data-label="Subject" class="subject">${escapeHtml(ticket.subject)}${ticket.comments_count ? `<small class="reply-count">${ticket.comments_count} ${ticket.comments_count === 1 ? 'reply' : 'replies'}</small>` : ''}</td>
                <td data-label="Requester" class="requester"><span>${escapeHtml(ticket.requester_name)}<small>${escapeHtml(ticket.requester_email)}</small></span></td>
                <td data-label="Category">${escapeHtml(ticket.category_label)}</td>
                <td data-label="Priority">${priorityLabel(ticket)}</td>
                <td data-label="Status">${statusSelect(ticket)}</td>
                <td data-label="Date Received" class="nowrap" title="${escapeHtml(formatRelative(ticket.created_at))}">${escapeHtml(formatDateTime(ticket.created_at))}</td>
                <td data-label="">
                    <div class="row-actions">
                        <button class="btn btn-outline btn-sm" type="button" data-action="view-ticket" data-ticket-id="${ticket.id}" aria-label="View ${escapeHtml(ticket.reference)}">View</button>
                        <button class="btn btn-outline btn-sm" type="button" data-action="edit-ticket" data-ticket-id="${ticket.id}" aria-label="Edit ${escapeHtml(ticket.reference)}">Edit</button>
                        <button class="btn btn-danger-outline btn-sm" type="button" data-action="delete-ticket" data-ticket-id="${ticket.id}" aria-label="Delete ${escapeHtml(ticket.reference)}">Delete</button>
                    </div>
                </td>
            </tr>`).join('');

        state.flashTicketId = null;
    };

    const refreshTickets = async () => {
        tableWrap.setAttribute('aria-busy', 'true');
        listError.hidden = true;

        try {
            const { data: tickets, meta } = await request(buildTicketsPath());

            state.tickets = new Map(tickets.map((ticket) => [String(ticket.id), ticket]));
            state.lastPage = meta.last_page || 1;

            $('resultSummary').innerHTML = meta.total
                ? `Showing <strong>${meta.from}–${meta.to}</strong> of <strong>${meta.total}</strong> tickets`
                : 'No tickets found';
            $('pageSummary').textContent = `Page ${meta.current_page} of ${meta.last_page}`;
            $('previousPage').disabled = meta.current_page <= 1;
            $('nextPage').disabled = meta.current_page >= meta.last_page;

            tableWrap.hidden = tickets.length === 0;
            emptyState.hidden = tickets.length !== 0;

            if (tickets.length) {
                renderTickets(tickets);
            }
        } catch (error) {
            tableWrap.hidden = true;
            emptyState.hidden = true;
            $('listErrorMessage').textContent = error.message;
            listError.hidden = false;
            $('resultSummary').textContent = 'Unable to load tickets';
            $('pageSummary').textContent = '';
        } finally {
            tableWrap.setAttribute('aria-busy', 'false');
        }
    };

    const refreshAll = () => Promise.all([updateStats(), refreshTickets()]);

    /* ---------- Filters ---------- */

    const syncControlsFromState = () => {
        searchInput.value = state.filters.search;
        categoryFilter.value = state.filters.category;
        priorityFilter.value = state.filters.priority;
        sortSelect.value = `${state.filters.sort}:${state.filters.direction}`;
        statusTabs.forEach((tab) => {
            const active = tab.dataset.status === state.filters.status;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
        });
    };

    const applyFilters = () => {
        const [sort, direction] = sortSelect.value.split(':');
        Object.assign(state.filters, {
            search: searchInput.value.trim(),
            category: categoryFilter.value,
            priority: priorityFilter.value,
            sort,
            direction,
        });
        state.page = 1;
        refreshTickets();
    };

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(applyFilters, 300);
    });

    [categoryFilter, priorityFilter, sortSelect].forEach((control) => control.addEventListener('change', applyFilters));

    statusTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            state.filters.status = tab.dataset.status;
            syncControlsFromState();
            state.page = 1;
            refreshTickets();
        });
    });

    const clearFilters = () => {
        state.filters = { ...defaultFilters };
        syncControlsFromState();
        state.page = 1;
        refreshTickets();
    };

    $('clearFilters').addEventListener('click', clearFilters);
    document.querySelector('[data-action="clear-filters"]').addEventListener('click', clearFilters);
    $('retryTickets').addEventListener('click', refreshAll);

    $('previousPage').addEventListener('click', () => {
        if (state.page > 1) {
            state.page -= 1;
            refreshTickets();
        }
    });

    $('nextPage').addEventListener('click', () => {
        if (state.page < state.lastPage) {
            state.page += 1;
            refreshTickets();
        }
    });

    /* ---------- Inline status change (PATCH) ---------- */

    ticketRows.addEventListener('change', async (event) => {
        const select = event.target.closest('.status-select');
        if (!select) {
            return;
        }

        const previousStatus = state.tickets.get(select.dataset.ticketId)?.status;
        select.disabled = true;

        try {
            const response = await request(`/tickets/${select.dataset.ticketId}`, {
                method: 'PATCH',
                body: { status: select.value },
            });
            state.flashTicketId = response.data.id;
            await refreshAll();
            showToast(`${response.data.reference} marked as ${response.data.status_label.toLowerCase()}.`);
        } catch (error) {
            select.value = previousStatus ?? select.value;
            select.disabled = false;
            showToast(error.message, 'error');
        }
    });

    /* ---------- Dialogs ---------- */

    const openDialog = (dialog) => {
        if (!dialog.open) {
            dialog.showModal();
        }
    };

    const closeDialog = (dialog) => {
        if (dialog?.open) {
            dialog.close();
        }
    };

    document.querySelectorAll('[data-action="close-dialog"]').forEach((button) => {
        button.addEventListener('click', (event) => closeDialog(event.currentTarget.closest('dialog')));
    });

    [ticketDialog, deleteDialog].forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                closeDialog(dialog);
            }
        });
    });

    const renderTicketDetails = (ticket) => {
        $('ticketDialogEyebrow').textContent = ticket.reference;
        $('ticketDialogTitle').textContent = ticket.subject;
        ticketDetailsView.innerHTML = `
            <table class="detail-table">
                <tbody>
                    <tr><th scope="row">Status</th><td>${statusLabel(ticket)}</td></tr>
                    <tr><th scope="row">Priority</th><td>${priorityLabel(ticket)}</td></tr>
                    <tr><th scope="row">Category</th><td>${escapeHtml(ticket.category_label)}</td></tr>
                    <tr><th scope="row">Requester</th><td>${escapeHtml(ticket.requester_name)} (<a href="mailto:${escapeHtml(ticket.requester_email)}">${escapeHtml(ticket.requester_email)}</a>)</td></tr>
                    <tr><th scope="row">Date received</th><td>${escapeHtml(formatDateTime(ticket.created_at))}</td></tr>
                    <tr><th scope="row">Last updated</th><td>${escapeHtml(formatDateTime(ticket.updated_at))}</td></tr>
                    <tr><th scope="row">Date resolved</th><td>${escapeHtml(formatDateTime(ticket.resolved_at))}</td></tr>
                    <tr><th scope="row">Description</th><td class="detail-description">${escapeHtml(ticket.description)}</td></tr>
                </tbody>
            </table>`;
    };

    const fillEditForm = (ticket) => {
        ['requester_name', 'requester_email', 'category', 'priority', 'status', 'subject', 'description'].forEach((field) => {
            editTicketForm.elements[field].value = ticket[field];
        });
    };

    /* ---------- Staff replies (nested resource: /tickets/{id}/comments) ---------- */

    const renderReplies = (comments) => {
        $('replyCount').textContent = `(${comments.length})`;
        replyList.innerHTML = comments.length
            ? comments.map((comment) => `
                <li class="reply">
                    <div class="reply-meta"><strong>${escapeHtml(comment.author_name)}</strong><time>${escapeHtml(formatDateTime(comment.created_at))}</time></div>
                    <p>${escapeHtml(comment.body)}</p>
                </li>`).join('')
            : '<li class="reply-empty">No replies yet. Write the first reply below.</li>';
    };

    const loadReplies = async (ticketId) => {
        replyList.innerHTML = '<li class="reply-empty">Loading replies…</li>';
        try {
            const { data } = await request(`/tickets/${ticketId}/comments`);
            renderReplies(data);
        } catch (error) {
            replyList.innerHTML = `<li class="reply-empty">${escapeHtml(error.message)}</li>`;
        }
    };

    const eventList = $('eventList');
    const assigneeSelect = $('ticketAssignee');

    const loadStaff = async () => {
        if (!assigneeSelect) return;
        try {
            const { data } = await request('/staff');
            const options = ['<option value="">Unassigned</option>']
                .concat((data ?? []).map((member) => `<option value="${escapeHtml(member.id)}">${escapeHtml(member.name)}</option>`));
            assigneeSelect.innerHTML = options.join('');
            if (state.selectedTicket) {
                assigneeSelect.value = state.selectedTicket.assigned_to ? String(state.selectedTicket.assigned_to) : '';
            }
        } catch {
            // Leave default option if staff list fails to load.
        }
    };

    const loadEvents = async (ticketId) => {
        if (!eventList) return;
        eventList.innerHTML = '<li class="reply-empty">Loading history…</li>';
        try {
            const { data } = await request(`/tickets/${ticketId}/events`);
            eventList.innerHTML = data.length
                ? data.map((ev) => `
                    <li class="reply">
                        <div class="reply-meta"><strong>${escapeHtml(ev.actor_name)}</strong><time>${escapeHtml(formatDateTime(ev.created_at))}</time></div>
                        <p>${escapeHtml(ev.description)}</p>
                    </li>`).join('')
                : '<li class="reply-empty">No history recorded yet.</li>';
        } catch (error) {
            eventList.innerHTML = `<li class="reply-empty">${escapeHtml(error.message)}</li>`;
        }
    };

    if (assigneeSelect) {
        assigneeSelect.addEventListener('change', async () => {
            if (!state.selectedTicket) return;
            const value = assigneeSelect.value ? Number(assigneeSelect.value) : null;
            assigneeSelect.disabled = true;
            try {
                const response = await request(`/tickets/${state.selectedTicket.id}`, {
                    method: 'PATCH',
                    body: { assigned_to: value },
                });
                state.selectedTicket = response.data;
                await loadEvents(state.selectedTicket.id);
                refreshTickets();
                showToast(`${state.selectedTicket.reference}: Assignment updated.`);
            } catch (error) {
                assigneeSelect.value = state.selectedTicket.assigned_to ? String(state.selectedTicket.assigned_to) : '';
                showToast(error.message, 'error');
            } finally {
                assigneeSelect.disabled = false;
            }
        });
    }

    replyForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!state.selectedTicket) {
            return;
        }

        clearFieldErrors(replyForm);
        const button = $('sendReplyButton');
        setButtonLoading(button, true);

        try {
            const response = await request(`/tickets/${state.selectedTicket.id}/comments`, {
                method: 'POST',
                body: { body: replyForm.elements.body.value },
            });
            replyForm.reset();
            await loadReplies(state.selectedTicket.id);
            loadEvents(state.selectedTicket.id);
            state.flashTicketId = state.selectedTicket.id;
            refreshTickets();
            showToast(`${state.selectedTicket.reference}: ${response.message}`);
        } catch (error) {
            if (error.status === 422) {
                applyFieldErrors(replyForm, error.payload?.errors);
            } else {
                showToast(error.message, 'error');
            }
        } finally {
            setButtonLoading(button, false);
        }
    });

    const showTicketView = () => {
        ticketViewPane.hidden = false;
        ticketDetailActions.hidden = false;
        editTicketForm.hidden = true;
        clearFieldErrors(editTicketForm);
        $('editFormError').hidden = true;
    };

    const showTicketEdit = () => {
        fillEditForm(state.selectedTicket);
        ticketViewPane.hidden = true;
        ticketDetailActions.hidden = true;
        editTicketForm.hidden = false;
        editTicketForm.elements.subject.focus();
    };

    const openTicketDialog = async (ticketId, editMode = false) => {
        try {
            const { data } = await request(`/tickets/${ticketId}`);
            state.selectedTicket = data;
            renderTicketDetails(data);
            replyForm.reset();
            clearFieldErrors(replyForm);
            showTicketView();
            openDialog(ticketDialog);
            if (assigneeSelect) {
                assigneeSelect.value = data.assigned_to ? String(data.assigned_to) : '';
            }
            loadReplies(ticketId);
            loadEvents(ticketId);

            if (editMode) {
                showTicketEdit();
            }
        } catch (error) {
            showToast(error.message, 'error');
        }
    };

    const confirmDelete = (ticketId, reference) => {
        state.ticketToDelete = ticketId;
        $('deleteDialogText').textContent = `${reference} will be permanently deleted. This action cannot be undone.`;
        openDialog(deleteDialog);
    };

    ticketRows.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) {
            return;
        }

        const { ticketId, action } = button.dataset;

        if (action === 'view-ticket') {
            openTicketDialog(ticketId);
        } else if (action === 'edit-ticket') {
            openTicketDialog(ticketId, true);
        } else if (action === 'delete-ticket') {
            confirmDelete(ticketId, state.tickets.get(String(ticketId))?.reference ?? `Ticket #${ticketId}`);
        }
    });

    $('editSelectedTicket').addEventListener('click', () => {
        if (state.selectedTicket) {
            showTicketEdit();
        }
    });

    $('cancelEdit').addEventListener('click', showTicketView);

    /* ---------- Update ticket (PUT) ---------- */

    editTicketForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!state.selectedTicket) {
            return;
        }

        clearFieldErrors(editTicketForm);
        $('editFormError').hidden = true;
        const saveButton = $('saveEditButton');
        setButtonLoading(saveButton, true);

        try {
            const response = await request(`/tickets/${state.selectedTicket.id}`, {
                method: 'PUT',
                body: Object.fromEntries(new FormData(editTicketForm).entries()),
            });
            state.selectedTicket = response.data;
            state.flashTicketId = response.data.id;
            renderTicketDetails(response.data);
            showTicketView();
            await refreshAll();
            showToast(`${response.data.reference}: ${response.message}`);
        } catch (error) {
            if (error.status === 422) {
                applyFieldErrors(editTicketForm, error.payload?.errors);
            }
            $('editFormError').textContent = error.message;
            $('editFormError').hidden = false;
        } finally {
            setButtonLoading(saveButton, false);
        }
    });

    /* ---------- Delete ticket (DELETE) ---------- */

    $('deleteSelectedTicket').addEventListener('click', () => {
        if (state.selectedTicket) {
            confirmDelete(state.selectedTicket.id, state.selectedTicket.reference);
        }
    });

    $('confirmDeleteButton').addEventListener('click', async () => {
        if (!state.ticketToDelete) {
            return;
        }

        const button = $('confirmDeleteButton');
        setButtonLoading(button, true);

        try {
            await request(`/tickets/${state.ticketToDelete}`, { method: 'DELETE' });
            closeDialog(deleteDialog);
            if (String(state.selectedTicket?.id) === String(state.ticketToDelete)) {
                closeDialog(ticketDialog);
            }
            state.ticketToDelete = null;

            if (state.tickets.size === 1 && state.page > 1) {
                state.page -= 1;
            }
            await refreshAll();
            showToast('Ticket deleted successfully.');
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            setButtonLoading(button, false);
        }
    });

    loadStaff();
    refreshAll().catch((error) => showToast(error.message || 'Unable to load the dashboard.', 'error'));
})();
