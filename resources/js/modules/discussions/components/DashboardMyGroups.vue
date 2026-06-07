<template>
  <BaseCard class="my-groups-card">
    <div class="card-header">
      <div>
        <h3>My groups</h3>
        <p class="card-subtitle muted">Your course groups — open one to chat and share resources.</p>
      </div>
      <BaseButton
        v-if="classGroups.length"
        variant="ghost"
        size="small"
        @click="$router.push(defaultGroupPath)"
      >
        Open primary group →
      </BaseButton>
    </div>

    <div v-if="loading" class="empty-placeholder">
      <p class="muted">Loading your groups…</p>
    </div>

    <div v-else-if="classGroups.length === 0" class="empty-placeholder">
      <Users :size="40" class="empty-icon" />
      <h4>No groups yet</h4>
      <p class="muted">Your course group will appear here after registration or when an admin assigns you.</p>
    </div>

    <div v-else class="groups-list">
      <RouterLink
        v-for="group in classGroups"
        :key="group.id"
        :to="`/groups/${group.id}`"
        class="group-item"
      >
        <div class="group-icon">
          <Users :size="20" />
        </div>
        <div class="group-info">
          <strong>{{ group.name }}</strong>
          <span class="muted">
            {{ group.courseName || group.code }}
            <template v-if="group.studyYear"> · Year {{ group.studyYear }}</template>
            · {{ group.members?.length || 0 }} members
          </span>
        </div>
        <span v-if="unread.badgeForGroup(group.id)" class="unread-badge">
          {{ unread.badgeForGroup(group.id) }}
        </span>
        <ChevronRight :size="18" class="group-chevron" />
      </RouterLink>
    </div>
  </BaseCard>
</template>

<script setup>
import { computed } from 'vue';
import { ChevronRight, Users } from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import BaseCard from '../../../shared/components/core/BaseCard.vue';
import { useAuthStore } from '../../../stores/authStore';
import { useGroupStore } from '../../../stores/groupStore';
import { useUnreadMessageStore } from '../../../stores/unreadMessageStore';

defineProps({
  loading: {
    type: Boolean,
    default: false,
  },
});

const auth = useAuthStore();
const groupsStore = useGroupStore();
const unread = useUnreadMessageStore();

const classGroups = computed(() => {
  const mine = groupsStore.classGroupsForCourse(auth.user?.courseId);
  return mine.length ? mine : groupsStore.classGroups;
});

const defaultGroupPath = computed(() => groupsStore.resolveClassGroupPath(auth.user?.courseId) || '/groups');
</script>

<style scoped>
.my-groups-card {
  margin-bottom: 1.5rem;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 1rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid var(--border-color);
}

.card-header h3 {
  margin: 0;
  font-size: 1rem;
  font-weight: 600;
  color: var(--text-color);
}

.card-subtitle {
  margin: 0.25rem 0 0;
  font-size: 0.85rem;
}

.groups-list {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.group-item {
  display: flex;
  align-items: center;
  gap: 0.875rem;
  padding: 0.875rem 1rem;
  border-radius: 0.875rem;
  border: 1px solid var(--border-color);
  background: var(--surface-color);
  text-decoration: none;
  color: inherit;
  transition: all 0.2s ease;
}

.group-item:hover {
  border-color: var(--primary-light);
  background: var(--primary-soft);
  transform: translateY(-1px);
}

.group-icon {
  width: 42px;
  height: 42px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
  background: var(--primary-soft);
  color: var(--primary-dark);
  flex-shrink: 0;
}

.group-info {
  flex: 1;
  min-width: 0;
}

.group-info strong {
  display: block;
  font-size: 0.95rem;
  margin-bottom: 0.15rem;
}

.group-info span {
  display: block;
  font-size: 0.8rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.unread-badge {
  min-width: 1.5rem;
  height: 1.5rem;
  padding: 0 0.4rem;
  border-radius: 999px;
  background: #ef4444;
  color: white;
  font-size: 0.75rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.group-chevron {
  color: var(--muted-color);
  flex-shrink: 0;
}

.empty-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
  padding: 2rem 1rem;
  text-align: center;
}

.empty-placeholder h4 {
  margin: 0;
}

.empty-icon {
  color: var(--muted-color);
  opacity: 0.6;
}
</style>
