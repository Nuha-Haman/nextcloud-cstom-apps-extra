<template>
	<NcAppContent>
		<div class="lawcases-layout">
			<!-- Left navigation -->
			<aside class="lawcases-nav">
				<NcAppNavigation>
					<template #default>
						<NcAppNavigationNew
							v-if="canEdit"
							@click="openNewCaseModal">
							New case
						</NcAppNavigationNew>

						<NcAppNavigationItem
							v-for="item in navigationItems"
							:key="item.id"
							:name="item.label"
							:counter="item.counter"
							:active="currentFilter === item.id"
							@click="currentFilter = item.id" />
					</template>
				</NcAppNavigation>
			</aside>

			<!-- Main content -->
			<section class="lawcases-main">
				<header class="lawcases-main-header">
					<div class="lawcases-main-header-left">
						<h1>Cases</h1>
						<p class="subtitle">
							{{ filteredCases.length }} {{ filteredCases.length === 1 ? 'case' : 'cases' }} in your pipeline
						</p>
					</div>

					<div class="lawcases-main-header-right">
						<NcTextField
							v-model="search"
							placeholder="Search clients, case ID, visa type…" />
						<NcButton
							v-if="canEdit"
							type="primary"
							@click="openNewCaseModal">
							<template #icon>
								<Plus :size="20" />
							</template>
							New case
						</NcButton>
					</div>
				</header>

				<section v-if="isLoading" class="lawcases-loading">
					<NcEmptyContent icon="icon-loading">
						Loading cases…
					</NcEmptyContent>
				</section>

				<section v-else>
					<NcEmptyContent
						v-if="!filteredCases.length"
						icon="icon-category-law"
						title="No cases found"
						description="Try adjusting filters or create a new case.">
						<NcButton
							v-if="canEdit"
							type="primary"
							@click="openNewCaseModal">
							Create first case
						</NcButton>
					</NcEmptyContent>

					<div v-else class="lawcases-cards-grid">
						<CaseCard
							v-for="item in filteredCases"
							:key="item.id"
							:case-item="item"
							:can-edit="canEdit"
							:can-delete="canDelete"
							@open="openCase"
							@edit="openEditCaseModal"
							@delete="handleDeleteCase" />
					</div>
				</section>
			</section>

			<!-- Right sidebar: case details & tabs -->
			<NcAppSidebar
				v-if="selectedCase"
				:title="selectedCase.clientName || selectedCase.title"
				@close="selectedCase = null">
				<template #secondary-actions>
					<NcActionButton
						v-if="canEdit"
						@click="openEditCaseModal(selectedCase)">
						<template #icon>
							<Pencil :size="20" />
						</template>
						Edit case
					</NcActionButton>
					<NcActionButton
						v-if="canDelete"
						@click="handleDeleteCase(selectedCase)">
						<template #icon>
							<Delete :size="20" />
						</template>
						Delete case
					</NcActionButton>
				</template>

				<div class="sidebar-tabs">
					<button
						v-for="tab in tabs"
						:key="tab.id"
						:class="['tab-button', { 'tab-button--active': activeTab === tab.id }]"
						@click="activeTab = tab.id">
						{{ tab.name }}
					</button>
				</div>

				<div class="sidebar-tab-content">
					<CaseOverview
						v-if="activeTab === 'overview'"
						:case-item="selectedCase"
						:can-edit="canEdit"
						@update="refreshCase" />
					<CaseContacts
						v-else-if="activeTab === 'contacts'"
						:contacts="selectedCase.contacts || []"
						:case-id="selectedCase.id"
						:can-edit="canEdit"
						@refresh="refreshCase" />
					<CaseCalendar
						v-else-if="activeTab === 'calendar'"
						:case-item="selectedCase"
						:can-edit="canEdit"
						@refresh="refreshCase" />
					<CaseDocuments
						v-else-if="activeTab === 'documents'"
						:documents="selectedCase.documents || []"
						:case-id="selectedCase.id"
						:can-edit="canEdit"
						@refresh="refreshCase" />
					<CaseHistory
						v-else-if="activeTab === 'history'"
						:events="selectedCase.history || []" />
				</div>
			</NcAppSidebar>

			<!-- Create/Edit Case Dialog -->
			<NcDialog
				v-model:open="showCaseDialog"
				:name="editingCase ? 'Edit case' : 'New case'"
				size="large">
				<form @submit.prevent="saveCase">
					<div class="dialog-form">
						<NcTextField
							v-model="caseForm.title"
							label="Case Title"
							placeholder="Enter case title"
							required
							:disabled="saving" />
						<NcTextField
							v-model="caseForm.clientName"
							label="Client Name"
							placeholder="Enter client name"
							required
							:disabled="saving" />
						<NcSelect
							v-model="caseForm.caseType"
							label="Case Type"
							:options="caseTypeOptions"
							:disabled="saving" />
						<NcSelect
							v-model="caseForm.status"
							label="Status"
							:options="statusOptions"
							:disabled="saving" />
						<NcSelect
							v-model="caseForm.priority"
							label="Priority"
							:options="priorityOptions"
							:disabled="saving" />
						<NcTextField
							v-model="caseForm.fee"
							label="Fee"
							type="number"
							placeholder="0"
							:disabled="saving" />
						<NcTextField
							v-model="caseForm.currency"
							label="Currency"
							placeholder="USD"
							:disabled="saving" />
						<NcTextField
							v-model="caseForm.description"
							label="Description"
							type="textarea"
							placeholder="Enter case description"
							:disabled="saving" />
						<NcTextField
							v-model="caseForm.nextHearing"
							label="Next Hearing Date"
							type="date"
							:disabled="saving" />
					</div>
					<div class="dialog-actions">
						<NcButton
							type="secondary"
							:disabled="saving"
							@click="showCaseDialog = false">
							Cancel
						</NcButton>
						<NcButton
							type="primary"
							:disabled="saving"
							native-type="submit">
							{{ saving ? 'Saving...' : (editingCase ? 'Update' : 'Create') }}
						</NcButton>
					</div>
				</form>
			</NcDialog>
		</div>
	</NcAppContent>
