<template>
	<article class="case-card" @click="onOpen">
		<header class="case-card-header">
			<NcAvatar
				:display-name="caseItem.clientName"
				:size="40"
				:user="caseItem.avatarInitials" />
			<div class="header-text">
				<div class="client-name">
					{{ caseItem.clientName }}
				</div>
				<div class="case-type">
					{{ caseItem.caseType || 'Case type not set' }}
				</div>
			</div>
			<div class="status">
				<span :class="['status-badge', `status-badge--${statusType}`]">
					{{ caseItem.status }}
				</span>
			</div>
		</header>

		<section class="case-meta">
			<div class="meta-item">
				<span class="label">Opened</span>
				<span class="value">{{ caseItem.openedAt || '–' }}</span>
			</div>
			<div class="meta-item">
				<span class="label">Next hearing</span>
				<span class="value">{{ caseItem.nextHearing || '–' }}</span>
			</div>
			<div class="meta-item">
				<span class="label">Fee</span>
				<span class="value">
					{{ caseItem.fee ? caseItem.fee + ' ' + (caseItem.currency || '') : 'TBD' }}
				</span>
			</div>
		</section>

		<footer class="case-footer">
			<div class="tags">
				<span
					v-for="tag in (caseItem.tags || [])"
					:key="tag"
					class="tag-badge">
					{{ tag }}
				</span>
			</div>
			<div class="case-actions">
				<NcButton type="tertiary" @click.stop="onOpen">
					Open
				</NcButton>
				<NcActionButton
					v-if="canEdit"
					@click.stop="onEdit">
					<template #icon>
						<Pencil :size="16" />
					</template>
				</NcActionButton>
				<NcActionButton
					v-if="canDelete"
					@click.stop="onDelete">
					<template #icon>
						<Delete :size="16" />
					</template>
				</NcActionButton>
			</div>
		</footer>
	</article>
</template>

<script setup>
import { computed } from 'vue'
import { NcAvatar, NcButton, NcActionButton } from '@nextcloud/vue'
import Pencil from 'vue-material-design-icons/Pencil.vue'
import Delete from 'vue-material-design-icons/Delete.vue'

const props = defineProps({
	caseItem: {
		type: Object,
		required: true,
	},
	canEdit: {
		type: Boolean,
		default: false,
	},
	canDelete: {
		type: Boolean,
		default: false,
	},
})

const emit = defineEmits(['open', 'edit', 'delete'])

const statusType = computed(() => {
	if (props.caseItem.status === 'Closed' || props.caseItem.status === 'closed') return 'success'
	if (props.caseItem.priority === 'High') return 'warning'
	return 'primary'
})

function onOpen() {
	emit('open', props.caseItem)
}

function onEdit() {
	emit('edit', props.caseItem)
}

function onDelete() {
	emit('delete', props.caseItem)
}
</script>

<style scoped>
.case-card {
  border-radius: var(--border-radius-large);
  padding: 20px;
  background: var(--color-main-background);
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
  border: 1px solid var(--color-border);
  display: flex;
  flex-direction: column;
  gap: 16px;
  cursor: pointer;
  transition: all 0.2s ease;
  height: 100%;
}

.case-card:hover {
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
  transform: translateY(-2px);
  border-color: var(--color-primary-element);
}

.case-card-header {
  display: flex;
  align-items: center;
  gap: 12px;
}

.header-text {
  flex: 1;
}

.client-name {
  font-weight: 600;
  font-size: 1rem;
  color: var(--color-main-text);
  margin-bottom: 2px;
}

.case-type {
  font-size: 0.85rem;
  color: var(--color-text-maxcontrast);
}

.status {
  margin-left: auto;
}

.case-meta {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
  font-size: 0.875rem;
  padding: 12px 0;
  border-top: 1px solid var(--color-border);
  border-bottom: 1px solid var(--color-border);
}

.meta-item .label {
  display: block;
  color: var(--color-text-maxcontrast);
  font-size: 0.75rem;
  margin-bottom: 4px;
}

.meta-item .value {
  font-weight: 500;
  color: var(--color-main-text);
  font-size: 0.875rem;
}

.case-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  margin-top: 4px;
}

.case-actions {
  display: flex;
  gap: 4px;
  align-items: center;
}

.status-badge {
  display: inline-block;
  padding: 4px 8px;
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 500;
  text-transform: uppercase;
}

.status-badge--success {
  background: var(--color-success-background);
  color: var(--color-success-text);
}

.status-badge--warning {
  background: var(--color-warning-background);
  color: var(--color-warning-text);
}

.status-badge--primary {
  background: var(--color-primary-element-light);
  color: var(--color-primary-element-text-dark);
}

.tag-badge {
  display: inline-block;
  padding: 2px 8px;
  border-radius: 10px;
  font-size: 0.7rem;
  background: var(--color-background-dark);
  color: var(--color-text-maxcontrast);
}

.tags {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}
</style>
