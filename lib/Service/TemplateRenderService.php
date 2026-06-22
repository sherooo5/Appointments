<?php

declare(strict_types=1);

namespace OCA\Appointments\Service;

use OCA\Appointments\Db\MailTemplate;
use OCA\Appointments\Db\MailTemplateMapper;
use OCA\Appointments\Db\TemplateAssignmentMapper;
use OCP\IURLGenerator;

class TemplateRenderService
{
    /** System-level default templates (used when no user template is configured). */
    private const DEFAULTS = [
        MailTemplate::TYPE_ATTENDEE_CONFIRM => [
            'subject' => 'Please confirm your appointment request',
            'body' => "Hello {{name}},\n\nThank you for your booking request for {{title}} on {{date}} at {{time}}.\n\nPlease confirm your request by clicking the link below:\n{{confirm_url}}\n\nThis link is valid for 24 hours.\n\nKind regards,\n{{org_name}}",
        ],
        MailTemplate::TYPE_ORGANIZER_NOTIFY => [
            'subject' => 'New appointment request: {{name}} — {{date}} {{time}}',
            'body' => "New booking request:\n\nName: {{name}}\nEmail: {{email}}\nDate: {{date}}\nTime: {{time}}\nTitle: {{title}}\n\nApprove: {{approve_url}}\nReject:  {{reject_url}}\n\nOr review all pending requests: {{pending_url}}",
        ],
        MailTemplate::TYPE_FINAL_CONFIRM => [
            'subject' => 'Your appointment is confirmed: {{title}} — {{date}} {{time}}',
            'body' => "Hello {{name}},\n\nYour appointment has been confirmed:\n\nTitle: {{title}}\nDate:  {{date}}\nTime:  {{time}}\n\nKind regards,\n{{org_name}}",
        ],
        MailTemplate::TYPE_REJECT => [
            'subject' => 'Your appointment request could not be accepted',
            'body' => "Hello {{name}},\n\nUnfortunately we cannot accept your appointment request for {{title}} on {{date}} at {{time}}.\n\n{{reject_reason}}\n\nKind regards,\n{{org_name}}",
        ],
        MailTemplate::TYPE_THANKS_PAGE => [
            'subject' => '',
            'body' => "Thank you, {{name}}! We have sent a confirmation link to {{email}}. Please check your inbox.",
        ],
    ];

    public function __construct(
        private readonly MailTemplateMapper $mapper,
        private readonly TemplateAssignmentMapper $assignmentMapper,
        private readonly PlaceholderResolver $resolver,
        private readonly IURLGenerator $urlGenerator,
    ) {
    }

    /**
     * Render a template for the given type.
     *
     * Fallback chain:
     *   1. Template explicitly assigned to this page+type
     *   2. (legacy) first user template of this type
     *   3. System default
     *
     * @param array<string,string> $data
     * @return array{subject:string,body:string,html:string|null}
     */
    public function render(string $userId, string $type, array $data, string $pageId = '', int $templateId = 0): array
    {
        $tpl = $this->loadTemplate($userId, $type, $pageId, $templateId);

        // subject + body: pure plain text — NEVER escape (URLs like approve_url would break)
        $subject = $this->resolver->resolve($tpl['subject'], $data);
        $body    = $this->resolver->resolve($tpl['body'], $data);

        // html_body: values MUST be HTML-escaped to prevent XSS from attacker-controlled custom fields (CVE P0)
        $htmlBody = null;
        if (isset($tpl['html_body']) && $tpl['html_body'] !== '') {
            $htmlBody = $this->resolver->resolve($tpl['html_body'], $data, true); // <-- HTML esc
        }

        return [
            'subject' => $subject,
            'body'    => $body,
            'html'    => $htmlBody,
        ];
    }

    /** @return array{subject:string,body:string,html_body:string|null} */
    private function loadTemplate(string $userId, string $type, string $pageId = '', int $templateId = 0): array
    {
        try {
            // 0. Explicitly chosen template (e.g. a picked reject reason)
            if ($templateId > 0) {
                try {
                    $tpl = $this->mapper->findByIdAndUser($templateId, $userId);
                    return ['subject' => $tpl->getSubject(), 'body' => $tpl->getBody(), 'html_body' => $tpl->getHtmlBody() ?: null];
                } catch (\Exception) {
                    // chosen template gone — fall through to the normal chain
                }
            }

            // 1. Page-specific assignment
            if ($pageId !== '') {
                $assignedId = $this->assignmentMapper->resolveTemplateId($userId, $pageId, $type);
                if ($assignedId !== null) {
                    try {
                        $tpl = $this->mapper->findByIdAndUser($assignedId, $userId);
                        return ['subject' => $tpl->getSubject(), 'body' => $tpl->getBody(), 'html_body' => $tpl->getHtmlBody() ?: null];
                    } catch (\Exception) {
                        // assigned template was deleted — fall through
                    }
                }
            }

            // 2. Legacy: first user template of this type
            $templates = $this->mapper->findByUserAndType($userId, $type);
            if (!empty($templates)) {
                $tpl = $templates[0];
                return ['subject' => $tpl->getSubject(), 'body' => $tpl->getBody(), 'html_body' => $tpl->getHtmlBody() ?: null];
            }
        } catch (\Exception) {
            // fall through to default
        }

        // 3. System default (no HTML)
        return self::DEFAULTS[$type] + ['html_body' => null];
    }

    /**
     * Build the standard placeholder data from booking context.
     *
     * @param array<string,string> $extra  Additional data (approve_url, reject_url, etc.)
     * @return array<string,string>
     */
    public function buildData(
        string $name,
        string $email,
        string $date,
        string $time,
        string $title,
        string $orgName,
        array $extra = [],
    ): array {
        return array_merge([
            'name' => $name,
            'email' => $email,
            'date' => $date,
            'time' => $time,
            'title' => $title,
            'org_name' => $orgName,
            'pending_url' => $this->urlGenerator->linkToRouteAbsolute('appointments.pending_overview.index'),
        ], $extra);
    }
}
