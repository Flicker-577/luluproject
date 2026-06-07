<template>
  <div class="admin-groups-page">
    <!-- Page Header -->
    <div class="page-header">
      <div>
        <div class="header-badge">Group Management</div>
        <h1 class="page-title">Course-based class spaces</h1>
        <p class="page-description">Create courses, generate class groups, and auto-sort students by course and study year.</p>
      </div>
      <BaseButton variant="primary" icon="Plus" @click="openGroupCreator">
        Create Class Group
      </BaseButton>
    </div>

    <!-- Stats Row -->
    <div class="stats-row">
      <div class="stat-chip">
        <Users :size="16" />
        <span class="stat-value">{{ classGroups.length }}</span>
        <span class="stat-label">Total Groups</span>
      </div>
      <div class="stat-chip">
        <BookOpen :size="16" />
        <span class="stat-value">{{ courses.length }}</span>
        <span class="stat-label">Courses</span>
      </div>
      <div class="stat-chip">
        <UserCheck :size="16" />
        <span class="stat-value">{{ totalStudents }}</span>
        <span class="stat-label">Assigned Students</span>
      </div>
    </div>

    <!-- Search and Filter Bar -->
    <div class="search-filter-bar">
      <div class="search-wrapper">
        <Search :size="18" class="search-icon" />
        <input 
          v-model="searchQuery" 
          type="text" 
          placeholder="Search by group name, course, code, or year..." 
          class="search-input"
        />
        <button v-if="searchQuery" class="clear-search" @click="searchQuery = ''">
          <X :size="14" />
        </button>
      </div>
      
      <div class="filter-group">
        <select v-model="sortBy" class="filter-select">
          <option value="name">Sort by Name</option>
          <option value="members">Sort by Members</option>
          <option value="course">Sort by Course</option>
          <option value="year">Sort by Year</option>
          <option value="code">Sort by Code</option>
        </select>
      </div>
    </div>

    <!-- Groups Table -->
    <div class="table-wrapper">
      <table class="groups-table">
        <thead>
          <tr>
            <th class="col-code">Code</th>
            <th class="col-name">Group Name</th>
            <th class="col-course">Course</th>
            <th class="col-level">Level</th>
            <th class="col-year">Year</th>
            <th class="col-members">Members</th>
            <th class="col-actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="group in paginatedGroups" :key="group.id">
            <td class="col-code">
              <span class="group-code">{{ group.code || '—' }}</span>
            </td>
            <td class="col-name">
              <div class="group-name-cell">
                <div class="group-icon">
                  <Users :size="16" />
                </div>
                <div class="group-info">
                  <strong>{{ group.name }}</strong>
                  <span class="group-description">{{ truncateDescription(group.description) }}</span>
                </div>
              </div>
            </td>
            <td class="col-course">
              <span class="course-name">{{ group.courseName || '—' }}</span>
            </td>
            <td class="col-level">
              <span class="level-badge" :class="getLevelClass(group.courseLevel)">
                {{ group.courseLevel || '—' }}
              </span>
            </td>
            <td class="col-year">
              <span class="year-badge">Year {{ group.studyYear || '—' }}</span>
            </td>
            <td class="col-members">
              <button class="members-link" @click="openMembersModal(group)">
                <Users :size="14" />
                <span>{{ group.members?.length || 0 }} students</span>
              </button>
            </td>
            <td class="col-actions">
              <div class="actions-cell">
                <button class="action-icon" @click="openGroupEditor(group)" title="Edit">
                  <Edit :size="16" />
                </button>
                <button class="action-icon danger" @click="deleteGroup(group)" title="Delete">
                  <Trash2 :size="16" />
                </button>
              </div>
            </td>
          </tr>
          
          <tr v-if="filteredGroups.length === 0">
            <td colspan="7" class="empty-row">
              <div class="empty-state">
                <FolderOpen :size="48" class="empty-icon" />
                <h4>No class groups found</h4>
                <p>Try adjusting your search or create a new group</p>
                <BaseButton variant="primary" size="small" @click="openGroupCreator">
                  Create Group
                </BaseButton>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="filteredGroups.length > 0" class="pagination">
      <button 
        class="pagination-btn" 
        :disabled="currentPage === 1" 
        @click="currentPage--"
      >
        Previous
      </button>
      <div class="pagination-info">
        Page {{ currentPage }} of {{ totalPages }}
        <span class="total-count">({{ filteredGroups.length }} groups)</span>
      </div>
      <button 
        class="pagination-btn" 
        :disabled="currentPage === totalPages" 
        @click="currentPage++"
      >
        Next
      </button>
    </div>

    <!-- Create Group Modal -->
    <Teleport to="body">
      <div v-if="groupCreatorOpen" class="modal-overlay" @click.self="closeGroupCreator">
        <div class="modal-container">
          <div class="modal-header">
            <div>
              <div class="modal-eyebrow">Create Class Group</div>
              <h2 class="modal-title">New class group</h2>
            </div>
            <button class="modal-close" @click="closeGroupCreator">
              <X :size="20" />
            </button>
          </div>
          
          <div class="modal-body">
            <template v-if="canCreateGroup">
              <form @submit.prevent="submitGroup" class="modal-form">
                <div class="form-grid">
                  <div class="form-group full-width">
                    <label class="form-label required">Course</label>
                    <select v-model="form.courseId" class="form-control" required>
                      <option value="" disabled>Select course</option>
                      <option v-for="course in courses" :key="course.id" :value="course.id">
                        {{ course.name }} - {{ course.level }}
                      </option>
                    </select>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label required">Study Year</label>
                    <select v-model.number="form.studyYear" class="form-control" required>
                      <option value="" disabled>Select year</option>
                      <option v-for="year in studyYears" :key="year" :value="year">Year {{ year }}</option>
                    </select>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Group Code</label>
                    <input v-model="form.code" type="text" class="form-control" placeholder="e.g., CS101-A" />
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Group Name</label>
                    <input v-model="form.name" type="text" class="form-control" placeholder="Optional" />
                  </div>
                  
                  <div class="form-group full-width">
                    <label class="form-label">Description</label>
                    <textarea v-model="form.description" class="form-control" rows="3" placeholder="Group description (optional)"></textarea>
                  </div>
                </div>
                
                <div class="modal-footer">
                  <BaseButton type="button" variant="secondary" @click="closeGroupCreator">
                    Cancel
                  </BaseButton>
                  <BaseButton type="submit" variant="primary" :loading="submitting">
                    Create Group
                  </BaseButton>
                </div>
              </form>
            </template>
            <template v-else>
              <div class="empty-state">
                <BookOpen :size="48" class="empty-icon" />
                <h4>No courses available</h4>
                <p>Create a course first to generate class groups</p>
                <BaseButton variant="primary" @click="goToCourses">
                  Create Course
                </BaseButton>
              </div>
            </template>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Edit Group Modal -->
    <Teleport to="body">
      <div v-if="groupModalOpen && editGroup" class="modal-overlay" @click.self="closeGroupEditor">
        <div class="modal-container">
          <div class="modal-header">
            <div>
              <div class="modal-eyebrow">Edit Class Group</div>
              <h2 class="modal-title">{{ editGroup.name }}</h2>
            </div>
            <button class="modal-close" @click="closeGroupEditor">
              <X :size="20" />
            </button>
          </div>
          
          <div class="modal-body">
            <form @submit.prevent="submitGroupUpdate" class="modal-form">
              <div class="form-grid">
                <div class="form-group full-width">
                  <label class="form-label required">Course</label>
                  <select v-model="editForm.courseId" class="form-control" required>
                    <option value="" disabled>Select course</option>
                    <option v-for="course in courses" :key="course.id" :value="course.id">
                      {{ course.name }} - {{ course.level }}
                    </option>
                  </select>
                </div>
                
                <div class="form-group">
                  <label class="form-label required">Study Year</label>
                  <select v-model.number="editForm.studyYear" class="form-control" required>
                    <option value="" disabled>Select year</option>
                    <option v-for="year in studyYears" :key="year" :value="year">Year {{ year }}</option>
                  </select>
                </div>
                
                <div class="form-group">
                  <label class="form-label required">Group Code</label>
                  <input v-model="editForm.code" type="text" class="form-control" required />
                </div>
                
                <div class="form-group">
                  <label class="form-label">Group Name</label>
                  <input v-model="editForm.name" type="text" class="form-control" />
                </div>
                
                <div class="form-group full-width">
                  <label class="form-label">Description</label>
                  <textarea v-model="editForm.description" class="form-control" rows="3"></textarea>
                </div>
              </div>
              
              <div class="modal-footer">
                <BaseButton type="button" variant="secondary" @click="closeGroupEditor">
                  Cancel
                </BaseButton>
                <BaseButton type="submit" variant="primary" :loading="submitting">
                  Save Changes
                </BaseButton>
              </div>
            </form>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Members Modal -->
    <Teleport to="body">
      <div v-if="membersModalOpen && selectedGroup" class="modal-overlay" @click.self="closeMembersModal">
        <div class="modal-container large">
          <div class="modal-header">
            <div>
              <div class="modal-eyebrow">Group Members</div>
              <h2 class="modal-title">{{ selectedGroup.name }}</h2>
            </div>
            <button class="modal-close" @click="closeMembersModal">
              <X :size="20" />
            </button>
          </div>
          
          <div class="modal-body">
            <!-- Group Info Header -->
            <div class="group-hero">
              <div class="hero-info">
                <span class="badge" :class="getLevelClass(selectedGroup.courseLevel)">
                  {{ selectedGroup.courseLevel }}
                </span>
                <span class="badge year">Year {{ selectedGroup.studyYear }}</span>
                <p class="hero-course">{{ selectedGroup.courseName }}</p>
              </div>
              <div class="hero-stat">
                <strong>{{ selectedMembers.length }}</strong>
                <span>students</span>
              </div>
            </div>

            <!-- Members List -->
            <div class="members-list">
              <div v-for="member in selectedMembers" :key="member.id" class="member-row">
                <div class="member-avatar">
                  <span>{{ getInitials(member.name) }}</span>
                </div>
                <div class="member-info">
                  <strong>{{ member.name }}</strong>
                  <span>{{ member.email }}</span>
                  <small>{{ member.course || 'No course' }} / {{ member.year || member.classGroup || 'No class' }}</small>
                </div>
                <span class="role-badge">{{ member.role || 'Student' }}</span>
              </div>

              <div v-if="selectedMembers.length === 0" class="empty-members">
                <Users :size="40" />
                <p>No students assigned to this group yet.</p>
                <small>Students will be automatically assigned when they register with matching course and year.</small>
              </div>
            </div>
          </div>
          
          <div class="modal-footer">
            <BaseButton type="button" variant="secondary" @click="closeMembersModal">
              Close
            </BaseButton>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { BookOpen, Edit, FolderOpen, Plus, Search, Trash2, UserCheck, Users, X } from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import { useGroupStore } from '../../../stores/groupStore';
