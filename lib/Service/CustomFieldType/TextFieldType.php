<?php

declare(strict_types=1);

namespace OCA\Appointments\Service\CustomFieldType;

class TextFieldType implements CustomFieldTypeInterface
{
    public function getTypeId(): string { return 'text'; }

    public function validate(mixed $value, bool $required): ?string
    {
        $str = trim((string) $value);
        if ($required && $str === '') {
            return 'This field is required.';
        }
        return null;
    }

    public function sanitize(mixed $value): string
    {
        return htmlspecialchars(trim((string) $value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function renderHtml(string $key, string $label, bool $required, ?string $options): string
    {
        $req = $required ? ' required' : '';
        $esc = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $escKey = htmlspecialchars($key, ENT_QUOTES, 'UTF-8');
        return <<<HTML
        <div class="appt-field appt-field--text">
            <label for="appt_cf_{$escKey}">{$esc}</label>
            <input type="text" id="appt_cf_{$escKey}" name="cf_{$escKey}"{$req}>
        </div>
        HTML;
    }
}
