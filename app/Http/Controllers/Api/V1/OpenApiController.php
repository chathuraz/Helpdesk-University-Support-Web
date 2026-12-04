<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class OpenApiController extends Controller
{
    public function show(): JsonResponse
    {
        $spec = [
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'University Helpdesk REST API',
                'version' => '1.0.0',
                'description' => 'Versioned JSON REST web service for submitting, tracking, and managing university support tickets. Public endpoints can be tested directly; staff endpoints require an authenticated admin session cookie and X-CSRF-TOKEN header.',
            ],
            'servers' => [
                ['url' => '/api/v1', 'description' => 'Version 1 API'],
            ],
            'tags' => [
                ['name' => 'Public', 'description' => 'Public student portal endpoints (no login required)'],
                ['name' => 'Staff', 'description' => 'Authenticated staff endpoints (session cookie + X-CSRF-TOKEN)'],
            ],
            'paths' => [
                '/help-topics' => [
                    'get' => [
                        'tags' => ['Public'],
                        'summary' => 'List help topics',
                        'responses' => ['200' => ['description' => 'List of support categories and descriptions']],
                    ],
                ],
                '/faqs' => [
                    'get' => [
                        'tags' => ['Public'],
                        'summary' => 'List frequently asked questions',
                        'responses' => ['200' => ['description' => 'Ordered list of FAQs']],
                    ],
                ],
                '/tickets' => [
                    'post' => [
                        'tags' => ['Public'],
                        'summary' => 'Submit a new support ticket',
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => ['$ref' => '#/components/schemas/CreateTicketRequest'],
                                ],
                            ],
                        ],
                        'responses' => [
                            '201' => ['description' => 'Ticket created'],
                            '422' => ['description' => 'Validation error'],
                            '429' => ['description' => 'Rate limit exceeded'],
                        ],
                    ],
                    'get' => [
                        'tags' => ['Staff'],
                        'summary' => 'List tickets with search, filters, sorting, and pagination',
                        'security' => [['sessionCookie' => []]],
                        'responses' => [
                            '200' => ['description' => 'Paginated ticket list'],
                            '401' => ['description' => 'Unauthenticated'],
                        ],
                    ],
                ],
                '/tickets/track' => [
                    'get' => [
                        'tags' => ['Public'],
                        'summary' => 'Track a ticket by reference and requester email',
                        'parameters' => [
                            ['name' => 'reference', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string', 'example' => 'UHD-00001']],
                            ['name' => 'email', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string', 'format' => 'email', 'example' => 'aisha.rahman@example.com']],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Ticket details and replies'],
                            '404' => ['description' => 'No matching ticket'],
                            '422' => ['description' => 'Validation error'],
                        ],
                    ],
                ],
                '/tickets/follow-ups' => [
                    'post' => [
                        'tags' => ['Public'],
                        'summary' => 'Post a requester follow-up reply to an existing ticket',
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => ['$ref' => '#/components/schemas/FollowUpRequest'],
                                ],
                            ],
                        ],
                        'responses' => [
                            '201' => ['description' => 'Follow-up recorded'],
                            '404' => ['description' => 'No matching ticket'],
                            '422' => ['description' => 'Validation error'],
                        ],
                    ],
                ],
                '/tickets/stats' => [
                    'get' => [
                        'tags' => ['Staff'],
                        'summary' => 'Retrieve ticket counts by status',
                        'security' => [['sessionCookie' => []]],
                        'responses' => ['200' => ['description' => 'Summary counts'], '401' => ['description' => 'Unauthenticated']],
                    ],
                ],
                '/staff' => [
                    'get' => [
                        'tags' => ['Staff'],
                        'summary' => 'List assignable staff members (id and name)',
                        'security' => [['sessionCookie' => []]],
                        'responses' => ['200' => ['description' => 'Staff list'], '401' => ['description' => 'Unauthenticated']],
                    ],
                ],
                '/tickets/{ticket}' => [
                    'get' => [
                        'tags' => ['Staff'],
                        'summary' => 'Retrieve a single ticket',
                        'security' => [['sessionCookie' => []]],
                        'parameters' => [['name' => 'ticket', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'responses' => ['200' => ['description' => 'Ticket details'], '404' => ['description' => 'Not found']],
                    ],
                    'patch' => [
                        'tags' => ['Staff'],
                        'summary' => 'Update ticket status, priority, assignee, or fields',
                        'security' => [['sessionCookie' => []]],
                        'parameters' => [['name' => 'ticket', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'responses' => ['200' => ['description' => 'Ticket updated'], '422' => ['description' => 'Validation error']],
                    ],
                    'delete' => [
                        'tags' => ['Staff'],
                        'summary' => 'Delete a ticket and its replies',
                        'security' => [['sessionCookie' => []]],
                        'parameters' => [['name' => 'ticket', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'responses' => ['204' => ['description' => 'Deleted']],
                    ],
                ],
                '/tickets/{ticket}/comments' => [
                    'get' => [
                        'tags' => ['Staff'],
                        'summary' => 'List comments on a ticket',
                        'security' => [['sessionCookie' => []]],
                        'parameters' => [['name' => 'ticket', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'responses' => ['200' => ['description' => 'Comment list']],
                    ],
                    'post' => [
                        'tags' => ['Staff'],
                        'summary' => 'Post a staff reply on a ticket',
                        'security' => [['sessionCookie' => []]],
                        'parameters' => [['name' => 'ticket', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'responses' => ['201' => ['description' => 'Reply created'], '422' => ['description' => 'Validation error']],
                    ],
                ],
                '/tickets/{ticket}/events' => [
                    'get' => [
                        'tags' => ['Staff'],
                        'summary' => 'List status, assignment, and reply history for a ticket',
                        'security' => [['sessionCookie' => []]],
                        'parameters' => [['name' => 'ticket', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'responses' => ['200' => ['description' => 'Event timeline']],
                    ],
                ],
            ],
            'components' => [
                'securitySchemes' => [
                    'sessionCookie' => [
                        'type' => 'apiKey',
                        'in' => 'cookie',
                        'name' => 'laravel_session',
                        'description' => 'Admin session cookie paired with X-CSRF-TOKEN header on non-GET requests.',
                    ],
                ],
                'schemas' => [
                    'CreateTicketRequest' => [
                        'type' => 'object',
                        'required' => ['requester_name', 'requester_email', 'category', 'priority', 'subject', 'description'],
                        'properties' => [
                            'requester_name' => ['type' => 'string', 'example' => 'Nimal Perera'],
                            'requester_email' => ['type' => 'string', 'format' => 'email', 'example' => 'nimal@university.ac.lk'],
                            'category' => ['type' => 'string', 'enum' => ['technical', 'academic', 'facilities', 'administrative', 'other']],
                            'priority' => ['type' => 'string', 'enum' => ['low', 'medium', 'high', 'urgent']],
                            'subject' => ['type' => 'string', 'example' => 'Cannot connect to campus Wi-Fi'],
                            'description' => ['type' => 'string', 'example' => 'Unable to authenticate on eduroam in the main library since 9am.'],
                        ],
                    ],
                    'FollowUpRequest' => [
                        'type' => 'object',
                        'required' => ['reference', 'email', 'body'],
                        'properties' => [
                            'reference' => ['type' => 'string', 'example' => 'UHD-00001'],
                            'email' => ['type' => 'string', 'format' => 'email', 'example' => 'aisha.rahman@example.com'],
                            'body' => ['type' => 'string', 'example' => 'I restarted my laptop and the issue still happens.'],
                        ],
                    ],
                ],
            ],
        ];

        return response()->json($spec);
    }
}
