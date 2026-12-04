@extends('layouts.helpdesk')

@section('title', 'Admin Dashboard · University Helpdesk')

@section('nav')
    <a href="#tickets">Ticket Queue</a>
    <a href="#service-activity">API Console</a>
    <a href="{{ route('api.docs') }}" target="_blank" rel="noopener">API Docs</a>
    <a href="{{ route('helpdesk') }}" target="_blank" rel="noopener">View Site</a>
    <form method="POST" action="{{ route('admin.logout') }}" class="nav-form">
        @csrf
        <span class="nav-user">{{ auth()->user()->name }}</span>
        <button class="btn btn-outline btn-sm" type="submit">Log Out</button>
    </form>
@endsection

@section('content')
    <section class="content-section" aria-labelledby="dashboard-title">
        <div class="section-head">
            <h1 id="dashboard-title" class="page-title">Admin Dashboard</h1>
            <p class="muted">Welcome back, {{ auth()->user()->name }}. Review, update and resolve support tickets.</p>
        </div>

        <div class="summary-grid" aria-live="polite">
            <div class="summary-item"><span>Total tickets</span><strong data-count-for="total">–</strong></div>
            <div class="summary-item"><span>Open</span><strong data-count-for="open">–</strong></div>
            <div class="summary-item"><span>In progress</span><strong data-count-for="in_progress">–</strong></div>
            <div class="summary-item"><span>Resolved</span><strong data-count-for="resolved">–</strong></div>
            <div class="summary-item"><span>Closed</span><strong data-count-for="closed">–</strong></div>
        </div>
    </section>

    <section class="content-section content-section-alt" id="tickets" aria-labelledby="tickets-title">
        <div class="section-head">
            <h2 id="tickets-title">Ticket Queue</h2>
            <p id="resultSummary" class="muted" aria-live="polite">Loading tickets…</p>
        </div>

        <div class="alert alert-danger" id="urgentAlert" role="status" hidden>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 21h20L12 3Z"/><path d="M12 10v5M12 18h.01"/></svg>
            <span id="urgentAlertText"></span>
        </div>

        <ul class="tabs" role="tablist" aria-label="Filter by status">
            <li><button class="status-tab is-active" type="button" role="tab" aria-selected="true" data-status="">All <span class="tab-count">(<span data-count-for="total">0</span>)</span></button></li>
            @foreach ($statuses as $status)
                <li><button class="status-tab" type="button" role="tab" aria-selected="false" data-status="{{ $status->value }}">{{ $status->label() }} <span class="tab-count">(<span data-count-for="{{ $status->value }}">0</span>)</span></button></li>
            @endforeach
        </ul>

        <div class="toolbar">
            <div class="search-field">
                <label class="sr-only" for="ticketSearch">Search tickets</label>
                <input id="ticketSearch" type="search" placeholder="Search by name, email, subject or ticket number" maxlength="150" autocomplete="off">
            </div>
            <label class="sr-only" for="categoryFilter">Category</label>
            <select id="categoryFilter">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->value }}">{{ $category->label() }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="priorityFilter">Priority</label>
            <select id="priorityFilter">
                <option value="">All priorities</option>
                @foreach ($priorities as $priority)
                    <option value="{{ $priority->value }}">{{ $priority->label() }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="sortSelect">Sort</label>
            <select id="sortSelect">
                <option value="created_at:desc">Newest first</option>
                <option value="created_at:asc">Oldest first</option>
                <option value="updated_at:desc">Recently updated</option>
                <option value="subject:asc">Subject A–Z</option>
            </select>
            <button class="btn btn-outline btn-sm" id="clearFilters" type="button">Reset</button>
        </div>

        <div class="table-wrap" id="tableWrap" aria-busy="true">
            <table class="table ticket-table">
                <thead>
                    <tr>
                        <th scope="col">Ticket No.</th>
                        <th scope="col">Subject</th>
                        <th scope="col">Requester</th>
                        <th scope="col">Category</th>
                        <th scope="col">Priority</th>
                        <th scope="col">Status</th>
                        <th scope="col">Date Received</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody id="ticketRows">
                    <tr><td colspan="8" class="muted">Loading tickets…</td></tr>
                </tbody>
            </table>
        </div>

        <div class="empty-state" id="emptyState" hidden>
            <p>No tickets match your search.</p>
            <button class="btn btn-outline btn-sm" type="button" data-action="clear-filters">Reset filters</button>
        </div>

        <div class="alert alert-danger" id="listError" hidden>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 21h20L12 3Z"/><path d="M12 10v5M12 18h.01"/></svg>
            <span id="listErrorMessage">Unable to load tickets.</span>
            <button class="btn btn-outline btn-sm" type="button" id="retryTickets">Try again</button>
        </div>

        <div class="pagination">
            <p id="pageSummary" class="muted" aria-live="polite"></p>
            <div class="pagination-actions">
                <button class="btn btn-outline btn-sm" id="previousPage" type="button">Previous</button>
                <button class="btn btn-outline btn-sm" id="nextPage" type="button">Next</button>
            </div>
        </div>
    </section>

    <section class="content-section content-section-alt" id="service-activity" aria-labelledby="activity-title">
        <div class="section-head">
            <h2 id="activity-title">Service activity</h2>
            <p class="muted">Every request this dashboard sends to the Helpdesk REST API is listed below. Select a request to view its JSON.</p>
        </div>

        <div class="console">
            <div class="console-log">
                <div class="box-head">
                    <h3>Request log</h3>
                    <button class="btn-link-plain" id="clearActivity" type="button">Clear</button>
                </div>
                <ol class="activity-log" id="activityLog" aria-live="polite">
                    <li class="activity-empty">Waiting for the first request…</li>
                </ol>
            </div>

            <div class="console-inspector">
                <div class="box-head">
                    <div class="inspector-line" id="inspectorLine">
                        <span class="method method-get">GET</span>
                        <code>Select a request</code>
                    </div>
                    <span class="http-status" id="inspectorStatus" hidden></span>
                </div>
                <ul class="tabs tabs-inner" role="tablist" aria-label="Inspector view">
                    <li><button class="inspector-tab is-active" type="button" role="tab" aria-selected="true" data-pane="response">Response</button></li>
                    <li><button class="inspector-tab" type="button" role="tab" aria-selected="false" data-pane="request">Request</button></li>
                </ul>
                <pre class="inspector-meta" id="inspectorMeta">Headers and JSON bodies appear here.</pre>
                <pre class="code" id="inspectorBody"><code>// No request selected</code></pre>
            </div>
        </div>

        <h3 class="sub-heading">Endpoints <span class="muted">· base URL <code>/api/v1</code></span></h3>
        <div class="table-wrap">
            <table class="table endpoint-table">
                <thead>
                    <tr><th scope="col">Method</th><th scope="col">Endpoint</th><th scope="col">Description</th><th scope="col">Access</th><th scope="col">Success</th></tr>
                </thead>
                <tbody>
                    <tr><td><span class="method method-get">GET</span></td><td><code>/help-topics</code></td><td>List help topics for the public portal</td><td>Public</td><td><code>200</code></td></tr>
                    <tr><td><span class="method method-get">GET</span></td><td><code>/faqs</code></td><td>List frequently asked questions</td><td>Public</td><td><code>200</code></td></tr>
                    <tr><td><span class="method method-get">GET</span></td><td><code>/openapi.json</code></td><td>OpenAPI 3.0 service description</td><td>Public</td><td><code>200</code></td></tr>
                    <tr><td><span class="method method-post">POST</span></td><td><code>/tickets</code></td><td>Create a ticket</td><td>Public</td><td><code>201</code></td></tr>
                    <tr><td><span class="method method-get">GET</span></td><td><code>/tickets/track</code></td><td>Look up a ticket and its replies by ticket number and email</td><td>Public</td><td><code>200</code></td></tr>
                    <tr><td><span class="method method-post">POST</span></td><td><code>/tickets/follow-ups</code></td><td>Add a requester follow-up reply</td><td>Public</td><td><code>201</code></td></tr>
                    <tr><td><span class="method method-get">GET</span></td><td><code>/staff</code></td><td>List assignable staff members</td><td>Admin</td><td><code>200</code></td></tr>
                    <tr><td><span class="method method-get">GET</span></td><td><code>/tickets</code></td><td>List tickets with search, filters, sorting and pagination</td><td>Admin</td><td><code>200</code></td></tr>
                    <tr><td><span class="method method-get">GET</span></td><td><code>/tickets/stats</code></td><td>Ticket counts by status</td><td>Admin</td><td><code>200</code></td></tr>
                    <tr><td><span class="method method-get">GET</span></td><td><code>/tickets/{id}</code></td><td>Retrieve a single ticket</td><td>Admin</td><td><code>200</code></td></tr>
                    <tr><td><span class="method method-put">PUT</span></td><td><code>/tickets/{id}</code></td><td>Update all fields of a ticket</td><td>Admin</td><td><code>200</code></td></tr>
                    <tr><td><span class="method method-patch">PATCH</span></td><td><code>/tickets/{id}</code></td><td>Update selected fields (e.g. status)</td><td>Admin</td><td><code>200</code></td></tr>
                    <tr><td><span class="method method-delete">DELETE</span></td><td><code>/tickets/{id}</code></td><td>Delete a ticket and its replies</td><td>Admin</td><td><code>204</code></td></tr>
                    <tr><td><span class="method method-get">GET</span></td><td><code>/tickets/{id}/comments</code></td><td>List staff replies on a ticket</td><td>Admin</td><td><code>200</code></td></tr>
                    <tr><td><span class="method method-post">POST</span></td><td><code>/tickets/{id}/comments</code></td><td>Add a staff reply (shown to the requester)</td><td>Admin</td><td><code>201</code></td></tr>
                    <tr><td><span class="method method-get">GET</span></td><td><code>/tickets/{id}/events</code></td><td>List status, assignment and reply history</td><td>Admin</td><td><code>200</code></td></tr>
                </tbody>
            </table>
        </div>
        <p class="muted small">Invalid input returns <code>422</code>, an unknown ticket returns <code>404</code>, and admin endpoints return <code>401</code> without a logged-in session.</p>
    </section>
@endsection

@section('dialogs')
    <dialog class="modal" id="ticketDialog" aria-labelledby="ticketDialogTitle">
        <div class="modal-header">
            <div>
                <p class="modal-ref" id="ticketDialogEyebrow">Ticket</p>
                <h2 id="ticketDialogTitle">Ticket</h2>
            </div>
            <button class="close-button" type="button" data-action="close-dialog" aria-label="Close">&times;</button>
        </div>

        <div class="modal-body" id="ticketViewPane">
            <div id="ticketDetailsView"></div>

            <div class="field" style="margin-top: 1rem;">
                <label for="ticketAssignee">Assigned staff</label>
                <select id="ticketAssignee">
                    <option value="">Unassigned</option>
                </select>
            </div>

            <section class="replies" aria-labelledby="historyTitle" style="margin-top: 1rem;">
                <h3 id="historyTitle">Status history</h3>
                <ol class="reply-list" id="eventList" aria-live="polite"></ol>
            </section>

            <section class="replies" aria-labelledby="repliesTitle">
                <h3 id="repliesTitle">Replies to requester <span class="muted" id="replyCount"></span></h3>
                <ol class="reply-list" id="replyList" aria-live="polite"></ol>

                <form id="replyForm" class="reply-form" novalidate>
                    <div class="field">
                        <label for="reply_body">Write a reply</label>
                        <textarea id="reply_body" name="body" rows="3" maxlength="2000"
                                  placeholder="This reply will be shown to the requester on the Track Your Ticket page."></textarea>
                        <p class="field-error" data-error-for="body" aria-live="polite"></p>
                    </div>
                    <div class="reply-actions">
                        <span class="muted small">Sent as <code>POST /api/v1/tickets/{id}/comments</code></span>
                        <button class="btn btn-primary btn-sm" id="sendReplyButton" type="submit">
                            <span class="button-label">Send Reply</span>
                            <span class="button-spinner" aria-hidden="true"></span>
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <div class="modal-footer" id="ticketDetailActions">
            <button class="btn btn-danger-outline" id="deleteSelectedTicket" type="button">Delete</button>
            <span class="spacer"></span>
            <button class="btn btn-outline" type="button" data-action="close-dialog">Close</button>
            <button class="btn btn-primary" id="editSelectedTicket" type="button">Edit</button>
        </div>

        <form id="editTicketForm" novalidate hidden>
            <div class="modal-body">
                <p class="alert alert-danger" id="editFormError" hidden></p>
                <div class="field-row">
                    <div class="field">
                        <label for="edit_requester_name">Full name</label>
                        <input id="edit_requester_name" name="requester_name" type="text" maxlength="100" required>
                        <p class="field-error" data-error-for="requester_name" aria-live="polite"></p>
                    </div>
                    <div class="field">
                        <label for="edit_requester_email">University email</label>
                        <input id="edit_requester_email" name="requester_email" type="email" maxlength="150" required>
                        <p class="field-error" data-error-for="requester_email" aria-live="polite"></p>
                    </div>
                </div>
                <div class="field-row field-row-3">
                    <div class="field">
                        <label for="edit_category">Category</label>
                        <select id="edit_category" name="category" required>
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}">{{ $category->label() }}</option>
                            @endforeach
                        </select>
                        <p class="field-error" data-error-for="category" aria-live="polite"></p>
                    </div>
                    <div class="field">
                        <label for="edit_priority">Priority</label>
                        <select id="edit_priority" name="priority" required>
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority->value }}">{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                        <p class="field-error" data-error-for="priority" aria-live="polite"></p>
                    </div>
                    <div class="field">
                        <label for="edit_status">Status</label>
                        <select id="edit_status" name="status" required>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <p class="field-error" data-error-for="status" aria-live="polite"></p>
                    </div>
                </div>
                <div class="field">
                    <label for="edit_subject">Subject</label>
                    <input id="edit_subject" name="subject" type="text" maxlength="150" required>
                    <p class="field-error" data-error-for="subject" aria-live="polite"></p>
                </div>
                <div class="field">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" rows="5" maxlength="3000" required></textarea>
                    <p class="field-error" data-error-for="description" aria-live="polite"></p>
                </div>
            </div>
            <div class="modal-footer">
                <span class="spacer"></span>
                <button class="btn btn-outline" id="cancelEdit" type="button">Cancel</button>
                <button class="btn btn-primary" id="saveEditButton" type="submit">
                    <span class="button-label">Save Changes</span>
                    <span class="button-spinner" aria-hidden="true"></span>
                </button>
            </div>
        </form>
    </dialog>

    <dialog class="modal modal-sm" id="deleteDialog" aria-labelledby="deleteDialogTitle">
        <div class="modal-header">
            <h2 id="deleteDialogTitle">Delete Ticket</h2>
            <button class="close-button" type="button" data-action="close-dialog" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <p id="deleteDialogText">This action cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <span class="spacer"></span>
            <button class="btn btn-outline" type="button" data-action="close-dialog">Cancel</button>
            <button class="btn btn-danger" id="confirmDeleteButton" type="button">
                <span class="button-label">Delete</span>
                <span class="button-spinner" aria-hidden="true"></span>
            </button>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin.js') }}"></script>
@endpush
