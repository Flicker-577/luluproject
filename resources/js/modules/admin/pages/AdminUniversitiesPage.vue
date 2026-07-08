<template>
  <div class="admin-universities-page">
    <div class="page-header">
      <div>
        <div class="header-badge">Platform Management</div>
        <h1 class="page-title">Universities</h1>
        <p class="page-description">Manage every university on the platform and assign their administrators.</p>
      </div>
      <BaseButton variant="primary" icon="Plus" @click="openUniversityModal()">
        Add University
      </BaseButton>
    </div>

    <div class="stats-row">
      <div class="stat-chip">
        <span class="stat-value">{{ summary.universities || 0 }}</span>
        <span class="stat-label">Universities</span>
      </div>
      <div class="stat-chip">
        <span class="stat-value">{{ summary.students || 0 }}</span>
        <span class="stat-label">Students</span>
      </div>
      <div class="stat-chip">
        <span class="stat-value">{{ summary.admins || 0 }}</span>
        <span class="stat-label">University Admins</span>
      </div>
    </div>

    <div class="table-wrapper">
      <table class="data-table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Name</th>
            <th>Domain</th>
            <th>Students</th>
            <th>Admins</th>
            <th>Courses</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="university in universities" :key="university.id">
            <td><span class="code-pill">{{ university.code }}</span></td>
            <td><strong>{{ university.name }}</strong></td>
            <td>{{ university.domain || '—' }}</td>
            <td>{{ university.studentsCount }}</td>
            <td>{{ university.adminsCount }}</td>
            <td>{{ university.coursesCount }}</td>
            <td>
              <span class="status-pill" :class="university.status === 'Active' ? 'active' : 'inactive'">
                {{ university.status }}
              </span>
            </td>
            <td>
              <div class="actions-cell">
                <button class="action-icon" title="Add admin" @click="openAdminModal(university)">
                  <UserPlus :size="16" />
                </button>
                <button class="action-icon" title="Edit" @click="openUniversityModal(university)">
                  <Edit :size="16" />
                </button>
                <button class="action-icon" title="Delete" @click="removeUniversity(university)">
                  <Trash2 :size="16" />
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="universities.length === 0">
            <td colspan="8" class="empty-row">
              <div class="empty-state">
                <School :size="48" class="empty-icon" />
                <h4>No universities yet</h4>
                <p>Add the first university to start onboarding institutions.</p>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- University Modal -->
    <Teleport to="body">
      <div v-if="universityModalOpen" class="modal-overlay" @click.self="closeUniversityModal">
        <div class="modal-container">
          <div class="modal-header">
            <h2 class="modal-title">{{ uniForm.id ? 'Edit university' : 'Add university' }}</h2>
            <button class="modal-close" @click="closeUniversityModal"><X :size="20" /></button>
          </div>
          <form class="modal-form" @submit.prevent="submitUniversity">
            <div class="modal-body">
              <div class="form-group">
                <label class="form-label required">Name</label>
                <input v-model="uniForm.name" type="text" class="form-control" placeholder="e.g., Crescent University" required />
              </div>
              <div class="form-group">
                <label class="form-label required">Code</label>
                <input v-model="uniForm.code" type="text" class="form-control" placeholder="e.g., CRU" required />
              </div>
              <div class="form-group">
                <label class="form-label">Domain</label>
                <input v-model="uniForm.domain" type="text" class="form-control" placeholder="e.g., crescent.edu" />
              </div>
              <div class="form-group">
                <label class="form-label">Status</label>
                <select v-model="uniForm.status" class="form-control">
                  <option value="Active">Active</option>
                  <option value="Inactive">Inactive</option>
                </select>
              </div>
            </div>
            <div class="modal-footer">
              <BaseButton type="button" variant="secondary" @click="closeUniversityModal">Cancel</BaseButton>
              <BaseButton type="submit" variant="primary" :loading="saving">
                {{ uniForm.id ? 'Save Changes' : 'Create University' }}
              </BaseButton>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- Admin Modal -->
    <Teleport to="body">
      <div v-if="adminModalOpen" class="modal-overlay" @click.self="closeAdminModal">
        <div class="modal-container">
          <div class="modal-header">
            <h2 class="modal-title">Add admin for {{ adminForm.universityName }}</h2>
            <button class="modal-close" @click="closeAdminModal"><X :size="20" /></button>
          </div>
          <form class="modal-form" @submit.prevent="submitAdmin">
            <div class="modal-body">
              <div class="form-group">
                <label class="form-label required">Full name</label>
                <input v-model="adminForm.name" type="text" class="form-control" required />
              </div>
              <div class="form-group">
                <label class="form-label required">Email</label>
                <input v-model="adminForm.email" type="email" class="form-control" required />
              </div>
              <div class="form-group">
                <label class="form-label required">Temporary password</label>
                <input v-model="adminForm.password" type="text" class="form-control" placeholder="At least 8 characters" required />
              </div>
            </div>
            <div class="modal-footer">
              <BaseButton type="button" variant="secondary" @click="closeAdminModal">Cancel</BaseButton>
              <BaseButton type="submit" variant="primary" :loading="savingAdmin">Create Admin</BaseButton>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { Edit, Plus, School, Trash2, UserPlus, X } from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import { universityService } from '../../../services/universityService';
