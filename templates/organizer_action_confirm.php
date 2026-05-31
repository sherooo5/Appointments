<?php
/** @var array $_ */
/** @var \OCP\IL10N $l */
/** @var string $action */        // 'approve' | 'reject'
/** @var string $attendee_name */
/** @var string $attendee_email */
/** @var string $post_url */

$isApprove = $action === 'approve';
$accent = $isApprove ? '#46ba61' : '#e9322d';
$heading = $isApprove
    ? $l->t('Approve this appointment?')
    : $l->t('Reject this appointment?');
$buttonLabel = $isApprove ? $l->t('Approve') : $l->t('Reject');
$intro = $isApprove
    ? $l->t('Approving will confirm the booking and notify the attendee.')
    : $l->t('Rejecting will remove the booking from your calendar and notify the attendee.');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?php p($heading); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; background: #f4f4f4; }
        .card { background: #fff; border-radius: 8px; box-shadow: 0 2px 12px rgba(0,0,0,.1); padding: 2.5rem 3rem; max-width: 460px; text-align: center; }
        h1 { font-size: 1.4rem; margin: 0 0 .75rem; color: #333; }
        p { color: #666; line-height: 1.5; margin: .4rem 0; }
        .who { color: #333; font-weight: 600; }
        button { margin-top: 1.5rem; background: <?php p($accent); ?>; color: #fff; border: none; border-radius: 6px; padding: .7rem 2rem; font-size: 1rem; cursor: pointer; }
        button:hover { filter: brightness(.95); }
    </style>
</head>
<body>
<div class="card">
    <h1><?php p($heading); ?></h1>
    <?php if ($attendee_name !== '' || $attendee_email !== ''): ?>
        <p class="who"><?php p(trim($attendee_name . ' ' . ($attendee_email !== '' ? '<' . $attendee_email . '>' : ''))); ?></p>
    <?php endif; ?>
    <p><?php p($intro); ?></p>
    <form method="post" action="<?php p($post_url); ?>">
        <button type="submit"><?php p($buttonLabel); ?></button>
    </form>
</div>
</body>
</html>
