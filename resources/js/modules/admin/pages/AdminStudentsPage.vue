<template>
  <section class="page admin-students-page">
    <!-- Header -->
    <div class="page-header">
      <div>
        <p class="eyebrow">Students</p>
        <h1 class="title">Manage student access</h1>
        <p class="muted">Control permissions, class assignment, and moderation status.</p>
      </div>
      <BaseButton variant="primary" icon="UserPlus" @click="openInviteModal">
        Invite Student
      </BaseButton>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
      <article v-for="metric in metrics" :key="metric.label" class="stat-card">
        <span class="stat-icon" :class="metric.tone"><component :is="metric.icon" :size="20" /></span>
        <div>
          <strong>{{ metric.value }}</strong>
          <p class="muted">{{ metric.label }}</p>
        </div>
      </article>
    </div>

    <!-- Tools: Search + Filter -->
    <div class="table-tools">
      <div class="search-box">
        <Search :size="18" />
        <input v-model="query" placeholder="Search by name, email, course, class..." />
      </div>
      <select v-model="statusFilter">
        <option>All</option>
        <option>Active</option>
        <option>Read-only</option>
        <option>Blocked</option>
      </select>
    </div>

    <!-- Students Table -->
    <div class="table-wrapper">
      <table class="students-table">
        <thead>
          <tr>
            <th class="col-student">Student</th>
            <th class="col-course">Course</th>
            <th class="col-class">Class Group</th>
            <th class="col-status">Status</th>
            <th class="col-permissions">Permissions</th>
            <th class="col-actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="student in filteredStudents" :key="student.id">
            <td class="col-student">
              <div class="student-cell">
                <div class="student-avatar">
                  <span>{{ getInitials(student.name) }}</span>
                </div>
                <div class="student-info">
                  <strong>{{ student.name }}</strong>
                  <span>{{ student.email }}</span>
                </div>
              </div>
            </td>
            <td class="col-course">
              <span class="course-name">{{ student.course || '—' }}</span>
            </td>
            <td class="col-class">
              <span class="class-name">{{ student.classGroup || '—' }}</span>
            </td>
            <td class="col-status">
              <span class="status-pill" :class="statusClass(student.accessStatus)">
                {{ student.accessStatus || 'Active' }}
              </span>
            </td>
            <td class="col-permissions">
              <div class="permission-badges">
                <span v-for="perm in permissionsFor(student.accessStatus)" :key="perm" class="permission-badge">
                  {{ formatPermission(perm) }}
                </span>
                <span v-if="permissionsFor(student.accessStatus).length === 0" class="permission-badge none">—</span>
              </div>
            </td>
            <td class="col-actions">
              <div class="actions-cell">
                <button class="action-icon" @click="activateStudent(student)" title="Activate">
                  <UserCheck :size="16" />
                </button>
                <button class="action-icon" @click="makeReadOnly(student)" title="Read-only">
                  <Eye :size="16" />
                </button>
                <button class="action-icon" @click="blockStudent(student)" title="Block">
                  <UserX :size="16" />
                </button>
                <button class="action-icon" @click="resetAccess(student)" title="Reset">
                  <RefreshCw :size="16" />
                </button>
                <button class="action-icon" @click="editStudent(student)" title="Edit">
                  <Edit :size="16" />
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="filteredStudents.length === 0">
            <td colspan="6" class="empty-row">No students found.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Invite Student Modal -->
    <Teleport to="body">
      <div v-if="inviteModalOpen" class="modal-overlay" @click.self="closeInviteModal">
        <div class="modal-container">
          <div class="modal-header">
            <div>
              <div class="modal-eyebrow">Invite Student</div>
              <h2 class="modal-title">Add new student</h2>
            </div>
            <button class="modal-close" @click="closeInviteModal">
              <X :size="20" />
            </button>
          </div>
          
          <form @submit.prevent="submitInvite" class="modal-form">
            <div class="modal-body">
              <div class="form-group">
                <label class="form-label required">Full Name</label>
                <input v-model="inviteForm.name" type="text" class="form-control" required />
              </div>
              
              <div class="form-group">
                <label class="form-label required">Email Address</label>
                <input v-model="inviteForm.email" type="email" class="form-control" required />
              </div>
              
              <div class="form-group">
                <label class="form-label">Course</label>
                <input v-model="inviteForm.course" type="text" class="form-control" placeholder="e.g., Computer Science" />
              </div>
              
              <div class="form-group">
                <label class="form-label">Class Group</label>
                <input v-model="inviteForm.classGroup" type="text" class="form-control" placeholder="e.g., CS-A" />
              </div>
              
              <div class="form-group">
                <label class="form-label">Access Level</label>
                <select v-model="inviteForm.accessStatus" class="form-control">
                  <option value="Active">Active (Full Access)</option>
                  <option value="Read-only">Read-Only (View Only)</option>
                </select>
              </div>
            </div>
            
            <div class="modal-footer">
              <BaseButton type="button" variant="secondary" @click="closeInviteModal">
                Cancel
              </BaseButton>
              <BaseButton type="submit" variant="primary" :loading="inviting">
                Send Invitation
              </BaseButton>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- Edit Student Modal -->
    <Teleport to="body">
      <div v-if="editModalOpen" class="modal-overlay" @click.self="closeEditModal">
        <div class="modal-container">
          <div class="modal-header">
            <div>
              <div class="modal-eyebrow">Edit Student</div>
              <h2 class="modal-title">Update student information</h2>
            </div>
            <button class="modal-close" @click="closeEditModal">
              <X :size="20" />
            </button>
          </div>
          
          <form @submit.prevent="submitEdit" class="modal-form">
            <div class="modal-body">
              <div class="form-group">
                <label class="form-label required">Full Name</label>
                <input v-model="editForm.name" type="text" class="form-control" required />
              </div>
              
              <div class="form-group">
                <label class="form-label required">Email Address</label>
                <input v-model="editForm.email" type="email" class="form-control" required />
              </div>
              
              <div class="form-group">
                <label class="form-label">Course</label>
                <input v-model="editForm.course" type="text" class="form-control" />
              </div>
              
              <div class="form-group">
                <label class="form-label">Class Group</label>
                <input v-model="editForm.classGroup" type="text" class="form-control" />
              </div>
              
              <div class="form-group">
                <label class="form-label">Access Level</label>
                <select v-model="editForm.accessStatus" class="form-control">
                  <option value="Active">Active (Full Access)</option>
                  <option value="Read-only">Read-Only (View Only)</option>
                  <option value="Blocked">Blocked (No Access)</option>
                </select>
              </div>
            </div>
            
            <div class="modal-footer">
              <BaseButton type="button" variant="secondary" @click="closeEditModal">
                Cancel
              </BaseButton>
              <BaseButton type="submit" variant="primary" :loading="editing">
                Save Changes
              </BaseButton>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { 
  Edit,
  Eye, 
  Search, 
  ShieldCheck, 
  UserCheck, 
  UserPlus,
  UserX, 
  RefreshCw,
  X
} from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import { useToastStore } from '../../../stores/toastStore';
import { studentService } from '../../../services/studentService';