import { useToastStore } from '../../../stores/toastStore';
import { courseService } from '../../../services/courseService';

const router = useRouter();
const groupsStore = useGroupStore();
const toasts = useToastStore();

// Data
const courses = ref([]);
const submitting = ref(false);
const searchQuery = ref('');
const sortBy = ref('name');
const membersModalOpen = ref(false);
const groupCreatorOpen = ref(false);
const groupModalOpen = ref(false);
const selectedGroup = ref(null);
const editGroup = ref(null);
const currentPage = ref(1);
const itemsPerPage = 10;
const studyYears = [1, 2, 3, 4];

// Form data
const form = ref({
  courseId: '',
  studyYear: '',
  name: '',
  code: '',
  description: '',
});

const editForm = ref({
  courseId: '',
  studyYear: '',
  name: '',
  code: '',
  description: '',
});

// Computed
const canCreateGroup = computed(() => courses.value.length > 0);
const classGroups = computed(() => groupsStore.classGroups || []);
const totalStudents = computed(() => classGroups.value.reduce((sum, group) => sum + (group.members?.length || 0), 0));

const selectedMembers = computed(() => {
  if (!selectedGroup.value) return [];
  return (selectedGroup.value.members || []).map((member) => ({
    id: member.id,
    name: member.name,
    email: member.email,
    course: member.course,
    year: member.year,
    classGroup: member.classGroup,
    role: member.role,
  }));
});

