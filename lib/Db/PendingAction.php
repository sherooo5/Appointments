<?php

declare(strict_types=1);

namespace OCA\Appointments\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method string getToken()
 * @method void setToken(string $token)
 * @method string getType()
 * @method void setType(string $type)
 * @method string getAction()
 * @method void setAction(string $action)
 * @method string getEventUri()
 * @method void setEventUri(string $uri)
 * @method string getPageId()
 * @method void setPageId(string $pageId)
 * @method string getUserId()
 * @method void setUserId(string $userId)
 * @method string|null getAttendeeEmail()
 * @method void setAttendeeEmail(?string $email)
 * @method string|null getAttendeeName()
 * @method void setAttendeeName(?string $name)
 * @method int getCreatedAt()
 * @method void setCreatedAt(int $ts)
 * @method int getExpiresAt()
 * @method void setExpiresAt(int $ts)
 * @method string getStatus()
 * @method void setStatus(string $status)
 */
class PendingAction extends Entity
{
    public const TYPE_ATTENDEE = 'attendee';
    public const TYPE_ORGANIZER = 'organizer';

    public const ACTION_CONFIRM = 'confirm';
    public const ACTION_APPROVE = 'approve';
    public const ACTION_REJECT = 'reject';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_USED = 'used';
    public const STATUS_EXPIRED = 'expired';

    protected string $token = '';
    protected string $type = '';
    protected string $action = '';
    protected string $eventUri = '';
    protected string $pageId = '';
    protected string $userId = '';
    protected ?string $attendeeEmail = null;
    protected ?string $attendeeName = null;
    protected int $createdAt = 0;
    protected int $expiresAt = 0;
    protected string $status = self::STATUS_ACTIVE;
}
