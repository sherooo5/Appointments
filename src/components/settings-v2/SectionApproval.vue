<script setup>
import {useSettingsStore} from "../../stores/settings"
import ComboCheckbox from "./ComboCheckbox.vue"
import ComboSelect from "./ComboSelect.vue"

const settingsStore = useSettingsStore()
const settings = settingsStore.settings

const autoRejectOptions = [
	{value: 0, label: t('appointments', 'Off')},
	{value: 1, label: t('appointments', '1 day')},
	{value: 2, label: t('appointments', '2 days')},
	{value: 3, label: t('appointments', '3 days')},
	{value: 5, label: t('appointments', '5 days')},
	{value: 7, label: t('appointments', '7 days')},
	{value: 14, label: t('appointments', '14 days')},
]
</script>

<template>
	<div class="ps-section-wrap">
		<ComboCheckbox
				class="ps-vert-spacing"
				prop-name="orgApprovalEnabled"
				:label="t('appointments', 'Require organizer approval for each booking')"
				:store="settingsStore">
			<template #help>
				{{ t('appointments', 'When enabled, a booking goes through a two-step process: the attendee confirms their request by email, then the organizer receives an email with Approve / Reject links. The time slot is blocked immediately (STATUS:TENTATIVE) so no double-bookings can occur. The organizer can also review and act on all pending requests from the Pending Requests page.') }}
			</template>
		</ComboCheckbox>

		<!-- QoL toggles: only meaningful when approval mode is on -->
		<div v-if="settings.orgApprovalEnabled" class="srgdev-appt-sb-indent">
			<ComboCheckbox
					class="ps-vert-spacing"
					prop-name="orgRejectReasonEnabled"
					:label="t('appointments', 'Ask for a free-text reason when rejecting')"
					:store="settingsStore">
				<template #help>
					{{ t('appointments', 'Adds an optional text box to the reject confirmation page. The text is available as the {reject_reason} placeholder in the rejection email.') }}
				</template>
			</ComboCheckbox>

			<ComboCheckbox
					class="ps-vert-spacing"
					prop-name="orgRejectReasonsEnabled"
					:label="t('appointments', 'Let the organizer pick a predefined reason when rejecting')"
					:store="settingsStore">
				<template #help>
					{{ t('appointments', 'On reject, the organizer chooses one of your "Rejection Email" templates. Each template acts as a reason and its own prepared email is sent. Create and edit these under Mail Templates (type: Rejection Email).') }}
				</template>
			</ComboCheckbox>

			<ComboCheckbox
					class="ps-vert-spacing"
					prop-name="orgPendingDetailsEnabled"
					:label="t('appointments', 'Show appointment details in the pending list')"
					:store="settingsStore">
				<template #help>
					{{ t('appointments', 'Shows the requested date/time and any submitted custom field values directly in the Pending Requests overview, so you can decide without opening the email.') }}
				</template>
			</ComboCheckbox>

			<ComboCheckbox
					class="ps-vert-spacing"
					prop-name="orgNavBadgeEnabled"
					:label="t('appointments', 'Show a pending-count badge in the navigation')"
					:store="settingsStore">
				<template #help>
					{{ t('appointments', 'Displays the number of pending requests next to the Pending Requests entry in the app sidebar.') }}
				</template>
			</ComboCheckbox>

			<ComboSelect
					class="ps-vert-spacing"
					prop-name="orgAutoRejectDays"
					:default-value="0"
					:label="t('appointments', 'Auto-reject requests still pending after')"
					:placeholder="t('appointments', 'Off')"
					:options="autoRejectOptions"
					:store="settingsStore">
				<template #help>
					{{ t('appointments', 'A daily background job rejects bookings that have been awaiting your approval for longer than this. The default rejection email is sent and the slot is freed.') }}
				</template>
			</ComboSelect>
		</div>
	</div>
</template>
