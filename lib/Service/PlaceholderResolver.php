<?php

declare(strict_types=1);

namespace OCA\Appointments\Service;

use Sabre\VObject\Component\VEvent;

class PlaceholderResolver
{
    /**
     * Replace {{placeholder}} tokens in a string.
     *
     * @param string $text    Template text with {{placeholders}}
     * @param array<string,string> $data  Key-value map
     */
    public function resolve(string $text, array $data): string
    {
        return preg_replace_callback('/\{\{(\w+)\}\}/', function (array $m) use ($data): string {
            return $data[$m[1]] ?? '';
        }, $text) ?? $text;
    }

    /**
     * Extract all {{placeholder}} names from a template string.
     *
     * @return string[]
     */
    public function extractPlaceholders(string $text): array
    {
        preg_match_all('/\{\{(\w+)\}\}/', $text, $matches);
        return array_unique($matches[1]);
    }

    /**
     * Build a data map from a VEvent's X-APPT-FIELD-* properties.
     * Keys are lowercased field keys, e.g. X-APPT-FIELD-PHONE → 'phone'.
     *
     * @return array<string,string>
     */
    public function extractCustomFieldData(VEvent $event): array
    {
        $data = [];
        foreach ($event->children() as $prop) {
            $name = $prop->name;
            if (str_starts_with($name, 'X-APPT-FIELD-')) {
                $key = strtolower(substr($name, strlen('X-APPT-FIELD-')));
                $data[$key] = $prop->getValue();
            }
        }
        return $data;
    }
}
