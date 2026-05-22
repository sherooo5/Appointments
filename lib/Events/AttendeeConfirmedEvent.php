<?php

declare(strict_types=1);

namespace OCA\Appointments\Events;

use OCP\EventDispatcher\Event;

class AttendeeConfirmedEvent extends Event
{
    public function __construct(
        private readonly string $userId,
        private readonly string $pageId,
        private readonly string $eventUri,
        private readonly string $attendeeName,
        private readonly string $attendeeEmail,
    ) {
        parent::__construct();
    }

    public function getUserId(): string { return $this->userId; }
    public function getPageId(): string { return $this->pageId; }
    public function getEventUri(): string { return $this->eventUri; }
    public function getAttendeeName(): string { return $this->attendeeName; }
    public function getAttendeeEmail(): string { return $this->attendeeEmail; }
}
