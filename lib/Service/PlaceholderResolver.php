<?php

declare(strict_types=1);

namespace OCA\Appointments\Service;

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
}