const filteredGroups = computed(() => {
  let filtered = [...classGroups.value];
  const query = searchQuery.value.trim().toLowerCase();

  if (query) {
    filtered = filtered.filter((group) => {
      return [
        group.name,
        group.code,
        group.description,
        group.courseName,
        group.courseLevel,
        group.studyYear ? `year ${group.studyYear}` : '',
      ].some((value) => String(value || '').toLowerCase().includes(query));
    });
  }

  const sorters = {
    name: (a, b) => (a.name || '').localeCompare(b.name || ''),
    members: (a, b) => (b.members?.length || 0) - (a.members?.length || 0),
    course: (a, b) => (a.courseName || '').localeCompare(b.courseName || ''),
    year: (a, b) => (a.studyYear || 0) - (b.studyYear || 0),
    code: (a, b) => (a.code || '').localeCompare(b.code || ''),
  };

  return filtered.sort(sorters[sortBy.value] || sorters.name);
});

const totalPages = computed(() => Math.ceil(filteredGroups.value.length / itemsPerPage));

const paginatedGroups = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage;
  const end = start + itemsPerPage;
  return filteredGroups.value.slice(start, end);
});

// Reset pagination on filter change
const resetPagination = () => {
  currentPage.value = 1;
};

watch([searchQuery, sortBy], resetPagination);

