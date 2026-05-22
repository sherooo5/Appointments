<?php

declare(strict_types=1);

namespace OCA\Appointments\Service;

use OCA\Appointments\Db\CustomField;
use OCA\Appointments\Db\CustomFieldMapper;
use OCP\AppFramework\Db\DoesNotExistException;

class CustomFieldService
{
    public function __construct(
        private readonly CustomFieldMapper $mapper,
        private readonly CustomFieldTypeRegistry $typeRegistry,
    ) {
    }

    /** @return CustomField[] */
    public function getFieldsForPage(string $userId, string $pageId): array
    {
        return $this->mapper->findByPage($userId, $pageId);
    }

    /** @param array{label:string,field_type:string,required:bool,options:string|null,sort_order:int} $data */
    public function createField(string $userId, string $pageId, array $data): CustomField
    {
        if ($this->typeRegistry->get($data['field_type']) === null) {
            throw new \InvalidArgumentException('Unknown field type: ' . $data['field_type']);
        }
        $field = new CustomField();
        $field->setUserId($userId);
        $field->setPageId($pageId);
        $field->setFieldKey($this->generateKey($data['label']));
        $field->setFieldType($data['field_type']);
        $field->setLabel($data['label']);
        $field->setRequired($data['required'] ?? false);
        $field->setOptions($data['options'] ?? null);
        $field->setSortOrder($data['sort_order'] ?? 0);
        return $this->mapper->insert($field);
    }

    /** @param array{label?:string,required?:bool,options?:string|null,sort_order?:int} $data */
    public function updateField(int $id, string $userId, array $data): CustomField
    {
        $field = $this->mapper->findByIdAndUser($id, $userId);
        if (isset($data['label'])) $field->setLabel($data['label']);
        if (isset($data['required'])) $field->setRequired($data['required']);
        if (array_key_exists('options', $data)) $field->setOptions($data['options']);
        if (isset($data['sort_order'])) $field->setSortOrder($data['sort_order']);
        return $this->mapper->update($field);
    }

    public function deleteField(int $id, string $userId): void
    {
        $this->mapper->deleteByIdAndUser($id, $userId);
    }

    /**
     * Validate submitted custom field values.
     *
     * @param CustomField[] $fields
     * @param array<string,mixed> $submitted  Map of field_key → raw value
     * @return array<string,string>  Map of field_key → error message
     */
    public function validate(array $fields, array $submitted): array
    {
        $errors = [];
        foreach ($fields as $field) {
            $type = $this->typeRegistry->get($field->getFieldType());
            if ($type === null) continue;
            $value = $submitted[$field->getFieldKey()] ?? null;
            $error = $type->validate($value, $field->getRequired());
            if ($error !== null) {
                $errors[$field->getFieldKey()] = $error;
            }
        }
        return $errors;
    }

    /**
     * Sanitize and collect submitted values for storage.
     *
     * @param CustomField[] $fields
     * @param array<string,mixed> $submitted
     * @return array<string,string>  field_key → sanitized value
     */
    public function sanitize(array $fields, array $submitted): array
    {
        $result = [];
        foreach ($fields as $field) {
            $type = $this->typeRegistry->get($field->getFieldType());
            if ($type === null) continue;
            $result[$field->getFieldKey()] = $type->sanitize($submitted[$field->getFieldKey()] ?? '');
        }
        return $result;
    }

    private function generateKey(string $label): string
    {
        $base = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $label) ?? 'field');
        return substr(trim($base, '_'), 0, 48) . '_' . substr(bin2hex(random_bytes(3)), 0, 6);
    }
}
