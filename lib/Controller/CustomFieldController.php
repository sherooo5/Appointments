<?php

declare(strict_types=1);

namespace OCA\Appointments\Controller;

use OCA\Appointments\Service\CustomFieldService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class CustomFieldController extends Controller
{
    public function __construct(
        IRequest $request,
        private readonly CustomFieldService $fieldService,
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
    public function index(string $pageId): JSONResponse
    {
        $fields = $this->fieldService->getFieldsForPage($this->userId(), $pageId);
        return new JSONResponse(array_map(fn($f) => [
            'id' => $f->getId(),
            'field_key' => $f->getFieldKey(),
            'field_type' => $f->getFieldType(),
            'label' => $f->getLabel(),
            'required' => $f->getRequired(),
            'options' => $f->getOptions(),
            'sort_order' => $f->getSortOrder(),
        ], $fields));
    }

    /** @NoAdminRequired */
    #[NoAdminRequired]
    public function create(string $pageId): JSONResponse
    {
        $data = $this->request->getParams();
        try {
            $field = $this->fieldService->createField($this->userId(), $pageId, $data);
        } catch (\InvalidArgumentException $e) {
            return new JSONResponse(['error' => $e->getMessage()], 400);
        }
        return new JSONResponse(['id' => $field->getId(), 'field_key' => $field->getFieldKey()], 201);
    }

    /** @NoAdminRequired */
    #[NoAdminRequired]
    public function update(int $id): JSONResponse
    {
        $data = $this->request->getParams();
        try {
            $field = $this->fieldService->updateField($id, $this->userId(), $data);
        } catch (DoesNotExistException) {
            return new JSONResponse(['error' => 'Not found.'], 404);
        }
        return new JSONResponse(['id' => $field->getId()]);
    }

    /** @NoAdminRequired */
    #[NoAdminRequired]
    public function destroy(int $id): JSONResponse
    {
        $this->fieldService->deleteField($id, $this->userId());
        return new JSONResponse(['deleted' => $id]);
    }
}
