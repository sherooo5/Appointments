<?php

declare(strict_types=1);

namespace OCA\Appointments\Cron;

use OCA\Appointments\Backend\BackendUtils;
use OCA\Appointments\Db\PendingActionMapper;
use OCA\Appointments\Service\ApprovalService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;
use Psr\Log\LoggerInterface;

/**
 * Auto-rejects bookings that have been awaiting organizer approval for longer
 * than the page's configured number of days (orgAutoRejectDays, 0 = off).
 * The page's default reject reason email is sent.
 */
class AutoRejectPending extends TimedJob
{
    public function __construct(
        ITimeFactory $time,
        private readonly PendingActionMapper $mapper,
        private readonly BackendUtils $utils,
        private readonly ApprovalService $approvalService,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct($time);
        $this->setInterval(24 * 3600); // once per day
    }

    protected function run(mixed $argument): void
    {
        $now = time();
        // cache the per-page threshold so each page's settings load only once
        $daysByPage = [];

        foreach ($this->mapper->findActiveOrganizerApprove() as $pending) {
            $key = $pending->getUserId() . "\0" . $pending->getPageId();
            if (!array_key_exists($key, $daysByPage)) {
                $days = 0;
                if ($this->utils->loadSettingsForUserAndPage($pending->getUserId(), $pending->getPageId())) {
                    $days = (int)($this->utils->getUserSettings()[BackendUtils::ORG_AUTO_REJECT_DAYS] ?? 0);
                }
                $daysByPage[$key] = $days;
            }
            $days = $daysByPage[$key];
            if ($days <= 0) {
                continue; // feature off for this page
            }

            if ($pending->getCreatedAt() + $days * 86400 > $now) {
                continue; // not old enough yet
            }

            try {
                $this->approvalService->autoReject($pending);
            } catch (\Throwable $e) {
                $this->logger->warning('AutoRejectPending: failed for ' . $pending->getEventUri() . ': ' . $e->getMessage());
            }
        }
    }
}
