<?php

namespace Unit;

use OCA\Appointments\Db\PendingAction;
use OCA\Appointments\Db\PendingActionMapper;
use OCA\Appointments\Events\BookingRejectedEvent;
use OCA\Appointments\Listener\AppointmentTrashedListener;
use OCP\Calendar\Events\CalendarObjectMovedToTrashEvent;
use OCP\EventDispatcher\IEventDispatcher;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class AppointmentTrashedListenerTest extends TestCase
{
    private $pendingMapper;
    private $dispatcher;
    private AppointmentTrashedListener $listener;

    protected function setUp(): void
    {
        // reset the process-global hint so tests don't leak state into each other
        \OCA\Appointments\Backend\HintVar::setHint(\OCA\Appointments\Backend\HintVar::APPT_NONE);
        $this->pendingMapper = $this->createMock(PendingActionMapper::class);
        $this->dispatcher = $this->createMock(IEventDispatcher::class);
        $this->listener = new AppointmentTrashedListener(
            $this->pendingMapper,
            $this->dispatcher,
            $this->createMock(LoggerInterface::class)
        );
    }

    private function trashEvent(string $uri): CalendarObjectMovedToTrashEvent
    {
        $event = $this->createMock(CalendarObjectMovedToTrashEvent::class);
        $event->method('getObjectData')->willReturn(['uri' => $uri]);
        return $event;
    }

    private function organizerToken(string $uri): PendingAction
    {
        $p = new PendingAction();
        $p->setToken('t');
        $p->setType(PendingAction::TYPE_ORGANIZER);
        $p->setAction(PendingAction::ACTION_REJECT);
        $p->setEventUri($uri);
        $p->setPageId('p0');
        $p->setUserId('u1');
        $p->setAttendeeEmail('a@example.com');
        $p->setAttendeeName('Alice');
        return $p;
    }

    public function testPendingApprovalDeletionTriggersDefaultRejection()
    {
        $uri = 'booking.ics';
        $this->pendingMapper->method('findActiveOrganizerByEventUri')
            ->with($uri)->willReturn($this->organizerToken($uri));

        $this->pendingMapper->expects($this->once())
            ->method('invalidateByEventUri')->with($uri);

        $this->dispatcher->expects($this->once())->method('dispatch')->with(
            BookingRejectedEvent::class,
            $this->callback(fn(BookingRejectedEvent $e) =>
                $e->getEventUri() === $uri
                && $e->getTemplateId() === 0          // 0 -> page-assigned default reason
                && $e->getAttendeeEmail() === 'a@example.com')
        );

        $this->listener->handle($this->trashEvent($uri));
    }

    public function testNonPendingDeletionIsIgnored()
    {
        // No active organizer token -> normal upstream cancellation, we stay out of it
        $this->pendingMapper->method('findActiveOrganizerByEventUri')->willReturn(null);
        $this->pendingMapper->expects($this->never())->method('invalidateByEventUri');
        $this->dispatcher->expects($this->never())->method('dispatch');

        $this->listener->handle($this->trashEvent('confirmed.ics'));
    }

    public function testIgnoresAppInitiatedDeletion()
    {
        // ApprovalService sets APPT_SUPPRESS before deleting -> the trashed listener
        // must stay out of it to avoid a duplicate rejection email.
        \OCA\Appointments\Backend\HintVar::setHint(\OCA\Appointments\Backend\HintVar::APPT_SUPPRESS);
        $this->pendingMapper->expects($this->never())->method('findActiveOrganizerByEventUri');
        $this->dispatcher->expects($this->never())->method('dispatch');

        $this->listener->handle($this->trashEvent('booking.ics'));

        \OCA\Appointments\Backend\HintVar::setHint(\OCA\Appointments\Backend\HintVar::APPT_NONE);
    }

    public function testIgnoresUnrelatedEvents()
    {
        $this->pendingMapper->expects($this->never())->method('findActiveOrganizerByEventUri');
        $this->dispatcher->expects($this->never())->method('dispatch');

        $this->listener->handle(new \OCP\EventDispatcher\Event());
    }
}
