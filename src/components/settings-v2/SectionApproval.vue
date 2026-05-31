<script setup>
import {useSettingsStore} from "../../stores/settings"
import ComboCheckbox from "./ComboCheckbox.vue"

const settingsStore = useSettingsStore()
const settings = settingsStore.settings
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
		</div>
	</div>
</template>
