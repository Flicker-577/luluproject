<template>
  <section class="page admin-reports-page">
    <!-- Header -->
    <div class="page-header">
      <div>
        <p class="eyebrow">Reports</p>
        <h1 class="title">Platform activity snapshot</h1>
        <p class="muted">Monitor engagement, resource health, and group growth.</p>
      </div>
      <div class="header-actions">
        <div class="date-range">
          <Calendar :size="16" />
          <select v-model="dateRange">
            <option value="7d">Last 7 days</option>
            <option value="30d">Last 30 days</option>
            <option value="90d">Last 90 days</option>
            <option value="year">This year</option>
          </select>
        </div>
        <BaseButton @click="exportReport">
          <Download :size="16" /> Export report
        </BaseButton>
      </div>
    </div>

    <!-- Key Metrics Grid -->
    <div class="metrics-grid">
      <div v-for="metric in metrics" :key="metric.label" class="metric-card">
        <div class="metric-icon" :class="metric.color">
          <component :is="metric.icon" :size="24" />
        </div>
        <div class="metric-content">
          <span class="metric-value">{{ metric.value }}</span>
          <span class="metric-label">{{ metric.label }}</span>
          <span class="metric-trend" :class="metric.trend">
            <component :is="metric.trend === 'up' ? TrendingUp : TrendingDown" :size="14" />
            {{ metric.trendValue }}
          </span>
        </div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="charts-row">
      <!-- Weekly Activity Chart -->
      <BaseCard class="chart-card">
        <div class="card-header">
          <h3>Weekly activity</h3>
          <span class="badge secondary">vs last week +12%</span>
        </div>
        <div class="chart-container">
          <div v-for="bar in weeklyData" :key="bar.day" class="bar-item">
            <span class="bar-label">{{ bar.day }}</span>
            <div class="bar-track">
              <div class="bar-fill" :style="{ width: `${bar.value}%`, background: `linear-gradient(180deg, var(--gradient-start), var(--gradient-end))` }"></div>
            </div>
            <span class="bar-value">{{ bar.value }}%</span>
          </div>
        </div>
      </BaseCard>

      <!-- Resource Health Pie -->
      <BaseCard class="chart-card">
        <div class="card-header">
          <h3>Resource moderation</h3>
          <span class="badge primary">{{ resourceStats.total }} total</span>
        </div>
        <div class="pie-container">
          <div class="pie-chart">
            <svg viewBox="0 0 100 100" width="140" height="140">
              <circle cx="50" cy="50" r="45" fill="none" stroke="var(--success-soft)" stroke-width="10" />
              <circle cx="50" cy="50" r="45" fill="none" stroke="var(--warning-soft)" stroke-width="10"
                stroke-dasharray="283" stroke-dashoffset="70" />
              <circle cx="50" cy="50" r="45" fill="none" stroke="var(--danger-soft)" stroke-width="10"
                stroke-dasharray="283" stroke-dashoffset="240" />
            </svg>
          </div>
          <div class="pie-legend">
            <div><span class="dot success"></span> Approved ({{ resourceStats.approved }})</div>
            <div><span class="dot warning"></span> Pending ({{ resourceStats.pending }})</div>
            <div><span class="dot danger"></span> Rejected ({{ resourceStats.rejected }})</div>
          </div>
        </div>
      </BaseCard>

      <!-- Top Groups -->
      <BaseCard class="chart-card">
        <div class="card-header">
          <h3>Most active groups</h3>
          <BaseButton variant="ghost" size="small" @click="viewAllGroups">View all →</BaseButton>
        </div>
        <div class="group-list">
          <div v-for="group in topGroups" :key="group.id" class="group-item">
            <div class="group-info">
              <span class="group-rank">#{{ group.rank }}</span>
              <strong>{{ group.name }}</strong>
              <span class="muted">{{ group.members }} members</span>
            </div>
            <span class="activity-score">{{ group.activity }} msgs</span>
          </div>
        </div>
      </BaseCard>
    </div>

    <div class="insights-grid">
      <BaseCard class="insight-card">
        <div class="insight-icon success"><CheckCircle :size="20" /></div>
        <div>
          <span class="insight-value">{{ insights.moderationRate }}%</span>
          <span class="insight-label">Approval rate</span>
        </div>
      </BaseCard>
      <BaseCard class="insight-card">
        <div class="insight-icon primary"><Users :size="20" /></div>
        <div>
          <span class="insight-value">{{ insights.averageMembersPerGroup }}</span>
          <span class="insight-label">Avg members per group</span>
        </div>
      </BaseCard>
      <BaseCard class="insight-card">
        <div class="insight-icon warning"><Clock :size="20" /></div>
        <div>
          <span class="insight-value">{{ insights.pendingResources }}</span>
          <span class="insight-label">Pending resources</span>
        </div>
      </BaseCard>
      <BaseCard class="insight-card">
        <div class="insight-icon secondary"><Activity :size="20" /></div>
        <div>
          <span class="insight-value">{{ insights.busiestDay?.activity || 0 }}</span>
          <span class="insight-label">Busiest day activity</span>
        </div>
      </BaseCard>
    </div>

    <BaseCard class="file-types-card">
      <div class="card-header">
        <h3>Resources by file type</h3>
        <span class="badge primary">{{ resourceTypes.length }} types</span>
      </div>
      <div class="type-list">
        <div v-for="item in resourceTypes" :key="item.type" class="type-row">
          <strong>{{ item.type }}</strong>
          <div class="type-meter"><span :style="{ width: `${typePercent(item.total)}%` }"></span></div>
          <span>{{ item.total }}</span>
        </div>
      </div>
    </BaseCard>

    <!-- Student engagement -->
    <BaseCard class="engagement-card">
      <div class="card-header">
        <h3>Student participation & engagement</h3>
        <select v-model="engagementGroupId" @change="loadEngagement">
          <option value="">All groups</option>
          <option v-for="group in engagementGroups" :key="group.id" :value="group.id">
            {{ group.name }}
          </option>
        </select>
      </div>
      <div class="engagement-totals">
        <span>{{ engagementTotals.messages }} messages</span>
        <span>{{ engagementTotals.resources }} resources</span>
        <span>{{ engagementTotals.topics }} topics</span>
        <span>{{ engagementTotals.comments }} comments</span>
      </div>
      <div class="table-wrapper">
        <table class="usage-table">
          <thead>
            <tr>
              <th>Student</th>
              <th>Course</th>
              <th>Messages</th>
              <th>Resources</th>
              <th>Topics</th>
              <th>Comments</th>
              <th>Communities</th>
              <th>Score</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="student in engagementStudents" :key="student.id">
              <td>
                <strong>{{ student.name }}</strong>
                <small class="muted">{{ student.email }}</small>
              </td>
              <td>{{ student.course || '—' }}</td>
              <td>{{ student.messages }}</td>
              <td>{{ student.resources }}</td>
              <td>{{ student.topics }}</td>
              <td>{{ student.comments }}</td>
              <td>{{ student.communities }}</td>
              <td><span class="badge primary">{{ student.engagementScore }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </BaseCard>

    <!-- Additional Stats Table -->
    <BaseCard class="stats-table-card">
      <div class="card-header">
        <h3>Platform usage by day</h3>
        <select v-model="tablePeriod">
          <option value="week">This week</option>
          <option value="month">This month</option>
        </select>
      </div>
      <div class="table-wrapper">
        <table class="usage-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Active users</th>
              <th>Messages sent</th>
              <th>Resources uploaded</th>
              <th>New groups</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="day in dailyStats" :key="day.date">
              <td>{{ day.date }}</td>
              <td>{{ day.activeUsers }}</td>
              <td>{{ day.messages }}</td>
              <td>{{ day.resources }}</td>
              <td>{{ day.newGroups }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </BaseCard>
  </section>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import {
  Users,
  FileText,
  MessageCircle,
  TrendingUp,
  TrendingDown,
  Calendar,
  Download,
  Activity,
  CheckCircle,
  Clock,
  XCircle,
} from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import BaseCard from '../../../shared/components/core/BaseCard.vue';
import { useToastStore } from '../../../stores/toastStore';
import { useGroupStore } from '../../../stores/groupStore';
import { useDiscussionStore } from '../../../stores/discussionStore';
import { useResourceStore } from '../../../stores/resourceStore';
import { reportService } from '../../../services/reportService';

const toasts = useToastStore();
const groupsStore = useGroupStore();
const discussionsStore = useDiscussionStore();
const resourcesStore = useResourceStore();

// Date range filter
const dateRange = ref('7d');
const tablePeriod = ref('week');
const reportData = ref({
  metrics: { activeUsers: 0, messages: 0, resources: 0, groups: 0 },
  resourceStats: { total: 0, approved: 0, pending: 0, rejected: 0 },
  weeklyData: [],
  topGroups: [],
  dailyStats: [],
  resourcesByType: [],
  insights: { moderationRate: 0, averageMembersPerGroup: 0, busiestDay: null, pendingResources: 0 },
});
const engagementStudents = ref([]);
const engagementGroups = ref([]);
const engagementTotals = ref({ messages: 0, resources: 0, topics: 0, comments: 0 });
const engagementGroupId = ref('');

// Metrics (computed from stores for realism)
const metrics = computed(() => {
  const totalGroups = reportData.value.metrics.groups;
  const totalMembers = reportData.value.metrics.activeUsers;
  const totalMessages = reportData.value.metrics.messages;
  const totalResources = reportData.value.metrics.resources;
  return [
    { label: 'Active users', value: totalMembers, icon: Users, color: 'primary', trend: 'up', trendValue: '+8%', note: 'Weekly active' },
    { label: 'Messages', value: totalMessages, icon: MessageCircle, color: 'success', trend: 'up', trendValue: '+23%', note: 'Last 7 days' },
    { label: 'Resources', value: totalResources, icon: FileText, color: 'warning', trend: 'up', trendValue: '+5%', note: 'Shared files' },
    { label: 'Groups', value: totalGroups, icon: Activity, color: 'secondary', trend: 'flat', trendValue: '0%', note: 'Active spaces' },
  ];
});

const resourceStats = computed(() => reportData.value.resourceStats);
const weeklyData = computed(() => reportData.value.weeklyData);
const topGroups = computed(() => reportData.value.topGroups);
const dailyStats = computed(() => reportData.value.dailyStats);
const resourceTypes = computed(() => reportData.value.resourcesByType || []);
const insights = computed(() => reportData.value.insights || {});
const maxTypeCount = computed(() => Math.max(1, ...resourceTypes.value.map((item) => item.total)));
const typePercent = (total) => Math.round((total / maxTypeCount.value) * 100);

const exportReport = () => {
  const header = 'Date,Active users,Messages sent,Resources uploaded,New groups';
  const rows = dailyStats.value.map((day) => [
    day.date,
    day.activeUsers,
    day.messages,
    day.resources,
    day.newGroups,
  ].join(','));
  const blob = new Blob([[header, ...rows].join('\n')], { type: 'text/csv;charset=utf-8' });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = `platform-report-${dateRange.value}.csv`;
  link.click();
  URL.revokeObjectURL(link.href);
  toasts.push('Report exported.');
};

const viewAllGroups = () => {
  toasts.push('Open the Groups page from the admin sidebar.');
};

const loadReports = async () => {
  reportData.value = await reportService.reports();
};

const loadEngagement = async () => {
  const groupId = engagementGroupId.value ? Number(engagementGroupId.value) : null;
  const response = await reportService.engagement(groupId);
  engagementStudents.value = response.students || [];
  engagementGroups.value = response.groupBreakdown || [];
  engagementTotals.value = response.totals || { messages: 0, resources: 0, topics: 0, comments: 0 };
};

watch(dateRange, loadReports);

onMounted(async () => {
  if (!groupsStore.groups.length) await groupsStore.fetchGroups();
  await Promise.all([loadReports(), loadEngagement()]);
});
</script>

<style scoped>
.admin-reports-page {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.engagement-card .engagement-totals {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem;
  margin-bottom: 1rem;
  color: var(--muted-color);
  font-size: 0.85rem;
}

.engagement-card td small {
  display: block;
}

/* Header */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 1rem;
}

.header-actions {
  display: flex;
  gap: 1rem;
  align-items: center;
  flex-wrap: wrap;
}

.date-range {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.4rem 1rem;
  background: var(--surface-color);
  border: 1px solid var(--border-color);
  border-radius: 2rem;
}

.date-range select {
  border: none;
  background: transparent;
  outline: none;
  font-size: 0.85rem;
}

/* Metrics grid */
.metrics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 1rem;
}

.metric-card {
  background: var(--card-color);
  border: 1px solid var(--border-color);
  border-radius: 1rem;
  padding: 1rem;
  display: flex;
  align-items: center;
  gap: 1rem;
  transition: transform 0.2s, box-shadow 0.2s;
}

.metric-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}

