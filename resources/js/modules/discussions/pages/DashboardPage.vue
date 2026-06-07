<template>
  <div class="dashboard-page">
    <!-- Hero / Welcome Section -->
    <div class="hero-section">
      <div class="hero-backdrop"></div>
      <div class="welcome-header">
        <div class="welcome-text">
          <p class="eyebrow">Dashboard</p>
          <h1 class="title">Welcome back, {{ auth.user?.name?.split(' ')[0] || 'Student' }}</h1>
          <p class="description muted">Here's what's happening in your learning groups.</p>
        </div>
        <div class="welcome-actions">
          <BaseButton variant="primary" @click="$router.push(defaultGroupPath)">
            <Plus :size="16" /> Open my group
          </BaseButton>
        </div>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon groups-icon">
          <Users :size="24" />
        </div>
        <div class="stat-info">
          <span class="stat-value">{{ joinedGroups.length }}</span>
          <span class="stat-label">Joined groups</span>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon resources-icon">
          <FolderOpen :size="24" />
        </div>
        <div class="stat-info">
          <span class="stat-value">{{ totalResources }}</span>
          <span class="stat-label">Total resources</span>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon messages-icon">
          <MessageCircle :size="24" />
        </div>
        <div class="stat-info">
          <span class="stat-value">{{ recentMessagesCount }}</span>
          <span class="stat-label">Messages (last 7 days)</span>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon activity-icon">
          <Activity :size="24" />
        </div>
        <div class="stat-info">
          <span class="stat-value">{{ activeGroupsCount }}</span>
          <span class="stat-label">Active groups</span>
        </div>
      </div>
    </div>

    <!-- My Groups -->
    <DashboardMyGroups :loading="groupsLoading" />

    <!-- Main Content Grid -->
    <div class="dashboard-grid">
      <!-- Recent Activity / Messages -->
      <BaseCard class="recent-activity-card">
        <div class="card-header">
          <h3>Recent activity</h3>
          <span class="badge secondary">Live</span>
        </div>
        <div v-if="recentMessages.length === 0" class="empty-placeholder">
          <p class="muted">No recent messages. Start a conversation!</p>
        </div>
        <div class="activity-list">
          <div v-for="msg in recentMessages.slice(0, 5)" :key="msg.id" class="activity-item">
            <div class="activity-avatar">
              <BaseAvatar :initials="getInitials(msg.authorName)" size="sm" />
            </div>
            <div class="activity-content">
              <div class="activity-head">
                <strong>{{ msg.authorName }}</strong>
                <span class="muted">{{ formatRelativeTime(msg.createdAt) }}</span>
              </div>
              <p class="activity-text">{{ truncate(msg.body, 60) }}</p>
              <div v-if="msg.groupName" class="activity-group">
                <Hash :size="12" />
                <span>{{ msg.groupName }}</span>
              </div>
            </div>
          </div>
        </div>
      </BaseCard>

      <!-- Quick Resources -->
      <BaseCard class="quick-resources-card">
        <div class="card-header">
          <h3>Recent resources</h3>
          <BaseButton variant="ghost" size="small" @click="$router.push('/resources')">Browse all →</BaseButton>
        </div>
        <div v-if="recentResources.length === 0" class="empty-placeholder">
          <p class="muted">No resources shared yet.</p>
        </div>
        <div class="resources-list">
          <div v-for="res in recentResources.slice(0, 4)" :key="res.id" class="resource-item">
            <div class="resource-icon" :class="res.type?.toLowerCase()">
              <component :is="getFileIcon(res.type)" :size="18" />
            </div>
            <div class="resource-info">
              <strong>{{ res.name }}</strong>
              <span class="muted">{{ res.type }} • {{ res.size }}</span>
            </div>
            <button class="resource-download" @click="downloadResource(res)">
              <Download :size="14" />
            </button>
          </div>
        </div>
      </BaseCard>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import {
  Users,
  FolderOpen,
  MessageCircle,
  Activity,
  Plus,
  Hash,
  Download,
  FileText,
  File,
  FileSpreadsheet,
  FileCode,
} from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import BaseCard from '../../../shared/components/core/BaseCard.vue';
import BaseAvatar from '../../../shared/components/core/BaseAvatar.vue';
import DashboardMyGroups from '../components/DashboardMyGroups.vue';
import { useAuthStore } from '../../../stores/authStore';
import { useGroupStore } from '../../../stores/groupStore';
import { useDiscussionStore } from '../../../stores/discussionStore';
import { useResourceStore } from '../../../stores/resourceStore';
import { useToastStore } from '../../../stores/toastStore';
import { useUnreadMessageStore } from '../../../stores/unreadMessageStore';
import { downloadResourceFile } from '../../../utils/resourceFiles';