// Helper methods
const getInitials = (name) => {
  if (!name) return 'ST';
  return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
};

const getLevelClass = (level) => {
  const classes = {
    Certificate: 'level-certificate',
    Diploma: 'level-diploma',
    Bachelor: 'level-bachelor',
    Masters: 'level-masters',
    PhD: 'level-phd',
  };
  return classes[level] || 'level-default';
};

const truncateDescription = (description) => {
  if (!description) return '';
  if (description.length > 60) return description.substring(0, 60) + '...';
  return description;
};

// API methods
const fetchCourses = async () => {
  try {
    const response = await courseService.list();
    courses.value = response.courses || [];
  } catch (err) {
    toasts.push(err.message || 'Could not load courses.');
  }
};

const resetGroupForm = () => {
  form.value = { courseId: '', studyYear: '', name: '', code: '', description: '' };
};

const resetEditForm = () => {
  editGroup.value = null;
  editForm.value = { courseId: '', studyYear: '', name: '', code: '', description: '' };
};

const openGroupCreator = () => {
  resetGroupForm();
  groupCreatorOpen.value = true;
};

const closeGroupCreator = () => {
  groupCreatorOpen.value = false;
  resetGroupForm();
};

const submitGroup = async () => {
  if (!form.value.courseId || !form.value.studyYear) {
    toasts.push('Please select a course and study year.');
    return;
  }

  submitting.value = true;
  try {
    const response = await groupsStore.createClassGroup({
      courseId: form.value.courseId,
      studyYear: form.value.studyYear,
      name: form.value.name,
      code: form.value.code,
      description: form.value.description,
    });
    toasts.push(`Group "${response.group.name}" created with ${response.assignedStudents} student(s).`);
    closeGroupCreator();
  } catch (err) {
    toasts.push(err.message || 'Group could not be created.');
  } finally {
    submitting.value = false;
  }
};

const openMembersModal = (group) => {
  selectedGroup.value = group;
  membersModalOpen.value = true;
};

const closeMembersModal = () => {
  selectedGroup.value = null;
  membersModalOpen.value = false;
};

const openGroupEditor = (group) => {
  editGroup.value = group;
  editForm.value = {
    courseId: group.courseId || '',
    studyYear: group.studyYear || '',
    name: group.name || '',
    code: group.code || '',
    description: group.description || '',
  };
  groupModalOpen.value = true;
};

const closeGroupEditor = () => {
  resetEditForm();
  groupModalOpen.value = false;
};

