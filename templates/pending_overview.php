<?php
/** @var array $pending_items */
/** @var array $reject_reasons */   // [{id,name}, ...]
/** @var \OCP\IL10N $l */
script('appointments', 'main');
style('appointments', 'main');
$reject_reasons = $reject_reasons ?? [];
?>
<div id="app">
	<div id="app-content">
		<div id="app-content-wrapper" style="padding:1.5rem 2rem;max-width:900px;">
			<h2><?php p($l->t('Pending Appointment Requests')); ?></h2>

			<?php if (empty($pending_items)): ?>
				<p style="color:var(--color-text-maxcontrast);"><?php p($l->t('No pending requests.')); ?></p>
			<?php else: ?>
			<table class="appt-pending-table">
				<thead>
				<tr>
					<th><?php p($l->t('Name')); ?></th>
					<th><?php p($l->t('Email')); ?></th>
					<th><?php p($l->t('Received')); ?></th>
					<th><?php p($l->t('Expires')); ?></th>
					<th><?php p($l->t('Actions')); ?></th>
				</tr>
				</thead>
				<tbody>
				<?php foreach ($pending_items as $item): ?>
				<tr class="appt-pending-row">
					<td><?php p($item['attendee_name']); ?></td>
					<td><?php p($item['attendee_email']); ?></td>
					<td><?php p(date('Y-m-d H:i', $item['created_at'])); ?></td>
					<td><?php p(date('Y-m-d', $item['expires_at'])); ?></td>
					<td class="appt-pending-actions">
						<?php if (!empty($item['reasons_enabled']) && !empty($reject_reasons)): ?>
						<?php $def = (int)($item['default_template_id'] ?? 0); ?>
						<select class="appt-reason-select" aria-label="<?php p($l->t('Rejection reason')); ?>">
							<option value="0"<?php if ($def === 0) p(' selected'); ?>><?php p($l->t('Default rejection email')); ?></option>
							<?php foreach ($reject_reasons as $r): ?>
								<option value="<?php p((string)$r['id']); ?>"<?php if ((int)$r['id'] === $def) p(' selected'); ?>><?php p($r['name']); ?><?php if ((int)$r['id'] === $def) p(' ' . $l->t('(default)')); ?></option>
							<?php endforeach; ?>
						</select>
						<?php endif; ?>
						<button class="appt-btn-approve primary"
							data-token="<?php p($item['approve_token']); ?>">
							<?php p($l->t('Approve')); ?>
						</button>
						<button class="appt-btn-reject"
							data-token="<?php p($item['approve_token']); ?>">
							<?php p($l->t('Reject')); ?>
						</button>
					</td>
				</tr>
				<?php if (!empty($item['date_time']) || !empty($item['fields'])): ?>
				<tr class="appt-pending-details">
					<td colspan="5">
						<?php if (!empty($item['date_time'])): ?>
							<span class="appt-detail"><strong><?php p($l->t('Appointment')); ?>:</strong> <?php p($item['date_time']); ?></span>
						<?php endif; ?>
						<?php foreach (($item['fields'] ?? []) as $key => $val): ?>
							<span class="appt-detail"><strong><?php p(ucfirst(str_replace('_', ' ', $key))); ?>:</strong> <?php p($val); ?></span>
						<?php endforeach; ?>
					</td>
				</tr>
				<?php endif; ?>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php endif; ?>
		</div>
	</div>
</div>

<style>
.appt-pending-table { width:100%; border-collapse:collapse; }
.appt-pending-table th,
.appt-pending-table td { padding:.5rem .75rem; border-bottom:1px solid var(--color-border); text-align:left; }
.appt-pending-table th { border-bottom-width:2px; font-weight:600; }
.appt-pending-actions { display:flex; gap:.5rem; align-items:center; flex-wrap:wrap; }
.appt-reason-select { min-height:30px; border:1px solid var(--color-border); border-radius:var(--border-radius); background:var(--color-main-background); padding:.15rem .4rem; }
.appt-pending-details td { border-bottom:1px solid var(--color-border); padding-top:0; }
.appt-pending-details .appt-detail { display:inline-block; margin-right:1.5rem; font-size:.9em; color:var(--color-text-maxcontrast); }
.appt-pending-details .appt-detail strong { color:var(--color-main-text); font-weight:600; }
.appt-btn-approve { background:var(--color-success,#46ba61); color:#fff; border:none; border-radius:var(--border-radius); padding:.35rem .9rem; cursor:pointer; }
.appt-btn-reject  { background:var(--color-error,#e9322d);   color:#fff; border:none; border-radius:var(--border-radius); padding:.35rem .9rem; cursor:pointer; }
</style>

<script>
(function () {
	function csrf() {
		return document.querySelector('head[data-requesttoken]')?.dataset?.requesttoken
			?? document.querySelector('meta[name=requesttoken]')?.content
			?? '';
	}
	function post(url, body) {
		return fetch(url, {
			method: 'POST',
			headers: {'Content-Type': 'application/json', 'requesttoken': csrf()},
			body: JSON.stringify(body),
		}).then(r => r.json());
	}
	document.querySelectorAll('.appt-btn-approve').forEach(btn => {
		btn.addEventListener('click', function () {
			this.disabled = true;
			post(OC.generateUrl('/apps/appointments/pending/approve'), {token: this.dataset.token})
				.then(res => {
					if (res.status === 'approved') {
						this.closest('tr').remove();
					} else {
						alert(res.message ?? '<?php p($l->t('Error')); ?>');
						this.disabled = false;
					}
				}).catch(() => { this.disabled = false; });
		});
	});
	document.querySelectorAll('.appt-btn-reject').forEach(btn => {
		btn.addEventListener('click', function () {
			if (!confirm('<?php p($l->t('Reject this request?')); ?>')) return;
			this.disabled = true;
			var sel = this.closest('td').querySelector('.appt-reason-select');
			var templateId = sel ? parseInt(sel.value, 10) || 0 : 0;
			post(OC.generateUrl('/apps/appointments/pending/reject'), {token: this.dataset.token, template_id: templateId})
				.then(res => {
					if (res.status === 'rejected') {
						this.closest('tr').remove();
					} else {
						alert(res.message ?? '<?php p($l->t('Error')); ?>');
						this.disabled = false;
					}
				}).catch(() => { this.disabled = false; });
		});
	});
})();
</script>
