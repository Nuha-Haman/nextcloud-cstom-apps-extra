<template>
	<div class="overview">
		<div class="overview-header">
			<h3>Case overview</h3>
			<NcButton
				v-if="canEdit && !editing"
				type="tertiary"
				@click="startEdit">
				<template #icon>
					<Pencil :size="16" />
				</template>
				Edit
			</NcButton>
		</div>

		<div v-if="!editing">
			<p class="notes">{{ caseItem.notes || caseItem.description || 'No notes yet.' }}</p>

			<dl>
				<div>
					<dt>Status</dt>
					<dd>{{ caseItem.status || 'Not set' }}</dd>
				</div>
				<div>
					<dt>Priority</dt>
					<dd>{{ caseItem.priority || 'Not set' }}</dd>
				</div>
				<div>
					<dt>Case Type</dt>
					<dd>{{ caseItem.caseType || 'Not specified' }}</dd>
				</div>
				<div v-if="caseItem.fee">
					<dt>Fee</dt>
					<dd>{{ caseItem.fee }} {{ caseItem.currency || 'USD' }}</dd>
				</div>
				<div v-if="caseItem.nextHearing">
					<dt>Next Hearing</dt>
					<dd>{{ formatDate(caseItem.nextHearing) }}</dd>
				</div>
				<div v-if="caseItem.openedAt">
					<dt>Opened</dt>
					<dd>{{ formatDate(caseItem.openedAt) }}</dd>
				</div>
			</dl>
		</div>

		<div v-else class="edit-form">
			<NcTextField
				v-model="editForm.description"
				label="Description"
				type="textarea"
				placeholder="Enter case description"
				:disabled="saving" />
			<NcSelect
				v-model="editForm.status"
				label="Status"
				:options="statusOptions"
				:disabled="saving" />
			<NcSelect
				v-model="editForm.priority"
				label="Priority"
				:options="priorityOptions"
				:disabled="saving" />
			<div class="edit-actions">
				<NcButton
					type="secondary"
					:disabled="saving"
					@click="cancelEdit">
					Cancel
				</NcButton>
				<NcButton
					type="primary"
					:disabled="saving"
					@click="saveChanges">
					Save
				</NcButton>
			</div>
		</div>
	</div>
</template>

<script setup>
import { ref } from 'vue'
import { NcButton, NcTextField, NcSelect } from '@nextcloud/vue'
import { showSuccess, showError } from '@nextcloud/dialogs'
import Pencil from 'vue-material-design-icons/Pencil.vue'
import { updateCase } from '../api/CasesApi.js'

const props = defineProps({
	caseItem: {
		type: Object,
		required: true,
	},
	canEdit: {
		type: Boolean,
		default: false,
	},
})

const emit = defineEmits(['update'])

const editing = ref(false)
const saving = ref(false)
const editForm = ref({
	description: '',
	status: '',
	priority: '',
})

const statusOptions = [
	{ id: 'open', label: 'Open' },
	{ id: 'In review', label: 'In review' },
	{ id: 'Pending', label: 'Pending' },
	{ id: 'Closed', label: 'Closed' },
]

const priorityOptions = [
	{ id: 'Low', label: 'Low' },
	{ id: 'Normal', label: 'Normal' },
	{ id: 'High', label: 'High' },
	{ id: 'Urgent', label: 'Urgent' },
]

function formatDate(dateString) {
	if (!dateString) return ''
	const date = new Date(dateString)
	return date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })
}

function cancelEdit() {
	editing.value = false
	editForm.value = {
		description: props.caseItem.description || props.caseItem.notes || '',
		status: props.caseItem.status || '',
		priority: props.caseItem.priority || '',
	}
}

async function saveChanges() {
	if (!props.canEdit) {
		showError('You do not have permission to edit')
		return
	}

	saving.value = true
	try {
		await updateCase(props.caseItem.id, editForm.value)
		showSuccess('Case updated successfully')
		editing.value = false
		emit('update')
	} catch (error) {
		showError('Failed to update case')
		console.error(error)
	} finally {
		saving.value = false
	}
}

// Initialize form when editing starts
function startEdit() {
	editing.value = true
	editForm.value = {
		description: props.caseItem.description || props.caseItem.notes || '',
		status: props.caseItem.status || '',
		priority: props.caseItem.priority || '',
	}
}
</script>

<style scoped>
.overview {
  padding: 8px 0 16px;
}

.overview-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.overview-header h3 {
  margin: 0;
  font-size: 1.1rem;
  font-weight: 600;
  color: var(--color-main-text);
}

.notes {
  padding: 12px;
  background: var(--color-background-dark);
  border-radius: var(--border-radius);
  margin-bottom: 16px;
  color: var(--color-main-text);
  line-height: 1.5;
}

dl {
  margin-top: 12px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

dl > div {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--color-border);
}

dl > div:last-child {
  border-bottom: none;
  padding-bottom: 0;
}

dt {
  font-size: 0.75rem;
  color: var(--color-text-maxcontrast);
  text-transform: uppercase;
  letter-spacing: 0.5px;
  font-weight: 500;
}

dd {
  margin: 0;
  font-weight: 500;
  color: var(--color-main-text);
  font-size: 0.95rem;
}

.edit-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.edit-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 8px;
  padding-top: 16px;
  border-top: 1px solid var(--color-border);
}
</style>
