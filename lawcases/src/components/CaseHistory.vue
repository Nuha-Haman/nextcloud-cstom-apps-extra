<template>
	<div class="case-history">
		<h3>Case History</h3>

		<NcEmptyContent
			v-if="!events.length"
			icon="icon-history"
			title="No history"
			description="Case history will appear here as events occur." />

		<div v-else class="history-timeline">
			<div
				v-for="(event, index) in sortedEvents"
				:key="index"
				class="timeline-item">
				<div class="timeline-marker" />
				<div class="timeline-content">
					<div class="timeline-date">{{ formatDate(event.when || event.date) }}</div>
					<div class="timeline-event">{{ event.what || event.description || event.action }}</div>
					<div v-if="event.user" class="timeline-user">by {{ event.user }}</div>
				</div>
			</div>
		</div>
	</div>
</template>

<script setup>
import { computed } from 'vue'
import { NcEmptyContent } from '@nextcloud/vue'

const props = defineProps({
	events: {
		type: Array,
		default: () => [],
	},
})

const sortedEvents = computed(() => {
	return [...props.events].sort((a, b) => {
		const dateA = new Date(a.when || a.date || 0)
		const dateB = new Date(b.when || b.date || 0)
		return dateB - dateA // Most recent first
	})
})

function formatDate(dateString) {
	if (!dateString) return ''
	const date = new Date(dateString)
	return date.toLocaleDateString('en-US', {
		year: 'numeric',
		month: 'long',
		day: 'numeric',
		hour: '2-digit',
		minute: '2-digit',
	})
}
</script>

<style scoped>
.case-history {
	padding: 8px 0;
}

.case-history h3 {
	margin: 0 0 16px;
	font-size: 1.1rem;
	font-weight: 600;
}

.history-timeline {
	position: relative;
	padding-left: 24px;
}

.timeline-item {
	position: relative;
	padding-bottom: 20px;
}

.timeline-item:last-child {
	padding-bottom: 0;
}

.timeline-marker {
	position: absolute;
	left: -8px;
	top: 4px;
	width: 12px;
	height: 12px;
	border-radius: 50%;
	background: var(--color-primary-element);
	border: 2px solid var(--color-main-background);
}

.timeline-item:not(:last-child) .timeline-marker::after {
	content: '';
	position: absolute;
	left: 50%;
	top: 12px;
	transform: translateX(-50%);
	width: 2px;
	height: 28px;
	background: var(--color-border);
}

.timeline-content {
	padding-left: 16px;
}

.timeline-date {
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
	margin-bottom: 4px;
}

.timeline-event {
	font-weight: 500;
	margin-bottom: 2px;
}

.timeline-user {
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
}
</style>

