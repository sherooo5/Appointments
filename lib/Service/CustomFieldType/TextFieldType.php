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
        // Values are stored as iCal X-APPT-FIELD-* properties and rendered into
        // plain-text emails — strip tags and control chars, do NOT HTML-escape.
        $str = strip_tags((string) $value);
        $str = preg_replace('/[\x00-\x1F\x7F]/u', '', $str) ?? '';
        return trim($str);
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
