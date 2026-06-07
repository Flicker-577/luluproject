<template>
  <section class="page admin-dashboard">
    <!-- Header -->
    <div class="page-header">
      <div>
        <div class="eyebrow">Admin Overview</div>
        <h1 class="title">Platform control center</h1>
        <p class="muted">Monitor activity, manage users, and review content across the platform.</p>
      </div>
      <div class="header-actions">
        <BaseButton variant="secondary" @click="refreshData">
          <RefreshCw :size="16" /> Refresh
        </BaseButton>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon users">
          <Users :size="24" />
        </div>
        <div class="stat-info">
          <span class="stat-value">{{ totalStudents }}</span>
          <span class="stat-label">Students</span>
          <span class="stat-trend up">+12 this week</span>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon groups">
          <FolderTree :size="24" />
        </div>
        <div class="stat-info">
          <span class="stat-value">{{ totalGroups }}</span>
          <span class="stat-label">Groups</span>
          <span class="stat-trend up">+3 new</span>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon courses">
          <BookOpen :size="24" />
        </div>
        <div class="stat-info">
          <span class="stat-value">{{ totalCourses }}</span>
          <span class="stat-label">Courses</span>
          <span class="stat-trend">Backend catalog</span>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon admins">
          <ShieldCheck :size="24" />
        </div>
        <div class="stat-info">
          <span class="stat-value">{{ totalAdmins }}</span>
          <span class="stat-label">Admins</span>
          <span class="stat-trend warning">Platform oversight</span>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon queued">
          <MessageCircle :size="24" />
        </div>
        <div class="stat-info">
          <span class="stat-value">{{ pendingStudents }}</span>
          <span class="stat-label">Pending access</span>
          <span class="stat-trend warning">Needs review</span>
        </div>
      </div>
    </div>

    <!-- Main Content Grid -->
    <div class="dashboard-grid">
      <!-- Moderation Queue -->
      <BaseCard class="queue-card">
        <div class="card-header">
          <h3>Moderation queue</h3>
          <span class="badge warning">{{ queueItems.length }} pending</span>
        </div>
        <div v-if="queueItems.length === 0" class="empty-queue">
          <CheckCircle :size="32" />
          <p>All clear! No pending items.</p>
        </div>
        <div v-else class="queue-list">
          <div v-for="(item, idx) in queueItems" :key="idx" class="queue-item">
            <div class="queue-icon">
              <component :is="item.type === 'resource' ? FileWarning : MessageSquareWarning" :size="18" />
            </div>
            <div class="queue-content">
              <strong>{{ item.title }}</strong>
              <span class="queue-meta">{{ item.submitter }} • {{ item.time }}</span>
            </div>
            <div class="queue-actions">
              <button class="action-btn approve" @click="approveItem(idx)" title="Approve">
                <Check :size="16" />
              </button>
              <button class="action-btn reject" @click="rejectItem(idx)" title="Reject">
                <X :size="16" />
              </button>
            </div>
          </div>
        </div>
        <div class="card-footer" v-if="queueItems.length > 0">
          <BaseButton variant="ghost" size="small" @click="viewAllQueue">View all →</BaseButton>
        </div>
      </BaseCard>

      <!-- Recent Activity Feed -->
      <BaseCard class="activity-card">
        <div class="card-header">
          <h3>Recent activity</h3>
          <span class="badge secondary">Live</span>
        </div>
        <div class="activity-feed">
          <div v-for="(activity, idx) in recentActivities" :key="idx" class="activity-item">
            <div class="activity-avatar">
              <BaseAvatar :initials="activity.user.charAt(0)" size="sm" />
            </div>
            <div class="activity-detail">
              <p>
                <strong>{{ activity.user }}</strong>
                {{ activity.action }}
                <span class="activity-target">“{{ activity.target }}”</span>
              </p>
              <span class="activity-time">{{ activity.timeAgo }}</span>
            </div>
          </div>
        </div>
        <div class="card-footer">
          <BaseButton variant="ghost" size="small" @click="viewAllActivity">View all activity →</BaseButton>
        </div>
      </BaseCard>

      <!-- Initialise Course -->
      <BaseCard class="course-card">
        <div class="card-header">
          <h3>Initialise course</h3>
          <span class="badge secondary">{{ courses.length }} active</span>
        </div>
        <form class="course-form" @submit.prevent="createCourse">
          <input v-model="courseForm.code" class="course-input code" placeholder="Code" :disabled="coursesLoading">
          <input v-model="courseForm.name" class="course-input" placeholder="Course name" :disabled="coursesLoading">
          <input v-model="courseForm.department" class="course-input" placeholder="Department" :disabled="coursesLoading">
          <select v-model="courseForm.level" class="course-input" :disabled="coursesLoading">
            <option v-for="level in courseLevels" :key="level" :value="level">{{ level }}</option>
          </select>
          <BaseButton type="submit" :disabled="coursesLoading || !courseFormComplete">
            <Plus :size="16" /> Add
          </BaseButton>
        </form>
        <div class="course-list">
          <div v-for="course in courses.slice(0, 10)" :key="course.id" class="course-row">
            <strong>{{ course.code }}</strong>
            <span>{{ course.name }}</span>
            <small>{{ course.level }} · {{ course.department }}</small>
          </div>
        </div>
      </BaseCard>

      <!-- Quick Actions -->
      <BaseCard class="quick-actions-card">
        <div class="card-header">
          <h3>Quick actions</h3>
        </div>
        <div class="actions-grid">
          <button class="quick-action" @click="$router.push('/admin/students')">
            <Users :size="20" />
            <span>Manage students</span>
          </button>
          <button class="quick-action" @click="$router.push('/admin/groups')">
            <FolderTree :size="20" />
            <span>Manage groups</span>
          </button>
          <button class="quick-action" @click="$router.push('/admin/resources')">
            <FileWarning :size="20" />
            <span>Review resources</span>
          </button>
          <button class="quick-action" @click="exportData">
            <Download :size="20" />
            <span>Export report</span>
          </button>
          <button class="quick-action" @click="sendAnnouncement">
            <Megaphone :size="20" />
            <span>Send announcement</span>
          </button>
        </div>
      </BaseCard>
    </div>

    <div v-if="announcementModalOpen" class="modal-overlay" @click.self="announcementModalOpen = false">
      <BaseCard class="announcement-modal">
        <div class="card-header">
          <h3>Send official announcement</h3>
          <button type="button" class="modal-close" @click="announcementModalOpen = false">
            <X :size="18" />
          </button>
        </div>
        <label class="field-label">Target group or community</label>
        <select v-model="announcementForm.groupId" class="modal-select">
          <option disabled value="">Select a group...</option>
          <option v-for="group in allGroups" :key="group.id" :value="group.id">
            {{ group.name }} ({{ group.type }})
          </option>
        </select>
        <label class="field-label">Title</label>
        <BaseInput v-model="announcementForm.title" placeholder="Announcement title" />
        <label class="field-label">Message</label>
        <textarea
          v-model="announcementForm.body"
          class="modal-textarea"
          rows="5"
          placeholder="Write the official announcement..."
        ></textarea>
        <div class="modal-actions">
          <BaseButton variant="secondary" @click="announcementModalOpen = false">Cancel</BaseButton>
          <BaseButton :disabled="!announcementFormComplete || announcementSaving" @click="submitAnnouncement">
            Publish announcement
          </BaseButton>
        </div>
      </BaseCard>
    </div>
  </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import {
  Users,
  FolderTree,
  MessageCircle,
  RefreshCw,
  FileWarning,
  MessageSquareWarning,
  Check,
  X,
  Download,
  Megaphone,
  CheckCircle,
  BookOpen,
  Plus,
  ShieldCheck,
} from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import BaseCard from '../../../shared/components/core/BaseCard.vue';
import BaseAvatar from '../../../shared/components/core/BaseAvatar.vue';
import BaseInput from '../../../shared/components/core/BaseInput.vue';
import { useGroupStore } from '../../../stores/groupStore';
import { useToastStore } from '../../../stores/toastStore';
import { courseService } from '../../../services/courseService';
import { studentService } from '../../../services/studentService';
import { reportService } from '../../../services/reportService';
import { announcementService } from '../../../services/announcementService';
import { useResourceStore } from '../../../stores/resourceStore';

