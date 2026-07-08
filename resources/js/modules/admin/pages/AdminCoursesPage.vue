<template>
  <div class="admin-courses-page">
    <!-- Page Header -->
    <div class="page-header">
      <div>
        <div class="header-badge">Course Management</div>
        <h1 class="page-title">Course Catalog</h1>
        <p class="page-description">Create and manage courses. Active courses automatically get an academic group for student collaboration.</p>
      </div>
      <BaseButton variant="primary" icon="Plus" @click="openCourseModal">
        Add New Course
      </BaseButton>
    </div>

    <!-- Stats Row -->
    <div class="stats-row">
      <div class="stat-chip">
        <span class="stat-value">{{ courses.length }}</span>
        <span class="stat-label">Total Courses</span>
      </div>
      <div class="stat-chip">
        <span class="stat-value">{{ activeCourses }}</span>
        <span class="stat-label">Active</span>
      </div>
      <div class="stat-chip">
        <span class="stat-value">{{ coursesByLevel.Bachelor || 0 }}</span>
        <span class="stat-label">Bachelor Level</span>
      </div>
      <div class="stat-chip">
        <span class="stat-value">{{ coursesByLevel.Masters || 0 }}</span>
        <span class="stat-label">Masters Level</span>
      </div>
    </div>

    <!-- Search and Filter Bar -->
    <div class="search-filter-bar">
      <div class="search-wrapper">
        <Search :size="18" class="search-icon" />
        <input 
          v-model="searchQuery" 
          type="text" 
          placeholder="Search by course name, code, or department..." 
          class="search-input"
        />
        <button v-if="searchQuery" class="clear-search" @click="searchQuery = ''">
          <X :size="14" />
        </button>
      </div>
      
      <div class="filter-group">
        <select v-model="levelFilter" class="filter-select">
          <option value="">All Levels</option>
          <option v-for="level in courseLevels" :key="level" :value="level">{{ level }}</option>
        </select>
        <select v-model="statusFilter" class="filter-select">
          <option value="all">All Status</option>
          <option value="active">Active Only</option>
          <option value="inactive">Inactive Only</option>
        </select>
      </div>
    </div>

    <!-- Courses Table -->
    <div class="table-wrapper">
      <table class="courses-table">
        <thead>
          <tr>
            <th class="col-code">Code</th>
            <th class="col-name">Course Name</th>
            <th v-if="isSuperAdmin" class="col-department">University</th>
            <th class="col-department">Department</th>
            <th class="col-level">Level</th>
            <th class="col-group">Academic group</th>
            <th class="col-status">Status</th>
            <th class="col-actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="course in paginatedCourses" :key="course.id">
            <td class="col-code">
              <div class="course-code-cell">
                <div class="course-icon" :class="getLevelColor(course.level)">
                  <BookOpen :size="16" />
                </div>
                <span class="course-code">{{ course.code }}</span>
              </div>
            </td>
            <td class="col-name">
              <div class="course-name-cell">
                <strong>{{ course.name }}</strong>
              </div>
            </td>
            <td v-if="isSuperAdmin" class="col-department">
              <span class="department-name">{{ course.universityName || '—' }}</span>
            </td>
            <td class="col-department">
              <span class="department-name">{{ course.department || '—' }}</span>
            </td>
            <td class="col-level">
              <span class="level-badge" :class="getLevelBadgeClass(course.level)">
                {{ course.level }}
              </span>
            </td>
            <td class="col-group">
              <span v-if="course.academicGroup" class="group-pill">{{ course.academicGroup.code }}</span>
              <span v-else-if="course.isActive" class="muted">Pending sync</span>
              <span v-else class="muted">—</span>
            </td>
            <td class="col-status">
              <span class="status-pill" :class="course.isActive ? 'active' : 'inactive'">
                {{ course.isActive ? 'Active' : 'Inactive' }}
              </span>
            </td>
            <td class="col-actions">
              <div class="actions-cell">
                <button class="action-icon" @click="editCourse(course)" title="Edit">
                  <Edit :size="16" />
                </button>
                <button class="action-icon" @click="deleteCourse(course)" title="Delete">
                  <Trash2 :size="16" />
                </button>
              </div>
            </td>
          </tr>
          
          <tr v-if="filteredCourses.length === 0">
            <td :colspan="isSuperAdmin ? 8 : 7" class="empty-row">
              <div class="empty-state">
                <BookOpen :size="48" class="empty-icon" />
                <h4>No courses found</h4>
                <p>Try adjusting your search or add a new course</p>
                <BaseButton variant="primary" size="small" @click="openCourseModal">
                  Add Course
                </BaseButton>
              </div>
            </td>
          </tr>
        </tbody>
       </table>
    </div>

    <!-- Pagination -->
    <div v-if="filteredCourses.length > 0" class="pagination">
      <button 
        class="pagination-btn" 
        :disabled="currentPage === 1" 
        @click="currentPage--"
      >
        Previous
      </button>
      <div class="pagination-info">
        Page {{ currentPage }} of {{ totalPages }}
        <span class="total-count">({{ filteredCourses.length }} courses)</span>
      </div>
      <button 
        class="pagination-btn" 
        :disabled="currentPage === totalPages" 
        @click="currentPage++"
      >
        Next
      </button>
    </div>

    <!-- Course Modal -->
    <Teleport to="body">
      <div v-if="courseModalOpen" class="modal-overlay" @click.self="closeCourseModal">
        <div class="modal-container">
          <div class="modal-header">
            <div>
              <div class="modal-eyebrow">{{ form.id ? 'Edit Course' : 'Create Course' }}</div>
              <h2 class="modal-title">{{ form.id ? 'Update course details' : 'Add new course' }}</h2>
            </div>
            <button class="modal-close" @click="closeCourseModal">
              <X :size="20" />
            </button>
          </div>
          
          <form @submit.prevent="submitCourse" class="modal-form">
            <div class="modal-body">
              <div class="form-grid">
                <div v-if="isSuperAdmin && !form.id" class="form-group full-width">
                  <label class="form-label required">University</label>
                  <select v-model="form.universityId" class="form-control" required>
                    <option value="" disabled>Select university</option>
                    <option v-for="university in universities" :key="university.id" :value="university.id">
                      {{ university.name }} ({{ university.code }})
                    </option>
                  </select>
                </div>

                <div class="form-group">
                  <label class="form-label required">Course Code</label>
                  <input 
                    v-model="form.code" 
                    type="text" 
                    class="form-control"
                    placeholder="e.g., CS101"
                    required
                  />
                </div>
                
                <div class="form-group">
                  <label class="form-label required">Course Name</label>
                  <input 
                    v-model="form.name" 
                    type="text" 
                    class="form-control"
                    placeholder="e.g., Introduction to Computer Science"
                    required
                  />
                </div>
                
                <div class="form-group">
                  <label class="form-label required">Department</label>
                  <input 
                    v-model="form.department" 
                    type="text" 
                    class="form-control"
                    placeholder="e.g., Computer Science"
                    required
                  />
                </div>
                
                <div class="form-group">
                  <label class="form-label required">Level</label>
                  <select v-model="form.level" class="form-control" required>
                    <option value="" disabled>Select level</option>
                    <option v-for="level in courseLevels" :key="level" :value="level">
                      {{ level }}
                    </option>
                  </select>
                </div>
                
                <div class="form-group full-width">
                  <label class="checkbox-label">
                    <input type="checkbox" v-model="form.isActive" />
                    <span>Active course</span>
                    <small>Active courses appear in student registration and automatically create an academic group.</small>
                  </label>
                </div>
              </div>
            </div>
            
            <div class="modal-footer">
              <BaseButton type="button" variant="secondary" @click="closeCourseModal">
                Cancel
              </BaseButton>
              <BaseButton type="submit" variant="primary" :loading="saving">
                {{ form.id ? 'Save Changes' : 'Create Course' }}
              </BaseButton>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { BookOpen, Edit, Plus, Search, Trash2, X } from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import { courseService } from '../../../services/courseService';
