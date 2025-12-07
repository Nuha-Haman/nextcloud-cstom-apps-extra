<template>
	<div class="case-contacts">
		<div class="case-contacts-header">
			<h3>Contacts</h3>
			<NcButton
				v-if="canEdit"
				type="primary"
				@click="showAddContactDialog = true">
				<template #icon>
					<Plus :size="20" />
				</template>
				Add contact
			</NcButton>
		</div>

		<NcEmptyContent
			v-if="!contacts.length"
			icon="icon-contacts"
			title="No contacts"
			description="Add contacts related to this case.">
			<NcButton
				v-if="canEdit"
				type="primary"
				@click="showAddContactDialog = true">
				Add first contact
			</NcButton>
		</NcEmptyContent>

		<div v-else class="contacts-list">
			<div
				v-for="contact in contacts"
				:key="contact.id || contact.name"
				class="contact-item">
				<NcAvatar
					:display-name="contact.name"
					:size="32" />
				<div class="contact-info">
					<div class="contact-name">{{ contact.name }}</div>
					<div class="contact-role">{{ contact.role || 'Contact' }}</div>
					<div v-if="contact.email" class="contact-email">{{ contact.email }}</div>
				</div>
				<NcActionButton
					v-if="canEdit"
					@click="removeContact(contact)">
					<template #icon>
						<Delete :size="16" />
					</template>
				</NcActionButton>
			</div>
		</div>

		<!-- Add Contact Dialog -->
		<NcDialog
			v-model:open="showAddContactDialog"
			name="Add contact"
			size="small">
			<form @submit.prevent="addContact">
				<div class="dialog-form">
					<NcTextField
						v-model="newContact.name"
						label="Name"
						placeholder="Contact name"
						required
						:disabled="saving" />
					<NcTextField
						v-model="newContact.role"
						label="Role"
						placeholder="e.g., Paralegal, Client, etc."
						:disabled="saving" />
					<NcTextField
						v-model="newContact.email"
						label="Email"
						type="email"
						placeholder="contact@example.com"
						:disabled="saving" />
				</div>
				<div class="dialog-actions">
					<NcButton
						type="secondary"
						:disabled="saving"
						@click="showAddContactDialog = false">
						Cancel
					</NcButton>
					<NcButton
						type="primary"
						:disabled="saving"
						native-type="submit">
						Add
					</NcButton>
				</div>
			</form>
		</NcDialog>
	</div>
</template>

<script setup>
import { ref } from 'vue'
import { NcButton, NcEmptyContent, NcAvatar, NcActionButton, NcDialog, NcTextField } from '@nextcloud/vue'
import { showSuccess, showError } from '@nextcloud/dialogs'
import Plus from 'vue-material-design-icons/Plus.vue'
import Delete from 'vue-material-design-icons/Delete.vue'
import { addCaseContact, removeCaseContact } from '../api/CasesApi.js'

const props = defineProps({
	contacts: {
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

const showAddContactDialog = ref(false)
const saving = ref(false)
const newContact = ref({
	name: '',
	role: '',
	email: '',
})

async function addContact() {
	if (!props.canEdit) {
		showError('You do not have permission to edit contacts')
		return
	}

	saving.value = true
	try {
		await addCaseContact(props.caseId, newContact.value)
		showSuccess('Contact added successfully')
		showAddContactDialog.value = false
		newContact.value = { name: '', role: '', email: '' }
		emit('refresh')
	} catch (error) {
		showError('Failed to add contact')
		console.error(error)
	} finally {
		saving.value = false
	}
}

async function removeContact(contact) {
	if (!props.canEdit) {
		showError('You do not have permission to remove contacts')
		return
	}

	if (!confirm(`Remove ${contact.name} from this case?`)) {
		return
	}

	try {
		await removeCaseContact(props.caseId, contact.id || contact.name)
		showSuccess('Contact removed successfully')
		emit('refresh')
	} catch (error) {
		showError('Failed to remove contact')
		console.error(error)
	}
}
</script>

<style scoped>
.case-contacts {
	padding: 8px 0;
}

.case-contacts-header {
	display: flex;
	justify-content: space-between;
	align-items: center;
	margin-bottom: 16px;
}

.case-contacts-header h3 {
	margin: 0;
	font-size: 1.1rem;
	font-weight: 600;
}

.contacts-list {
	display: flex;
	flex-direction: column;
	gap: 12px;
}

.contact-item {
	display: flex;
	align-items: center;
	gap: 12px;
	padding: 12px;
	background: var(--color-background-dark);
	border-radius: 8px;
}

.contact-info {
	flex: 1;
}

.contact-name {
	font-weight: 500;
}

.contact-role {
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
}

.contact-email {
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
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
</style>

