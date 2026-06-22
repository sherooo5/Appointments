<?php

namespace Unit;

use OCA\Appointments\Service\PlaceholderResolver;
use PHPUnit\Framework\TestCase;
use Sabre\VObject\Component\VCalendar;

class PlaceholderResolverTest extends TestCase
{
    private PlaceholderResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new PlaceholderResolver();
    }

    public function testResolveReplacesKnownTokens(): void
    {
        $out = $this->resolver->resolve(
            'Hello {{name}}, your appointment is on {{date}}.',
            ['name' => 'Alice', 'date' => '2026-06-01']
        );
        $this->assertSame('Hello Alice, your appointment is on 2026-06-01.', $out);
    }

    public function testResolveReplacesUnknownTokenWithEmptyString(): void
    {
        $out = $this->resolver->resolve('A {{missing}} B', []);
        $this->assertSame('A  B', $out);
    }

    public function testResolveLeavesTextWithoutTokensUnchanged(): void
    {
        $text = 'No placeholders here.';
        $this->assertSame($text, $this->resolver->resolve($text, ['name' => 'x']));
    }

    public function testResolveHandlesRepeatedToken(): void
    {
        $out = $this->resolver->resolve('{{x}}-{{x}}', ['x' => 'A']);
        $this->assertSame('A-A', $out);
    }

    public function testExtractPlaceholdersReturnsUniqueNames(): void
    {
        $names = $this->resolver->extractPlaceholders('{{a}} {{b}} {{a}} text {{c}}');
        sort($names);
        $this->assertSame(['a', 'b', 'c'], $names);
    }

    public function testExtractPlaceholdersEmptyWhenNone(): void
    {
        $this->assertSame([], $this->resolver->extractPlaceholders('plain text'));
    }

    public function testExtractCustomFieldDataReadsApptFieldProperties(): void
    {
        $vcal = new VCalendar();
        $event = $vcal->add('VEVENT', ['SUMMARY' => 'Test']);
        $event->add('X-APPT-FIELD-PHONE', '+49 123 456');
        $event->add('X-APPT-FIELD-NOTES', 'first visit');
        $event->add('LOCATION', 'ignored');

        $data = $this->resolver->extractCustomFieldData($event);

        $this->assertArrayHasKey('phone', $data);
        $this->assertArrayHasKey('notes', $data);
        $this->assertSame('+49 123 456', $data['phone']);
        $this->assertSame('first visit', $data['notes']);
        $this->assertArrayNotHasKey('location', $data);
    }

    public function testExtractCustomFieldDataEmptyWhenNoApptFields(): void
    {
        $vcal = new VCalendar();
        $event = $vcal->add('VEVENT', ['SUMMARY' => 'Test']);
        $this->assertSame([], $this->resolver->extractCustomFieldData($event));
    }

    public function testCustomFieldDataResolvesAsPlaceholders(): void
    {
        $vcal = new VCalendar();
        $event = $vcal->add('VEVENT', ['SUMMARY' => 'Test']);
        $event->add('X-APPT-FIELD-PHONE', '555');

        $data = $this->resolver->extractCustomFieldData($event);
        $out  = $this->resolver->resolve('Call {{phone}}', $data);
        $this->assertSame('Call 555', $out);
    }

    // ============ XSS / HTML-Escaping Tests (P0) ============

    public function testResolvePlainModePassesMaliciousUnchanged(): void
    {
        $malicious = "<script>alert('xss')</script>";
        $data      = ['name' => $malicious];

        // Ohne html-Flag: wie bisher — KEIN Escaping (Backward Compatibility)
        $out = $this->resolver->resolve('Hello {{name}}', $data, false);
        $this->assertSame("Hello {$malicious}", $out);
    }

    public function testResolveHtmlModeEscapesScriptTag(): void
    {
        $data = ['name' => "<script>alert('xss')</script>"];

        $out = $this->resolver->resolve('Hello {{name}}', $data, true);

        $this->assertNotSame("Hello <script>alert('xss')</script>", $out);
        $this->assertStringContainsString('&lt;script&gt;', $out);
        $this->assertStringNotContainsString('<script>', $out);
    }

    public function testResolveHtmlEmptyValueRemainsEmpty(): void
    {
        $data = ['value' => ''];
        $out  = $this->resolver->resolve('{{value}}', $data, true);

        $this->assertSame('', $out);
    }

    public function testResolveHtmlEscapesAnglesAndAmpersand(): void
    {
        $data = ['html' => '<b>bold & italic</b> "quotes"'];
        $out  = $this->resolver->resolve('{{html}}', $data, true);

        $this->assertStringContainsString('&lt;', $out);
        $this->assertStringContainsString('&gt;', $out);
        $this->assertStringContainsString('&amp;', $out);
        $this->assertStringContainsString('&quot;', $out);
    }

    public function testResolveHtmlMultiplePlaceholdersAllEscaped(): void
    {
        $data = [
            'name'  => '<img onerror=alert(1)>',
            'email' => 'user@test.com <admin@evil.org>',
            'safe'  => 'clean_value',
        ];

        $out = $this->resolver->resolve('{{name}} | {{email}} | {{safe}}', $data, true);

        // Kein unescaped script/img tag darf vorkommen
        $this->assertStringNotContainsString('<img', $out);
        $this->assertSame(3, substr_count($out, '&lt;'));
    }

    public function testResolveHtmlResistsMaliciousCustomField(): void
    {
        // Simuliert XSS via CALDAV Custom Field (X-APPT-FIELD-NOTES)
        $vcal = new VCalendar();
        $event = $vcal->add('VEVENT', ['SUMMARY' => 'Test']);

        $maliciousHtml = '<img src=x onerror=alert(1)>';
        $event->add('X-APPT-FIELD-NOTES', $maliciousHtml);
        $event->add('X-APPT-FIELD-PHONE', '+49 123');

        $data       = $this->resolver->extractCustomFieldData($event);
        $plainOut   = $this->resolver->resolve('{{notes}}', $data, false);
        $htmlOut    = $this->resolver->resolve('{{notes}}', $data, true);

        // Plain: unveraendert (wie vorher)
        $this->assertSame($maliciousHtml, $plainOut);

        // HTML: escaped!
        $this->assertStringNotContainsString('onerror=', $htmlOut);
        $this->assertStringContainsString('&lt;img', $htmlOut);
    }

    public function testResolveUrlInPlainTextModeUnchanged(): void
    {
        $url = 'https://example.com/callback?token=abc&next=/foo';
        $out = $this->resolver->resolve('{{url}}', ['url' => $url], false);
        $this->assertSame($url, $out);
    }

    public function testResolveHtmlDoesNotDamageExistingHtmlEntitiesInTemplate(): void
    {
        // Der Template-Text selbst (ohne placeholder) bleibt intakt
        $out = $this->resolver->resolve('&lt;html&gt; {{name}} &lt;/html&gt;', ['name' => 'foo'], true);

        // Das Template-html Entities muessen erhalten bleiben
        $this->assertStringContainsString('&lt;html&gt;', $out);
    }
}
