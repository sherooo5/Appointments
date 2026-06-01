<?php
/** @var array $_ */
/** @var \OCP\IL10N $l */
/** @var string $action */        // 'approve' | 'reject'
/** @var string $attendee_name */
/** @var string $attendee_email */
/** @var bool $reason_enabled */
/** @var array $reasons */        // [{id,name}, ...] predefined reject reasons (= reject templates)
/** @var int $default_template_id */ // page-assigned reject template = the default reason (0 = none)
/** @var string $post_url */
$reason_enabled = !empty($reason_enabled);
$reasons = $reasons ?? [];
$default_template_id = (int)($default_template_id ?? 0);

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
        textarea { width: 100%; box-sizing: border-box; margin-top: 1rem; min-height: 80px; padding: .5rem; border: 1px solid #ccc; border-radius: 6px; font: inherit; resize: vertical; }
        select { width: 100%; box-sizing: border-box; margin-top: 1rem; padding: .5rem; border: 1px solid #ccc; border-radius: 6px; font: inherit; background: #fff; }
        label.reason { display: block; text-align: left; font-size: .85rem; color: #666; margin-top: 1rem; }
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
        <?php if (!$isApprove && !empty($reasons)): ?>
            <label class="reason" for="template_id"><?php p($l->t('Reason (the matching email will be sent to the attendee):')); ?></label>
            <select id="template_id" name="template_id">
                <option value="0"<?php if ($default_template_id === 0) p(' selected'); ?>><?php p($l->t('Default rejection email')); ?></option>
                <?php foreach ($reasons as $r): ?>
                    <option value="<?php p((string)$r['id']); ?>"<?php if ((int)$r['id'] === $default_template_id) p(' selected'); ?>><?php p($r['name']); ?><?php if ((int)$r['id'] === $default_template_id) p(' ' . $l->t('(default)')); ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <?php if (!$isApprove && $reason_enabled): ?>
            <label class="reason" for="reason"><?php p($l->t('Additional note (optional, available as {reject_reason} in the email):')); ?></label>
            <textarea id="reason" name="reason" maxlength="1000"></textarea>
        <?php endif; ?>
        <button type="submit"><?php p($buttonLabel); ?></button>
    </form>
</div>
</body>
</html>
