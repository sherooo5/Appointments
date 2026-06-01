<?php

declare(strict_types=1);

namespace OCA\Appointments\Controller;

use OCA\Appointments\Backend\BackendUtils;
use OCA\Appointments\Db\MailTemplate;
use OCA\Appointments\Db\MailTemplateMapper;
use OCA\Appointments\Db\PendingActionMapper;
use OCA\Appointments\Db\TemplateAssignmentMapper;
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
        private readonly MailTemplateMapper $templateMapper,
        private readonly TemplateAssignmentMapper $assignmentMapper,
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

        // Cache per-page feature flags so we load each page's settings only once
        $flagsByPage = [];
        $reasonsUsed = false;

        // Deduplicate by event_uri — one entry per booking (approve token)
        $seen = [];
        $items = [];
        foreach ($pending as $p) {
            if ($p->getAction() !== 'approve') continue;
            $uri = $p->getEventUri();
            if (isset($seen[$uri])) continue;
            $seen[$uri] = true;

            $pageId = $p->getPageId();
            if (!isset($flagsByPage[$pageId])) {
                $loaded = $this->utils->loadSettingsForUserAndPage($userId, $pageId);
                $s = $loaded ? $this->utils->getUserSettings() : [];
                $reasonsOn = !empty($s[BackendUtils::ORG_REJECT_REASONS_ENABLED]);
                $flagsByPage[$pageId] = [
                    'details' => !empty($s[BackendUtils::ORG_PENDING_DETAILS_ENABLED]),
                    'reasons' => $reasonsOn,
                    'default_template_id' => $reasonsOn
                        ? ($this->assignmentMapper->resolveTemplateId($userId, $pageId, MailTemplate::TYPE_REJECT) ?? 0)
                        : 0,
                ];
            }
            $flags = $flagsByPage[$pageId];
            if ($flags['reasons']) {
                $reasonsUsed = true;
            }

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
                'reasons_enabled' => $flags['reasons'],
                'default_template_id' => $flags['default_template_id'],
            ];

            // Enrich with date/time + custom fields if the page opted in
            if ($flags['details']) {
                $info = $this->customFieldReader->readInfo($userId, $pageId, $uri);
                $item['date_time'] = $info['date_time'];
                $item['fields'] = $info['fields'];
            }

            $items[] = $item;
        }

        // The list of predefined reasons (= reject templates), only if any page uses them
        $rejectReasons = [];
        if ($reasonsUsed) {
            foreach ($this->templateMapper->findByUserAndType($userId, MailTemplate::TYPE_REJECT) as $tpl) {
                $rejectReasons[] = ['id' => $tpl->getId(), 'name' => $tpl->getName()];
            }
        }

        return new TemplateResponse('appointments', 'pending_overview', [
            'pending_items' => $items,
            'reject_reasons' => $rejectReasons,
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
        $reason = trim((string)$this->request->getParam('reason', ''));
        $templateId = (int)$this->request->getParam('template_id', 0);
        return $this->runAction(fn() => $this->approvalService->reject($token, $reason, $templateId), 'rejected');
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
