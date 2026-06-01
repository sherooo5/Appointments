<?php

declare(strict_types=1);

namespace OCA\Appointments\Listener;

use OCA\Appointments\Backend\HintVar;
use OCA\Appointments\Db\PendingActionMapper;
use OCA\Appointments\Events\BookingRejectedEvent;
use OCP\Calendar\Events\CalendarObjectMovedToTrashEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use Psr\Log\LoggerInterface;

/**
 * When an organizer deletes (trashes) a booking that is still awaiting approval,
 * treat it like a rejection: send the page's default rejection email (the
 * assigned reject template, via templateId 0) instead of the generic upstream
 * cancellation email, and invalidate the now-stale approve/reject tokens.
 *
 * Runs at a higher priority than DavListener so it can set HintVar::APPT_SUPPRESS
 * first, suppressing the duplicate upstream cancellation email.
 *
 * @template-implements IEventListener<CalendarObjectMovedToTrashEvent>
 */
class AppointmentTrashedListener implements IEventListener
{
    public function __construct(
        private readonly PendingActionMapper $pendingMapper,
        private readonly \OCP\EventDispatcher\IEventDispatcher $dispatcher,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function handle(Event $event): void
    {
        if (!($event instanceof CalendarObjectMovedToTrashEvent)) {
            return;
        }

        // If the app itself initiated this deletion (approve / reject / auto-reject
        // all set APPT_SUPPRESS before touching the calendar), it already sends the
        // appropriate email and invalidates the tokens — do NOT double-handle.
        // A manual deletion via the Calendar app leaves the hint at APPT_NONE.
        if (HintVar::getHint() === HintVar::APPT_SUPPRESS) {
            return;
        }

        $objectData = $event->getObjectData();
        $uri = $objectData['uri'] ?? null;
        if (!is_string($uri) || $uri === '') {
            return;
        }

        // Only act on bookings that are still awaiting an organizer decision.
        // Confirmed/normal events have no active organizer token -> upstream
        // cancellation behaviour is left untouched.
        $pending = $this->pendingMapper->findActiveOrganizerByEventUri($uri);
        if ($pending === null) {
            return;
        }

        // Suppress the upstream DavListener cancellation email (same request).
        HintVar::setHint(HintVar::APPT_SUPPRESS);

        // Invalidate the stale approve/reject tokens for this booking.
        $this->pendingMapper->invalidateByEventUri($uri);

        // Send the default rejection email (templateId 0 -> page-assigned reject
        // template, i.e. the configured default reason).
        try {
            $this->dispatcher->dispatch(BookingRejectedEvent::class, new BookingRejectedEvent(
                userId: $pending->getUserId(),
                pageId: $pending->getPageId(),
                eventUri: $uri,
                attendeeEmail: $pending->getAttendeeEmail() ?? '',
                attendeeName: $pending->getAttendeeName() ?? '',
                customFields: [],
                reason: '',
                templateId: 0,
            ));
        } catch (\Throwable $e) {
            $this->logger->error('AppointmentTrashedListener: ' . $e->getMessage());
        }
    }
}
