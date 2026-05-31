<script setup>
import {ref, onMounted} from 'vue'
import {NcButton, NcLoadingIcon, NcModal, NcTextField, NcTextArea, NcSelect} from '@nextcloud/vue'
import axios from '@nextcloud/axios'
import {generateUrl} from '@nextcloud/router'
import {showError, showSuccess} from '@nextcloud/dialogs'

const TEMPLATE_TYPES = [
	{value: 'attendee_confirm', label: t('appointments', 'Attendee Confirmation Request')},
	{value: 'organizer_notify', label: t('appointments', 'Organizer Notification (with Approve/Reject links)')},
	{value: 'final_confirm',   label: t('appointments', 'Final Confirmation (after approval)')},
	{value: 'reject',          label: t('appointments', 'Rejection Email')},
	{value: 'thanks_page',     label: t('appointments', 'Thank-you Page Text')},
]

const PLACEHOLDERS = [
	'{{name}}', '{{email}}', '{{date}}', '{{time}}', '{{title}}',
	'{{org_name}}', '{{confirm_url}}', '{{approve_url}}', '{{reject_url}}', '{{pending_url}}',
	'{{reject_reason}}',
]

const props = defineProps({
	pageId: {type: String, required: true},
})

const templates = ref([])
const assignments = ref({}) // type => template_id
const loading = ref(false)
const showModal = ref(false)
const editTarget = ref(null) // null = create, object = edit

const form = ref({name: '', type: 'attendee_confirm', subject: '', body: ''})

const load = async () => {
	loading.value = true
	try {
		const [tplRes, asgRes] = await Promise.all([
			axios.get(generateUrl('/apps/appointments/templates')),
			axios.get(generateUrl('/apps/appointments/pages/' + props.pageId + '/template-assignments')),
		])
		templates.value = tplRes.data
		assignments.value = asgRes.data || {}
	} catch (e) {
		showError(t('appointments', 'Could not load templates'))
	} finally {
		loading.value = false
	}
}

onMounted(load)

// Templates available for a given type, as dropdown options (0 = system default)
const templatesForType = (type) => [
	{value: 0, label: t('appointments', 'System default')},
	...templates.value
		.filter(t => t.type === type)
		.map(t => ({value: t.id, label: t.name})),
]

const assignedValue = (type) => assignments.value[type] ?? 0

const setAssignment = async (type, templateId) => {
	try {
		await axios.post(
			generateUrl('/apps/appointments/pages/' + props.pageId + '/template-assignments'),
			{type, template_id: templateId},
		)
		assignments.value = {...assignments.value, [type]: templateId}
		showSuccess(t('appointments', 'Assignment saved'))
	} catch (e) {
		showError(t('appointments', 'Could not save assignment'))
	}
}

const openCreate = () => {
	editTarget.value = null
	form.value = {name: '', type: 'attendee_confirm', subject: '', body: ''}
	showModal.value = true
}

const openEdit = (tpl) => {
	editTarget.value = tpl
	form.value = {name: tpl.name, type: tpl.type, subject: tpl.subject, body: tpl.body}
	showModal.value = true
}

const save = async () => {
	loading.value = true
	try {
		if (editTarget.value) {
			await axios.put(generateUrl('/apps/appointments/templates/' + editTarget.value.id), form.value)
			showSuccess(t('appointments', 'Template saved'))
		} else {
			await axios.post(generateUrl('/apps/appointments/templates'), form.value)
			showSuccess(t('appointments', 'Template created'))
		}
		showModal.value = false
		await load()
	} catch (e) {
		showError(t('appointments', 'Could not save template'))
	} finally {
		loading.value = false
	}
}

const remove = async (tpl) => {
	if (!confirm(t('appointments', 'Delete this template?'))) return
	try {
		await axios.delete(generateUrl('/apps/appointments/templates/' + tpl.id))
		await load()
	} catch (e) {
		showError(t('appointments', 'Could not delete template'))
	}
}

const insertPlaceholder = (ph) => {
	form.value.body += ph
}

const typeLabel = (type) => TEMPLATE_TYPES.find(t => t.value === type)?.label ?? type

// Note: kept in script to avoid literal {{ }} breaking the Vue template parser
const helpText = t('appointments', 'Create and manage custom email templates. Use the placeholder buttons in the editor to insert dynamic content. If no template is assigned, a built-in default is used.')
</script>

