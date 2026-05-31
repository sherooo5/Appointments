<?php

declare(strict_types=1);

namespace OCA\Appointments\Service;

use OCA\Appointments\Backend\BackendManager;
use OCA\Appointments\Backend\BackendUtils;
use Psr\Log\LoggerInterface;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Reader;

/**
 * Loads a booking's calendar event and extracts its custom field values
 * (stored as X-APPT-FIELD-* iCal properties) so they can be used as
 * {{custom_field_key}} placeholders in mail templates.
 */
class EventCustomFieldReader
{
    public function __construct(
        private readonly BackendManager $backendManager,
        private readonly BackendUtils $utils,
        private readonly PlaceholderResolver $resolver,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @return array<string,string>  field_key (lowercase) => value, or [] on failure
     */
    public function read(string $userId, string $pageId, string $eventUri): array
    {
        try {
            $bc = $this->backendManager->getConnector();
            $this->utils->loadSettingsForUserAndPage($userId, $pageId);

            $otherCalId = '-1';
            $calId = $this->utils->getMainCalId($userId, $bc, $otherCalId);
            if ($calId === '-1') {
                return [];
            }

            $data = $bc->getObjectData($calId, $eventUri);
            if ($data === null && $otherCalId !== '-1') {
                // Confirmed bookings may have been moved to the destination calendar
                $data = $bc->getObjectData($otherCalId, $eventUri);
            }
            if ($data === null) {
                return [];
            }

            $vo = Reader::read($data);
            if (!($vo instanceof VCalendar) || !isset($vo->VEVENT)) {
                return [];
            }

            return $this->resolver->extractCustomFieldData($vo->VEVENT);
        } catch (\Throwable $e) {
            $this->logger->warning('EventCustomFieldReader: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Load a booking's localized date/time and custom field values in one pass.
     *
     * @return array{date_time: string, fields: array<string,string>}
     */
    public function readInfo(string $userId, string $pageId, string $eventUri): array
    {
        $empty = ['date_time' => '', 'fields' => []];
        try {
            $bc = $this->backendManager->getConnector();
            $this->utils->loadSettingsForUserAndPage($userId, $pageId);

            $otherCalId = '-1';
            $calId = $this->utils->getMainCalId($userId, $bc, $otherCalId);
            if ($calId === '-1') {
                return $empty;
            }

            $data = $bc->getObjectData($calId, $eventUri);
            if ($data === null && $otherCalId !== '-1') {
                $data = $bc->getObjectData($otherCalId, $eventUri);
            }
            if ($data === null) {
                return $empty;
            }

            $vo = Reader::read($data);
            if (!($vo instanceof VCalendar) || !isset($vo->VEVENT)) {
                return $empty;
            }

            // dataApptGetInfo returns [date_time, state, name, email]
            $info = $this->utils->dataApptGetInfo($data);
            return [
                'date_time' => $info[0] ?? '',
                'fields' => $this->resolver->extractCustomFieldData($vo->VEVENT),
            ];
        } catch (\Throwable $e) {
            $this->logger->warning('EventCustomFieldReader::readInfo: ' . $e->getMessage());
            return $empty;
        }
    }
}