const auth = useAuthStore();
const groupsStore = useGroupStore();
const discussions = useDiscussionStore();
const resourcesStore = useResourceStore();
const toasts = useToastStore();
const unread = useUnreadMessageStore();

const groupsLoading = ref(false);

const joinedGroups = computed(() => groupsStore.classGroups);

const totalResources = computed(() => {
  return resourcesStore.resources.filter((r) => r.groupId && joinedGroups.value.some((g) => String(g.id) === String(r.groupId))).length;
});

const recentMessages = ref([]);
const recentMessagesCount = computed(() => recentMessages.value.length);

const activeGroupsCount = computed(() => {
  const sevenDaysAgo = Date.now() - 7 * 24 * 60 * 60 * 1000;
  const groupsWithRecent = new Set();
  recentMessages.value.forEach((msg) => {
    if (new Date(msg.createdAt).getTime() > sevenDaysAgo) {
      groupsWithRecent.add(msg.groupId);
    }
  });
  return groupsWithRecent.size;
});

const defaultGroupPath = computed(() => groupsStore.resolveClassGroupPath(auth.user?.courseId) || '/groups');

const recentResources = computed(() => {
  return resourcesStore.resources
    .filter((r) => r.groupId && joinedGroups.value.some((g) => String(g.id) === String(r.groupId)))
    .sort((a, b) => new Date(b.date) - new Date(a.date))
    .slice(0, 4);
});

const getInitials = (name) => {
  if (!name) return 'U';
  return name.split(' ').map((n) => n[0]).join('').toUpperCase().slice(0, 2);
};

const truncate = (text, max) => {
  if (!text) return '';
  return text.length > max ? `${text.slice(0, max)}…` : text;
};

