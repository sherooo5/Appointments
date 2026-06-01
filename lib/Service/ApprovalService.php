<?php

declare(strict_types=1);

namespace OCA\Appointments\Service;

use OCA\Appointments\Backend\BackendManager;
use OCA\Appointments\Backend\BackendUtils;
use OCA\Appointments\Backend\HintVar;
use OCA\Appointments\Db\MailTemplate;
use OCA\Appointments\Db\MailTemplateMapper;
use OCA\Appointments\Db\PendingAction;
use OCA\Appointments\Db\PendingActionMapper;
use OCA\Appointments\Events\BookingApprovedEvent;
use OCA\Appointments\Events\BookingRejectedEvent;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\EventDispatcher\IEventDispatcher;
use Psr\Log\LoggerInterface;

class ApprovalService
{
    public function __construct(
        private readonly PendingActionMapper $pendingMapper,
        private readonly BackendManager $backendManager,
        private readonly BackendUtils $utils,
        private readonly EventCustomFieldReader $customFieldReader,
        private readonly MailTemplateMapper $templateMapper,
        private readonly IEventDispatcher $dispatcher,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Approve a booking: TENTATIVE → CONFIRMED in CalDAV, dispatch BookingApprovedEvent.
     *
     * @throws \RuntimeException on invalid/expired token or CalDAV failure
     */
    public function approve(string $token): void
    {
        $pending = $this->loadAndValidate($token, PendingAction::ACTION_APPROVE);

        $bc = $this->backendManager->getConnector();
        if ($this->utils->loadSettingsForUserAndPage($pending->getUserId(), $pending->getPageId()) === false) {
            throw new \RuntimeException('Appointment page configuration not found.');
        }
        $calId = $this->utils->getMainCalId($pending->getUserId(), $bc);

        if ($calId === '-1') {
            throw new \RuntimeException('Organizer calendar not found.');
        }

        // Suppress DavListener email — BookingApprovedListener sends the
        // customizable final_confirm template instead.
        HintVar::setHint(HintVar::APPT_SUPPRESS);

        [$sts, $dateTime, $attendeeName, $attendeeEmail] = $bc->approveAttendee(
            $pending->getUserId(),
            $pending->getPageId(),
            $calId,
            $pending->getEventUri(),
        );

        if ($sts !== 0) {
            throw new \RuntimeException('Could not update calendar event.');
        }

        // Event still exists (promoted to CONFIRMED) — read its custom fields
        $customFields = $this->customFieldReader->read(
            $pending->getUserId(), $pending->getPageId(), $pending->getEventUri());

        $this->pendingMapper->invalidateByEventUri($pending->getEventUri());

        $this->dispatcher->dispatch(BookingApprovedEvent::class, new BookingApprovedEvent(
            userId: $pending->getUserId(),
            pageId: $pending->getPageId(),
            eventUri: $pending->getEventUri(),
            attendeeEmail: $attendeeEmail ?: ($pending->getAttendeeEmail() ?? ''),
            attendeeName: $attendeeName ?: ($pending->getAttendeeName() ?? ''),
            dateTime: $dateTime ?? '',
            customFields: $customFields,
        ));
    }

    /**
     * Reject a booking: delete CalDAV event, dispatch BookingRejectedEvent.
     *
     * @throws \RuntimeException on invalid/expired token or CalDAV failure
     */
    public function reject(string $token, string $reason = '', int $templateId = 0): void
    {
        $pending = $this->loadAndValidate($token, PendingAction::ACTION_REJECT);
        $this->performReject($pending, $reason, $templateId);
    }

    /**
     * Automatically reject a still-pending booking (no organizer action / token).
     * Always uses the page's default reject reason. Invoked by the auto-reject cron.
     *
     * @throws \RuntimeException on CalDAV failure
     */
    public function autoReject(PendingAction $pending): void
    {
        $this->performReject($pending, '', 0);
    }

    /**
     * Shared rejection logic: delete the CalDAV event and dispatch the
     * BookingRejectedEvent. Used by both the token-based and the automatic path.
     *
     * @throws \RuntimeException
     */
    private function performReject(PendingAction $pending, string $reason, int $templateId): void
    {
        $bc = $this->backendManager->getConnector();
        if ($this->utils->loadSettingsForUserAndPage($pending->getUserId(), $pending->getPageId()) === false) {
            throw new \RuntimeException('Appointment page configuration not found.');
        }
        $calId = $this->utils->getMainCalId($pending->getUserId(), $bc);

        if ($calId === '-1') {
            throw new \RuntimeException('Organizer calendar not found.');
        }

        $settings = $this->utils->getUserSettings();

        // Only honour a free-text reason if that feature is enabled (defense in depth)
        if (empty($settings[BackendUtils::ORG_REJECT_REASON_ENABLED])) {
            $reason = '';
        }

        // Only honour a chosen reason template if the feature is on AND the template
        // really belongs to this organizer and is a rejection template.
        if ($templateId > 0) {
            if (empty($settings[BackendUtils::ORG_REJECT_REASONS_ENABLED])) {
                $templateId = 0;
            } else {
                try {
                    $tpl = $this->templateMapper->findByIdAndUser($templateId, $pending->getUserId());
                    if ($tpl->getType() !== MailTemplate::TYPE_REJECT) {
                        $templateId = 0;
                    }
                } catch (DoesNotExistException) {
                    $templateId = 0;
                }
            }
        }

        // Suppress DavListener email — BookingRejectedListener sends the
        // customizable reject template instead.
        HintVar::setHint(HintVar::APPT_SUPPRESS);

        // Read custom fields BEFORE deleting the event (they vanish with it)
        $customFields = $this->customFieldReader->read(
            $pending->getUserId(), $pending->getPageId(), $pending->getEventUri());

        $otherCalId = $settings[BackendUtils::CLS_DEST_ID] ?? '-1';

        // Try DEST calendar first (simple mode — confirmed events live there)
        $targetCalId = $calId;
        if ($otherCalId !== '-1' && $bc->getObjectData($otherCalId, $pending->getEventUri()) !== null) {
            $targetCalId = $otherCalId;
        }

        [$sts] = $bc->deleteCalendarObject(
            $pending->getUserId(),
            $targetCalId,
            $pending->getEventUri(),
        );

        if ($sts !== 0) {
            throw new \RuntimeException('Could not delete calendar event.');
        }

        $this->pendingMapper->invalidateByEventUri($pending->getEventUri());

        $this->dispatcher->dispatch(BookingRejectedEvent::class, new BookingRejectedEvent(
            userId: $pending->getUserId(),
            pageId: $pending->getPageId(),
            eventUri: $pending->getEventUri(),
            attendeeEmail: $pending->getAttendeeEmail() ?? '',
            attendeeName: $pending->getAttendeeName() ?? '',
            customFields: $customFields,
            reason: $reason,
            templateId: $templateId,
        ));
    }

    /**
     * Validate a token (type/action/expiry) WITHOUT consuming it.
     * Used to render the confirmation landing page for the mail link.
     *
     * @throws \RuntimeException
     */
    public function peek(string $token, string $expectedAction): PendingAction
    {
        return $this->validateToken($token, $expectedAction, false);
    }

    /**
     * Load, validate, and mark a pending action token as used.
     *
     * @throws \RuntimeException
     */
    private function loadAndValidate(string $token, string $expectedAction): PendingAction
    {
        return $this->validateToken($token, $expectedAction, true);
    }

    /**
     * @param bool $markUsed  whether to consume the token on success
     * @throws \RuntimeException
     */
    private function validateToken(string $token, string $expectedAction, bool $markUsed): PendingAction
    {
        try {
            $pending = $this->pendingMapper->findByToken($token);
        } catch (DoesNotExistException) {
            throw new \RuntimeException('Token not found or already used.');
        }

        if ($pending->getType() !== PendingAction::TYPE_ORGANIZER) {
            throw new \RuntimeException('Token type mismatch.');
        }

        if ($pending->getAction() !== $expectedAction) {
            throw new \RuntimeException('Token action mismatch.');
        }

        if ($pending->getExpiresAt() < time()) {
            $pending->setStatus(PendingAction::STATUS_EXPIRED);
            $this->pendingMapper->update($pending);
            throw new \RuntimeException('Token has expired.');
        }

        if ($markUsed) {
            $pending->setStatus(PendingAction::STATUS_USED);
            $this->pendingMapper->update($pending);
        }
        return $pending;
    }
}