const toasts = useToastStore();
const query = ref('');
const statusFilter = ref('All');
const students = ref([]);
const inviting = ref(false);
const editing = ref(false);
const inviteModalOpen = ref(false);
const editModalOpen = ref(false);

const inviteForm = ref({
  name: '',
  email: '',
  course: '',
  classGroup: '',
  accessStatus: 'Active',
});

const editForm = ref({
  id: null,
  name: '',
  email: '',
  course: '',
  classGroup: '',
  accessStatus: 'Active',
});

const getInitials = (name) => {
  if (!name) return 'ST';
  return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
};

const permissionsFor = (status) => {
  if (status === 'Blocked') return [];
  if (status === 'Read-only') return ['View'];
  return ['View', 'Chat', 'Upload', 'Join'];
};

const formatPermission = (key) => key;

const filteredStudents = computed(() => {
  const term = query.value.trim().toLowerCase();
  return students.value.filter((student) => {
    const matchesStatus = statusFilter.value === 'All' || student.accessStatus === statusFilter.value;
    const matchesQuery = !term || [student.name, student.email, student.course, student.classGroup]
      .join(' ')
      .toLowerCase()
      .includes(term);
    return matchesStatus && matchesQuery;
  });
});

const metrics = computed(() => [
  { label: 'Active students', value: students.value.filter((s) => s.accessStatus === 'Active').length, icon: UserCheck, tone: 'success' },
  { label: 'Read-only', value: students.value.filter((s) => s.accessStatus === 'Read-only').length, icon: Eye, tone: 'warning' },
  { label: 'Blocked', value: students.value.filter((s) => s.accessStatus === 'Blocked').length, icon: UserX, tone: 'danger' },
  { label: 'Total students', value: students.value.length, icon: ShieldCheck, tone: 'primary' },
]);

const statusClass = (status) => {
  if (status === 'Active') return 'active';
  if (status === 'Read-only') return 'readonly';
  if (status === 'Blocked') return 'blocked';
  return '';
};

const setStudentAccess = async (student, status, message) => {
  try {
    const response = await studentService.update(student.id, { accessStatus: status });
    Object.assign(student, response.student);
    toasts.push(`${student.name}: ${message}`);
  } catch (err) {
    toasts.push(err.message || 'Could not update student status.');
  }
};

