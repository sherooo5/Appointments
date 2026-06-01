<?php

namespace Unit;

use OCA\Appointments\Backend\BackendUtils;
use OCA\Appointments\Cron\AutoRejectPending;
use OCA\Appointments\Db\PendingAction;
use OCA\Appointments\Db\PendingActionMapper;
use OCA\Appointments\Service\ApprovalService;
use OCP\AppFramework\Utility\ITimeFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class AutoRejectPendingTest extends TestCase
{
    private $mapper;
    private $utils;
    private $approvalService;
    private AutoRejectPending $job;

    protected function setUp(): void
    {
        $this->mapper = $this->createMock(PendingActionMapper::class);
        $this->utils = $this->createMock(BackendUtils::class);
        $this->approvalService = $this->createMock(ApprovalService::class);
        $this->job = new AutoRejectPending(
            $this->createMock(ITimeFactory::class),
            $this->mapper,
            $this->utils,
            $this->approvalService,
            $this->createMock(LoggerInterface::class)
        );
    }

    private function token(string $uri, int $ageDays): PendingAction
    {
        $p = new PendingAction();
        $p->setType(PendingAction::TYPE_ORGANIZER);
        $p->setAction(PendingAction::ACTION_APPROVE);
        $p->setEventUri($uri);
        $p->setPageId('p0');
        $p->setUserId('u1');
        $p->setCreatedAt(time() - $ageDays * 86400);
        return $p;
    }

    private function fireJob(): void
    {
        $rm = new \ReflectionMethod($this->job, 'run');
        $rm->setAccessible(true);
        $rm->invoke($this->job, null);
    }

    public function testRejectsOnlyBookingsOlderThanThreshold()
    {
        $this->mapper->method('findActiveOrganizerApprove')->willReturn([
            $this->token('old.ics', 3),  // older than 2 days -> reject
            $this->token('new.ics', 0),  // fresh -> keep
        ]);
        $this->utils->method('loadSettingsForUserAndPage')->willReturn(true);
        $this->utils->method('getUserSettings')->willReturn([BackendUtils::ORG_AUTO_REJECT_DAYS => 2]);

        $this->approvalService->expects($this->once())->method('autoReject')->with(
            $this->callback(fn(PendingAction $p) => $p->getEventUri() === 'old.ics')
        );

        $this->fireJob();
    }

    public function testDoesNothingWhenFeatureOff()
    {
        $this->mapper->method('findActiveOrganizerApprove')->willReturn([
            $this->token('old.ics', 30),
        ]);
        $this->utils->method('loadSettingsForUserAndPage')->willReturn(true);
        $this->utils->method('getUserSettings')->willReturn([BackendUtils::ORG_AUTO_REJECT_DAYS => 0]);

        $this->approvalService->expects($this->never())->method('autoReject');

        $this->fireJob();
    }

    public function testAutoRejectFailureDoesNotAbortTheRun()
    {
        $this->mapper->method('findActiveOrganizerApprove')->willReturn([
            $this->token('a.ics', 5),
            $this->token('b.ics', 5),
        ]);
        $this->utils->method('loadSettingsForUserAndPage')->willReturn(true);
        $this->utils->method('getUserSettings')->willReturn([BackendUtils::ORG_AUTO_REJECT_DAYS => 1]);

        // first throws, second must still be attempted
        $this->approvalService->expects($this->exactly(2))->method('autoReject')
            ->willThrowException(new \RuntimeException('boom'));

        $this->fireJob();
    }
}
