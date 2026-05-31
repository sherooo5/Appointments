<?php

namespace Unit;

use OCA\Appointments\Service\CustomFieldType\CheckboxFieldType;
use OCA\Appointments\Service\CustomFieldType\DateFieldType;
use OCA\Appointments\Service\CustomFieldType\DropdownFieldType;
use OCA\Appointments\Service\CustomFieldType\TextFieldType;
use PHPUnit\Framework\TestCase;

class CustomFieldTypeTest extends TestCase
{
    // --- TextFieldType ---

    public function testTextRequiredRejectsEmpty()
    {
        $t = new TextFieldType();
        $this->assertNotNull($t->validate('', true));
        $this->assertNotNull($t->validate('   ', true));
    }

    public function testTextOptionalAcceptsEmpty()
    {
        $t = new TextFieldType();
        $this->assertNull($t->validate('', false));
    }

    public function testTextSanitizeStripsTagsAndControlChars()
    {
        $t = new TextFieldType();
        // No HTML escaping: values go into iCal + plain-text mail
        $this->assertSame('Tom & Jerry', $t->sanitize('Tom & Jerry'));
        $this->assertSame('hello', $t->sanitize("  <b>hello</b>  "));
        $this->assertSame('ab', $t->sanitize("a\x00\x07b"));
    }

    public function testTextRenderHtmlEscapesLabelAndKey()
    {
        $t = new TextFieldType();
        $html = $t->renderHtml('phone', '<script>x</script>', true, null);
        $this->assertStringContainsString('name="cf_phone"', $html);
        $this->assertStringContainsString('required', $html);
        $this->assertStringNotContainsString('<script>x</script>', $html);
    }

    // --- DropdownFieldType ---

    public function testDropdownRenderHtmlBuildsOptionsFromJson()
    {
        $d = new DropdownFieldType();
        $html = $d->renderHtml('opt', 'Choose', false, json_encode(['A', 'B']));
        $this->assertStringContainsString('<select', $html);
        $this->assertStringContainsString('>A<', $html);
        $this->assertStringContainsString('>B<', $html);
    }

    public function testDropdownRenderHtmlHandlesNullOptions()
    {
        $d = new DropdownFieldType();
        $html = $d->renderHtml('opt', 'Choose', false, null);
        $this->assertStringContainsString('<select', $html);
    }

    public function testDropdownSanitizeDoesNotEscape()
    {
        $d = new DropdownFieldType();
        $this->assertSame('A & B', $d->sanitize('A & B'));
    }

    // --- CheckboxFieldType ---

    public function testCheckboxSanitizeYesNo()
    {
        $c = new CheckboxFieldType();
        $this->assertSame('yes', $c->sanitize('1'));
        $this->assertSame('yes', $c->sanitize('on'));
        $this->assertSame('no', $c->sanitize(''));
        $this->assertSame('no', $c->sanitize(null));
    }

    public function testCheckboxRequiredRejectsUnchecked()
    {
        $c = new CheckboxFieldType();
        $this->assertNotNull($c->validate('', true));
        $this->assertNull($c->validate('1', true));
    }

    // --- DateFieldType ---

    public function testDateValidatesIsoFormat()
    {
        $d = new DateFieldType();
        $this->assertNull($d->validate('2026-06-01', true));
        $this->assertNotNull($d->validate('01.06.2026', true));
        $this->assertNotNull($d->validate('not-a-date', false));
    }

    public function testDateSanitizeKeepsValidDropsInvalid()
    {
        $d = new DateFieldType();
        $this->assertSame('2026-06-01', $d->sanitize('2026-06-01'));
        $this->assertSame('', $d->sanitize('garbage'));
    }

    public function testTypeIds()
    {
        $this->assertSame('text', (new TextFieldType())->getTypeId());
        $this->assertSame('dropdown', (new DropdownFieldType())->getTypeId());
        $this->assertSame('checkbox', (new CheckboxFieldType())->getTypeId());
        $this->assertSame('date', (new DateFieldType())->getTypeId());
    }
}