const activateStudent = (student) => setStudentAccess(student, 'Active', 'Activated with full collaboration access.');
const makeReadOnly = (student) => setStudentAccess(student, 'Read-only', 'Set to read-only (view only).');
const blockStudent = (student) => setStudentAccess(student, 'Blocked', 'Blocked from platform.');
const resetAccess = (student) => setStudentAccess(student, 'Active', 'Access reset to active.');

const openInviteModal = () => {
  inviteForm.value = {
    name: '',
    email: '',
    course: '',
    classGroup: '',
    accessStatus: 'Active',
  };
  inviteModalOpen.value = true;
};

const closeInviteModal = () => {
  inviteModalOpen.value = false;
};

const submitInvite = async () => {
  if (!inviteForm.value.name || !inviteForm.value.email) {
    toasts.push('Please fill in name and email');
    return;
  }
  
  inviting.value = true;
  try {
    const response = await studentService.create(inviteForm.value);
    students.value = [response.student, ...students.value];
    toasts.push(`Invitation sent to ${inviteForm.value.name}`);
    closeInviteModal();
  } catch (err) {
    toasts.push(err.message || 'Could not invite student.');
  } finally {
    inviting.value = false;
  }
};

const editStudent = (student) => {
  editForm.value = {
    id: student.id,
    name: student.name,
    email: student.email,
    course: student.course || '',
    classGroup: student.classGroup || '',
    accessStatus: student.accessStatus || 'Active',
  };
  editModalOpen.value = true;
};

const closeEditModal = () => {
  editModalOpen.value = false;
};

const submitEdit = async () => {
  if (!editForm.value.name || !editForm.value.email) {
    toasts.push('Please fill in name and email');
    return;
  }
  
  editing.value = true;
  try {
    const response = await studentService.update(editForm.value.id, {
      name: editForm.value.name,
      email: editForm.value.email,
      course: editForm.value.course,
      classGroup: editForm.value.classGroup,
      accessStatus: editForm.value.accessStatus,
    });
    
    const index = students.value.findIndex(s => s.id === editForm.value.id);
    if (index !== -1) {
      students.value[index] = { ...students.value[index], ...response.student };
    }
    
    toasts.push('Student information updated');
    closeEditModal();
  } catch (err) {
    toasts.push(err.message || 'Could not update student.');
  } finally {
    editing.value = false;
  }
};

onMounted(async () => {
  try {
    const response = await studentService.list();
    students.value = response.students || [];
  } catch (err) {
    toasts.push(err.message || 'Could not load students.');
    students.value = [];
  }
});
</script>

<style scoped>
.admin-students-page {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

/* Page Header */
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
}

.muted {
  color: var(--muted-color);
  font-size: 0.875rem;
  margin: 0;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
}

.stat-card {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem 1.25rem;
  background: var(--card-color);
  border: 1px solid var(--border-color);
  border-radius: 1rem;
  transition: transform 0.2s, box-shadow 0.2s;
}

.stat-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}

.stat-card strong {
  font-size: 1.75rem;
  font-weight: 700;
  color: var(--text-color);
  line-height: 1.2;
}

.stat-card p {
  margin: 0;
  font-size: 0.75rem;
}

.stat-icon {
  width: 2.75rem;
  height: 2.75rem;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 0.875rem;
}

.stat-icon.success { background: var(--success-soft); color: var(--success-dark); }
.stat-icon.warning { background: var(--warning-soft); color: var(--warning-dark); }
.stat-icon.danger { background: var(--danger-soft); color: var(--danger-dark); }
.stat-icon.primary { background: var(--primary-soft); color: var(--primary-dark); }

/* Table Tools */
.table-tools {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.search-box {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 1rem;
  background: var(--surface-color);
  border: 1px solid var(--border-color);
  border-radius: 2rem;
  min-width: 280px;
  flex: 1;
  max-width: 400px;
}

.search-box input {
  border: none;
  background: transparent;
  outline: none;
  width: 100%;
  font-size: 0.875rem;
}

.search-box input::placeholder {
  color: var(--muted-color);
}

.table-tools select {
  padding: 0.5rem 2rem 0.5rem 1rem;
  border: 1px solid var(--border-color);
  border-radius: 2rem;
  background: var(--card-color);
  font-size: 0.875rem;
  cursor: pointer;
  color: var(--text-color);
}

/* Table Wrapper */
.table-wrapper {
  overflow-x: auto;
  border-radius: 1rem;
  border: 1px solid var(--border-color);
  background: var(--card-color);
  box-shadow: var(--shadow-sm);
}

.students-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
  min-width: 800px;
}

