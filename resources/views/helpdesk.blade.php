@extends('layouts.helpdesk')

@section('title', 'University Helpdesk')

@section('nav')
    <a href="#new-ticket">Submit Ticket</a>
    <a href="#help-topics">Help Topics</a>
    <a href="#track">Track Ticket</a>
    <a href="#faq">FAQ</a>
    <a class="nav-cta" href="{{ route('admin.login') }}">Staff Login</a>
@endsection

@section('content')
    {{-- Welcome + submit form --}}
    <section class="landing" id="new-ticket" aria-labelledby="form-title">
        <div class="landing-visual">
            @include('partials.sky-illustration')

            <div class="welcome">
                <h2>Welcome to the University Helpdesk</h2>
                <p>Report IT, academic, facilities and administrative issues in one place, and follow every request until it is resolved.</p>
                <ul class="welcome-points">
                    <li>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        No account needed to submit a request
                    </li>
                    <li>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        Reviewed by the right support team
                    </li>
                    <li>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        Track progress at any time with your ticket number
                    </li>
                </ul>
            </div>
        </div>

        <div class="landing-panel">
            <div class="panel-inner">
                <h1 id="form-title">Submit a Ticket</h1>
                <p class="panel-lead">Tell us what went wrong and we will get back to you.</p>

                <div class="alert alert-success alert-block" id="submitSuccess" hidden>
                    <strong>Your ticket has been submitted.</strong>
                    <span>Your ticket number is <b id="submitReference"></b>. Keep it with your email address to track progress.</span>
                </div>

                <form id="ticketForm" class="ticket-form" novalidate>
                    <div class="field">
                        <label for="requester_name">Full name</label>
                        <input id="requester_name" name="requester_name" type="text" autocomplete="name" maxlength="100" required>
                        <p class="field-error" data-error-for="requester_name" aria-live="polite"></p>
                    </div>

                    <div class="field">
                        <label for="requester_email">University email</label>
                        <input id="requester_email" name="requester_email" type="email" autocomplete="email"
                               placeholder="name@university.ac.lk" maxlength="150" required>
                        <p class="field-error" data-error-for="requester_email" aria-live="polite"></p>
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label for="category">Category</label>
                            <select id="category" name="category" required>
                                <option value="" selected disabled>Select</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->value }}">{{ $category->label() }}</option>
                                @endforeach
                            </select>
                            <p class="field-error" data-error-for="category" aria-live="polite"></p>
                        </div>

                        <div class="field">
                            <label for="priority">Priority</label>
                            <select id="priority" name="priority" required>
                                @foreach ($priorities as $priority)
                                    <option value="{{ $priority->value }}" @selected($priority->value === 'medium')>{{ $priority->label() }}</option>
                                @endforeach
                            </select>
                            <p class="field-error" data-error-for="priority" aria-live="polite"></p>
                        </div>
                    </div>

                    <div class="field">
                        <label for="subject">Subject</label>
                        <input id="subject" name="subject" type="text" maxlength="150" placeholder="e.g. Cannot connect to campus Wi-Fi" required>
                        <p class="field-error" data-error-for="subject" aria-live="polite"></p>
                    </div>

                    <div class="field">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="4" maxlength="3000"
                                  placeholder="Where and when did it happen? What have you already tried?" required></textarea>
                        <p class="field-hint" id="descriptionCountWrap"><span id="descriptionCount">0</span>/3000 characters (minimum 20)</p>
                        <p class="field-error" data-error-for="description" aria-live="polite"></p>
                    </div>

                    <div class="button-stack">
                        <button class="btn btn-primary" id="submitTicketButton" type="submit">
                            <span class="button-label">Submit Ticket</span>
                            <span class="button-spinner" aria-hidden="true"></span>
                        </button>
                        <a class="btn btn-outline" href="#track">Track My Ticket</a>
                        <button class="btn-link-plain" id="resetTicketForm" type="button">Clear form</button>
                    </div>

                    <details class="json-preview">
                        <summary>View JSON request body</summary>
                        <p class="json-preview-line"><span class="method method-post">POST</span> <code>/api/v1/tickets</code></p>
                        <pre class="code" id="payloadPreview"><code>{}</code></pre>
                    </details>

                    <p class="notice">
                        By submitting this form, you agree that the details you provide will be used by the
                        university to respond to your request.
                    </p>
                </form>
            </div>
        </div>
    </section>

    {{-- Help topics --}}
    <section class="band" id="help-topics" aria-labelledby="topics-title">
        <div class="band-inner">
            <div class="band-head">
                <h2 id="topics-title">How can we help you?</h2>
                <p>Choose a topic to start a ticket in the right category.</p>
            </div>

            <div class="topic-grid" id="topicGrid">
                <button class="topic" type="button" data-category="technical">
                    <span class="topic-icon">
                        <svg viewBox="0 0 48 48" aria-hidden="true"><rect x="6" y="9" width="36" height="24" rx="2"/><path d="M2 39h44M18 33l-2 6M30 33l2 6"/><path d="M17 21a10 10 0 0 1 14 0M20.5 24.5a5 5 0 0 1 7 0"/><circle cx="24" cy="28" r="1"/></svg>
                    </span>
                    <span class="topic-title">Technical &amp; IT</span>
                    <span class="topic-text">Wi-Fi, email, student portal, LMS access, lab computers and printing.</span>
                    <span class="topic-link">Start a ticket →</span>
                </button>

                <button class="topic" type="button" data-category="academic">
                    <span class="topic-icon">
                        <svg viewBox="0 0 48 48" aria-hidden="true"><path d="M4 18 24 9l20 9-20 9Z"/><path d="M12 22v10c0 3 5.5 6 12 6s12-3 12-6V22"/><path d="M44 18v12"/></svg>
                    </span>
                    <span class="topic-title">Academic</span>
                    <span class="topic-text">Course registration, exam timetables, results and assignment submissions.</span>
                    <span class="topic-link">Start a ticket →</span>
                </button>

                <button class="topic" type="button" data-category="facilities">
                    <span class="topic-icon">
                        <svg viewBox="0 0 48 48" aria-hidden="true"><path d="M6 42h36M10 42V16l14-8 14 8v26"/><path d="M18 42V30h12v12"/><path d="M17 20h4M27 20h4"/></svg>
                    </span>
                    <span class="topic-title">Facilities</span>
                    <span class="topic-text">Lecture halls, labs, library, air conditioning, lighting and repairs.</span>
                    <span class="topic-link">Start a ticket →</span>
                </button>

                <button class="topic" type="button" data-category="administrative">
                    <span class="topic-icon">
                        <svg viewBox="0 0 48 48" aria-hidden="true"><path d="M12 4h17l9 9v31H12Z"/><path d="M29 4v9h9"/><path d="M18 22h14M18 29h14M18 36h9"/></svg>
                    </span>
                    <span class="topic-title">Administrative</span>
                    <span class="topic-text">Transcripts, payments and receipts, letters and student records.</span>
                    <span class="topic-link">Start a ticket →</span>
                </button>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="band band-plain" aria-labelledby="steps-title">
        <div class="band-inner">
            <div class="band-head">
                <h2 id="steps-title">How it works</h2>
                <p>From your first message to a solution, in three simple steps.</p>
            </div>

            <ol class="steps">
                <li class="step-card">
                    <svg viewBox="0 0 48 48" aria-hidden="true"><path d="M6 24 42 6 32 42l-9-13Z"/><path d="m23 29 19-23"/></svg>
                    <h3>Submit your request</h3>
                    <p>Fill in the form with your details and a clear description. You receive a ticket number straight away.</p>
                </li>
                <li class="step-card">
                    <svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="18" cy="16" r="7"/><path d="M5 40c0-7 6-12 13-12s13 5 13 12"/><path d="m30 22 4 4 9-9"/></svg>
                    <h3>We review and assign</h3>
                    <p>Support staff check every new ticket and pass it to the team responsible for that area.</p>
                </li>
                <li class="step-card">
                    <svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="18"/><path d="M24 13v11l7 5"/></svg>
                    <h3>Track until resolved</h3>
                    <p>Check the status any time using your ticket number and email, from open through to closed.</p>
                </li>
            </ol>
        </div>
    </section>

    {{-- Track --}}
    <section class="band band-tint" id="track" aria-labelledby="track-title">
        <div class="band-inner">
            <div class="track-card">
                <div class="track-intro">
                    <h2 id="track-title">Track Your Ticket</h2>
                    <p>Enter your ticket number and the email address you used when submitting the ticket.</p>
                </div>

                <form id="trackForm" class="track-form" novalidate>
                    <div class="field">
                        <label for="track_reference">Ticket number</label>
                        <input id="track_reference" name="reference" type="text" placeholder="UHD-00012" maxlength="20" required>
                        <p class="field-error" data-error-for="reference" aria-live="polite"></p>
                    </div>
                    <div class="field">
                        <label for="track_email">Email address</label>
                        <input id="track_email" name="email" type="email" placeholder="name@university.ac.lk" maxlength="150" required>
                        <p class="field-error" data-error-for="email" aria-live="polite"></p>
                    </div>
                    <div class="track-actions">
                        <button class="btn btn-primary" id="trackButton" type="submit">
                            <span class="button-label">Check Status</span>
                            <span class="button-spinner" aria-hidden="true"></span>
                        </button>
                    </div>
                </form>

                <div class="alert alert-danger" id="trackError" hidden>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 21h20L12 3Z"/><path d="M12 10v5M12 18h.01"/></svg>
                    <span id="trackErrorText"></span>
                </div>

                <div class="track-result" id="trackResult" hidden>
                    <h3 id="trackResultTitle"></h3>
                    <ol class="progress-steps" id="trackProgress" aria-label="Ticket progress">
                        <li data-step="open">Open</li>
                        <li data-step="in_progress">In progress</li>
                        <li data-step="resolved">Resolved</li>
                        <li data-step="closed">Closed</li>
                    </ol>
                    <div id="trackDetails"></div>
                    <form id="followUpForm" class="reply-form" novalidate style="margin-top: 1.25rem;">
                        <div class="field">
                            <label for="followup_body">Add a follow-up message</label>
                            <textarea id="followup_body" name="body" rows="3" maxlength="2000"
                                      placeholder="Share extra details or an update for the support team."></textarea>
                            <p class="field-error" data-error-for="body" aria-live="polite"></p>
                        </div>
                        <div class="reply-actions">
                            <span class="muted small">Sent as <code>POST /api/v1/tickets/follow-ups</code></span>
                            <button class="btn btn-primary btn-sm" id="sendFollowUpButton" type="submit">
                                <span class="button-label">Send Follow-up</span>
                                <span class="button-spinner" aria-hidden="true"></span>
                            </button>
                        </div>
                    </form>
                    <details class="json-preview">
                        <summary>View JSON response</summary>
                        <p class="json-preview-line"><span class="method method-get">GET</span> <code id="trackRequestUrl"></code></p>
                        <pre class="code" id="trackJson"><code></code></pre>
                    </details>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="band band-plain" id="faq" aria-labelledby="faq-title">
        <div class="band-inner faq-layout">
            <div class="band-head">
                <h2 id="faq-title">Frequently asked questions</h2>
                <p>Can't find your answer? Submit a ticket and our team will help.</p>
                <a class="btn btn-outline" href="#new-ticket">Submit a Ticket</a>
            </div>

            <div class="faq-list" id="faqList">
                <details class="faq">
                    <summary>How do I choose the right priority?</summary>
                    <p>Use <strong>Urgent</strong> only when the issue stops you from attending an exam, submitting assessed work or accessing a critical service today. Use <strong>High</strong> for problems affecting your studies this week, <strong>Medium</strong> for most requests and <strong>Low</strong> for minor issues.</p>
                </details>
                <details class="faq">
                    <summary>I lost my ticket number. What can I do?</summary>
                    <p>Submit a new ticket with the subject "Lost ticket number" and include the date and subject of your original request. Staff can find it using your email address.</p>
                </details>
                <details class="faq">
                    <summary>Can I change a ticket after submitting it?</summary>
                    <p>Tickets cannot be edited from this page. If something has changed, submit a new ticket that mentions your original ticket number and support staff will update the record.</p>
                </details>
                <details class="faq">
                    <summary>What do the ticket statuses mean?</summary>
                    <p><strong>Open</strong>: received and waiting for review. <strong>In progress</strong>: assigned to a team who is working on it. <strong>Resolved</strong>: a fix has been applied. <strong>Closed</strong>: confirmed and archived.</p>
                </details>
                <details class="faq">
                    <summary>Who can see my request?</summary>
                    <p>Only authorised helpdesk staff can view submitted tickets. Tracking a ticket requires both the ticket number and the email address used to submit it.</p>
                </details>
            </div>
        </div>
    </section>
