<?php

declare(strict_types=1);

namespace OCA\Appointments\Controller;

use OCA\Appointments\Service\ApprovalService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

class OrganizerActionController extends Controller
{
    public function __construct(
        IRequest $request,
        private readonly ApprovalService $approvalService,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct('appointments', $request);
    }

    /**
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
            return new TemplateResponse('appointments', 'organizer_action_result', [
                'action' => 'approved',
                'message' => 'The appointment has been approved. The attendee will receive a confirmation email.',
            ], 'base');
        } catch (\RuntimeException $e) {
            $this->logger->info('OrganizerActionController::approve failed: ' . $e->getMessage());
            return new TemplateResponse('appointments', 'organizer_action_result', [
                'action' => 'error',
                'message' => $e->getMessage(),
            ], 'base');
        }
    }

    /**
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
            $this->approvalService->reject($token);
            return new TemplateResponse('appointments', 'organizer_action_result', [
                'action' => 'rejected',
                'message' => 'The appointment has been rejected. The attendee will receive a rejection email.',
            ], 'base');
        } catch (\RuntimeException $e) {
            $this->logger->info('OrganizerActionController::reject failed: ' . $e->getMessage());
            return new TemplateResponse('appointments', 'organizer_action_result', [
                'action' => 'error',
                'message' => $e->getMessage(),
            ], 'base');
        }
    }
}
