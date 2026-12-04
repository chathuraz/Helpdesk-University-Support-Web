<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>API Reference · University Helpdesk</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; }
        .docs-bar {
            display: flex; align-items: center; justify-content: space-between;
            padding: 14px 24px; background: #003399; color: #ffffff;
        }
        .docs-bar a { color: #ffffff; text-decoration: none; font-weight: 600; margin-left: 16px; }
        .docs-bar a:hover { text-decoration: underline; }
        .docs-note {
            max-width: 1200px; margin: 16px auto 0; padding: 12px 18px;
            background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px; font-size: 14px;
        }
        #swagger-ui { max-width: 1200px; margin: 0 auto 40px; }
    </style>
</head>
<body>
    <header class="docs-bar">
        <strong>University Helpdesk · REST API Reference</strong>
        <nav>
            <a href="{{ route('helpdesk') }}">Helpdesk Portal</a>
            <a href="/api/v1/openapi.json" target="_blank" rel="noopener">OpenAPI JSON</a>
            <a href="{{ route('admin.login') }}">Staff Login</a>
        </nav>
    </header>

    <div class="docs-note">
        Public endpoints (<code>GET /help-topics</code>, <code>GET /faqs</code>, <code>POST /tickets</code>, <code>GET /tickets/track</code>, <code>POST /tickets/follow-ups</code>) can be tested directly below.
        Staff endpoints require an authenticated admin session cookie and <code>X-CSRF-TOKEN</code> header.
    </div>

    <div id="swagger-ui"></div>

    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            if (window.SwaggerUIBundle) {
                window.SwaggerUIBundle({
                    url: '/api/v1/openapi.json',
                    dom_id: '#swagger-ui',
                    deepLinking: true,
                    supportedSubmitMethods: ['get', 'post'],
                });
            }
        });
    </script>
</body>
</html>