const submitGroupUpdate = async () => {
  if (!editGroup.value) return;
  if (!editForm.value.courseId || !editForm.value.studyYear || !editForm.value.code.trim()) {
    toasts.push('Course, year and code are required for group updates.');
    return;
  }

  submitting.value = true;
  try {
    const response = await groupsStore.updateClassGroup(editGroup.value.id, {
      courseId: editForm.value.courseId,
      studyYear: editForm.value.studyYear,
      name: editForm.value.name,
      code: editForm.value.code,
      description: editForm.value.description,
    });
    toasts.push(`Group "${response.group.name}" updated successfully.`);
    closeGroupEditor();
  } catch (err) {
    toasts.push(err.message || 'Could not update group.');
  } finally {
    submitting.value = false;
  }
};

const deleteGroup = async (group) => {
  if (!confirm(`Delete group "${group.name}"? This action cannot be undone.`)) return;

  try {
    await groupsStore.deleteClassGroup(group.id);
    if (selectedGroup.value?.id === group.id) closeMembersModal();
    toasts.push(`Group "${group.name}" deleted.`);
  } catch (err) {
    toasts.push(err.message || 'Could not delete group.');
  }
};

const goToCourses = () => router.push('/admin/courses');

onMounted(async () => {
  await fetchCourses();
  await groupsStore.fetchGroups();
});
</script>

<style scoped>
.admin-groups-page {
  padding: 0;
}

/* Page Header */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 24px;
  flex-wrap: wrap;
  gap: 16px;
}

.header-badge {
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--primary-color);
  margin-bottom: 8px;
}

.page-title {
  font-size: 28px;
  font-weight: 700;
  color: var(--text-color);
  margin: 0 0 8px 0;
  letter-spacing: -0.3px;
}

.page-description {
  font-size: 14px;
  color: var(--muted-color);
  margin: 0;
}

/* Stats Row */
.stats-row {
  display: flex;
  gap: 12px;
  margin-bottom: 24px;
  flex-wrap: wrap;
}

.stat-chip {
  background: var(--surface-color);
  border: 1px solid var(--border-color);
  border-radius: 40px;
  padding: 8px 16px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.stat-chip .stat-value {
  font-size: 20px;
  font-weight: 700;
  color: var(--text-color);
}

.stat-chip .stat-label {
  font-size: 13px;
  color: var(--muted-color);
}

/* Search and Filter Bar */
.search-filter-bar {
  display: flex;
  gap: 16px;
  margin-bottom: 24px;
  flex-wrap: wrap;
}

.search-wrapper {
  flex: 1;
  position: relative;
  max-width: 350px;
}

.search-icon {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--muted-color);
}

.search-input {
  width: 100%;
  height: 44px;
  padding: 0 40px 0 42px;
  border: 1px solid var(--border-color);
  border-radius: 12px;
  font-size: 14px;
  background: var(--card-color);
  color: var(--text-color);
  transition: all 0.2s;
}

.search-input:focus {
  outline: none;
  border-color: var(--primary-color);
  box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.1);
}

.clear-search {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: var(--muted-color);
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
}

.clear-search:hover {
  color: var(--danger-color);
}

.filter-group {
  display: flex;
  gap: 12px;
}

.filter-select {
  height: 44px;
  padding: 0 32px 0 16px;
  border: 1px solid var(--border-color);
  border-radius: 12px;
  font-size: 14px;
  background: var(--card-color);
  color: var(--text-color);
  cursor: pointer;
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 12px center;
}

.filter-select:focus {
  outline: none;
  border-color: var(--primary-color);
}

/* Table Wrapper */
.table-wrapper {
  overflow-x: auto;
  border-radius: 1rem;
  border: 1px solid var(--border-color);
  background: var(--card-color);
  box-shadow: var(--shadow-sm);
}

.groups-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
  min-width: 800px;
}

.groups-table th,
.groups-table td {
  padding: 1rem 1rem;
  text-align: left;
  border-bottom: 1px solid var(--border-color);
  vertical-align: middle;
}

.groups-table th {
  background: var(--surface-color);
  font-weight: 600;
  color: var(--text-color);
  white-space: nowrap;
}

