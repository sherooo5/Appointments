<script setup>
import {ref, onMounted} from 'vue'
import {NcButton, NcLoadingIcon, NcModal, NcTextField, NcTextArea, NcSelect} from '@nextcloud/vue'
import axios from '@nextcloud/axios'
import {generateUrl} from '@nextcloud/router'
import {showError, showSuccess} from '@nextcloud/dialogs'
import {t} from '@nextcloud/l10n'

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

const form = ref({name: '', type: 'attendee_confirm', subject: '', body: '', htmlBody: ''})
const useHtml = ref(false) // toggle plain ↔ HTML mode in editor

const load = async () => {
	loading.value = true
	try {
		const [tplRes, asgRes] = await Promise.all([
			axios.get(generateUrl('/apps/appointments/templates')),
			axios.get(generateUrl('/apps/appointments/pages/' + props.pageId + '/template-assignments')),
		])
		templates.value = tplRes.data.map(tpl => ({
			...tpl,
			htmlBody: tpl.htmlBody ?? '',
		}))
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
	form.value = {name: '', type: 'attendee_confirm', subject: '', body: '', htmlBody: ''}
	useHtml.value = false
	showModal.value = true
}

const openEdit = (tpl) => {
	editTarget.value = tpl
	form.value = {name: tpl.name, type: tpl.type, subject: tpl.subject, body: tpl.body ?? '', htmlBody: tpl.htmlBody ?? ''}
	useHtml.value = !!(tpl.htmlBody && tpl.htmlBody.trim() !== '')
	showModal.value = true
}

const save = async () => {
	loading.value = true
	try {
		const payload = {
			name: form.value.name,
			type: form.value.type,
			subject: form.value.subject,
			body: useHtml.value ? '' : form.value.body,
			htmlBody: useHtml.value ? (form.value.htmlBody || form.value.body) : '',
		}
		if (editTarget.value) {
			await axios.put(generateUrl('/apps/appointments/templates/' + editTarget.value.id), payload)
			showSuccess(t('appointments', 'Template saved'))
		} else {
			await axios.post(generateUrl('/apps/appointments/templates'), payload)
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
	if (useHtml.value) {
		form.value.htmlBody += ph
	} else {
		form.value.body += ph
	}
}

// Toggle between HTML and Plain text modes
const toggleMode = () => {
	useHtml.value = !useHtml.value
	if (useHtml.value) {
		// Convert plain text to basic HTML for the user
		form.value.htmlBody = form.value.body || ''
	} else {
		// Switch to plain mode if no html was explicitly set
		if (!form.value.htmlBody) {
			form.value.htmlBody = ''
		}
	}
}

const typeLabel = (type) => TEMPLATE_TYPES.find(t => t.value === type)?.label ?? type

// Export templates with optional html_body field
const exportTemplates = async () => {
	try {
		const res = await axios.get(generateUrl('/apps/appointments/templates/export'))
		const data = res.data
		if (data.templates) {
			// Ensure templates have htmlBody for forward compatibility
			data.templates.forEach(tpl => {
				if (!('htmlBody' in tpl)) {
					tpl.htmlBody = null
				}
			})
		}
		const blob = new Blob([JSON.stringify(data, null, 2)], {type: 'application/json'})
		const url = URL.createObjectURL(blob)
		const a = document.createElement('a')
		a.href = url
		a.download = 'appointments-mail-templates.json'
		a.click()
		URL.revokeObjectURL(url)
	} catch (e) {
		showError(t('appointments', 'Could not export templates'))
	}
}

const triggerImport = () => importInput.value?.click()

const onImportFile = async (evt) => {
	const file = evt.target.files?.[0]
	evt.target.value = '' // allow re-selecting the same file
	if (!file) return
	let payload
	try {
		payload = JSON.parse(await file.text())
	} catch (e) {
		showError(t('appointments', 'Invalid file: not valid JSON'))
		return
	}
	const templatesArr = Array.isArray(payload) ? payload : payload?.templates
	if (!Array.isArray(templatesArr)) {
		showError(t('appointments', 'Invalid file: no templates found'))
		return
	}
	loading.value = true
	try {
		const res = await axios.post(generateUrl('/apps/appointments/templates/import'), {templates: templatesArr})
		showSuccess(t('appointments', 'Imported {n} template(s)', {n: res.data?.imported ?? 0}))
		await load()
	} catch (e) {
		showError(t('appointments', 'Could not import templates'))
	} finally {
		loading.value = false
	}
}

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

		<div class="appt-tpl-toolbar ps-vert-spacing">
			<NcButton type="secondary" @click="openCreate">
				{{ t('appointments', '+ Add Template') }}
			</NcButton>
			<NcButton type="tertiary" @click="exportTemplates" :disabled="templates.length === 0">
				{{ t('appointments', 'Export') }}
			</NcButton>
			<NcButton type="tertiary" @click="triggerImport">
				{{ t('appointments', 'Import') }}
			</NcButton>
			<input ref="importInput" type="file" accept="application/json,.json" style="display:none" @change="onImportFile">
		</div>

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

			<div class="appt-mode-toggle">
				<NcButton
						:type="useHtml ? 'primary' : 'tertiary'"
						@click="toggleMode">
					{{ useHtml ? t('appointments', 'Plain Text') : t('appointments', 'HTML') }}
				</NcButton>
				<span class="appt-mode-hint">{{ useHtml ? t('appointments', 'Rich HTML email (use sparingly)') : t('appointments', 'Plain text email') }}</span>
			</div>

			<NcTextArea
					:label="t('appointments', 'Body')"
					:value.sync="form.body"
					:rows="useHtml ? 12 : 16"
					class="ps-vert-spacing"/>

			<NcTextArea
					v-if="useHtml"
					:label="t('appointments', 'HTML version (rendered if present)')"
					:value.sync="form.htmlBody"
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
.appt-tpl-toolbar {
	display: flex;
	gap: .5rem;
	flex-wrap: wrap;
}
.appt-mode-toggle {
	display: flex;
	align-items: center;
	gap: .75rem;
	padding: .5rem 0;
	border-top: 1px solid var(--color-border);
	margin-top: .5rem;
}
.appt-mode-hint {
	font-size: .8em;
	color: var(--color-text-maxcontrast);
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
