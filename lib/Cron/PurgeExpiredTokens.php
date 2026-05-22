<?php

declare(strict_types=1);

namespace OCA\Appointments\Cron;

use OCA\Appointments\Db\PendingActionMapper;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;

class PurgeExpiredTokens extends TimedJob
{
    public function __construct(
        ITimeFactory $time,
        private readonly PendingActionMapper $mapper,
    ) {
        parent::__construct($time);
        // run once per day
        $this->setInterval(24 * 3600);
    }

    protected function run(mixed $argument): void
    {
        $this->mapper->purgeExpired();
    }
}
