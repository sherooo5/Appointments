<?php

namespace Unit;

use OCA\Appointments\Db\CustomField;
use OCA\Appointments\Db\CustomFieldMapper;
use OCA\Appointments\Service\CustomFieldService;
use OCA\Appointments\Service\CustomFieldType\CheckboxFieldType;
use OCA\Appointments\Service\CustomFieldType\DateFieldType;
use OCA\Appointments\Service\CustomFieldType\DropdownFieldType;
use OCA\Appointments\Service\CustomFieldType\TextFieldType;
use OCA\Appointments\Service\CustomFieldTypeRegistry;
use PHPUnit\Framework\TestCase;

class CustomFieldServiceTest extends TestCase
{
    private $mapper;
    private CustomFieldTypeRegistry $registry;
    private CustomFieldService $service;

    protected function setUp(): void
    {
        $this->mapper = $this->createMock(CustomFieldMapper::class);
        // real registry — the strategies are pure logic
        $this->registry = new CustomFieldTypeRegistry(
            new TextFieldType(),
            new DropdownFieldType(),
            new CheckboxFieldType(),
            new DateFieldType()
        );
        $this->service = new CustomFieldService($this->mapper, $this->registry);
    }

    private function field(string $key, string $type, bool $required = false): CustomField
    {
        $f = new CustomField();
        $f->setFieldKey($key);
        $f->setFieldType($type);
        $f->setRequired($required);
        $f->setLabel(ucfirst($key));
        return $f;
    }

    public function testCreateFieldRejectsUnknownType()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service->createField('u1', 'p0', [
            'label' => 'X', 'field_type' => 'bogus', 'required' => false,
        ]);
    }

    public function testCreateFieldGeneratesKeyAndInserts()
    {
        $this->mapper->expects($this->once())->method('insert')
            ->willReturnArgument(0);

        $field = $this->service->createField('u1', 'p0', [
            'label' => 'Phone Number', 'field_type' => 'text', 'required' => true,
        ]);

        $this->assertMatchesRegularExpression('/^phone_number_[0-9a-f]{6}$/', $field->getFieldKey());
        $this->assertSame('text', $field->getFieldType());
        $this->assertTrue($field->getRequired());
    }

    public function testValidateAggregatesOnlyFailingFields()
    {
        $fields = [
            $this->field('reason', 'text', true),   // required, will be empty -> error
            $this->field('notes', 'text', false),   // optional, ok
        ];
        $errors = $this->service->validate($fields, ['reason' => '', 'notes' => 'hi']);

        $this->assertArrayHasKey('reason', $errors);
        $this->assertArrayNotHasKey('notes', $errors);
    }

    public function testValidatePassesWhenRequiredFilled()
    {
        $fields = [$this->field('reason', 'text', true)];
        $errors = $this->service->validate($fields, ['reason' => 'because']);
        $this->assertSame([], $errors);
    }

    public function testSanitizeMapsValuesByType()
    {
        $fields = [
            $this->field('agree', 'checkbox', false),
            $this->field('name', 'text', false),
        ];
        $out = $this->service->sanitize($fields, ['agree' => '1', 'name' => ' <b>Bob</b> ']);

        $this->assertSame('yes', $out['agree']);
        $this->assertSame('Bob', $out['name']);
    }

    public function testRegistryKnowsAllFourTypes()
    {
        $this->assertNotNull($this->registry->get('text'));
        $this->assertNotNull($this->registry->get('dropdown'));
        $this->assertNotNull($this->registry->get('checkbox'));
        $this->assertNotNull($this->registry->get('date'));
        $this->assertNull($this->registry->get('unknown'));
        $this->assertCount(4, $this->registry->all());
    }
}
