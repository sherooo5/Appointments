<?php

declare(strict_types=1);

namespace OCA\Appointments\Service;

use OCA\Appointments\Db\PendingAction;
use OCA\Appointments\Db\PendingActionMapper;
use OCP\IURLGenerator;
use OCP\Mail\IMailer;
use OCP\IConfig;
use Psr\Log\LoggerInterface;

class OrganizerNotifyService
{
    private const TOKEN_TTL = 7 * 24 * 3600; // 7 days

    public function __construct(
        private readonly PendingActionMapper $pendingMapper,
        private readonly TemplateRenderService $templateRender,
        private readonly EventCustomFieldReader $customFieldReader,
        private readonly IMailer $mailer,
        private readonly IURLGenerator $urlGenerator,
        private readonly IConfig $config,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Create organizer approve/reject tokens and send notification mail.
     */
    public function notify(
        string $userId,
        string $pageId,
        string $eventUri,
        string $attendeeName,
        string $attendeeEmail,
        string $appointmentTitle,
        string $appointmentDate,
        string $appointmentTime,
        string $organizerEmail,
        string $organizerName,
    ): void {
        $approveToken = $this->createToken($userId, $pageId, $eventUri, PendingAction::ACTION_APPROVE, $attendeeEmail, $attendeeName);
        $rejectToken = $this->createToken($userId, $pageId, $eventUri, PendingAction::ACTION_REJECT, $attendeeEmail, $attendeeName);

        $approveUrl = $this->urlGenerator->linkToRouteAbsolute('appointments.organizer_action.approve', ['token' => $approveToken]);
        $rejectUrl = $this->urlGenerator->linkToRouteAbsolute('appointments.organizer_action.reject', ['token' => $rejectToken]);

        $customFields = $this->customFieldReader->read($userId, $pageId, $eventUri);

        $data = $this->templateRender->buildData(
            name: $attendeeName,
            email: $attendeeEmail,
            date: $appointmentDate,
            time: $appointmentTime,
            title: $appointmentTitle,
            orgName: $organizerName,
            extra: array_merge($customFields, [
                'approve_url' => $approveUrl,
                'reject_url' => $rejectUrl,
            ]),
        );

        $rendered = $this->templateRender->render($userId, 'organizer_notify', $data, $pageId);

        try {
            $message   = $this->mailer->createMessage();
            $message->setTo([$organizerEmail => $organizerName]);
            $message->setSubject($rendered['subject']);
            if ($rendered['html'] ?? null) {
                $message->setHtmlBody($rendered['html']);
            } else {
                $message->setPlainBody($rendered['body']);
            }
            $this->mailer->send($message);
        } catch (\Throwable $e) {
            $this->logger->error('OrganizerNotifyService: failed to send mail: ' . $e->getMessage());
        }
    }

    private function createToken(
        string $userId,
        string $pageId,
        string $eventUri,
        string $action,
        string $attendeeEmail,
        string $attendeeName,
    ): string {
        $token = bin2hex(random_bytes(32));
        $now = time();
        $pending = new PendingAction();
        $pending->setToken($token);
        $pending->setType(PendingAction::TYPE_ORGANIZER);
        $pending->setAction($action);
        $pending->setEventUri($eventUri);
        $pending->setPageId($pageId);
        $pending->setUserId($userId);
        $pending->setAttendeeEmail($attendeeEmail);
        $pending->setAttendeeName($attendeeName);
        $pending->setCreatedAt($now);
        $pending->setExpiresAt($now + self::TOKEN_TTL);
        $pending->setStatus(PendingAction::STATUS_ACTIVE);
        $this->pendingMapper->insert($pending);
        return $token;
    }
}