import { universityService } from '../../../services/universityService';
import { useAuthStore } from '../../../stores/authStore';
import { useToastStore } from '../../../stores/toastStore';

const toasts = useToastStore();
const auth = useAuthStore();
const courseLevels = ['Certificate', 'Diploma', 'Bachelor', 'Masters', 'PhD'];
const courses = ref([]);
const universities = ref([]);
const isSuperAdmin = computed(() => auth.isSuperAdmin);
const searchQuery = ref('');
const levelFilter = ref('');
const statusFilter = ref('all');
const saving = ref(false);
const courseModalOpen = ref(false);
const currentPage = ref(1);
const itemsPerPage = 10;

const form = ref({ 
  id: null, 
  code: '', 
  name: '', 
  department: '', 
  level: 'Bachelor', 
  isActive: true,
  universityId: '',
});

// Computed Properties
const activeCourses = computed(() => courses.value.filter(c => c.isActive).length);

const coursesByLevel = computed(() => {
  return courses.value.reduce((acc, course) => {
    acc[course.level] = (acc[course.level] || 0) + 1;
    return acc;
  }, {});
});

const filteredCourses = computed(() => {
  let filtered = [...courses.value];
  
  // Apply search filter
  const term = searchQuery.value.trim().toLowerCase();
  if (term) {
    filtered = filtered.filter(course => 
      course.code?.toLowerCase().includes(term) ||
      course.name?.toLowerCase().includes(term) ||
      course.department?.toLowerCase().includes(term)
    );
  }
  
  // Apply level filter
  if (levelFilter.value) {
    filtered = filtered.filter(course => course.level === levelFilter.value);
  }
  
  // Apply status filter
  if (statusFilter.value === 'active') {
    filtered = filtered.filter(course => course.isActive);
  } else if (statusFilter.value === 'inactive') {
    filtered = filtered.filter(course => !course.isActive);
  }
  
  return filtered;
});