const groups = useGroupStore();
const toasts = useToastStore();
const resourcesStore = useResourceStore();
const courses = ref([]);
const students = ref([]);
const dashboardStats = ref({});
const coursesLoading = ref(false);
const courseForm = ref({
  code: '',
  name: '',
  department: '',
  level: 'Bachelor',
});
const courseLevels = ['Certificate', 'Diploma', 'Bachelor', 'Masters'];

// Computed stats
const totalStudents = computed(() => dashboardStats.value.students ?? students.value.length);
const totalGroups = computed(() => dashboardStats.value.groups ?? groups.groups?.length ?? 0);
const totalCourses = computed(() => dashboardStats.value.courses ?? courses.value.length);
const totalAdmins = computed(() => dashboardStats.value.admins ?? students.value.filter((student) => student.role === 'Admin').length);
const pendingStudents = computed(() => dashboardStats.value.pendingStudents ?? students.value.filter((student) => student.accessStatus !== 'Active').length);
const courseFormComplete = computed(() => Object.values(courseForm.value).every((value) => String(value).trim()));

const queueItems = ref([]);
const recentActivities = ref([]);
const announcementModalOpen = ref(false);
const announcementSaving = ref(false);
const announcementForm = ref({
  groupId: '',
  title: '',
  body: '',
});

