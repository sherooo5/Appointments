<?php

declare(strict_types=1);

namespace OCA\Appointments\Service;

use OCA\Appointments\Service\CustomFieldType\CheckboxFieldType;
use OCA\Appointments\Service\CustomFieldType\CustomFieldTypeInterface;
use OCA\Appointments\Service\CustomFieldType\DateFieldType;
use OCA\Appointments\Service\CustomFieldType\DropdownFieldType;
use OCA\Appointments\Service\CustomFieldType\TextFieldType;

class CustomFieldTypeRegistry
{
    /** @var array<string, CustomFieldTypeInterface> */
    private array $types = [];

    public function __construct(
        TextFieldType $text,
        DropdownFieldType $dropdown,
        CheckboxFieldType $checkbox,
        DateFieldType $date,
    ) {
        foreach ([$text, $dropdown, $checkbox, $date] as $type) {
            $this->types[$type->getTypeId()] = $type;
        }
    }

    public function get(string $typeId): ?CustomFieldTypeInterface
    {
        return $this->types[$typeId] ?? null;
    }

    /** @return CustomFieldTypeInterface[] */
    public function all(): array
    {
        return $this->types;
    }
}
