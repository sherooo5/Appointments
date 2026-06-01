<?php

declare(strict_types=1);

namespace OCA\Appointments\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @template-extends QBMapper<PendingAction>
 */
class PendingActionMapper extends QBMapper
{
    public function __construct(IDBConnection $db)
    {
        parent::__construct($db, 'appt_pending_actions', PendingAction::class);
    }

    /** @throws DoesNotExistException */
    public function findByToken(string $token): PendingAction
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from($this->getTableName())
            ->where($qb->expr()->eq('token', $qb->createNamedParameter($token)))
            ->andWhere($qb->expr()->eq('status', $qb->createNamedParameter(PendingAction::STATUS_ACTIVE)));
        return $this->findEntity($qb);
    }

    /**
     * Find one still-active organizer pending action for a calendar event.
     * Used to detect that a deleted/trashed event was a booking awaiting approval.
     */
    public function findActiveOrganizerByEventUri(string $eventUri): ?PendingAction
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from($this->getTableName())
            ->where($qb->expr()->eq('event_uri', $qb->createNamedParameter($eventUri)))
            ->andWhere($qb->expr()->eq('type', $qb->createNamedParameter(PendingAction::TYPE_ORGANIZER)))
            ->andWhere($qb->expr()->eq('status', $qb->createNamedParameter(PendingAction::STATUS_ACTIVE)))
            ->setMaxResults(1);
        try {
            return $this->findEntity($qb);
        } catch (DoesNotExistException) {
            return null;
        }
    }

    /**
     * All still-active organizer approve tokens (one per pending booking),
     * across all users. Used by the auto-reject cron.
     *
     * @return PendingAction[]
     */
    public function findActiveOrganizerApprove(): array
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from($this->getTableName())
            ->where($qb->expr()->eq('type', $qb->createNamedParameter(PendingAction::TYPE_ORGANIZER)))
            ->andWhere($qb->expr()->eq('action', $qb->createNamedParameter(PendingAction::ACTION_APPROVE)))
            ->andWhere($qb->expr()->eq('status', $qb->createNamedParameter(PendingAction::STATUS_ACTIVE)));
        return $this->findEntities($qb);
    }

    /** @return PendingAction[] */
    public function findPendingByUser(string $userId): array
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from($this->getTableName())
            ->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
            ->andWhere($qb->expr()->eq('type', $qb->createNamedParameter(PendingAction::TYPE_ORGANIZER)))
            ->andWhere($qb->expr()->eq('status', $qb->createNamedParameter(PendingAction::STATUS_ACTIVE)))
            ->andWhere($qb->expr()->gt('expires_at', $qb->createNamedParameter(time(), IQueryBuilder::PARAM_INT)))
            ->orderBy('created_at', 'DESC');
        return $this->findEntities($qb);
    }

    public function invalidateToken(string $token): void
    {
        $qb = $this->db->getQueryBuilder();
        $qb->update($this->getTableName())
            ->set('status', $qb->createNamedParameter(PendingAction::STATUS_USED))
            ->where($qb->expr()->eq('token', $qb->createNamedParameter($token)));
        $qb->executeStatement();
    }

    public function invalidateByEventUri(string $eventUri): void
    {
        $qb = $this->db->getQueryBuilder();
        $qb->update($this->getTableName())
            ->set('status', $qb->createNamedParameter(PendingAction::STATUS_USED))
            ->where($qb->expr()->eq('event_uri', $qb->createNamedParameter($eventUri)))
            ->andWhere($qb->expr()->eq('status', $qb->createNamedParameter(PendingAction::STATUS_ACTIVE)));
        $qb->executeStatement();
    }

    public function purgeExpired(): void
    {
        $qb = $this->db->getQueryBuilder();
        $qb->update($this->getTableName())
            ->set('status', $qb->createNamedParameter(PendingAction::STATUS_EXPIRED))
            ->where($qb->expr()->lt('expires_at', $qb->createNamedParameter(time(), IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('status', $qb->createNamedParameter(PendingAction::STATUS_ACTIVE)));
        $qb->executeStatement();
    }
}