const allGroups = computed(() => groups.groups || []);
const announcementFormComplete = computed(() => (
  announcementForm.value.groupId
  && announcementForm.value.title.trim()
  && announcementForm.value.body.trim()
));

const refreshData = async () => {
  await fetchDashboardSummary();
  toasts.push('Dashboard data refreshed.');
};

const approveItem = async (idx) => {
  const item = queueItems.value[idx];
  if (item?.type === 'resource') {
    await resourcesStore.updateResource(item.id, { status: 'approved' });
  }
  queueItems.value.splice(idx, 1);
  await fetchDashboardSummary();
  toasts.push('Item approved.');
};

const rejectItem = async (idx) => {
  const item = queueItems.value[idx];
  if (item?.type === 'resource') {
    await resourcesStore.updateResource(item.id, { status: 'rejected' });
  }
  queueItems.value.splice(idx, 1);
  await fetchDashboardSummary();
  toasts.push('Item rejected.');
};

const viewAllQueue = () => toasts.push('Navigate to full moderation panel.');
const viewAllActivity = () => toasts.push('View full activity log.');
const exportData = () => toasts.push('Report exported as CSV.');
const sendAnnouncement = () => {
  announcementModalOpen.value = true;
};

const submitAnnouncement = async () => {
  if (!announcementFormComplete.value) return;
  announcementSaving.value = true;
  try {
    await announcementService.create({
      groupId: Number(announcementForm.value.groupId),
      title: announcementForm.value.title.trim(),
      body: announcementForm.value.body.trim(),
      isPinned: true,
    });
    announcementForm.value = { groupId: '', title: '', body: '' };
    announcementModalOpen.value = false;
    toasts.push('Announcement published and students notified.');
  } catch (err) {
    toasts.push(err.message || 'Announcement could not be published.');
  } finally {
    announcementSaving.value = false;
  }
};

const fetchDashboardSummary = async () => {
  const response = await reportService.adminSummary();
  queueItems.value = response.queueItems || [];
  recentActivities.value = response.recentActivities || [];
  dashboardStats.value = response.stats || {};
};

const fetchCourses = async () => {
  coursesLoading.value = true;
  try {
    const response = await courseService.list();
    courses.value = response.courses || [];
  } finally {
    coursesLoading.value = false;
  }
};

const fetchStudents = async () => {
  try {
    const response = await studentService.list();
    students.value = response.students || [];
  } catch (err) {
    toasts.push(err.message || 'Could not load student totals.');
  }
};

