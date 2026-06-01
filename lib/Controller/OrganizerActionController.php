<?php

declare(strict_types=1);

namespace OCA\Appointments\Controller;

use OCA\Appointments\Backend\BackendUtils;
use OCA\Appointments\Db\MailTemplate;
use OCA\Appointments\Db\MailTemplateMapper;
use OCA\Appointments\Db\PendingAction;
use OCA\Appointments\Db\TemplateAssignmentMapper;
use OCA\Appointments\Service\ApprovalService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IURLGenerator;
use Psr\Log\LoggerInterface;

class OrganizerActionController extends Controller
{
    public function __construct(
        IRequest $request,
        private readonly ApprovalService $approvalService,
        private readonly BackendUtils $utils,
        private readonly MailTemplateMapper $templateMapper,
        private readonly TemplateAssignmentMapper $assignmentMapper,
        private readonly IURLGenerator $urlGenerator,
        private readonly IL10N $l,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct('appointments', $request);
    }

    /**
     * Confirmation landing page for the approve link (GET — no state change).
     * Safe against email clients / scanners that pre-fetch links.
     *
     * @PublicPage
     * @NoCSRFRequired
     * @NoAdminRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    #[NoAdminRequired]
    public function approveConfirm(string $token): TemplateResponse
    {
        return $this->confirmPage($token, PendingAction::ACTION_APPROVE);
    }

    /**
     * Confirmation landing page for the reject link (GET — no state change).
     *
     * @PublicPage
     * @NoCSRFRequired
     * @NoAdminRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    #[NoAdminRequired]
    public function rejectConfirm(string $token): TemplateResponse
    {
        return $this->confirmPage($token, PendingAction::ACTION_REJECT);
    }

    /**
     * Perform the approval (POST — triggered by the confirmation button).
     *
     * @PublicPage
     * @NoCSRFRequired
     * @NoAdminRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    #[NoAdminRequired]
    public function approve(string $token): TemplateResponse
    {
        try {
            $this->approvalService->approve($token);
            return $this->result('approved', $this->l->t('The appointment has been approved. The attendee will receive a confirmation email.'));
        } catch (\RuntimeException $e) {
            $this->logger->info('OrganizerActionController::approve failed: ' . $e->getMessage());
            return $this->result('error', $e->getMessage());
        }
    }

    /**
     * Perform the rejection (POST — triggered by the confirmation button).
     *
     * @PublicPage
     * @NoCSRFRequired
     * @NoAdminRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    #[NoAdminRequired]
    public function reject(string $token): TemplateResponse
    {
        try {
            $reason = trim((string)$this->request->getParam('reason', ''));
            $templateId = (int)$this->request->getParam('template_id', 0);
            $this->approvalService->reject($token, $reason, $templateId);
            return $this->result('rejected', $this->l->t('The appointment has been rejected. The attendee will receive a rejection email.'));
        } catch (\RuntimeException $e) {
            $this->logger->info('OrganizerActionController::reject failed: ' . $e->getMessage());
            return $this->result('error', $e->getMessage());
        }
    }

    private function confirmPage(string $token, string $action): TemplateResponse
    {
        try {
            $pending = $this->approvalService->peek($token, $action);
        } catch (\RuntimeException $e) {
            $this->logger->info('OrganizerActionController confirm page: ' . $e->getMessage());
            return $this->result('error', $e->getMessage());
        }

        $routeName = $action === PendingAction::ACTION_APPROVE
            ? 'appointments.organizer_action.approve'
            : 'appointments.organizer_action.reject';

        // Which reject features are enabled for this booking's page?
        $reasonEnabled = false;
        $reasons = [];
        $defaultTemplateId = 0;
        if ($action === PendingAction::ACTION_REJECT
            && $this->utils->loadSettingsForUserAndPage($pending->getUserId(), $pending->getPageId()) !== false) {
            $settings = $this->utils->getUserSettings();
            $reasonEnabled = !empty($settings[BackendUtils::ORG_REJECT_REASON_ENABLED]);
            if (!empty($settings[BackendUtils::ORG_REJECT_REASONS_ENABLED])) {
                foreach ($this->templateMapper->findByUserAndType($pending->getUserId(), MailTemplate::TYPE_REJECT) as $tpl) {
                    $reasons[] = ['id' => $tpl->getId(), 'name' => $tpl->getName()];
                }
                // The page-assigned reject template is the pre-selected default reason
                $defaultTemplateId = $this->assignmentMapper->resolveTemplateId(
                    $pending->getUserId(), $pending->getPageId(), MailTemplate::TYPE_REJECT) ?? 0;
            }
        }

        // RENDER_AS_BLANK: the template is a self-contained HTML document, so it
        // must NOT be wrapped in Nextcloud's base layout (would double <html>).
        return new TemplateResponse('appointments', 'organizer_action_confirm', [
            'action' => $action,
            'attendee_name' => $pending->getAttendeeName() ?? '',
            'attendee_email' => $pending->getAttendeeEmail() ?? '',
            'reason_enabled' => $reasonEnabled,
            'reasons' => $reasons,
            'default_template_id' => $defaultTemplateId,
            'post_url' => $this->urlGenerator->linkToRoute($routeName, ['token' => $token]),
        ], TemplateResponse::RENDER_AS_BLANK);
    }

    private function result(string $action, string $message): TemplateResponse
    {
        return new TemplateResponse('appointments', 'organizer_action_result', [
            'action' => $action,
            'message' => $message,
        ], TemplateResponse::RENDER_AS_BLANK);
    }
}
