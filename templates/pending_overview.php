<?php
/** @var array $pending_items */
?>
<div id="app">
    <div id="app-navigation">
        <?php print_unescaped($this->inc('navigation')); ?>
    </div>
    <div id="app-content">
        <div id="app-content-wrapper" style="padding: 1.5rem 2rem;">
            <h2><?php p($l->t('Pending Appointment Requests')); ?></h2>

            <?php if (empty($pending_items)): ?>
                <p style="color:#888;"><?php p($l->t('No pending requests.')); ?></p>
            <?php else: ?>
            <table class="appt-pending-table" style="width:100%;border-collapse:collapse;">
                <thead>
                <tr>
                    <th style="text-align:left;padding:.5rem .75rem;border-bottom:2px solid #ddd;"><?php p($l->t('Name')); ?></th>
                    <th style="text-align:left;padding:.5rem .75rem;border-bottom:2px solid #ddd;"><?php p($l->t('Email')); ?></th>
                    <th style="text-align:left;padding:.5rem .75rem;border-bottom:2px solid #ddd;"><?php p($l->t('Received')); ?></th>
                    <th style="text-align:left;padding:.5rem .75rem;border-bottom:2px solid #ddd;"><?php p($l->t('Actions')); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pending_items as $item): ?>
                <tr data-approve-token="<?php p($item['approve_token']); ?>">
                    <td style="padding:.5rem .75rem;border-bottom:1px solid #eee;"><?php p($item['attendee_name']); ?></td>
                    <td style="padding:.5rem .75rem;border-bottom:1px solid #eee;"><?php p($item['attendee_email']); ?></td>
                    <td style="padding:.5rem .75rem;border-bottom:1px solid #eee;"><?php p(date('Y-m-d H:i', $item['created_at'])); ?></td>
                    <td style="padding:.5rem .75rem;border-bottom:1px solid #eee;">
                        <button class="appt-btn-approve" data-token="<?php p($item['approve_token']); ?>"
                            style="background:#46ba61;color:#fff;border:none;border-radius:4px;padding:.35rem .9rem;cursor:pointer;margin-right:.4rem;">
                            <?php p($l->t('Approve')); ?>
                        </button>
                        <button class="appt-btn-reject" data-token="<?php p($item['approve_token']); ?>"
                            style="background:#e9322d;color:#fff;border:none;border-radius:4px;padding:.35rem .9rem;cursor:pointer;">
                            <?php p($l->t('Reject')); ?>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
(function () {
    function csrf() {
        return document.querySelector('meta[name=requesttoken]')?.content ?? '';
    }
    function post(url, token) {
        return fetch(url, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'requesttoken': csrf()},
            body: JSON.stringify({token}),
        }).then(r => r.json());
    }
    document.querySelectorAll('.appt-btn-approve').forEach(btn => {
        btn.addEventListener('click', function () {
            post(OC.generateUrl('/apps/appointments/pending/approve'), this.dataset.token)
                .then(res => {
                    if (res.status === 'approved') this.closest('tr').remove();
                    else alert(res.message ?? 'Error');
                });
        });
    });
    document.querySelectorAll('.appt-btn-reject').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!confirm('<?php p($l->t('Reject this request?')); ?>')) return;
            post(OC.generateUrl('/apps/appointments/pending/reject'), this.dataset.token)
                .then(res => {
                    if (res.status === 'rejected') this.closest('tr').remove();
                    else alert(res.message ?? 'Error');
                });
        });
    });
})();
</script>