</template>

<script setup>
import {
	NcAppContent,
	NcAppNavigation,
	NcAppNavigationItem,
	NcAppNavigationNew,
	NcAppSidebar,
	NcButton,
	NcEmptyContent,
	NcTextField,
	NcDialog,
	NcSelect,
	NcActionButton,
} from '@nextcloud/vue'
import { showSuccess, showError } from '@nextcloud/dialogs'
import Plus from 'vue-material-design-icons/Plus.vue'
import Pencil from 'vue-material-design-icons/Pencil.vue'
import Delete from 'vue-material-design-icons/Delete.vue'

import { onMounted, ref, computed, watch } from 'vue'
import { fetchCases, fetchCase, createCase, updateCase, deleteCase, fetchUserPermissions } from './api/CasesApi.js'

import CaseCard from './components/CaseCard.vue'
import CaseOverview from './components/CaseOverview.vue'
import CaseContacts from './components/CaseContacts.vue'
import CaseCalendar from './components/CaseCalendar.vue'
import CaseDocuments from './components/CaseDocuments.vue'
import CaseHistory from './components/CaseHistory.vue'

const cases = ref([])
const isLoading = ref(false)
const search = ref('')
const currentFilter = ref('all')
const selectedCase = ref(null)
const activeTab = ref('overview')
const showCaseDialog = ref(false)
const editingCase = ref(null)
const saving = ref(false)
const canEdit = ref(false)
const canDelete = ref(false)

const caseForm = ref({
	title: '',
	clientName: '',
	caseType: '',
	status: 'open',
	priority: 'Normal',
	fee: '',
	currency: 'USD',
	description: '',
	nextHearing: '',
})