import { useToastStore } from '../../../stores/toastStore';

const toasts = useToastStore();
const universities = ref([]);
const summary = ref({});
const saving = ref(false);
const savingAdmin = ref(false);
const universityModalOpen = ref(false);
const adminModalOpen = ref(false);

const uniForm = ref({ id: null, name: '', code: '', domain: '', status: 'Active' });
const adminForm = ref({ universityId: null, universityName: '', name: '', email: '', password: '' });

const fetchUniversities = async () => {
  try {
    const response = await universityService.list();
    universities.value = response.universities || [];
    summary.value = response.summary || {};
  } catch (err) {
    toasts.push(err.message || 'Could not load universities.');
  }
};

const openUniversityModal = (university = null) => {
  uniForm.value = university
    ? { id: university.id, name: university.name, code: university.code, domain: university.domain || '', status: university.status }
    : { id: null, name: '', code: '', domain: '', status: 'Active' };
  universityModalOpen.value = true;
};

const closeUniversityModal = () => {
  universityModalOpen.value = false;
};

const submitUniversity = async () => {
  saving.value = true;
  try {
    const payload = {
      name: uniForm.value.name.trim(),
      code: uniForm.value.code.trim(),
      domain: uniForm.value.domain.trim() || null,
      status: uniForm.value.status,
    };
    if (uniForm.value.id) {
      const updated = await universityService.update(uniForm.value.id, payload);
      universities.value = universities.value.map((item) => (item.id === updated.id ? updated : item));
      toasts.push('University updated.');
    } else {
      const created = await universityService.create(payload);
      universities.value = [created, ...universities.value];
      toasts.push('University created.');
    }
    closeUniversityModal();
    fetchUniversities();
  } catch (err) {
    toasts.push(err.message || 'Could not save university.');
  } finally {
    saving.value = false;
  }
};

const removeUniversity = async (university) => {
  if (!window.confirm(`Delete "${university.name}"? This is only allowed when it has no users or courses.`)) return;
  try {
    await universityService.destroy(university.id);
    universities.value = universities.value.filter((item) => item.id !== university.id);
    toasts.push('University deleted.');
  } catch (err) {
    toasts.push(err.message || 'Could not delete university.');
  }
};

const openAdminModal = (university) => {
  adminForm.value = { universityId: university.id, universityName: university.name, name: '', email: '', password: '' };
  adminModalOpen.value = true;
};

const closeAdminModal = () => {
  adminModalOpen.value = false;
};

