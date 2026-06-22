<?php

declare(strict_types=1);

namespace OCA\Appointments\Listener;

use OCA\Appointments\Events\BookingApprovedEvent;
use OCA\Appointments\Service\TemplateRenderService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IUserManager;
use OCP\Mail\IMailer;
use Psr\Log\LoggerInterface;

/** @template-implements IEventListener<BookingApprovedEvent> */
class BookingApprovedListener implements IEventListener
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
        if (!($event instanceof BookingApprovedEvent)) {
            return;
        }

        if (empty($event->getAttendeeEmail())) {
            return;
        }

        $user = $this->userManager->get($event->getUserId());
        $orgName = $user?->getDisplayName() ?? $event->getUserId();

        $data = $this->templateRender->buildData(
            name: $event->getAttendeeName(),
            email: $event->getAttendeeEmail(),
            date: $event->getDateTime(),
            time: '',
            title: '',
            orgName: $orgName,
            extra: $event->getCustomFields(),
        );

        $rendered = $this->templateRender->render($event->getUserId(), 'final_confirm', $data, $event->getPageId());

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
            $this->logger->error('BookingApprovedListener: failed to send confirmation mail: ' . $e->getMessage());
        }
    }
}
