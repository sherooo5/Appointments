<?php

declare(strict_types=1);

namespace OCA\Appointments\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method string getUserId()
 * @method void setUserId(string $userId)
 * @method string getName()
 * @method void setName(string $name)
 * @method string getType()
 * @method void setType(string $type)
 * @method string getSubject()
 * @method void setSubject(string $subject)
 * @method string getBody()
 * @method void setBody(string $body)
 * @method string getHtmlBody()
 * @method void setHtmlBody(string $htmlBody)
 * @method int getCreatedAt()
 * @method void setCreatedAt(int $ts)
 * @method int getUpdatedAt()
 * @method void setUpdatedAt(int $ts)
 */
class MailTemplate extends Entity
{
    public const TYPE_THANKS_PAGE = 'thanks_page';
    public const TYPE_ATTENDEE_CONFIRM = 'attendee_confirm';
    public const TYPE_ORGANIZER_NOTIFY = 'organizer_notify';
    public const TYPE_FINAL_CONFIRM = 'final_confirm';
    public const TYPE_REJECT = 'reject';

    public const ALL_TYPES = [
        self::TYPE_THANKS_PAGE,
        self::TYPE_ATTENDEE_CONFIRM,
        self::TYPE_ORGANIZER_NOTIFY,
        self::TYPE_FINAL_CONFIRM,
        self::TYPE_REJECT,
    ];

    protected string $userId = '';
    protected string $name = '';
    protected string $type = '';
    protected string $subject = '';
    protected string $body = '';
    protected ?string $htmlBody = null;
    protected int $createdAt = 0;
    protected int $updatedAt = 0;
}
