<?php

declare(strict_types=1);

namespace OCA\Appointments\Listener;

use OCA\Appointments\Events\BookingRejectedEvent;
use OCA\Appointments\Service\TemplateRenderService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IUserManager;
use OCP\Mail\IMailer;
use Psr\Log\LoggerInterface;

/** @template-implements IEventListener<BookingRejectedEvent> */
class BookingRejectedListener implements IEventListener
{
    public function __construct(
        private readonly TemplateRenderService $templateRender,
        private readonly IMailer $mailer,
        private readonly IUserManager $userManager,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function handle(Event $event): void
    {
        if (!($event instanceof BookingRejectedEvent)) {
            return;
        }

        $user = $this->userManager->get($event->getUserId());
        $orgName = $user?->getDisplayName() ?? $event->getUserId();

        $data = $this->templateRender->buildData(
            name: $event->getAttendeeName(),
            email: $event->getAttendeeEmail(),
            date: '',
            time: '',
            title: '',
            orgName: $orgName,
            extra: array_merge($event->getCustomFields(), ['reject_reason' => $event->getReason()]),
        );

        $rendered = $this->templateRender->render(
            $event->getUserId(), 'reject', $data, $event->getPageId(), $event->getTemplateId());

        if (empty($event->getAttendeeEmail())) {
            return;
        }

        try {
            $message   = $this->mailer->createMessage();
            $message->setTo([$event->getAttendeeEmail() => $event->getAttendeeName()]);
            $message->setSubject($rendered['subject']);
            if ($rendered['html'] ?? null) {
                $message->setHtmlBody($rendered['html']);
            } else {
                $message->setPlainBody($rendered['body']);
            }
            $this->mailer->send($message);
        } catch (\Throwable $e) {
            $this->logger->error('BookingRejectedListener: failed to send rejection mail: ' . $e->getMessage());
        }
    }
}
