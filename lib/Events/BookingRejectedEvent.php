<?php

declare(strict_types=1);

namespace OCA\Appointments\Events;

use OCP\EventDispatcher\Event;

class BookingRejectedEvent extends Event
{
    /** @param array<string,string> $customFields */
    public function __construct(
        private readonly string $userId,
        private readonly string $pageId,
        private readonly string $eventUri,
        private readonly string $attendeeEmail,
        private readonly string $attendeeName,
        private readonly array $customFields = [],
        private readonly string $reason = '',
    ) {
        parent::__construct();
    }

    public function getUserId(): string { return $this->userId; }
    public function getPageId(): string { return $this->pageId; }
    public function getEventUri(): string { return $this->eventUri; }
    public function getAttendeeEmail(): string { return $this->attendeeEmail; }
    public function getAttendeeName(): string { return $this->attendeeName; }
    /** @return array<string,string> */
    public function getCustomFields(): array { return $this->customFields; }
    public function getReason(): string { return $this->reason; }
}
