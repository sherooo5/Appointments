<?php

declare(strict_types=1);

namespace OCA\Appointments\Service\CustomFieldType;

class DateFieldType implements CustomFieldTypeInterface
{
    public function getTypeId(): string { return 'date'; }

    public function validate(mixed $value, bool $required): ?string
    {
        $str = trim((string) $value);
        if ($required && $str === '') {
            return 'This field is required.';
        }
        if ($str !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $str)) {
            return 'Invalid date format (YYYY-MM-DD).';
        }
        return null;
    }

    public function sanitize(mixed $value): string
    {
        $str = trim((string) $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $str)) {
            return $str;
        }
        return '';
    }

    public function renderHtml(string $key, string $label, bool $required, ?string $options): string
    {
        $req = $required ? ' required' : '';
        $esc = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $escKey = htmlspecialchars($key, ENT_QUOTES, 'UTF-8');
        return <<<HTML
        <div class="appt-field appt-field--date">
            <label for="appt_cf_{$escKey}">{$esc}</label>
            <input type="date" id="appt_cf_{$escKey}" name="cf_{$escKey}"{$req}>
        </div>
        HTML;
    }
}
