<?php

declare(strict_types=1);

namespace OCA\Appointments\Controller;

use OCA\Appointments\Db\MailTemplate;
use OCA\Appointments\Db\MailTemplateMapper;
use OCA\Appointments\Db\TemplateAssignmentMapper;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class TemplateController extends Controller
{
    public function __construct(
        IRequest $request,
        private readonly MailTemplateMapper $mapper,
        private readonly TemplateAssignmentMapper $assignmentMapper,
        private readonly IUserSession $userSession,
    ) {
        parent::__construct('appointments', $request);
    }

    private function userId(): string
    {
        return $this->userSession->getUser()?->getUID() ?? '';
    }

    /** @NoAdminRequired */
    #[NoAdminRequired]
    public function index(): JSONResponse
    {
        $templates = $this->mapper->findByUser($this->userId());
        return new JSONResponse(array_map(fn($t) => $this->serialize($t), $templates));
    }

    /** @NoAdminRequired */
    #[NoAdminRequired]
    public function create(): JSONResponse
    {
        $data = $this->request->getParams();
        if (!in_array($data['type'] ?? '', MailTemplate::ALL_TYPES, true)) {
            return new JSONResponse(['error' => 'Invalid template type.'], 400);
        }

        $now = time();
        $tpl = new MailTemplate();
        $tpl->setUserId($this->userId());
        $tpl->setName($data['name'] ?? 'Untitled');
        $tpl->setType($data['type']);
        $tpl->setSubject($data['subject'] ?? '');
        $tpl->setBody($data['body'] ?? '');
        // Optional HTML body for rich templates
        if (array_key_exists('htmlBody', $data)) {
            $tpl->setHtmlBody((string)$data['htmlBody']);
        }
        $tpl->setCreatedAt($now);
        $tpl->setUpdatedAt($now);
        $tpl = $this->mapper->insert($tpl);
        return new JSONResponse($this->serialize($tpl), 201);
    }

    /** @NoAdminRequired */
    #[NoAdminRequired]
    public function update(int $id): JSONResponse
    {
        try {
            $tpl = $this->mapper->findByIdAndUser($id, $this->userId());
        } catch (DoesNotExistException) {
            return new JSONResponse(['error' => 'Not found.'], 404);
        }

        $data = $this->request->getParams();
        if (isset($data['name'])) $tpl->setName($data['name']);
        if (isset($data['subject'])) $tpl->setSubject($data['subject']);
        if (isset($data['body'])) $tpl->setBody($data['body']);
        // Optional HTML body for rich templates
        if (array_key_exists('htmlBody', $data)) {
            $tpl->setHtmlBody((string)$data['htmlBody']);
        }
        $tpl->setUpdatedAt(time());
        $tpl = $this->mapper->update($tpl);
        return new JSONResponse($this->serialize($tpl));
    }

    /** @NoAdminRequired */
    #[NoAdminRequired]
    public function destroy(int $id): JSONResponse
    {
        $userId = $this->userId();
        // Remove any page assignments pointing at this template first
        $this->assignmentMapper->deleteByTemplateId($userId, $id);
        $this->mapper->deleteByIdAndUser($id, $userId);
        return new JSONResponse(['deleted' => $id]);
    }

    /**
     * Export all of the current user's templates as a portable JSON payload
     * (no ids / user / timestamps), suitable for sharing with another user.
     * @NoAdminRequired
     */
    #[NoAdminRequired]
    public function export(): JSONResponse
    {
        $out = [];
        foreach ($this->mapper->findByUser($this->userId()) as $t) {
            $out[] = [
                'name' => $t->getName(),
                'type' => $t->getType(),
                'subject' => $t->getSubject(),
                'body' => $t->getBody(),
                'html_body' => $t->getHtmlBody() ?: null,
            ];
        }
        return new JSONResponse([
            'app' => 'appointments',
            'kind' => 'mail_templates',
            'version' => 1,
            'templates' => $out,
        ]);
    }

    /**
     * Import templates from an exported payload. Each valid template is created
     * as a new template for the current user (existing ones are left untouched).
     * @NoAdminRequired
     */
    #[NoAdminRequired]
    public function import(): JSONResponse
    {
        $templates = $this->request->getParam('templates');
        if (!is_array($templates)) {
            return new JSONResponse(['error' => 'Invalid payload: "templates" array expected.'], 400);
        }

        // --- Payload size guard ---
        $maxTemplates = 500;
        if (count($templates) > $maxTemplates) {
            return new JSONResponse([
                'error' => "Too many templates: {$maxTemplates} is the maximum.",
            ], 413);
        }

        $now = time();
        $imported = 0;
        $skippedInvalid = 0;
        $skippedDuplicate = 0;
        $failed = 0;
        foreach ($templates as $item) {
            if (!is_array($item)
                || !isset($item['type']) || !in_array($item['type'], MailTemplate::ALL_TYPES, true)
                || !isset($item['name']) || trim((string)$item['name']) === '') {
                $skippedInvalid++;
                continue;
            }

            // Check for duplicate (same name + type within user's templates)
            try { $existing = $this->mapper->findByUserAndType($this->userId(), $item['type']); } catch (\OCP\AppFramework\Db\DoesNotExistException) { $existing = []; }
            $isDuplicate = false;
            foreach ($existing as $e) {
                if (strtolower(trim((string)$e->getName())) === strtolower(trim((string)$item['name']))) {
                    $isDuplicate = true;
                    break;
                }
            }
            if ($isDuplicate) {
                $skippedDuplicate++;
                continue;
            }

            $tpl = new MailTemplate();
            $tpl->setUserId($this->userId());
            $tpl->setName(mb_substr((string)$item['name'], 0, 128));
            $tpl->setType($item['type']);
            $tpl->setSubject(mb_substr((string)($item['subject'] ?? ''), 0, 512));
            $tpl->setBody((string)($item['body'] ?? ''));
            // optional HTML body for rich templates
            if (isset($item['html_body']) && trim((string)$item['html_body']) !== '') {
                $tpl->setHtmlBody(mb_substr((string)$item['html_body'], 0, 65535));
            }
            $tpl->setCreatedAt($now);
            $tpl->setUpdatedAt($now);

            try {
                $this->mapper->insert($tpl);
                $imported++;
            } catch (\Throwable $e) {
                // Log but don’t fail the whole import — partial success
                $failed++;
            }
        }
        return new JSONResponse([
            'imported' => $imported,
            'skipped'  => $skippedInvalid,
            'duplicates' => $skippedDuplicate,
            'failed'   => $failed,
        ]);
    }

    /**
     * List template assignments for a page as a type => template_id map.
     * @NoAdminRequired
     */
    #[NoAdminRequired]
    public function assignments(string $pageId): JSONResponse
    {
        $map = [];
        foreach ($this->assignmentMapper->findByPage($this->userId(), $pageId) as $a) {
            $map[$a->getType()] = $a->getTemplateId();
        }
        return new JSONResponse($map);
    }

    /**
     * Set (or clear with template_id=0) the assignment for a page+type.
     * @NoAdminRequired
     */
    #[NoAdminRequired]
    public function setAssignment(string $pageId): JSONResponse
    {
        $type = (string)$this->request->getParam('type', '');
        $templateId = (int)$this->request->getParam('template_id', 0);

        if (!in_array($type, MailTemplate::ALL_TYPES, true)) {
            return new JSONResponse(['error' => 'Invalid template type.'], 400);
        }

        // If a concrete template is given, verify ownership
        if ($templateId !== 0) {
            try {
                $this->mapper->findByIdAndUser($templateId, $this->userId());
            } catch (DoesNotExistException) {
                return new JSONResponse(['error' => 'Template not found.'], 404);
            }
        }

        $this->assignmentMapper->setAssignment($this->userId(), $pageId, $type, $templateId);
        return new JSONResponse(['page_id' => $pageId, 'type' => $type, 'template_id' => $templateId]);
    }

    private function serialize(MailTemplate $t): array
    {
        return [
            'id' => $t->getId(),
            'user_id' => $t->getUserId(),
            'name' => $t->getName(),
            'type' => $t->getType(),
            'subject' => $t->getSubject(),
            'body' => $t->getBody(),
            'htmlBody' => $t->getHtmlBody() ?: '',
            'created_at' => $t->getCreatedAt(),
            'updated_at' => $t->getUpdatedAt(),
        ];
    }
}
