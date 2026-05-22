<?php

declare(strict_types=1);

namespace OCA\Appointments\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method string getUserId()
 * @method void setUserId(string $userId)
 * @method string getPageId()
 * @method void setPageId(string $pageId)
 * @method string getFieldKey()
 * @method void setFieldKey(string $key)
 * @method string getFieldType()
 * @method void setFieldType(string $type)
 * @method string getLabel()
 * @method void setLabel(string $label)
 * @method bool getRequired()
 * @method void setRequired(bool $required)
 * @method string|null getOptions()
 * @method void setOptions(?string $options)
 * @method int getSortOrder()
 * @method void setSortOrder(int $order)
 */
class CustomField extends Entity
{
    public const TYPE_TEXT = 'text';
    public const TYPE_DROPDOWN = 'dropdown';
    public const TYPE_CHECKBOX = 'checkbox';
    public const TYPE_DATE = 'date';

    protected string $userId = '';
    protected string $pageId = '';
    protected string $fieldKey = '';
    protected string $fieldType = '';
    protected string $label = '';
    protected bool $required = false;
    protected ?string $options = null;
    protected int $sortOrder = 0;
}