const formatRelativeTime = (dateStr) => {
  if (!dateStr) return 'Just now';
  const date = new Date(dateStr);
  const now = new Date();
  const diffMs = now - date;
  const diffMins = Math.floor(diffMs / 60000);
  const diffHours = Math.floor(diffMs / 3600000);
  const diffDays = Math.floor(diffMs / 86400000);

  if (diffMins < 1) return 'Just now';
  if (diffMins < 60) return `${diffMins} min ago`;
  if (diffHours < 24) return `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`;
  if (diffDays < 7) return `${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
  return date.toLocaleDateString();
};

const getFileIcon = (type) => {
  switch (type) {
    case 'PDF': return FileText;
    case 'DOC':
    case 'DOCX': return FileCode;
    case 'SHEET':
    case 'XLS':
    case 'XLSX': return FileSpreadsheet;
    case 'PPT':
    case 'PPTX': return FileText;
    default: return File;
  }
};

const downloadResource = async (resource) => {
  try {
    await downloadResourceFile(resource);
  } catch (err) {
    toasts.push(err.message || `Could not download "${resource.name}".`);
  }
};

const loadDashboard = async () => {
  groupsLoading.value = true;
  try {
    if (!groupsStore.groups.length) await groupsStore.fetchGroups();
    await Promise.all([
      discussions.fetchAllMessages?.() || Promise.resolve(),
      resourcesStore.fetchResources({}),
      unread.fetchCounts(),
    ]);
  } finally {
    groupsLoading.value = false;
  }

  const allMessages = [];
  for (const groupId in discussions.messages) {
    const group = groupsStore.groups.find((g) => String(g.id) === String(groupId));
    const groupName = group?.name || 'Unknown group';
    const msgs = discussions.messages[groupId] || [];
    msgs.forEach((msg) => {
      allMessages.push({
        ...msg,
        groupId,
        groupName,
        authorName: msg.authorName || (msg.authorId ? `User ${msg.authorId}` : 'Anonymous'),
      });
    });
  }
  allMessages.sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
  recentMessages.value = allMessages;
};

onMounted(() => {
  loadDashboard();
});
</script>

<style scoped>
.dashboard-page {
  padding: 0;
}

.hero-section {
  position: relative;
  margin-bottom: 2rem;
  border-radius: 1.5rem;
  overflow: hidden;
}

.hero-backdrop {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
  opacity: 0.06;
  border-radius: 1.5rem;
  pointer-events: none;
}

.welcome-header {
  position: relative;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
  padding: 1.5rem;
  background: rgba(255, 255, 255, 0.7);
  backdrop-filter: blur(12px);
  border-radius: 1.5rem;
  border: 1px solid rgba(255, 255, 255, 0.3);
}

.welcome-text {
  flex: 1;
}

.eyebrow {
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--primary-color);
  margin-bottom: 0.5rem;
}

.title {
  font-size: clamp(1.5rem, 4vw, 2rem);
  font-weight: 800;
  margin: 0.25rem 0 0.5rem;
  color: var(--text-color);
}

.description {
  font-size: 0.9rem;
  margin: 0;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.25rem;
  margin-bottom: 2rem;
}

.stat-card {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem 1.25rem;
  background: var(--card-color);
  border: 1px solid var(--border-color);
  border-radius: 1rem;
  box-shadow: var(--shadow-sm);
  transition: all 0.2s ease;
}

.stat-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
  border-color: var(--primary-light);
}

.stat-icon {
  width: 48px;
  height: 48px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 1rem;
}

.groups-icon {
  background: var(--primary-soft);
  color: var(--primary-dark);
}

.resources-icon {
  background: var(--secondary-soft);
  color: var(--secondary-dark);
}

.messages-icon {
  background: #fef3c7;
  color: #d97706;
}

.activity-icon {
  background: #e0f2fe;
  color: #0284c7;
}

.stat-info {
  display: flex;
  flex-direction: column;
}

.stat-value {
  font-size: 1.8rem;
  font-weight: 800;
  line-height: 1.2;
  color: var(--text-color);
}

.stat-label {
  font-size: 0.7rem;
  color: var(--muted-color);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.dashboard-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1.5rem;
}

@media (max-width: 1024px) {
  .dashboard-grid {
    grid-template-columns: 1fr;
  }
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid var(--border-color);
}

.card-header h3 {
  font-size: 1rem;
  font-weight: 600;
  margin: 0;
  color: var(--text-color);
}

.badge {
  display: inline-block;
  padding: 0.2rem 0.6rem;
  border-radius: 2rem;
  font-size: 0.65rem;
  font-weight: 600;
}

.badge.secondary {
  background: var(--surface-color);
  color: var(--muted-color);
}

.activity-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.activity-item {
  display: flex;
  gap: 0.75rem;
  padding: 0.5rem;
  border-radius: 0.75rem;
  transition: background 0.2s;
}

.activity-item:hover {
  background: var(--primary-soft);
}

.activity-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
}

.activity-text {
  margin: 0.25rem 0;
  font-size: 0.85rem;
  color: var(--gray-dark);
}

.activity-group {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.75rem;
  color: var(--muted-color);
}

.resources-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.resource-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.5rem;
  border-radius: 0.75rem;
  transition: background 0.2s;
}

.resource-item:hover {
  background: var(--surface-color);
}

.resource-icon {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 0.5rem;
  background: var(--primary-soft);
  color: var(--primary-dark);
}

.resource-info {
  flex: 1;
  min-width: 0;
}

.resource-info strong {
  display: block;
  font-size: 0.85rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.resource-info span {
  font-size: 0.75rem;
}

.resource-download {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: none;
  border-radius: 50%;
  background: transparent;
  cursor: pointer;
  color: var(--muted-color);
}

.resource-download:hover {
  background: var(--primary-soft);
  color: var(--primary-dark);
}

.empty-placeholder {
  padding: 1.5rem;
  text-align: center;
}
</style>
