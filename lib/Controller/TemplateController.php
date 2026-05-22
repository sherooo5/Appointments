<?php

declare(strict_types=1);

namespace OCA\Appointments\Controller;

use OCA\Appointments\Db\MailTemplate;
use OCA\Appointments\Db\MailTemplateMapper;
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
        $tpl->setUpdatedAt(time());
        $tpl = $this->mapper->update($tpl);
        return new JSONResponse($this->serialize($tpl));
    }

    /** @NoAdminRequired */
    #[NoAdminRequired]
    public function destroy(int $id): JSONResponse
    {
        $this->mapper->deleteByIdAndUser($id, $this->userId());
        return new JSONResponse(['deleted' => $id]);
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
            'created_at' => $t->getCreatedAt(),
            'updated_at' => $t->getUpdatedAt(),
        ];
    }
}