.groups-table tr:last-child td {
  border-bottom: none;
}

/* Column Widths */
.col-code { width: 10%; }
.col-name { width: 30%; }
.col-course { width: 20%; }
.col-level { width: 10%; }
.col-year { width: 10%; }
.col-members { width: 10%; }
.col-actions { width: 10%; }

/* Group Code */
.group-code {
  font-family: monospace;
  font-weight: 600;
  color: var(--primary-color);
  background: var(--primary-soft);
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 12px;
}

/* Group Name Cell */
.group-name-cell {
  display: flex;
  align-items: center;
  gap: 12px;
}

.group-icon {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--primary-soft);
  border-radius: 10px;
  color: var(--primary-dark);
  flex-shrink: 0;
}

.group-info {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.group-info strong {
  font-weight: 600;
  color: var(--text-color);
}

.group-description {
  font-size: 0.7rem;
  color: var(--muted-color);
}

/* Course Name */
.course-name {
  color: var(--text-color);
}

/* Level Badge */
.level-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
}

.level-badge.level-certificate { background: #e0e7ff; color: #4338ca; }
.level-badge.level-diploma { background: #fce7f3; color: #be185d; }
.level-badge.level-bachelor { background: #dcfce7; color: #15803d; }
.level-badge.level-masters { background: #fed7aa; color: #c2410c; }
.level-badge.level-phd { background: #e9d5ff; color: #6b21a5; }
.level-badge.level-default { background: var(--primary-soft); color: var(--primary-dark); }

/* Year Badge */
.year-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
  background: var(--surface-color);
  color: var(--muted-color);
}

/* Members Link */
.members-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: none;
  border: none;
  color: var(--primary-color);
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
  padding: 4px 8px;
  border-radius: 6px;
  transition: all 0.2s;
}

.members-link:hover {
  background: var(--primary-soft);
}

/* Actions Cell */
.actions-cell {
  display: flex;
  gap: 8px;
}

.action-icon {
  width: 32px;
  height: 32px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  background: transparent;
  border: 1px solid var(--border-color);
  color: var(--muted-color);
  cursor: pointer;
  transition: all 0.2s ease;
}

.action-icon:hover {
  background: var(--primary-color);
  color: white;
  border-color: var(--primary-color);
}

.action-icon.danger:hover {
  background: var(--danger-color);
  color: white;
  border-color: var(--danger-color);
}

/* Empty Row */
.empty-row td {
  padding: 60px 20px;
}

.empty-state {
  text-align: center;
}

.empty-icon {
  color: var(--muted-color);
  margin-bottom: 16px;
}

.empty-state h4 {
  font-size: 18px;
  font-weight: 600;
  color: var(--text-color);
  margin: 0 0 8px 0;
}

.empty-state p {
  font-size: 14px;
  color: var(--muted-color);
  margin: 0 0 20px 0;
}

/* Pagination */
.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 16px;
  padding: 20px 0;
  margin-top: 20px;
}

.pagination-btn {
  padding: 8px 20px;
  border: 1px solid var(--border-color);
  border-radius: 8px;
  background: var(--card-color);
  color: var(--text-color);
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
}

.pagination-btn:hover:not(:disabled) {
  border-color: var(--primary-color);
  color: var(--primary-color);
}

.pagination-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.pagination-info {
  font-size: 14px;
  color: var(--muted-color);
}

.total-count {
  font-size: 12px;
  margin-left: 4px;
}

/* Modal Styles */
.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 0, 0, 0.6);
  backdrop-filter: blur(4px);
}

.modal-container {
  width: 90%;
  max-width: 600px;
  max-height: 85vh;
  background: var(--card-color);
  border-radius: 20px;
  overflow: hidden;
  box-shadow: var(--shadow-lg);
}

.modal-container.large {
  max-width: 700px;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 24px 24px 16px;
  border-bottom: 1px solid var(--border-color);
}

.modal-eyebrow {
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--primary-color);
  margin-bottom: 4px;
}

.modal-title {
  font-size: 20px;
  font-weight: 600;
  color: var(--text-color);
  margin: 0;
}