const totalPages = computed(() => Math.ceil(filteredCourses.value.length / itemsPerPage));

const paginatedCourses = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage;
  const end = start + itemsPerPage;
  return filteredCourses.value.slice(start, end);
});

// Reset pagination when filters change
const resetPagination = () => {
  currentPage.value = 1;
};

watch([searchQuery, levelFilter, statusFilter], resetPagination);

// Helper Methods
const getLevelColor = (level) => {
  const colors = {
    Certificate: 'level-certificate',
    Diploma: 'level-diploma',
    Bachelor: 'level-bachelor',
    Masters: 'level-masters',
    PhD: 'level-phd'
  };
  return colors[level] || 'level-default';
};

const getLevelBadgeClass = (level) => {
  const classes = {
    Certificate: 'badge-certificate',
    Diploma: 'badge-diploma',
    Bachelor: 'badge-bachelor',
    Masters: 'badge-masters',
    PhD: 'badge-phd'
  };
  return classes[level] || 'badge-default';
};

const resetForm = () => {
  form.value = { id: null, code: '', name: '', department: '', level: 'Bachelor', isActive: true, universityId: '' };
};

const openCourseModal = () => {
  resetForm();
  courseModalOpen.value = true;
};

const closeCourseModal = () => {
  courseModalOpen.value = false;
  resetForm();
};

const fetchCourses = async () => {
  try {
    const response = await courseService.list('', true);
    courses.value = response.courses || [];
  } catch (err) {
    toasts.push(err.message || 'Could not load courses.');
    courses.value = [];
  }
};

const fetchUniversities = async () => {
  if (!isSuperAdmin.value) return;
  try {
    universities.value = await universityService.listPublic();
  } catch {
    universities.value = [];
  }
};

const submitCourse = async () => {
  if (!form.value.code.trim() || !form.value.name.trim() || !form.value.department.trim() || !form.value.level) {
    toasts.push('Please fill all required course details.');
    return;
  }

  if (isSuperAdmin.value && !form.value.id && !form.value.universityId) {
    toasts.push('Please choose a university for this course.');
    return;
  }

  saving.value = true;

  try {
    const payload = {
      code: form.value.code.trim(),
      name: form.value.name.trim(),
      department: form.value.department.trim(),
      level: form.value.level,
      isActive: form.value.isActive,
    };

    if (isSuperAdmin.value && form.value.universityId) {
      payload.universityId = form.value.universityId;
    }

    if (form.value.id) {
      const response = await courseService.update(form.value.id, payload);
      courses.value = courses.value.map(course => 
        course.id === response.course.id ? response.course : course
      );
      toasts.push(form.value.isActive
        ? 'Course updated. Its academic group was synced.'
        : 'Course updated.');
    } else {
      const response = await courseService.create(payload);
      courses.value = [response.course, ...courses.value];
      toasts.push(response.group
        ? `Course created with academic group "${response.group.code}".`
        : 'Course created. Activate it to auto-create an academic group.');
    }

    closeCourseModal();
  } catch (err) {
    toasts.push(err.message || 'Could not save course.');
  } finally {
    saving.value = false;
  }
};

