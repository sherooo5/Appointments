<?php

declare(strict_types=1);

namespace OCA\Appointments\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method string getUserId()
 * @method void setUserId(string $userId)
 * @method string getPageId()
 * @method void setPageId(string $pageId)
 * @method string getType()
 * @method void setType(string $type)
 * @method int getTemplateId()
 * @method void setTemplateId(int $templateId)
 */
class TemplateAssignment extends Entity
{
    protected string $userId = '';
    protected string $pageId = '';
    protected string $type = '';
    protected int $templateId = 0;
}
