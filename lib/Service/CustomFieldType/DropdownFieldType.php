<?php

declare(strict_types=1);

namespace OCA\Appointments\Service\CustomFieldType;

class DropdownFieldType implements CustomFieldTypeInterface
{
    public function getTypeId(): string { return 'dropdown'; }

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
        $choices = [];
        if ($options !== null) {
            $decoded = json_decode($options, true);
            if (is_array($decoded)) {
                $choices = $decoded;
            }
        }
        $opts = '<option value=""></option>';
        foreach ($choices as $choice) {
            $c = htmlspecialchars((string) $choice, ENT_QUOTES, 'UTF-8');
            $opts .= "<option value=\"{$c}\">{$c}</option>";
        }
        return <<<HTML
        <div class="appt-field appt-field--dropdown">
            <label for="appt_cf_{$escKey}">{$esc}</label>
            <select id="appt_cf_{$escKey}" name="cf_{$escKey}"{$req}>{$opts}</select>
        </div>
        HTML;
    }
}