const editCourse = (course) => {
  form.value = {
    id: course.id,
    code: course.code,
    name: course.name,
    department: course.department,
    level: course.level,
    isActive: course.isActive,
    universityId: course.universityId ?? '',
  };
  courseModalOpen.value = true;
};

const deleteCourse = async (course) => {
  if (!confirm(`Delete "${course.code}: ${course.name}"? This action cannot be undone.`)) return;

  try {
    await courseService.destroy(course.id);
    courses.value = courses.value.filter(item => item.id !== course.id);
    if (form.value.id === course.id) resetForm();
    toasts.push('Course deleted successfully.');
  } catch (err) {
    toasts.push(err.message || 'Could not delete course.');
  }
};

onMounted(() => {
  fetchCourses();
  fetchUniversities();
});
</script>

<style scoped>
.admin-courses-page {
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

.stat-value {
  font-size: 20px;
  font-weight: 700;
  color: var(--text-color);
}

.stat-label {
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
  max-width: 400px;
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

.courses-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
  min-width: 700px;
}

.courses-table th,
.courses-table td {
  padding: 1rem 1rem;
  text-align: left;
  border-bottom: 1px solid var(--border-color);
  vertical-align: middle;
}

.courses-table th {
  background: var(--surface-color);
  font-weight: 600;
  color: var(--text-color);
  white-space: nowrap;
}

.courses-table tr:last-child td {
  border-bottom: none;
}

/* Column Widths */
.col-code { width: 12%; }
.col-name { width: 35%; }
.col-department { width: 20%; }
.col-level { width: 12%; }
.col-group { width: 14%; }
.col-status { width: 10%; }

.group-pill {
  display: inline-flex;
  padding: 0.2rem 0.55rem;
  border-radius: 999px;
  background: rgba(13, 148, 136, 0.1);
  color: #0f766e;
  font-size: 0.75rem;
  font-weight: 600;
}
.col-actions { width: 11%; }

/* Course Code Cell */
.course-code-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}

.course-icon {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  flex-shrink: 0;
}

.course-icon.level-certificate { background: #e0e7ff; color: #4338ca; }
.course-icon.level-diploma { background: #fce7f3; color: #be185d; }
.course-icon.level-bachelor { background: #dcfce7; color: #15803d; }
.course-icon.level-masters { background: #fed7aa; color: #c2410c; }
.course-icon.level-phd { background: #e9d5ff; color: #6b21a5; }
.course-icon.level-default { background: var(--primary-soft); color: var(--primary-dark); }

.course-code {
  font-weight: 600;
  color: var(--text-color);
}

/* Course Name Cell */
.course-name-cell strong {
  font-weight: 600;
  color: var(--text-color);
}

/* Department Name */
.department-name {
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

.badge-certificate { background: #e0e7ff; color: #4338ca; }
.badge-diploma { background: #fce7f3; color: #be185d; }
.badge-bachelor { background: #dcfce7; color: #15803d; }
.badge-masters { background: #fed7aa; color: #c2410c; }
.badge-phd { background: #e9d5ff; color: #6b21a5; }
.badge-default { background: var(--primary-soft); color: var(--primary-dark); }

/* Status Pill */
.status-pill {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
}

.status-pill.active {
  background: var(--success-soft);
  color: var(--success-dark);
}

.status-pill.inactive {
  background: var(--danger-soft);
  color: var(--danger-dark);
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

.modal-form {
  display: flex;
  flex-direction: column;
  height: 100%;
}

.modal-body {
  flex: 1;
  padding: 24px;
  overflow-y: auto;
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

select.form-control {
  cursor: pointer;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
}

.checkbox-label input {
  width: 18px;
  height: 18px;
  cursor: pointer;
  accent-color: var(--primary-color);
}

.checkbox-label span {
  font-size: 14px;
  font-weight: 500;
  color: var(--text-color);
}

.checkbox-label small {
  font-size: 12px;
  color: var(--muted-color);
  font-weight: normal;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  padding: 16px 24px 24px;
  border-top: 1px solid var(--border-color);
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
  
  .stat-value {
    font-size: 16px;
  }
  
  .stat-label {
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
    flex: 1;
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
}

@media (max-width: 640px) {
  .actions-cell {
    flex-direction: column;
  }
  
  .action-icon {
    width: 28px;
    height: 28px;
  }
}
</style>