const caseTypeOptions = [
	{ id: 'Asylum', label: 'Asylum' },
	{ id: 'Family', label: 'Family' },
	{ id: 'Work', label: 'Work' },
	{ id: 'Student', label: 'Student' },
	{ id: 'Business', label: 'Business' },
	{ id: 'Other', label: 'Other' },
]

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

const tabs = [
	{ id: 'overview', name: 'Overview' },
	{ id: 'contacts', name: 'Contacts' },
	{ id: 'calendar', name: 'Calendar' },
	{ id: 'documents', name: 'Documents' },
	{ id: 'history', name: 'History' },
]

const navigationItems = computed(() => {
	const all = cases.value.length
	const active = cases.value.filter(c => c.status !== 'Closed' && c.status !== 'closed').length
	const closed = cases.value.filter(c => c.status === 'Closed' || c.status === 'closed').length
	const high = cases.value.filter(c => c.priority === 'High').length

	return [
		{ id: 'all', label: 'All cases', counter: all },
		{ id: 'active', label: 'Active', counter: active },
		{ id: 'closed', label: 'Closed', counter: closed },
		{ id: 'high', label: 'High priority', counter: high },
	]
})

const filteredCases = computed(() => {
	let result = [...cases.value]

	if (currentFilter.value === 'active') {
		result = result.filter(c => c.status !== 'Closed' && c.status !== 'closed')
	} else if (currentFilter.value === 'closed') {
		result = result.filter(c => c.status === 'Closed' || c.status === 'closed')
	} else if (currentFilter.value === 'high') {
		result = result.filter(c => c.priority === 'High')
	}

	if (search.value.trim()) {
		const q = search.value.toLowerCase()
		result = result.filter(c =>
			(c.clientName && c.clientName.toLowerCase().includes(q)) ||
			(c.title && c.title.toLowerCase().includes(q)) ||
			(c.caseType && c.caseType.toLowerCase().includes(q))
		)
	}

	return result
})

async function loadUserPermissions() {
	try {
		const permissions = await fetchUserPermissions()
		canEdit.value = permissions.canEdit || false
		canDelete.value = permissions.canDelete || false
	} catch (error) {
		console.error('Failed to load permissions:', error)
		// Default to false for security
		canEdit.value = false
		canDelete.value = false
	}
}

async function loadCases() {
	isLoading.value = true
	try {
		cases.value = await fetchCases()
	} catch (error) {
		showError('Failed to load cases')
		console.error(error)
	} finally {
		isLoading.value = false
	}
}

async function openCase(caseItem) {
	try {
		const caseData = await fetchCase(caseItem.id)
		if (caseData) {
			selectedCase.value = caseData
			activeTab.value = 'overview'
		} else {
			showError('Case not found or could not be loaded')
		}
	} catch (error) {
		showError('Failed to load case details')
		console.error(error)
	}
}

async function refreshCase() {
	if (selectedCase.value) {
		try {
			const caseData = await fetchCase(selectedCase.value.id)
			if (caseData) {
				selectedCase.value = caseData
			}
			// Also refresh the list
			await loadCases()
		} catch (error) {
			showError('Failed to refresh case')
			console.error(error)
		}
	}
}

function openNewCaseModal() {
	editingCase.value = null
	caseForm.value = {
		title: '',
		clientName: '',
		caseType: '',
		status: 'open',
		priority: 'Normal',
		fee: '',
		currency: 'USD',
		description: '',
		nextHearing: '',
	}
	showCaseDialog.value = true
}

function openEditCaseModal(caseItem) {
	editingCase.value = caseItem
	caseForm.value = {
		title: caseItem.title || caseItem.clientName || '',
		clientName: caseItem.clientName || '',
		caseType: caseItem.caseType || '',
		status: caseItem.status || 'open',
		priority: caseItem.priority || 'Normal',
		fee: caseItem.fee || '',
		currency: caseItem.currency || 'USD',
		description: caseItem.description || caseItem.notes || '',
		nextHearing: caseItem.nextHearing || '',
	}
	showCaseDialog.value = true
}

