<?php

namespace Unit;

use OCA\Appointments\Backend\BackendManager;
use OCA\Appointments\Backend\BackendUtils;
use OCA\Appointments\Backend\IBackendConnector;
use OCA\Appointments\Db\MailTemplateMapper;
use OCA\Appointments\Db\PendingAction;
use OCA\Appointments\Db\PendingActionMapper;
use OCA\Appointments\Events\BookingApprovedEvent;
use OCA\Appointments\Events\BookingRejectedEvent;
use OCA\Appointments\Service\ApprovalService;
use OCA\Appointments\Service\EventCustomFieldReader;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\EventDispatcher\IEventDispatcher;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ApprovalServiceTest extends TestCase
{
    private $pendingMapper;
    private $backendManager;
    private $utils;
    private $reader;
    private $dispatcher;
    private $bc;
    private $templateMapper;
    private ApprovalService $service;

    protected function setUp(): void
    {
        $this->pendingMapper = $this->createMock(PendingActionMapper::class);
        $this->backendManager = $this->createMock(BackendManager::class);
        $this->utils = $this->createMock(BackendUtils::class);
        $this->reader = $this->createMock(EventCustomFieldReader::class);
        $this->templateMapper = $this->createMock(MailTemplateMapper::class);
        $this->dispatcher = $this->createMock(IEventDispatcher::class);
        $this->bc = $this->createMock(IBackendConnector::class);

        $this->backendManager->method('getConnector')->willReturn($this->bc);
        $this->reader->method('read')->willReturn([]);
        // default: page settings load fine (the normal case)
        $this->utils->method('loadSettingsForUserAndPage')->willReturn(true);

        $this->service = new ApprovalService(
            $this->pendingMapper,
            $this->backendManager,
            $this->utils,
            $this->reader,
            $this->templateMapper,
            $this->dispatcher,
            $this->createMock(LoggerInterface::class)
        );
    }

    private function organizerAction(string $action, int $expiresOffset = 3600): PendingAction
    {
        $p = new PendingAction();
        $p->setToken('tok');
        $p->setType(PendingAction::TYPE_ORGANIZER);
        $p->setAction($action);
        $p->setEventUri('evt.ics');
        $p->setPageId('p0');
        $p->setUserId('u1');
        $p->setAttendeeEmail('a@example.com');
        $p->setAttendeeName('Alice');
        $p->setExpiresAt(time() + $expiresOffset);
        $p->setStatus(PendingAction::STATUS_ACTIVE);
        return $p;
    }

    // --- Token validation (security-critical) ---

    public function testApproveThrowsOnUnknownToken()
    {
        $this->pendingMapper->method('findByToken')
            ->willThrowException(new DoesNotExistException('nope'));
        $this->expectException(\RuntimeException::class);
        $this->service->approve('bad');
    }

    public function testApproveRejectsAttendeeTypeToken()
    {
        $p = $this->organizerAction(PendingAction::ACTION_APPROVE);
        $p->setType(PendingAction::TYPE_ATTENDEE); // wrong type
        $this->pendingMapper->method('findByToken')->willReturn($p);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Token type mismatch.');
        $this->service->approve('tok');
    }

    public function testApproveRejectsActionMismatch()
    {
        // a reject token must not drive an approve
        $p = $this->organizerAction(PendingAction::ACTION_REJECT);
        $this->pendingMapper->method('findByToken')->willReturn($p);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Token action mismatch.');
        $this->service->approve('tok');
    }

    public function testApproveRejectsExpiredToken()
    {
        $p = $this->organizerAction(PendingAction::ACTION_APPROVE, -10); // already expired
        $this->pendingMapper->method('findByToken')->willReturn($p);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('expired');
        $this->service->approve('tok');
    }

    public function testPeekDoesNotConsumeToken()
    {
        $p = $this->organizerAction(PendingAction::ACTION_APPROVE);
        $this->pendingMapper->method('findByToken')->willReturn($p);
        // peek must NOT mark the token used
        $this->pendingMapper->expects($this->never())->method('update');

        $result = $this->service->peek('tok', PendingAction::ACTION_APPROVE);
        $this->assertSame('Alice', $result->getAttendeeName());
    }

    // --- Happy paths ---

    public function testApproveSuccessDispatchesApprovedEvent()
    {
        $p = $this->organizerAction(PendingAction::ACTION_APPROVE);
        $this->pendingMapper->method('findByToken')->willReturn($p);
        $this->utils->method('getMainCalId')->willReturn('42');
        $this->bc->method('approveAttendee')->willReturn([0, '2026-06-01 10:00', 'Alice', 'a@example.com']);

        $this->pendingMapper->expects($this->once())->method('invalidateByEventUri')->with('evt.ics');
        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with(BookingApprovedEvent::class, $this->isInstanceOf(BookingApprovedEvent::class));

        $this->service->approve('tok');
    }

    public function testApproveThrowsGracefullyWhenPageSettingsMissing()
    {
        // A token may outlive its page (e.g. page deleted). Must raise a
        // RuntimeException (-> friendly error page), not an uncaught exception.
        $utils = $this->createMock(BackendUtils::class);
        $utils->method('loadSettingsForUserAndPage')->willReturn(false);
        $service = new ApprovalService(
            $this->pendingMapper, $this->backendManager, $utils,
            $this->reader, $this->templateMapper, $this->dispatcher,
            $this->createMock(LoggerInterface::class)
        );
        $this->pendingMapper->method('findByToken')
            ->willReturn($this->organizerAction(PendingAction::ACTION_APPROVE));

        $this->expectException(\RuntimeException::class);
        $service->approve('tok');
    }

    public function testApproveThrowsWhenCalendarMissing()
    {
        $p = $this->organizerAction(PendingAction::ACTION_APPROVE);
        $this->pendingMapper->method('findByToken')->willReturn($p);
        $this->utils->method('getMainCalId')->willReturn('-1');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('calendar not found');
        $this->service->approve('tok');
    }

    public function testApproveThrowsWhenBackendUpdateFails()
    {
        $p = $this->organizerAction(PendingAction::ACTION_APPROVE);
        $this->pendingMapper->method('findByToken')->willReturn($p);
        $this->utils->method('getMainCalId')->willReturn('42');
        $this->bc->method('approveAttendee')->willReturn([1, null, '', '']); // failure

        $this->expectException(\RuntimeException::class);
        $this->service->approve('tok');
    }

    public function testRejectSuccessDispatchesRejectedEvent()
    {
        $p = $this->organizerAction(PendingAction::ACTION_REJECT);
        $this->pendingMapper->method('findByToken')->willReturn($p);
        $this->utils->method('getMainCalId')->willReturn('42');
        $this->utils->method('getUserSettings')->willReturn([BackendUtils::CLS_DEST_ID => '-1']);
        $this->bc->method('deleteCalendarObject')->willReturn([0, '', '', 'UTC', '']);

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with(BookingRejectedEvent::class, $this->isInstanceOf(BookingRejectedEvent::class));

        $this->service->reject('tok');
    }

    public function testRejectReasonIsForwardedWhenEnabled()
    {
        $p = $this->organizerAction(PendingAction::ACTION_REJECT);
        $this->pendingMapper->method('findByToken')->willReturn($p);
        $this->utils->method('getMainCalId')->willReturn('42');
        $this->utils->method('getUserSettings')->willReturn([
            BackendUtils::CLS_DEST_ID => '-1',
            BackendUtils::ORG_REJECT_REASON_ENABLED => true,
        ]);
        $this->bc->method('deleteCalendarObject')->willReturn([0, '', '', 'UTC', '']);

        $this->dispatcher->expects($this->once())->method('dispatch')->with(
            BookingRejectedEvent::class,
            $this->callback(fn(BookingRejectedEvent $e) => $e->getReason() === 'fully booked')
        );

        $this->service->reject('tok', 'fully booked');
    }

    public function testRejectTemplateForwardedWhenEnabledAndOwned()
    {
        $p = $this->organizerAction(PendingAction::ACTION_REJECT);
        $this->pendingMapper->method('findByToken')->willReturn($p);
        $this->utils->method('getMainCalId')->willReturn('42');
        $this->utils->method('getUserSettings')->willReturn([
            BackendUtils::CLS_DEST_ID => '-1',
            BackendUtils::ORG_REJECT_REASONS_ENABLED => true,
        ]);
        $this->bc->method('deleteCalendarObject')->willReturn([0, '', '', 'UTC', '']);

        $tpl = new \OCA\Appointments\Db\MailTemplate();
        $tpl->setType(\OCA\Appointments\Db\MailTemplate::TYPE_REJECT);
        $this->templateMapper->method('findByIdAndUser')->with(7, 'u1')->willReturn($tpl);

        $this->dispatcher->expects($this->once())->method('dispatch')->with(
            BookingRejectedEvent::class,
            $this->callback(fn(BookingRejectedEvent $e) => $e->getTemplateId() === 7)
        );

        $this->service->reject('tok', '', 7);
    }

    public function testRejectTemplateDroppedWhenNotOwned()
    {
        $p = $this->organizerAction(PendingAction::ACTION_REJECT);
        $this->pendingMapper->method('findByToken')->willReturn($p);
        $this->utils->method('getMainCalId')->willReturn('42');
        $this->utils->method('getUserSettings')->willReturn([
            BackendUtils::CLS_DEST_ID => '-1',
            BackendUtils::ORG_REJECT_REASONS_ENABLED => true,
        ]);
        $this->bc->method('deleteCalendarObject')->willReturn([0, '', '', 'UTC', '']);
        // template not found for this user -> must be dropped
        $this->templateMapper->method('findByIdAndUser')
            ->willThrowException(new DoesNotExistException('nope'));

        $this->dispatcher->expects($this->once())->method('dispatch')->with(
            BookingRejectedEvent::class,
            $this->callback(fn(BookingRejectedEvent $e) => $e->getTemplateId() === 0)
        );

        $this->service->reject('tok', '', 7);
    }

    public function testRejectTemplateDroppedWhenFeatureDisabled()
    {
        $p = $this->organizerAction(PendingAction::ACTION_REJECT);
        $this->pendingMapper->method('findByToken')->willReturn($p);
        $this->utils->method('getMainCalId')->willReturn('42');
        // ORG_REJECT_REASONS_ENABLED absent -> templateId ignored, mapper never queried
        $this->utils->method('getUserSettings')->willReturn([BackendUtils::CLS_DEST_ID => '-1']);
        $this->bc->method('deleteCalendarObject')->willReturn([0, '', '', 'UTC', '']);
        $this->templateMapper->expects($this->never())->method('findByIdAndUser');

        $this->dispatcher->expects($this->once())->method('dispatch')->with(
            BookingRejectedEvent::class,
            $this->callback(fn(BookingRejectedEvent $e) => $e->getTemplateId() === 0)
        );

        $this->service->reject('tok', '', 7);
    }

    public function testRejectReasonIsDroppedWhenDisabled()
    {
        $p = $this->organizerAction(PendingAction::ACTION_REJECT);
        $this->pendingMapper->method('findByToken')->willReturn($p);
        $this->utils->method('getMainCalId')->willReturn('42');
        // setting absent/false -> reason must be ignored
        $this->utils->method('getUserSettings')->willReturn([BackendUtils::CLS_DEST_ID => '-1']);
        $this->bc->method('deleteCalendarObject')->willReturn([0, '', '', 'UTC', '']);

        $this->dispatcher->expects($this->once())->method('dispatch')->with(
            BookingRejectedEvent::class,
            $this->callback(fn(BookingRejectedEvent $e) => $e->getReason() === '')
        );

        $this->service->reject('tok', 'should be ignored');
    }
}