.metric-icon {
  width: 48px;
  height: 48px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 1rem;
}

.metric-icon.primary { background: var(--primary-soft); color: var(--primary-dark); }
.metric-icon.success { background: var(--success-soft); color: var(--success-dark); }
.metric-icon.warning { background: var(--warning-soft); color: var(--warning-dark); }
.metric-icon.secondary { background: var(--secondary-soft); color: var(--secondary-dark); }

.metric-content {
  flex: 1;
}

.metric-value {
  display: block;
  font-size: 1.8rem;
  font-weight: 800;
  line-height: 1.2;
}

.metric-label {
  font-size: 0.8rem;
  color: var(--muted-color);
}

.metric-trend {
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
  font-size: 0.7rem;
  margin-top: 0.2rem;
}

.metric-trend.up { color: var(--success-dark); }
.metric-trend.down { color: var(--danger-dark); }

/* Charts row */
.charts-row {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 1.5rem;
}

.insights-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 1rem;
}

.insight-card {
  padding: 1rem;
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.insight-icon {
  width: 42px;
  height: 42px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 0.75rem;
}

.insight-icon.primary { background: var(--primary-soft); color: var(--primary-dark); }
.insight-icon.success { background: var(--success-soft); color: var(--success-dark); }
.insight-icon.warning { background: var(--warning-soft); color: var(--warning-dark); }
.insight-icon.secondary { background: var(--secondary-soft); color: var(--secondary-dark); }

.insight-value {
  display: block;
  font-size: 1.45rem;
  font-weight: 800;
}

.insight-label {
  color: var(--muted-color);
  font-size: 0.8rem;
}

.file-types-card {
  padding: 1rem;
}

.type-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.type-row {
  display: grid;
  grid-template-columns: 70px 1fr 44px;
  align-items: center;
  gap: 0.75rem;
  font-size: 0.85rem;
}

.type-meter {
  height: 8px;
  background: var(--surface-color);
  border-radius: 999px;
  overflow: hidden;
}

.type-meter span {
  display: block;
  height: 100%;
  background: var(--primary-color);
}

.chart-card {
  padding: 1rem;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
}

.card-header h3 {
  margin: 0;
  font-size: 1.1rem;
}

/* Weekly chart */
.chart-container {
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
}

.bar-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.bar-label {
  width: 40px;
  font-size: 0.8rem;
  font-weight: 500;
}

.bar-track {
  flex: 1;
  height: 8px;
  background: var(--surface-color);
  border-radius: 4px;
  overflow: hidden;
}

.bar-fill {
  height: 100%;
  border-radius: 4px;
  transition: width 0.3s ease;
}

.bar-value {
  width: 40px;
  font-size: 0.75rem;
  text-align: right;
  color: var(--muted-color);
}

/* Pie chart simulation */
.pie-container {
  display: flex;
  align-items: center;
  gap: 1.5rem;
  flex-wrap: wrap;
}

.pie-chart svg {
  transform: rotate(-90deg);
}

.pie-legend {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.pie-legend .dot {
  display: inline-block;
  width: 12px;
  height: 12px;
  border-radius: 50%;
  margin-right: 0.5rem;
}

.dot.success { background: var(--success-color); }
.dot.warning { background: var(--warning-color); }
.dot.danger { background: var(--danger-color); }

/* Top groups list */
.group-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.group-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.5rem 0;
  border-bottom: 1px solid var(--border-color);
}

.group-info {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.group-rank {
  width: 32px;
  height: 32px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: var(--surface-color);
  border-radius: 50%;
  font-size: 0.75rem;
  font-weight: 700;
}

.activity-score {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--primary-dark);
  background: var(--primary-soft);
  padding: 0.2rem 0.6rem;
  border-radius: 1rem;
}

/* Stats table */
.stats-table-card {
  padding: 0;
  overflow: hidden;
}

.table-wrapper {
  overflow-x: auto;
}

.usage-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.85rem;
}

.usage-table th,
.usage-table td {
  padding: 0.75rem 1rem;
  text-align: left;
  border-bottom: 1px solid var(--border-color);
}

.usage-table th {
  background: var(--surface-color);
  font-weight: 600;
  color: var(--muted-color);
}

/* Responsive */
@media (max-width: 768px) {
  .metrics-grid {
    grid-template-columns: 1fr;
  }
  .charts-row {
    grid-template-columns: 1fr;
  }
  .pie-container {
    justify-content: center;
  }
}
</style>