async function saveCase() {
	if (!canEdit.value) {
		showError('You do not have permission to edit cases')
		return
	}

	saving.value = true
	try {
		if (editingCase.value) {
			await updateCase(editingCase.value.id, caseForm.value)
			showSuccess('Case updated successfully')
		} else {
			await createCase(caseForm.value)
			showSuccess('Case created successfully')
		}
		showCaseDialog.value = false
		await loadCases()
		// Refresh selected case if it was the one being edited
		if (selectedCase.value && editingCase.value && selectedCase.value.id === editingCase.value.id) {
			await refreshCase()
		}
	} catch (error) {
		showError(editingCase.value ? 'Failed to update case' : 'Failed to create case')
		console.error(error)
	} finally {
		saving.value = false
	}
}

async function handleDeleteCase(caseItem) {
	if (!canDelete.value) {
		showError('You do not have permission to delete cases')
		return
	}

	if (!confirm(`Are you sure you want to delete the case "${caseItem.clientName || caseItem.title}"?`)) {
		return
	}

	try {
		await deleteCase(caseItem.id)
		showSuccess('Case deleted successfully')
		// Close sidebar if the deleted case was selected
		if (selectedCase.value && selectedCase.value.id === caseItem.id) {
			selectedCase.value = null
		}
		await loadCases()
	} catch (error) {
		showError('Failed to delete case')
		console.error(error)
	}
}

onMounted(async () => {
	await loadUserPermissions()
	await loadCases()
})
</script>

<style scoped>
.lawcases-layout {
	display: grid;
	grid-template-columns: 260px minmax(0, 1fr) 0px;
	/* sidebar width is controlled by NcAppSidebar itself */
	height: 100vh;
	min-height: 100%;
}

.lawcases-nav {
	border-right: 1px solid var(--color-border);
}

.lawcases-main {
	padding: 20px 24px;
	display: flex;
	flex-direction: column;
	gap: 20px;
	overflow-y: auto;
	background: var(--color-main-background);
}

.lawcases-main-header {
	display: flex;
	justify-content: space-between;
	align-items: center;
	gap: 16px;
	flex-wrap: wrap;
}

.lawcases-main-header-left h1 {
	margin: 0;
	font-size: 1.5rem;
	font-weight: 600;
	color: var(--color-main-text);
	line-height: 1.4;
}

.subtitle {
	margin: 4px 0 0;
	color: var(--color-text-maxcontrast);
	font-size: 0.9rem;
}

.lawcases-main-header-right {
	display: flex;
	gap: 8px;
	align-items: center;
	flex-wrap: wrap;
}

.lawcases-cards-grid {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
	gap: 20px;
	padding: 8px 0;
}

.lawcases-loading {
	padding: 24px;
	display: flex;
	justify-content: center;
	align-items: center;
	min-height: 200px;
}

.sidebar-tab-content {
	margin-top: 16px;
	padding: 0 8px 16px 0;
	max-height: calc(100vh - 200px);
	overflow-y: auto;
}

.dialog-form {
	display: flex;
	flex-direction: column;
	gap: 16px;
	padding: 16px;
}

.dialog-actions {
	display: flex;
	justify-content: flex-end;
	gap: 8px;
	padding: 16px;
	border-top: 1px solid var(--color-border);
}

.sidebar-tabs {
	display: flex;
	gap: 4px;
	padding: 12px;
	border-bottom: 1px solid var(--color-border);
	flex-wrap: wrap;
	background: var(--color-main-background);
}

.tab-button {
	padding: 10px 16px;
	border: none;
	background: transparent;
	color: var(--color-text-maxcontrast);
	cursor: pointer;
	border-radius: var(--border-radius);
	font-size: 0.9rem;
	transition: all 0.2s;
	font-weight: 400;
}

.tab-button:hover {
	background: var(--color-background-dark);
	color: var(--color-main-text);
}

.tab-button--active {
	background: var(--color-primary-element);
	color: var(--color-primary-element-text);
	font-weight: 600;
}
</style>
