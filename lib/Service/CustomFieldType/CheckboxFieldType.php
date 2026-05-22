<?php

declare(strict_types=1);

namespace OCA\Appointments\Service\CustomFieldType;

class CheckboxFieldType implements CustomFieldTypeInterface
{
    public function getTypeId(): string { return 'checkbox'; }

    public function validate(mixed $value, bool $required): ?string
    {
        if ($required && empty($value)) {
            return 'This field is required.';
        }
        return null;
    }

    public function sanitize(mixed $value): string
    {
        return !empty($value) ? 'yes' : 'no';
    }

    public function renderHtml(string $key, string $label, bool $required, ?string $options): string
    {
        $req = $required ? ' required' : '';
        $esc = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $escKey = htmlspecialchars($key, ENT_QUOTES, 'UTF-8');
        return <<<HTML
        <div class="appt-field appt-field--checkbox">
            <input type="checkbox" id="appt_cf_{$escKey}" name="cf_{$escKey}" value="1"{$req}>
            <label for="appt_cf_{$escKey}">{$esc}</label>
        </div>
        HTML;
    }
}