.students-table th,
.students-table td {
  padding: 1rem 1rem;
  text-align: left;
  border-bottom: 1px solid var(--border-color);
  vertical-align: middle;
}

.students-table th {
  background: var(--surface-color);
  font-weight: 600;
  color: var(--text-color);
  white-space: nowrap;
}

.students-table tr:last-child td {
  border-bottom: none;
}

/* Column Widths */
.col-student { width: 28%; }
.col-course { width: 18%; }
.col-class { width: 15%; }
.col-status { width: 10%; }
.col-permissions { width: 15%; }
.col-actions { width: 14%; }

/* Student Cell */
.student-cell {
  display: flex;
  align-items: center;
  gap: 0.875rem;
}

.student-avatar {
  width: 40px;
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
  background: linear-gradient(135deg, var(--primary-light), var(--primary-color));
  color: white;
  font-weight: 600;
  font-size: 0.875rem;
  flex-shrink: 0;
}

.student-info {
  display: flex;
  flex-direction: column;
  gap: 0.125rem;
  min-width: 0;
}

.student-info strong {
  font-weight: 600;
  color: var(--text-color);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.student-info span {
  font-size: 0.75rem;
  color: var(--muted-color);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Course & Class Cells */
.course-name,
.class-name {
  display: block;
  color: var(--text-color);
}

.class-name {
  font-size: 0.75rem;
  color: var(--muted-color);
}

/* Permission Badges */
.permission-badges {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
}

.permission-badge {
  background: var(--primary-soft);
  color: var(--primary-dark);
  padding: 0.2rem 0.6rem;
  border-radius: 1rem;
  font-size: 0.7rem;
  font-weight: 500;
  white-space: nowrap;
}

.permission-badge.none {
  background: var(--gray-light);
  color: var(--gray-dark);
}

/* Status Pill */
.status-pill {
  display: inline-block;
  padding: 0.25rem 0.75rem;
  border-radius: 2rem;
  font-size: 0.7rem;
  font-weight: 700;
  white-space: nowrap;
}

.status-pill.active { background: var(--success-soft); color: var(--success-dark); }
.status-pill.readonly { background: var(--warning-soft); color: var(--warning-dark); }
.status-pill.blocked { background: var(--danger-soft); color: var(--danger-dark); }

/* Actions Cell */
.actions-cell {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.action-icon {
  width: 32px;
  height: 32px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 0.5rem;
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

.empty-row {
  text-align: center;
  padding: 3rem;
  color: var(--muted-color);
}

/* Modal Styles */
.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 0, 0, 0.5);
  backdrop-filter: blur(4px);
}

.modal-container {
  width: 90%;
  max-width: 500px;
  max-height: 85vh;
  background: var(--card-color);
  border-radius: 1rem;
  overflow: hidden;
  box-shadow: var(--shadow-lg);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 1.5rem;
  border-bottom: 1px solid var(--border-color);
}

.modal-eyebrow {
  font-size: 0.7rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--primary-color);
  margin-bottom: 0.25rem;
}

.modal-title {
  font-size: 1.25rem;
  font-weight: 600;
  color: var(--text-color);
  margin: 0;
}

.modal-close {
  background: none;
  border: none;
  color: var(--muted-color);
  cursor: pointer;
  padding: 0.5rem;
  border-radius: 0.5rem;
  transition: all 0.2s;
}

.modal-close:hover {
  background: var(--surface-color);
  color: var(--danger-color);
}

.modal-form {
  display: flex;
  flex-direction: column;
}

.modal-body {
  flex: 1;
  padding: 1.5rem;
  overflow-y: auto;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  margin-bottom: 1.25rem;
}

.form-group:last-child {
  margin-bottom: 0;
}

.form-label {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--text-color);
}

.form-label.required::after {
  content: '*';
  color: var(--danger-color);
  margin-left: 0.25rem;
}

.form-control {
  height: 42px;
  padding: 0 0.875rem;
  border: 1px solid var(--border-color);
  border-radius: 0.5rem;
  font-size: 0.875rem;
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

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  padding: 1rem 1.5rem 1.5rem;
  border-top: 1px solid var(--border-color);
}

/* Responsive */
@media (max-width: 900px) {
  .col-course,
  .col-class {
    width: auto;
  }
  
  .students-table th,
  .students-table td {
    padding: 0.875rem;
  }
}

@media (max-width: 768px) {
  .table-tools {
    flex-direction: column;
  }
  
  .search-box {
    max-width: 100%;
  }
  
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 640px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .student-cell {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5rem;
  }
  
  .actions-cell {
    flex-wrap: wrap;
  }
  
  .modal-container {
    width: 95%;
    margin: 1rem;
  }
}
</style>