<template>
	<div class="ps-section-wrap">
		<p class="ps-help-text">{{ helpText }}</p>

		<NcLoadingIcon v-if="loading && templates.length === 0" :size="32"/>

		<table v-else-if="templates.length > 0" class="appt-tpl-table">
			<thead>
			<tr>
				<th>{{ t('appointments', 'Name') }}</th>
				<th>{{ t('appointments', 'Type') }}</th>
				<th>{{ t('appointments', 'Actions') }}</th>
			</tr>
			</thead>
			<tbody>
			<tr v-for="tpl in templates" :key="tpl.id">
				<td>{{ tpl.name }}</td>
				<td>{{ typeLabel(tpl.type) }}</td>
				<td>
					<NcButton type="tertiary" @click="openEdit(tpl)">{{ t('appointments', 'Edit') }}</NcButton>
					<NcButton type="error" @click="remove(tpl)">{{ t('appointments', 'Delete') }}</NcButton>
				</td>
			</tr>
			</tbody>
		</table>
		<p v-else class="appt-empty-hint">{{ t('appointments', 'No custom templates yet. System defaults are used.') }}</p>

		<NcButton class="ps-vert-spacing" type="secondary" @click="openCreate">
			{{ t('appointments', '+ Add Template') }}
		</NcButton>

		<div class="appt-tpl-assign">
			<h4 class="appt-tpl-assign-title">{{ t('appointments', 'Templates used on this page') }}</h4>
			<p class="ps-help-text">
				{{ t('appointments', 'Choose which template is used for each email of this page. "System default" uses the built-in text.') }}
			</p>
			<div v-for="tt in TEMPLATE_TYPES" :key="tt.value" class="appt-tpl-assign-row">
				<label class="appt-tpl-assign-label">{{ tt.label }}</label>
				<select
						class="appt-tpl-assign-select"
						:value="assignedValue(tt.value)"
						@change="setAssignment(tt.value, Number($event.target.value))">
					<option v-for="opt in templatesForType(tt.value)" :key="opt.value" :value="opt.value">
						{{ opt.label }}
					</option>
				</select>
			</div>
		</div>

		<NcModal v-if="showModal" @close="showModal=false" :name="editTarget ? t('appointments','Edit Template') : t('appointments','New Template')" size="large">
			<div class="appt-tpl-modal">
				<NcTextField
						:label="t('appointments','Template name')"
						:value.sync="form.name"
						class="ps-vert-spacing"/>

				<NcSelect
						:label="t('appointments','Template type')"
						v-model="form.type"
						:options="TEMPLATE_TYPES"
						track-by="value"
						label="label"
						:reduce="o => o.value"
						class="ps-vert-spacing"/>

				<NcTextField
						:label="t('appointments','Subject (leave empty for page-only templates)')"
						:value.sync="form.subject"
						class="ps-vert-spacing"/>

				<div class="appt-placeholder-bar">
					<span class="appt-ph-label">{{ t('appointments', 'Insert:') }}</span>
					<button
							v-for="ph in PLACEHOLDERS"
							:key="ph"
							class="appt-ph-chip"
							@click="insertPlaceholder(ph)">
						{{ ph }}
					</button>
				</div>

				<NcTextArea
						:label="t('appointments','Body')"
						:value.sync="form.body"
						:rows="12"
						class="ps-vert-spacing"/>

				<div class="appt-tpl-actions">
					<NcButton type="primary" :disabled="loading" @click="save">
						<NcLoadingIcon v-if="loading" :size="16"/>
						{{ t('appointments', 'Save') }}
					</NcButton>
					<NcButton type="tertiary" @click="showModal=false">{{ t('appointments', 'Cancel') }}</NcButton>
				</div>
			</div>
		</NcModal>
	</div>
</template>

<style scoped>
.appt-tpl-table {
	width: 100%;
	border-collapse: collapse;
	margin-bottom: 1em;
}
.appt-tpl-table th,
.appt-tpl-table td {
	padding: .4rem .6rem;
	border-bottom: 1px solid var(--color-border);
	text-align: left;
}
.appt-empty-hint {
	color: var(--color-text-maxcontrast);
	margin-bottom: 1em;
}
.appt-tpl-modal {
	padding: 1.5rem;
	display: flex;
	flex-direction: column;
	gap: .75rem;
}
.appt-tpl-actions {
	display: flex;
	gap: .5rem;
}
.appt-placeholder-bar {
	display: flex;
	flex-wrap: wrap;
	gap: .3rem;
	align-items: center;
}
.appt-ph-label {
	font-size: .85em;
	color: var(--color-text-maxcontrast);
	margin-right: .25rem;
}
.appt-ph-chip {
	font-size: .78em;
	padding: .15rem .5rem;
	border: 1px solid var(--color-border);
	border-radius: 12px;
	background: var(--color-background-hover);
	cursor: pointer;
}
.appt-ph-chip:hover {
	background: var(--color-primary-light);
}
.appt-tpl-assign {
	margin-top: 1.5em;
	padding-top: 1em;
	border-top: 1px solid var(--color-border);
}
.appt-tpl-assign-title {
	margin-bottom: .25em;
}
.appt-tpl-assign-row {
	display: flex;
	align-items: center;
	gap: .75rem;
	margin-bottom: .5rem;
}
.appt-tpl-assign-label {
	flex: 1 1 50%;
	font-size: .9em;
}
.appt-tpl-assign-select {
	flex: 1 1 50%;
	min-height: 34px;
}
</style>
