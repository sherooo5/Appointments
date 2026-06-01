<?php

namespace OCA\Appointments\AppInfo;

use OCA\Appointments\Backend\BeforeTemplateRenderedListener;
use OCA\Appointments\Backend\DavListener;
use OCA\Appointments\Backend\RemoveScriptsMiddleware;
use OCA\Appointments\Events\AttendeeConfirmedEvent;
use OCA\Appointments\Events\BookingApprovedEvent;
use OCA\Appointments\Events\BookingRejectedEvent;
use OCA\Appointments\Listener\AppointmentTrashedListener;
use OCA\Appointments\Listener\AttendeeConfirmedListener;
use OCA\Appointments\Listener\BookingApprovedListener;
use OCA\Appointments\Listener\BookingRejectedListener;
use OCA\DAV\Events\SubscriptionDeletedEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\Calendar\Events\CalendarObjectMovedToTrashEvent;
use OCP\Calendar\Events\CalendarObjectUpdatedEvent;

class Application extends App implements IBootstrap
{

    const APP_ID = 'appointments';

    public function __construct()
    {
        parent::__construct(self::APP_ID);
    }

    public function register(IRegistrationContext $context): void
    {
        $context->registerEventListener(CalendarObjectUpdatedEvent::class, DavListener::class);
        $context->registerEventListener(CalendarObjectMovedToTrashEvent::class, DavListener::class);
        $context->registerEventListener(SubscriptionDeletedEvent::class, DavListener::class);

        $context->registerEventListener(AttendeeConfirmedEvent::class, AttendeeConfirmedListener::class);
        $context->registerEventListener(BookingApprovedEvent::class, BookingApprovedListener::class);
        $context->registerEventListener(BookingRejectedEvent::class, BookingRejectedListener::class);

        // Must run BEFORE DavListener (priority > 0) so it can suppress the
        // upstream cancellation email when a pending-approval booking is trashed.
        $context->registerEventListener(CalendarObjectMovedToTrashEvent::class, AppointmentTrashedListener::class, 100);

        $context->registerService('ApptRemoveScriptsMiddleware', function ($c) {
            return new RemoveScriptsMiddleware();
        });
        $context->registerMiddleware('ApptRemoveScriptsMiddleware');

        $context->registerEventListener(BeforeTemplateRenderedEvent::class, BeforeTemplateRenderedListener::class);
    }

    public function boot(IBootContext $context): void
    {
//        $appContainer = $context->getAppContainer();
//        $serverContainer = $context->getServerContainer();
    }
}