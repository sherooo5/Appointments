<?php

declare(strict_types=1);

namespace OCA\Appointments\Service;

use OCA\Appointments\Db\PendingAction;
use OCA\Appointments\Db\PendingActionMapper;
use OCA\Appointments\Events\BookingApprovedEvent;
use OCA\Appointments\Events\BookingRejectedEvent;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\ICalendar\IManager as ICalendarManager;
use Psr\Log\LoggerInterface;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Reader;

class ApprovalService
{
    public function __construct(
        private readonly PendingActionMapper $pendingMapper,
        private readonly IEventDispatcher $dispatcher,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Approve a booking: set STATUS:CONFIRMED, dispatch BookingApprovedEvent.
     *
     * @throws \RuntimeException on invalid token
     */
    public function approve(string $token): void
    {
        $pending = $this->loadAndValidate($token, PendingAction::ACTION_APPROVE);
        $this->pendingMapper->invalidateByEventUri($pending->getEventUri());
        $this->dispatcher->dispatch(BookingApprovedEvent::class, new BookingApprovedEvent(
            userId: $pending->getUserId(),
            pageId: $pending->getPageId(),
            eventUri: $pending->getEventUri(),
            attendeeEmail: $pending->getAttendeeEmail() ?? '',
            attendeeName: $pending->getAttendeeName() ?? '',
        ));
    }

    /**
     * Reject a booking: dispatch BookingRejectedEvent (event deletion handled by listener).
     *
     * @throws \RuntimeException on invalid token
     */
    public function reject(string $token): void
    {
        $pending = $this->loadAndValidate($token, PendingAction::ACTION_REJECT);
        $this->pendingMapper->invalidateByEventUri($pending->getEventUri());
        $this->dispatcher->dispatch(BookingRejectedEvent::class, new BookingRejectedEvent(
            userId: $pending->getUserId(),
            pageId: $pending->getPageId(),
            eventUri: $pending->getEventUri(),
            attendeeEmail: $pending->getAttendeeEmail() ?? '',
            attendeeName: $pending->getAttendeeName() ?? '',
        ));
    }

    /**
     * Load and validate a pending action token, then mark it as used.
     *
     * @throws \RuntimeException
     */
    private function loadAndValidate(string $token, string expectedAction): PendingAction
    {
        try {
            $pending = $this->pendingMapper->findByToken($token);
        } catch (DoesNotExistException) {
            throw new \RuntimeException('Token not found or already used.');
        }

        if ($pending->getType() !== PendingAction::TYPE_ORGANIZER) {
            throw new \RuntimeException('Token type mismatch.');
        }

        if ($pending->getAction() !== $expectedAction) {
            throw new \RuntimeException('Token action mismatch.');
        }

        if ($pending->getExpiresAt() < time()) {
            $pending->setStatus(PendingAction::STATUS_EXPIRED);
            $this->pendingMapper->update($pending);
            throw new \RuntimeException('Token has expired.');
        }

        $pending->setStatus(PendingAction::STATUS_USED);
        $this->pendingMapper->update($pending);
        return $pending;
    }
}