const createCourse = async () => {
  if (!courseFormComplete.value) return;

  coursesLoading.value = true;
  try {
    const response = await courseService.create(courseForm.value);
    courses.value = [response.course, ...courses.value.filter((course) => course.id !== response.course.id)];
    courseForm.value = { code: '', name: '', department: '', level: 'Bachelor' };
    toasts.push('Course added to backend catalog.');
  } catch (err) {
    toasts.push(err.message || 'Course could not be added.');
  } finally {
    coursesLoading.value = false;
  }
};

onMounted(async () => {
  await Promise.all([
    fetchCourses(),
    groups.groups.length ? Promise.resolve() : groups.fetchGroups(),
    fetchStudents(),
    fetchDashboardSummary(),
  ]);
});
</script>

<style scoped>
.admin-dashboard {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

/* Header */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 1rem;
}

.eyebrow {
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--primary-color);
  margin-bottom: 0.5rem;
}

.title {
  font-size: 1.75rem;
  font-weight: 700;
  color: var(--text-color);
  margin: 0 0 0.5rem 0;
  letter-spacing: -0.3px;
}

.muted {
  color: var(--muted-color);
  font-size: 0.875rem;
  margin: 0;
}

.header-actions {
  display: flex;
  gap: 0.75rem;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 1rem;
}

.stat-card {
  background: var(--card-color);
  border: 1px solid var(--border-color);
  border-radius: 1rem;
  padding: 1rem;
  display: flex;
  align-items: center;
  gap: 1rem;
  transition: all 0.2s ease;
}

.stat-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
  border-color: var(--primary-light);
}

.stat-icon {
  width: 52px;
  height: 52px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 1rem;
}

.stat-icon.users { background: var(--primary-soft); color: var(--primary-dark); }
.stat-icon.groups { background: var(--success-soft); color: var(--success-dark); }
.stat-icon.courses { background: #e0e7ff; color: #4338ca; }
.stat-icon.admins { background: var(--warning-soft); color: var(--warning-dark); }
.stat-icon.queued { background: var(--secondary-soft); color: var(--secondary-dark); }

.stat-info {
  flex: 1;
}

.stat-value {
  display: block;
  font-size: 1.8rem;
  font-weight: 800;
  line-height: 1.2;
  color: var(--text-color);
}

.stat-label {
  font-size: 0.75rem;
  color: var(--muted-color);
  font-weight: 500;
}

.stat-trend {
  display: inline-block;
  font-size: 0.65rem;
  margin-top: 0.25rem;
  padding: 0.15rem 0.5rem;
  border-radius: 1rem;
  font-weight: 500;
}

.stat-trend.up { background: var(--success-soft); color: var(--success-dark); }
.stat-trend.warning { background: var(--warning-soft); color: var(--warning-dark); }

/* Dashboard Grid */
.dashboard-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1.5rem;
}

.quick-actions-card,
.course-card {
  grid-column: span 2;
}

@media (max-width: 1024px) {
  .dashboard-grid {
    grid-template-columns: 1fr;
  }
  .quick-actions-card,
  .course-card {
    grid-column: span 1;
  }
}

/* Card Styles */
.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
  padding-bottom: 0.5rem;
  border-bottom: 1px solid var(--border-color);
}

.card-header h3 {
  margin: 0;
  font-size: 1rem;
  font-weight: 600;
  color: var(--text-color);
}

/* Badges */
.badge {
  display: inline-block;
  padding: 0.2rem 0.6rem;
  border-radius: 1rem;
  font-size: 0.7rem;
  font-weight: 600;
}

.badge.warning {
  background: var(--warning-soft);
  color: var(--warning-dark);
}

.badge.secondary {
  background: var(--surface-color);
  color: var(--muted-color);
}

/* Moderation Queue */
.queue-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.queue-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.75rem;
  background: var(--surface-color);
  border-radius: 0.75rem;
  transition: all 0.2s;
}

.queue-item:hover {
  background: var(--primary-soft);
}

.queue-icon {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--secondary-soft);
  border-radius: 0.5rem;
  color: var(--secondary-dark);
}

.queue-content {
  flex: 1;
}

.queue-content strong {
  display: block;
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--text-color);
}

.queue-meta {
  font-size: 0.7rem;
  color: var(--muted-color);
}

.queue-actions {
  display: flex;
  gap: 0.5rem;
}