.modal-close {
  background: none;
  border: none;
  color: var(--muted-color);
  cursor: pointer;
  padding: 8px;
  border-radius: 8px;
  transition: all 0.2s;
}

.modal-close:hover {
  background: var(--surface-color);
  color: var(--danger-color);
}

.modal-body {
  padding: 24px;
  overflow-y: auto;
  max-height: calc(85vh - 80px);
}

.modal-form {
  display: flex;
  flex-direction: column;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 20px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-group.full-width {
  grid-column: span 2;
}

.form-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-color);
}

.form-label.required::after {
  content: '*';
  color: var(--danger-color);
  margin-left: 4px;
}

.form-control {
  height: 44px;
  padding: 0 14px;
  border: 1px solid var(--border-color);
  border-radius: 10px;
  font-size: 14px;
  background: var(--card-color);
  color: var(--text-color);
  transition: all 0.2s;
}

.form-control:focus {
  outline: none;
  border-color: var(--primary-color);
  box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.1);
}

textarea.form-control {
  height: auto;
  padding: 12px 14px;
  resize: vertical;
}

select.form-control {
  cursor: pointer;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  padding: 16px 24px 24px;
  border-top: 1px solid var(--border-color);
}

/* Group Hero (Members Modal) */
.group-hero {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  background: var(--surface-color);
  border-radius: 12px;
  margin-bottom: 20px;
}

.hero-info {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.hero-info .badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
  width: fit-content;
}

.hero-info .badge.year {
  background: var(--surface-color);
  color: var(--muted-color);
  border: 1px solid var(--border-color);
}

.hero-course {
  margin: 0;
  font-size: 14px;
  font-weight: 500;
  color: var(--text-color);
}

.hero-stat {
  text-align: center;
  min-width: 80px;
  padding: 12px;
  background: var(--card-color);
  border-radius: 12px;
  border: 1px solid var(--border-color);
}

.hero-stat strong {
  display: block;
  font-size: 28px;
  font-weight: 700;
  color: var(--primary-color);
  line-height: 1;
}

.hero-stat span {
  font-size: 11px;
  color: var(--muted-color);
}

/* Members List */
.members-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.member-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  border: 1px solid var(--border-color);
  border-radius: 12px;
  transition: all 0.2s;
}

.member-row:hover {
  background: var(--surface-color);
}

.member-avatar {
  width: 40px;
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, var(--primary-light), var(--primary-color));
  border-radius: 12px;
  color: white;
  font-weight: 600;
  font-size: 14px;
  flex-shrink: 0;
}

.member-info {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.member-info strong {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-color);
}

.member-info span {
  font-size: 12px;
  color: var(--muted-color);
}

.member-info small {
  font-size: 11px;
  color: var(--muted-color);
}

.role-badge {
  padding: 4px 10px;
  background: var(--primary-soft);
  color: var(--primary-dark);
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
}

.empty-members {
  text-align: center;
  padding: 40px;
  color: var(--muted-color);
}

.empty-members p {
  margin: 12px 0 4px;
}

/* Responsive */
@media (max-width: 768px) {
  .page-header {
    flex-direction: column;
  }
  
  .page-title {
    font-size: 24px;
  }
  
  .stats-row {
    gap: 8px;
  }
  
  .stat-chip {
    padding: 6px 12px;
  }
  
  .stat-chip .stat-value {
    font-size: 16px;
  }
  
  .stat-chip .stat-label {
    font-size: 11px;
  }
  
  .search-filter-bar {
    flex-direction: column;
  }
  
  .search-wrapper {
    max-width: 100%;
  }
  
  .filter-group {
    width: 100%;
  }
  
  .filter-select {
    width: 100%;
  }
  
  .form-grid {
    grid-template-columns: 1fr;
  }
  
  .form-group.full-width {
    grid-column: span 1;
  }
  
  .modal-container {
    width: 95%;
    margin: 16px;
  }
  
  .group-hero {
    flex-direction: column;
    text-align: center;
    gap: 12px;
  }
  
  .hero-info {
    align-items: center;
  }
  
  .member-row {
    flex-wrap: wrap;
  }
}
</style>