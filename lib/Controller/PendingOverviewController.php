<?php

declare(strict_types=1);

namespace OCA\Appointments\Controller;

use OCA\Appointments\Backend\BackendUtils;
use OCA\Appointments\Db\PendingActionMapper;
use OCA\Appointments\Service\ApprovalService;
use OCA\Appointments\Service\EventCustomFieldReader;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

class PendingOverviewController extends Controller
{
    public function __construct(
        IRequest $request,
        private readonly PendingActionMapper $pendingMapper,
        private readonly ApprovalService $approvalService,
        private readonly BackendUtils $utils,
        private readonly EventCustomFieldReader $customFieldReader,
        private readonly IUserSession $userSession,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct('appointments', $request);
    }

    /**
     * @NoAdminRequired
     */
    #[NoAdminRequired]
    public function index(): TemplateResponse
    {
        $userId = $this->userSession->getUser()?->getUID() ?? '';
        $pending = $this->pendingMapper->findPendingByUser($userId);

        // Cache the "show details" flag per page so we load each page's settings once
        $detailsByPage = [];

        // Deduplicate by event_uri — one entry per booking (approve token)
        $seen = [];
        $items = [];
        foreach ($pending as $p) {
            if ($p->getAction() !== 'approve') continue;
            $uri = $p->getEventUri();
            if (isset($seen[$uri])) continue;
            $seen[$uri] = true;

            $pageId = $p->getPageId();
            $item = [
                'id'             => $p->getId(),
                'attendee_name'  => $p->getAttendeeName(),
                'attendee_email' => $p->getAttendeeEmail(),
                'page_id'        => $pageId,
                'event_uri'      => $uri,
                'created_at'     => $p->getCreatedAt(),
                'expires_at'     => $p->getExpiresAt(),
                'approve_token'  => $p->getToken(),
                'date_time'      => '',
                'fields'         => [],
            ];

            // Enrich with date/time + custom fields if the page opted in
            if (!isset($detailsByPage[$pageId])) {
                $detailsByPage[$pageId] = $this->utils->loadSettingsForUserAndPage($userId, $pageId)
                    && !empty($this->utils->getUserSettings()[BackendUtils::ORG_PENDING_DETAILS_ENABLED]);
            }
            if ($detailsByPage[$pageId]) {
                $info = $this->customFieldReader->readInfo($userId, $pageId, $uri);
                $item['date_time'] = $info['date_time'];
                $item['fields'] = $info['fields'];
            }

            $items[] = $item;
        }

        return new TemplateResponse('appointments', 'pending_overview', [
            'pending_items' => $items,
        ]);
    }

    /**
     * Pending count + whether the navigation badge is enabled on any page.
     * @NoAdminRequired
     */
    #[NoAdminRequired]
    public function count(): JSONResponse
    {
        $userId = $this->userSession->getUser()?->getUID() ?? '';
        $pending = $this->pendingMapper->findPendingByUser($userId);

        $seen = [];
        $count = 0;
        $badgePages = [];
        foreach ($pending as $p) {
            if ($p->getAction() !== 'approve') continue;
            $uri = $p->getEventUri();
            if (isset($seen[$uri])) continue;
            $seen[$uri] = true;
            $count++;

            $pageId = $p->getPageId();
            if (!array_key_exists($pageId, $badgePages)) {
                $badgePages[$pageId] = $this->utils->loadSettingsForUserAndPage($userId, $pageId)
                    && !empty($this->utils->getUserSettings()[BackendUtils::ORG_NAV_BADGE_ENABLED]);
            }
        }

        return new JSONResponse([
            'count' => $count,
            'show_badge' => in_array(true, $badgePages, true),
        ]);
    }

    /**
     * @NoAdminRequired
     * Token arrives as JSON body param from the frontend AJAX call.
     */
    #[NoAdminRequired]
    public function approve(): JSONResponse
    {
        $token = $this->request->getParam('token', '');
        if (empty($token)) {
            return new JSONResponse(['status' => 'error', 'message' => 'Missing token'], 400);
        }
        return $this->runAction(fn() => $this->approvalService->approve($token), 'approved');
    }

    /**
     * @NoAdminRequired
     */
    #[NoAdminRequired]
    public function reject(): JSONResponse
    {
        $token = $this->request->getParam('token', '');
        if (empty($token)) {
            return new JSONResponse(['status' => 'error', 'message' => 'Missing token'], 400);
        }
        return $this->runAction(fn() => $this->approvalService->reject($token), 'rejected');
    }

    private function runAction(callable $action, string $successStatus): JSONResponse
    {
        try {
            $action();
            return new JSONResponse(['status' => $successStatus]);
        } catch (\RuntimeException $e) {
            $this->logger->info('PendingOverviewController action failed: ' . $e->getMessage());
            return new JSONResponse(['status' => 'error', 'message' => $e->getMessage()], 400);
        }
    }
}