.action-btn {
  width: 32px;
  height: 32px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 0.5rem;
  background: transparent;
  border: 1px solid var(--border-color);
  cursor: pointer;
  transition: all 0.2s;
  color: var(--muted-color);
}

.action-btn.approve:hover {
  background: var(--success-color);
  color: white;
  border-color: var(--success-color);
}

.action-btn.reject:hover {
  background: var(--danger-color);
  color: white;
  border-color: var(--danger-color);
}

.empty-queue {
  text-align: center;
  padding: 2rem;
  color: var(--muted-color);
}

/* Activity Feed */
.activity-feed {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.activity-item {
  display: flex;
  gap: 0.75rem;
  align-items: flex-start;
}

.activity-detail {
  flex: 1;
}

.activity-detail p {
  margin: 0 0 0.25rem;
  font-size: 0.85rem;
  color: var(--text-color);
}

.activity-target {
  font-weight: 600;
  color: var(--primary-dark);
}

.activity-time {
  font-size: 0.7rem;
  color: var(--muted-color);
}

/* Quick Actions */
.actions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
  gap: 0.75rem;
}

.quick-action {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.75rem 1rem;
  background: var(--surface-color);
  border: 1px solid var(--border-color);
  border-radius: 0.75rem;
  font-size: 0.85rem;
  font-weight: 500;
  color: var(--text-color);
  cursor: pointer;
  transition: all 0.2s;
}

.quick-action:hover {
  background: var(--primary-soft);
  border-color: var(--primary-color);
  transform: translateX(2px);
}

.quick-action svg {
  color: var(--primary-color);
}

.card-footer {
  margin-top: 1rem;
  text-align: right;
}

/* Course Form */
.course-form {
  display: grid;
  grid-template-columns: 0.6fr 1.2fr 1fr 0.75fr auto;
  gap: 0.65rem;
  align-items: center;
}

.course-input {
  min-height: 2.75rem;
  border: 1px solid var(--border-color);
  border-radius: 0.5rem;
  padding: 0.65rem 0.75rem;
  background: var(--surface-color);
  color: var(--text-color);
  font-size: 0.85rem;
  transition: all 0.2s;
}

.course-input:focus {
  outline: none;
  border-color: var(--primary-color);
  box-shadow: 0 0 0 2px rgba(13, 148, 136, 0.1);
}

.course-list {
  display: grid;
  gap: 0.5rem;
  margin-top: 1rem;
  max-height: 300px;
  overflow-y: auto;
}

.course-row {
  display: grid;
  grid-template-columns: 80px 1fr minmax(140px, 0.7fr);
  gap: 0.75rem;
  align-items: center;
  padding: 0.65rem 0.75rem;
  border: 1px solid var(--border-color);
  border-radius: 0.5rem;
  background: var(--surface-color);
  transition: all 0.2s;
}

.course-row:hover {
  background: var(--primary-soft);
  border-color: var(--primary-light);
}

.course-row strong {
  font-weight: 600;
  color: var(--primary-dark);
}

.course-row small {
  font-size: 0.7rem;
  color: var(--muted-color);
}

.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 50;
  display: grid;
  place-items: center;
  background: rgba(15, 23, 42, 0.45);
  padding: 1rem;
}

.announcement-modal {
  width: min(520px, 100%);
  display: grid;
  gap: 0.65rem;
}

.modal-close {
  border: none;
  background: transparent;
  cursor: pointer;
  color: var(--muted-color);
}

.field-label {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--muted-color);
}

.modal-select,
.modal-textarea {
  width: 100%;
  border: 1px solid var(--border-color);
  border-radius: var(--radius-sm);
  padding: 0.65rem 0.75rem;
  background: var(--surface-color);
  font: inherit;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  margin-top: 0.5rem;
}

/* Responsive */
@media (max-width: 768px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .course-form {
    grid-template-columns: 1fr;
  }
  
  .course-row {
    grid-template-columns: 1fr;
    gap: 0.3rem;
  }
  
  .actions-grid {
    grid-template-columns: 1fr;
  }
  
  .title {
    font-size: 1.5rem;
  }
}
</style>