const submitAdmin = async () => {
  savingAdmin.value = true;
  try {
    await universityService.createAdmin(adminForm.value.universityId, {
      name: adminForm.value.name.trim(),
      email: adminForm.value.email.trim().toLowerCase(),
      password: adminForm.value.password,
    });
    toasts.push('University admin created.');
    closeAdminModal();
    fetchUniversities();
  } catch (err) {
    toasts.push(err.message || 'Could not create admin.');
  } finally {
    savingAdmin.value = false;
  }
};

onMounted(fetchUniversities);
</script>

<style scoped>
.admin-universities-page { padding: 0; }
.page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; flex-wrap: wrap; gap: 16px; }
.header-badge { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; color: var(--primary-color); margin-bottom: 8px; }
.page-title { font-size: 28px; font-weight: 700; color: var(--text-color); margin: 0 0 8px 0; }
.page-description { font-size: 14px; color: var(--muted-color); margin: 0; }
.stats-row { display: flex; gap: 12px; margin-bottom: 24px; flex-wrap: wrap; }
.stat-chip { background: var(--surface-color); border: 1px solid var(--border-color); border-radius: 40px; padding: 8px 16px; display: flex; align-items: center; gap: 8px; }
.stat-value { font-size: 20px; font-weight: 700; color: var(--text-color); }
.stat-label { font-size: 13px; color: var(--muted-color); }
.table-wrapper { overflow-x: auto; border-radius: 1rem; border: 1px solid var(--border-color); background: var(--card-color); box-shadow: var(--shadow-sm); }
.data-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; min-width: 800px; }
.data-table th, .data-table td { padding: 1rem; text-align: left; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
.data-table th { background: var(--surface-color); font-weight: 600; white-space: nowrap; }
.data-table tr:last-child td { border-bottom: none; }
.code-pill { display: inline-flex; padding: 0.2rem 0.55rem; border-radius: 999px; background: rgba(13, 148, 136, 0.1); color: #0f766e; font-size: 0.75rem; font-weight: 600; }
.status-pill { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
.status-pill.active { background: var(--success-soft); color: var(--success-dark); }
.status-pill.inactive { background: var(--danger-soft); color: var(--danger-dark); }
.actions-cell { display: flex; gap: 8px; }
.action-icon { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; background: transparent; border: 1px solid var(--border-color); color: var(--muted-color); cursor: pointer; transition: all 0.2s ease; }
.action-icon:hover { background: var(--primary-color); color: white; border-color: var(--primary-color); }
.empty-row td { padding: 60px 20px; }
.empty-state { text-align: center; }
.empty-icon { color: var(--muted-color); margin-bottom: 16px; }
.modal-overlay { position: fixed; inset: 0; z-index: 1000; display: flex; align-items: center; justify-content: center; background: rgba(0, 0, 0, 0.6); backdrop-filter: blur(4px); }
.modal-container { width: 90%; max-width: 520px; max-height: 85vh; background: var(--card-color); border-radius: 20px; overflow: hidden; box-shadow: var(--shadow-lg); }
.modal-header { display: flex; justify-content: space-between; align-items: center; padding: 24px; border-bottom: 1px solid var(--border-color); }
.modal-title { font-size: 20px; font-weight: 600; color: var(--text-color); margin: 0; }
.modal-close { background: none; border: none; color: var(--muted-color); cursor: pointer; padding: 8px; border-radius: 8px; }
.modal-body { padding: 24px; display: flex; flex-direction: column; gap: 16px; }
.form-group { display: flex; flex-direction: column; gap: 8px; }
.form-label { font-size: 13px; font-weight: 600; color: var(--text-color); }
.form-label.required::after { content: '*'; color: var(--danger-color); margin-left: 4px; }
.form-control { height: 44px; padding: 0 14px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; background: var(--card-color); color: var(--text-color); }
.form-control:focus { outline: none; border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.1); }
.modal-footer { display: flex; justify-content: flex-end; gap: 12px; padding: 16px 24px 24px; border-top: 1px solid var(--border-color); }
</style>
