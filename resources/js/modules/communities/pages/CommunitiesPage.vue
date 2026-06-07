<template>
  <div class="communities-page">
    <div class="page-header">
      <div>
        <div class="header-badge">Communities</div>
        <h1 class="page-title">My communities</h1>
        <p class="page-description">
          Collaborate across assigned class groups. You can chat, share resources, and leave any community you no longer need.
        </p>
      </div>
    </div>

    <div v-if="loading" class="empty-state">
      <p class="muted">Loading communities…</p>
    </div>

    <div v-else-if="joinedCommunities.length === 0" class="empty-state">
      <Users :size="48" />
      <h4>No communities yet</h4>
      <p class="muted">An admin will assign your class group to a community when one is available.</p>
    </div>

    <div v-else class="communities-grid">
      <div v-for="community in joinedCommunities" :key="community.id" class="community-card">
        <div class="community-head">
          <div class="community-icon">
            <Users :size="22" />
          </div>
          <div>
            <strong>{{ community.name }}</strong>
            <p class="muted">{{ community.description || 'Cross-group collaboration space' }}</p>
          </div>
          <span v-if="unread.badgeForGroup(community.id)" class="unread-badge">
            {{ unread.badgeForGroup(community.id) }}
          </span>
        </div>

        <div class="community-meta">
          <span>{{ community.memberCount }} members</span>
          <span>{{ community.linkedGroups?.length || 0 }} linked groups</span>
        </div>

        <div v-if="community.linkedGroups?.length" class="linked-groups">
          <span
            v-for="group in community.linkedGroups"
            :key="group.id"
            class="linked-chip"
          >
            {{ group.courseName || group.name }}
          </span>
        </div>

        <div class="community-actions">
          <RouterLink :to="`/groups/${community.id}`" class="open-btn">
            Open community
          </RouterLink>
          <button type="button" class="leave-btn" @click="leaveCommunity(community)">
            Leave
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { Users } from '@lucide/vue';
import { useCommunityStore } from '../../../stores/communityStore';
import { useGroupStore } from '../../../stores/groupStore';
import { useToastStore } from '../../../stores/toastStore';
import { useUnreadMessageStore } from '../../../stores/unreadMessageStore';

const communities = useCommunityStore();
const groups = useGroupStore();
const toasts = useToastStore();
const unread = useUnreadMessageStore();
const router = useRouter();

const loading = computed(() => communities.loading);
const joinedCommunities = computed(() => communities.joinedCommunities);

const leaveCommunity = async (community) => {
  if (!window.confirm(`Leave "${community.name}"? You can rejoin later if your class group is still linked.`)) {
    return;
  }

  try {
    await communities.leaveCommunity(community.id);
    await groups.fetchGroups();
    toasts.push(`You left "${community.name}".`);
    if (router.currentRoute.value.path === `/groups/${community.id}`) {
      router.push('/communities');
    }
  } catch (err) {
    toasts.push(err.message || 'Could not leave this community.');
  }
};

onMounted(async () => {
  await Promise.all([
    communities.fetchCommunities(),
    groups.fetchGroups(),
    unread.fetchCounts(),
  ]);
});
</script>

<style scoped>
.communities-page {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.page-header {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
}

.header-badge {
  display: inline-flex;
  padding: 0.25rem 0.75rem;
  border-radius: 999px;
  background: rgba(13, 148, 136, 0.1);
  color: #0f766e;
  font-size: 0.75rem;
  font-weight: 600;
  margin-bottom: 0.5rem;
}

.page-title {
  margin: 0;
  font-size: 1.75rem;
}

.page-description {
  margin: 0.5rem 0 0;
  color: #64748b;
  max-width: 720px;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.75rem;
  padding: 3rem 1rem;
  text-align: center;
  color: #64748b;
}

.communities-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 1rem;
}

.community-card {
  background: white;
  border: 1px solid rgba(0, 0, 0, 0.06);
  border-radius: 16px;
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}

.community-head {
  display: flex;
  gap: 0.875rem;
  align-items: flex-start;
}

.unread-badge {
  margin-left: auto;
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

.community-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(13, 148, 136, 0.12);
  color: #0f766e;
  flex-shrink: 0;
}

.community-head strong {
  display: block;
  margin-bottom: 0.25rem;
}

.community-meta {
  display: flex;
  gap: 1rem;
  font-size: 0.85rem;
  color: #64748b;
}

.linked-groups {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.linked-chip {
  padding: 0.25rem 0.625rem;
  border-radius: 999px;
  background: #f1f5f9;
  color: #475569;
  font-size: 0.75rem;
}

.community-actions {
  display: flex;
  gap: 0.75rem;
  margin-top: auto;
}

.open-btn,
.leave-btn {
  border-radius: 10px;
  padding: 0.625rem 1rem;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
}

.open-btn {
  flex: 1;
  text-align: center;
  text-decoration: none;
  background: #0d9488;
  color: white;
}

.leave-btn {
  border: 1px solid rgba(239, 68, 68, 0.25);
  background: rgba(239, 68, 68, 0.06);
  color: #dc2626;
}
</style>
