<?php

declare(strict_types=1);

namespace OCA\Appointments\Service\CustomFieldType;

interface CustomFieldTypeInterface
{
    public function getTypeId(): string;

    /** Validate submitted value. Returns error message or null on success. */
    public function validate(mixed $value, bool $required): ?string;

    /** Sanitize raw submitted value to a safe string for storage. */
    public function sanitize(mixed $value): string;

    /** Render the field as HTML for the public booking form. */
    public function renderHtml(string $key, string $label, bool $required, ?string $options): string;
}