@endsection

@section('footer')
    <footer class="footer-main">
        <div class="footer-grid">
            <div>
                <div class="footer-brand">
                    <svg class="brand-crest" viewBox="0 0 48 56" aria-hidden="true">
                        <path d="M2 2h44v26c0 14-10 22-22 26C12 50 2 42 2 28Z" fill="#FFFFFF"/>
                        <path d="M6 6h36v22c0 11-8 18-18 21C14 46 6 39 6 28Z" fill="#003399"/>
                        <path d="M10 10h28v18c0 9-6 14-14 17-8-3-14-8-14-17Z" fill="#FFFFFF"/>
                        <path d="M15 17h18v4a3 3 0 0 0 0 6v4H15v-4a3 3 0 0 0 0-6Z" fill="#F2A900"/>
                    </svg>
                    <span><strong>University Helpdesk</strong><br>Support services for students and staff</span>
                </div>
                <p>One place to report IT, academic, facilities and administrative issues and follow them until they are resolved.</p>
            </div>
            <div>
                <h3>Quick links</h3>
                <ul>
                    <li><a href="#new-ticket">Submit a ticket</a></li>
                    <li><a href="#track">Track a ticket</a></li>
                    <li><a href="#faq">Frequently asked questions</a></li>
                    <li><a href="{{ route('api.docs') }}">API reference</a></li>
                    <li><a href="{{ route('admin.login') }}">Staff login</a></li>
                </ul>
            </div>
            <div>
                <h3>Support hours</h3>
                <ul>
                    <li>Monday to Friday, 8.30 am – 4.30 pm</li>
                    <li>Closed on weekends and public holidays</li>
                    <li>Tickets can be submitted at any time</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; {{ now()->year }} University Helpdesk. All rights reserved.</p>
        </div>
    </footer>
@endsection

@push('scripts')
    <script src="{{ asset('js/helpdesk.js') }}"></script>
@endpush
