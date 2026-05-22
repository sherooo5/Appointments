<?php

declare(strict_types=1);

namespace OCA\Appointments\Listener;

use OCA\Appointments\Events\AttendeeConfirmedEvent;
use OCA\Appointments\Service\OrganizerNotifyService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IUserManager;
use Psr\Log\LoggerInterface;

/** @template-implements IEventListener<AttendeeConfirmedEvent> */
class AttendeeConfirmedListener implements IEventListener
{
    public function __construct(
        private readonly OrganizerNotifyService $notifyService,
        private readonly IUserManager $userManager,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function handle(Event $event): void
    {
        if (!($event instanceof AttendeeConfirmedEvent)) {
            return;
        }

        $userId = $event->getUserId();
        $user = $this->userManager->get($userId);
        if ($user === null) {
            $this->logger->warning('AttendeeConfirmedListener: user not found: ' . $userId);
            return;
        }

        $organizerEmail = $user->getEMailAddress();
        if (empty($organizerEmail)) {
            $this->logger->warning('AttendeeConfirmedListener: organizer has no email: ' . $userId);
            return;
        }

        // Date/time will be empty until the caller enriches the event with CalDAV data
        $appointmentTitle = '';
        $appointmentDate = '';
        $appointmentTime = '';

        $this->notifyService->notify(
            userId: $userId,
            pageId: $event->getPageId(),
            eventUri: $event->getEventUri(),
            attendeeName: $event->getAttendeeName(),
            attendeeEmail: $event->getAttendeeEmail(),
            appointmentTitle: $appointmentTitle,
            appointmentDate: $appointmentDate,
            appointmentTime: $appointmentTime,
            organizerEmail: $organizerEmail,
            organizerName: $user->getDisplayName(),
        );
    }
}
