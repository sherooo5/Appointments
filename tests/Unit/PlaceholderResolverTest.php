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

    public function testResolveReplacesKnownTokens()
    {
        $out = $this->resolver->resolve(
            'Hello {{name}}, your appointment is on {{date}}.',
            ['name' => 'Alice', 'date' => '2026-06-01']
        );
        $this->assertSame('Hello Alice, your appointment is on 2026-06-01.', $out);
    }

    public function testResolveReplacesUnknownTokenWithEmptyString()
    {
        $out = $this->resolver->resolve('A {{missing}} B', []);
        $this->assertSame('A  B', $out);
    }

    public function testResolveLeavesTextWithoutTokensUnchanged()
    {
        $text = 'No placeholders here.';
        $this->assertSame($text, $this->resolver->resolve($text, ['name' => 'x']));
    }

    public function testResolveHandlesRepeatedToken()
    {
        $out = $this->resolver->resolve('{{x}}-{{x}}', ['x' => 'A']);
        $this->assertSame('A-A', $out);
    }

    public function testExtractPlaceholdersReturnsUniqueNames()
    {
        $names = $this->resolver->extractPlaceholders('{{a}} {{b}} {{a}} text {{c}}');
        sort($names);
        $this->assertSame(['a', 'b', 'c'], $names);
    }

    public function testExtractPlaceholdersEmptyWhenNone()
    {
        $this->assertSame([], $this->resolver->extractPlaceholders('plain text'));
    }

    public function testExtractCustomFieldDataReadsApptFieldProperties()
    {
        $vcal = new VCalendar();
        $event = $vcal->add('VEVENT', [
            'SUMMARY' => 'Test',
        ]);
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

    public function testExtractCustomFieldDataEmptyWhenNoApptFields()
    {
        $vcal = new VCalendar();
        $event = $vcal->add('VEVENT', ['SUMMARY' => 'Test']);
        $this->assertSame([], $this->resolver->extractCustomFieldData($event));
    }

    public function testCustomFieldDataResolvesAsPlaceholders()
    {
        $vcal = new VCalendar();
        $event = $vcal->add('VEVENT', ['SUMMARY' => 'Test']);
        $event->add('X-APPT-FIELD-PHONE', '555');

        $data = $this->resolver->extractCustomFieldData($event);
        $out = $this->resolver->resolve('Call {{phone}}', $data);
        $this->assertSame('Call 555', $out);
    }
}
