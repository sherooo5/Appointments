<script setup>
import {ref, onMounted} from 'vue'
import {NcButton, NcLoadingIcon, NcModal, NcTextField, NcTextArea, NcCheckboxRadioSwitch, NcSelect} from '@nextcloud/vue'
import axios from '@nextcloud/axios'
import {generateUrl} from '@nextcloud/router'
import {showError, showSuccess} from '@nextcloud/dialogs'

const props = defineProps({
	pageId: {type: String, required: true},
})

const FIELD_TYPES = [
	{value: 'text',     label: t('appointments', 'Text input')},
	{value: 'dropdown', label: t('appointments', 'Dropdown')},
	{value: 'checkbox', label: t('appointments', 'Checkbox')},
	{value: 'date',     label: t('appointments', 'Date picker')},
]

const fields = ref([])
const loading = ref(false)
const showModal = ref(false)
const editTarget = ref(null)

const emptyForm = () => ({label: '', field_type: 'text', required: false, options: '', sort_order: 0})
const form = ref(emptyForm())

const baseUrl = () => generateUrl('/apps/appointments/pages/' + props.pageId + '/fields')

const load = async () => {
	loading.value = true
	try {
		const res = await axios.get(baseUrl())
		fields.value = res.data
	} catch (e) {
		showError(t('appointments', 'Could not load custom fields'))
	} finally {
		loading.value = false
	}
}

onMounted(load)

const openCreate = () => {
	editTarget.value = null
	form.value = emptyForm()
	showModal.value = true
}

const openEdit = (f) => {
	editTarget.value = f
	form.value = {
		label: f.label,
		field_type: f.field_type,
		required: f.required,
		options: f.options ?? '',
		sort_order: f.sort_order,
	}
	showModal.value = true
}

const save = async () => {
	loading.value = true
	const payload = {
		...form.value,
		options: form.value.field_type === 'dropdown'
			? JSON.stringify(form.value.options.split('\n').map(s => s.trim()).filter(Boolean))
			: null,
	}
	try {
		if (editTarget.value) {
			await axios.put(generateUrl('/apps/appointments/pages/fields/' + editTarget.value.id), payload)
			showSuccess(t('appointments', 'Field saved'))
		} else {
			await axios.post(baseUrl(), payload)
			showSuccess(t('appointments', 'Field created'))
		}
		showModal.value = false
		await load()
	} catch (e) {
		showError(t('appointments', 'Could not save field'))
	} finally {
		loading.value = false
	}
}

const remove = async (f) => {
	if (!confirm(t('appointments', 'Delete this field?'))) return
	try {
		await axios.delete(generateUrl('/apps/appointments/pages/fields/' + f.id))
		await load()
	} catch (e) {
		showError(t('appointments', 'Could not delete field'))
	}
}

const typeLabel = (type) => FIELD_TYPES.find(t => t.value === type)?.label ?? type

const parsedOptions = (f) => {
	if (!f.options) return ''
	try { return JSON.parse(f.options).join(', ') } catch { return f.options }
}

// Note: kept in script to avoid literal {{ }} breaking the Vue template parser
const helpText = t('appointments', 'Add extra fields to the booking form. Their values are stored in the calendar event and are available as custom-field placeholders in mail templates.')
</script>

<template>
	<div class="ps-section-wrap">
		<p class="ps-help-text">{{ helpText }}</p>

		<NcLoadingIcon v-if="loading && fields.length === 0" :size="32"/>

		<table v-else-if="fields.length > 0" class="appt-cf-table">
			<thead>
			<tr>
				<th>{{ t('appointments', 'Label') }}</th>
				<th>{{ t('appointments', 'Type') }}</th>
				<th>{{ t('appointments', 'Required') }}</th>
				<th>{{ t('appointments', 'Actions') }}</th>
			</tr>
			</thead>
			<tbody>
			<tr v-for="f in fields" :key="f.id">
				<td>{{ f.label }}</td>
				<td>{{ typeLabel(f.field_type) }}</td>
				<td>{{ f.required ? t('appointments','Yes') : t('appointments','No') }}</td>
				<td>
					<NcButton type="tertiary" @click="openEdit(f)">{{ t('appointments', 'Edit') }}</NcButton>
					<NcButton type="error" @click="remove(f)">{{ t('appointments', 'Delete') }}</NcButton>
				</td>
			</tr>
			</tbody>
		</table>
		<p v-else class="appt-empty-hint">{{ t('appointments', 'No custom fields defined yet.') }}</p>

		<NcButton class="ps-vert-spacing" type="secondary" @click="openCreate">
			{{ t('appointments', '+ Add Field') }}
		</NcButton>

		<NcModal
				v-if="showModal"
				@close="showModal=false"
				:name="editTarget ? t('appointments','Edit Field') : t('appointments','New Field')"
				size="normal">
			<div class="appt-cf-modal">
				<NcTextField
						:label="t('appointments','Label (shown on the form)')"
						:value.sync="form.label"
						class="ps-vert-spacing"/>

				<NcSelect
						:label="t('appointments','Field type')"
						v-model="form.field_type"
						:options="FIELD_TYPES"
						track-by="value"
						label="label"
						:reduce="o => o.value"
						:disabled="!!editTarget"
						class="ps-vert-spacing"/>

				<NcCheckboxRadioSwitch
						:checked.sync="form.required"
						class="ps-vert-spacing">
					{{ t('appointments', 'Required field') }}
				</NcCheckboxRadioSwitch>

				<NcTextArea
						v-if="form.field_type === 'dropdown'"
						:label="t('appointments','Options (one per line)')"
						:value.sync="form.options"
						:rows="5"
						class="ps-vert-spacing"/>

				<NcTextField
						:label="t('appointments','Sort order')"
						type="number"
						:value.sync="form.sort_order"
						class="ps-vert-spacing"/>

				<div class="appt-cf-actions">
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
.appt-cf-table {
	width: 100%;
	border-collapse: collapse;
	margin-bottom: 1em;
}
.appt-cf-table th,
.appt-cf-table td {
	padding: .4rem .6rem;
	border-bottom: 1px solid var(--color-border);
	text-align: left;
}
.appt-empty-hint {
	color: var(--color-text-maxcontrast);
	margin-bottom: 1em;
}
.appt-cf-modal {
	padding: 1.5rem;
	display: flex;
	flex-direction: column;
	gap: .75rem;
}
.appt-cf-actions {
	display: flex;
	gap: .5rem;
}
</style>
