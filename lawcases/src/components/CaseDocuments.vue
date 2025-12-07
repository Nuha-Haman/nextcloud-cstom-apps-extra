<template>
	<div class="case-documents">
		<div class="case-documents-header">
			<h3>Documents</h3>
			<NcButton
				v-if="canEdit"
				type="primary"
				@click="showFilePicker = true">
				<template #icon>
					<Plus :size="20" />
				</template>
				Add document
			</NcButton>
		</div>

		<NcEmptyContent
			v-if="!documents.length"
			icon="icon-folder"
			title="No documents"
			description="Add documents related to this case.">
			<NcButton
				v-if="canEdit"
				type="primary"
				@click="showFilePicker = true">
				Add first document
			</NcButton>
		</NcEmptyContent>

		<div v-else class="documents-list">
			<div
				v-for="doc in documents"
				:key="doc.id || doc.name"
				class="document-item">
				<FileDocument :size="24" class="document-icon" />
				<div class="document-info">
					<div class="document-name">{{ doc.name }}</div>
					<div class="document-meta">
						<span v-if="doc.size">{{ formatSize(doc.size) }}</span>
						<span v-if="doc.uploadedAt">{{ formatDate(doc.uploadedAt) }}</span>
					</div>
				</div>
				<div class="document-actions">
					<NcActionButton
						@click="openDocument(doc)">
						<template #icon>
							<OpenInNew :size="16" />
						</template>
					</NcActionButton>
					<NcActionButton
						v-if="canEdit"
						@click="removeDocument(doc)">
						<template #icon>
							<Delete :size="16" />
						</template>
					</NcActionButton>
				</div>
			</div>
		</div>

		<!-- File Picker Dialog -->
		<NcDialog
			v-model:open="showFilePicker"
			name="Add document"
			size="small">
			<div class="file-picker-dialog">
				<p>Select a file from your Nextcloud files to link to this case.</p>
				<input
					ref="fileInput"
					type="file"
					multiple
					@change="handleFileSelect"
					style="display: none" />
				<NcButton
					type="secondary"
					@click="$refs.fileInput.click()">
					Choose files
				</NcButton>
				<div v-if="selectedFiles.length" class="selected-files">
					<div
						v-for="file in selectedFiles"
						:key="file.name"
						class="selected-file">
						{{ file.name }}
					</div>
				</div>
				<div class="dialog-actions">
					<NcButton
						type="secondary"
						:disabled="saving"
						@click="showFilePicker = false">
						Cancel
					</NcButton>
					<NcButton
						type="primary"
						:disabled="saving || !selectedFiles.length"
						@click="uploadDocuments">
						{{ saving ? 'Uploading...' : 'Add documents' }}
					</NcButton>
				</div>
			</div>
		</NcDialog>
	</div>
</template>

<script setup>
import { ref } from 'vue'
import { NcButton, NcEmptyContent, NcActionButton, NcDialog } from '@nextcloud/vue'
import { showSuccess, showError } from '@nextcloud/dialogs'
import { generateUrl } from '@nextcloud/router'
import Plus from 'vue-material-design-icons/Plus.vue'
import Delete from 'vue-material-design-icons/Delete.vue'
import FileDocument from 'vue-material-design-icons/FileDocument.vue'
import OpenInNew from 'vue-material-design-icons/OpenInNew.vue'
import { addCaseDocument, removeCaseDocument } from '../api/CasesApi.js'

const props = defineProps({
	documents: {
		type: Array,
		default: () => [],
	},
	caseId: {
		type: Number,
		required: true,
	},
	canEdit: {
		type: Boolean,
		default: false,
	},
})

const emit = defineEmits(['refresh'])

const showFilePicker = ref(false)
const saving = ref(false)
const selectedFiles = ref([])

function formatSize(bytes) {
	if (!bytes) return ''
	const kb = bytes / 1024
	if (kb < 1024) return `${kb.toFixed(1)} KB`
	return `${(kb / 1024).toFixed(1)} MB`
}

function formatDate(dateString) {
	if (!dateString) return ''
	const date = new Date(dateString)
	return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })
}

function handleFileSelect(event) {
	selectedFiles.value = Array.from(event.target.files || [])
}

async function uploadDocuments() {
	if (!props.canEdit) {
		showError('You do not have permission to add documents')
		return
	}

	if (!selectedFiles.value.length) {
		return
	}

	saving.value = true
	try {
		for (const file of selectedFiles.value) {
			await addCaseDocument(props.caseId, file)
		}
		showSuccess('Documents added successfully')
		showFilePicker.value = false
		selectedFiles.value = []
		emit('refresh')
	} catch (error) {
		showError('Failed to add documents')
		console.error(error)
	} finally {
		saving.value = false
	}
}

function openDocument(doc) {
	// Open document in Nextcloud Files app
	const url = generateUrl(`/apps/files/?dir=${encodeURIComponent(doc.path || '')}&scrollto=${encodeURIComponent(doc.name)}`)
	window.open(url, '_blank')
}

async function removeDocument(doc) {
	if (!props.canEdit) {
		showError('You do not have permission to remove documents')
		return
	}

	if (!confirm(`Remove "${doc.name}" from this case?`)) {
		return
	}

	try {
		await removeCaseDocument(props.caseId, doc.id || doc.name)
		showSuccess('Document removed successfully')
		emit('refresh')
	} catch (error) {
		showError('Failed to remove document')
		console.error(error)
	}
}
</script>

<style scoped>
.case-documents {
	padding: 8px 0;
}

.case-documents-header {
	display: flex;
	justify-content: space-between;
	align-items: center;
	margin-bottom: 16px;
}

.case-documents-header h3 {
	margin: 0;
	font-size: 1.1rem;
	font-weight: 600;
}

.documents-list {
	display: flex;
	flex-direction: column;
	gap: 12px;
}

.document-item {
	display: flex;
	align-items: center;
	gap: 12px;
	padding: 12px;
	background: var(--color-background-dark);
	border-radius: 8px;
}

.document-icon {
	color: var(--color-text-maxcontrast);
}

.document-info {
	flex: 1;
}

.document-name {
	font-weight: 500;
	margin-bottom: 4px;
}

.document-meta {
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
	display: flex;
	gap: 12px;
}

.document-actions {
	display: flex;
	gap: 4px;
}

.file-picker-dialog {
	padding: 16px;
}

.selected-files {
	margin: 16px 0;
	padding: 12px;
	background: var(--color-background-dark);
	border-radius: 6px;
	max-height: 200px;
	overflow-y: auto;
}

.selected-file {
	padding: 4px 0;
	font-size: 0.9rem;
}

.dialog-actions {
	display: flex;
	justify-content: flex-end;
	gap: 8px;
	margin-top: 16px;
	padding-top: 16px;
	border-top: 1px solid var(--color-border);
}
</style>

