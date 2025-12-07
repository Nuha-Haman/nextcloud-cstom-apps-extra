<template>
	<div class="case-calendar">
		<div class="case-calendar-header">
			<h3>Calendar Events</h3>
			<NcButton
				v-if="canEdit"
				type="primary"
				@click="showAddEventDialog = true">
				<template #icon>
					<Plus :size="20" />
				</template>
				Add event
			</NcButton>
		</div>

		<NcEmptyContent
			v-if="!events.length"
			icon="icon-calendar"
			title="No calendar events"
			description="Add calendar events related to this case.">
			<NcButton
				v-if="canEdit"
				type="primary"
				@click="showAddEventDialog = true">
				Add first event
			</NcButton>
		</NcEmptyContent>

		<div v-else class="events-list">
			<div
				v-for="event in events"
				:key="event.id"
				class="event-item">
				<div class="event-date">
					<div class="event-day">{{ formatDay(event.start) }}</div>
					<div class="event-month">{{ formatMonth(event.start) }}</div>
				</div>
				<div class="event-info">
					<div class="event-title">{{ event.title || event.summary }}</div>
					<div class="event-time">{{ formatTime(event.start, event.end) }}</div>
					<div v-if="event.description" class="event-description">{{ event.description }}</div>
				</div>
				<NcActionButton
					v-if="canEdit"
					@click="removeEvent(event)">
					<template #icon>
						<Delete :size="16" />
					</template>
				</NcActionButton>
			</div>
		</div>

		<!-- Add Event Dialog -->
		<NcDialog
			v-model:open="showAddEventDialog"
			name="Add calendar event"
			size="small">
			<form @submit.prevent="addEvent">
				<div class="dialog-form">
					<NcTextField
						v-model="newEvent.title"
						label="Event Title"
						placeholder="e.g., Court hearing, Client meeting"
						required
						:disabled="saving" />
					<NcTextField
						v-model="newEvent.start"
						label="Start Date & Time"
						type="datetime-local"
						required
						:disabled="saving" />
					<NcTextField
						v-model="newEvent.end"
						label="End Date & Time"
						type="datetime-local"
						:disabled="saving" />
					<NcTextField
						v-model="newEvent.description"
						label="Description"
						type="textarea"
						placeholder="Event description"
						:disabled="saving" />
				</div>
				<div class="dialog-actions">
					<NcButton
						type="secondary"
						:disabled="saving"
						@click="showAddEventDialog = false">
						Cancel
					</NcButton>
					<NcButton
						type="primary"
						:disabled="saving"
						native-type="submit">
						Add event
					</NcButton>
				</div>
			</form>
		</NcDialog>
	</div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { NcButton, NcEmptyContent, NcActionButton, NcDialog, NcTextField } from '@nextcloud/vue'
import { showSuccess, showError } from '@nextcloud/dialogs'
import Plus from 'vue-material-design-icons/Plus.vue'
import Delete from 'vue-material-design-icons/Delete.vue'
import { addCaseEvent, removeCaseEvent, fetchCaseEvents } from '../api/CasesApi.js'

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

const emit = defineEmits(['refresh'])

const showAddEventDialog = ref(false)
const saving = ref(false)
const events = ref(props.caseItem.events || props.caseItem.calendarEvents || [])
const newEvent = ref({
	title: '',
	start: '',
	end: '',
	description: '',
})

function formatDay(dateString) {
	if (!dateString) return '–'
	const date = new Date(dateString)
	return date.getDate()
}

function formatMonth(dateString) {
	if (!dateString) return ''
	const date = new Date(dateString)
	return date.toLocaleDateString('en-US', { month: 'short' })
}

function formatTime(start, end) {
	if (!start) return ''
	const startDate = new Date(start)
	const startTime = startDate.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })
	
	if (!end) return startTime
	
	const endDate = new Date(end)
	const endTime = endDate.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })
	return `${startTime} - ${endTime}`
}

async function addEvent() {
	if (!props.canEdit) {
		showError('You do not have permission to add events')
		return
	}

	saving.value = true
	try {
		await addCaseEvent(props.caseItem.id, newEvent.value)
		showSuccess('Event added successfully')
		showAddEventDialog.value = false
		newEvent.value = { title: '', start: '', end: '', description: '' }
		emit('refresh')
	} catch (error) {
		showError('Failed to add event')
		console.error(error)
	} finally {
		saving.value = false
	}
}

async function removeEvent(event) {
	if (!props.canEdit) {
		showError('You do not have permission to remove events')
		return
	}

	if (!confirm(`Remove event "${event.title || event.summary}"?`)) {
		return
	}

	try {
		await removeCaseEvent(props.caseItem.id, event.id)
		showSuccess('Event removed successfully')
		emit('refresh')
	} catch (error) {
		showError('Failed to remove event')
		console.error(error)
	}
}
</script>

<style scoped>
.case-calendar {
	padding: 8px 0;
}

.case-calendar-header {
	display: flex;
	justify-content: space-between;
	align-items: center;
	margin-bottom: 16px;
}

.case-calendar-header h3 {
	margin: 0;
	font-size: 1.1rem;
	font-weight: 600;
}

.events-list {
	display: flex;
	flex-direction: column;
	gap: 12px;
}

.event-item {
	display: flex;
	align-items: flex-start;
	gap: 12px;
	padding: 12px;
	background: var(--color-background-dark);
	border-radius: 8px;
}

.event-date {
	display: flex;
	flex-direction: column;
	align-items: center;
	min-width: 50px;
	padding: 8px;
	background: var(--color-primary-element);
	color: var(--color-primary-element-text);
	border-radius: 6px;
}

.event-day {
	font-size: 1.2rem;
	font-weight: 600;
}

.event-month {
	font-size: 0.75rem;
	text-transform: uppercase;
}

.event-info {
	flex: 1;
}

.event-title {
	font-weight: 500;
	margin-bottom: 4px;
}

.event-time {
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
	margin-bottom: 4px;
}

.event-description {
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

