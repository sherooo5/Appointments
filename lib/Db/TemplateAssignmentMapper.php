<?php

declare(strict_types=1);

namespace OCA\Appointments\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;

/**
 * @template-extends QBMapper<TemplateAssignment>
 */
class TemplateAssignmentMapper extends QBMapper
{
    public function __construct(IDBConnection $db)
    {
        parent::__construct($db, 'appt_template_assignments', TemplateAssignment::class);
    }

    /** @return TemplateAssignment[] */
    public function findByPage(string $userId, string $pageId): array
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from($this->getTableName())
            ->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
            ->andWhere($qb->expr()->eq('page_id', $qb->createNamedParameter($pageId)));
        return $this->findEntities($qb);
    }

    /** @throws DoesNotExistException */
    public function findOne(string $userId, string $pageId, string $type): TemplateAssignment
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from($this->getTableName())
            ->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
            ->andWhere($qb->expr()->eq('page_id', $qb->createNamedParameter($pageId)))
            ->andWhere($qb->expr()->eq('type', $qb->createNamedParameter($type)));
        return $this->findEntity($qb);
    }

    /**
     * Resolve the assigned template id for a page+type, or null if unassigned.
     */
    public function resolveTemplateId(string $userId, string $pageId, string $type): ?int
    {
        try {
            return $this->findOne($userId, $pageId, $type)->getTemplateId();
        } catch (DoesNotExistException) {
            return null;
        }
    }

    /**
     * Create or update the assignment for a page+type.
     * A template id of 0 removes the assignment (revert to system default).
     */
    public function setAssignment(string $userId, string $pageId, string $type, int $templateId): void
    {
        try {
            $existing = $this->findOne($userId, $pageId, $type);
            if ($templateId === 0) {
                $this->delete($existing);
                return;
            }
            $existing->setTemplateId($templateId);
            $this->update($existing);
        } catch (DoesNotExistException) {
            if ($templateId === 0) {
                return;
            }
            $assignment = new TemplateAssignment();
            $assignment->setUserId($userId);
            $assignment->setPageId($pageId);
            $assignment->setType($type);
            $assignment->setTemplateId($templateId);
            $this->insert($assignment);
        }
    }

    public function deleteByPage(string $userId, string $pageId): void
    {
        $qb = $this->db->getQueryBuilder();
        $qb->delete($this->getTableName())
            ->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
            ->andWhere($qb->expr()->eq('page_id', $qb->createNamedParameter($pageId)));
        $qb->executeStatement();
    }

    public function deleteByTemplateId(string $userId, int $templateId): void
    {
        $qb = $this->db->getQueryBuilder();
        $qb->delete($this->getTableName())
            ->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
            ->andWhere($qb->expr()->eq('template_id', $qb->createNamedParameter($templateId)));
        $qb->executeStatement();
    }
}
