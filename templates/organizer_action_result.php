<?php
/** @var \OCP\IL10N $l */
/** @var string $action */
/** @var string $message */
$iconMap = ['approved' => '✓', 'rejected' => '✗', 'error' => '!'];
$colorMap = ['approved' => '#46ba61', 'rejected' => '#e9322d', 'error' => '#e9322d'];
$titleMap = [
    'approved' => $l->t('Approved'),
    'rejected' => $l->t('Rejected'),
    'error' => $l->t('Error'),
];
$icon = $iconMap[$action] ?? '?';
$color = $colorMap[$action] ?? '#333';
$title = $titleMap[$action] ?? $l->t('Info');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php p($l->t('Appointment')); ?> — <?php p($title); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; background: #f4f4f4; }
        .card { background: #fff; border-radius: 8px; box-shadow: 0 2px 12px rgba(0,0,0,.1); padding: 2.5rem 3rem; max-width: 460px; text-align: center; }
        .icon { font-size: 3rem; color: <?php p($color); ?>; }
        h1 { font-size: 1.4rem; margin: .75rem 0 .5rem; color: #333; }
        p { color: #666; line-height: 1.5; }
    </style>
</head>
<body>
<div class="card">
    <div class="icon"><?php p($icon); ?></div>
    <h1><?php p($title); ?></h1>
    <p><?php p($message); ?></p>
</div>
</body>
</html>
