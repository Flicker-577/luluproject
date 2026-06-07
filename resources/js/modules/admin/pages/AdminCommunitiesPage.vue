<template>
  <div class="admin-communities-page">
    <div class="page-header">
      <div>
        <div class="header-badge">Community Management</div>
        <h1 class="page-title">Communities</h1>
        <p class="page-description">
          Create communities, assign class groups, and automatically include all students from those groups.
        </p>
      </div>
      <BaseButton variant="primary" @click="openCreator">
        <Plus :size="16" /> Create Community
      </BaseButton>
    </div>

    <div class="table-wrapper">
      <table class="communities-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Code</th>
            <th>Members</th>
            <th>Linked Groups</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="community in communities.communities" :key="community.id">
            <td>
              <strong>{{ community.name }}</strong>
              <p class="muted small">{{ community.description || 'No description' }}</p>
            </td>
            <td>{{ community.code }}</td>
            <td>{{ community.memberCount }}</td>
            <td>
              <div class="linked-list">
                <span
                  v-for="group in community.linkedGroups"
                  :key="group.id"
                  class="linked-chip"
                >
                  {{ group.courseName || group.name }}
                </span>
                <span v-if="!community.linkedGroups?.length" class="muted">None</span>
              </div>
            </td>
            <td>
              <div class="actions-cell">
                <button class="action-icon" title="Assign group" @click="openAssignModal(community)">
                  <Link :size="16" />
                </button>
                <button class="action-icon" title="Edit" @click="openEditor(community)">
                  <Edit :size="16" />
                </button>
                <button class="action-icon danger" title="Delete" @click="removeCommunity(community)">
                  <Trash2 :size="16" />
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="!communities.communities.length">
            <td colspan="5" class="empty-row">No communities created yet.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="showForm" class="modal-overlay" @click.self="closeForm">
      <div class="modal-card">
        <h3>{{ editing ? 'Edit Community' : 'Create Community' }}</h3>
        <form class="modal-form" @submit.prevent="saveCommunity">
          <label>
            Name
            <BaseInput v-model="form.name" required />
          </label>
          <label>
            Code
            <BaseInput v-model="form.code" :required="editing" placeholder="COMM-BCS" />
          </label>
          <label>
            Description
            <textarea v-model="form.description" rows="3" class="textarea" />
          </label>
          <div class="modal-actions">
            <BaseButton type="button" variant="secondary" @click="closeForm">Cancel</BaseButton>
            <BaseButton type="submit" variant="primary">{{ editing ? 'Save' : 'Create' }}</BaseButton>
          </div>
        </form>
      </div>
    </div>

    <div v-if="assignTarget" class="modal-overlay" @click.self="closeAssignModal">
      <div class="modal-card">
        <h3>Assign class group to {{ assignTarget.name }}</h3>
        <form class="modal-form" @submit.prevent="assignGroup">
          <label>
            Class group
            <select v-model="selectedGroupId" class="select" required>
              <option disabled value="">Select a class group</option>
              <option
                v-for="group in availableClassGroups"
                :key="group.id"
                :value="group.id"
              >
                {{ group.courseName }} · {{ group.name }} ({{ group.members?.length || 0 }} students)
              </option>
            </select>
          </label>
          <div v-if="assignTarget.linkedGroups?.length" class="assigned-groups">
            <p class="muted small">Currently linked:</p>
            <div class="linked-list">
              <span
                v-for="group in assignTarget.linkedGroups"
                :key="group.id"
                class="linked-chip removable"
              >
                {{ group.courseName || group.name }}
                <button type="button" @click="unassignGroup(group.id)">×</button>
              </span>
            </div>
          </div>
          <div class="modal-actions">
            <BaseButton type="button" variant="secondary" @click="closeAssignModal">Close</BaseButton>
            <BaseButton type="submit" variant="primary">Assign group</BaseButton>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { Edit, Link, Plus, Trash2 } from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import BaseInput from '../../../shared/components/core/BaseInput.vue';
import { useCommunityStore } from '../../../stores/communityStore';
import { useGroupStore } from '../../../stores/groupStore';
import { useToastStore } from '../../../stores/toastStore';

const communities = useCommunityStore();
const groups = useGroupStore();
const toasts = useToastStore();

const showForm = ref(false);
const editing = ref(null);
const assignTarget = ref(null);
const selectedGroupId = ref('');
const form = reactive({ name: '', code: '', description: '' });

const availableClassGroups = computed(() => groups.classGroups);

const resetForm = () => {
  form.name = '';
  form.code = '';
  form.description = '';
};

const openCreator = () => {
  editing.value = null;
  resetForm();
  showForm.value = true;
};

const openEditor = (community) => {
  editing.value = community;
  form.name = community.name;
  form.code = community.code;
  form.description = community.description || '';
  showForm.value = true;
};

const closeForm = () => {
  showForm.value = false;
  editing.value = null;
};

const saveCommunity = async () => {
  try {
    if (editing.value) {
      await communities.updateCommunity(editing.value.id, { ...form });
      toasts.push('Community updated.');
    } else {
      await communities.createCommunity({ ...form });
      toasts.push('Community created.');
    }
    closeForm();
  } catch (err) {
    toasts.push(err.message || 'Could not save community.');
  }
};

const removeCommunity = async (community) => {
  if (!window.confirm(`Delete "${community.name}"?`)) return;
  try {
    await communities.deleteCommunity(community.id);
    toasts.push('Community deleted.');
  } catch (err) {
    toasts.push(err.message || 'Could not delete community.');
  }
};

const openAssignModal = (community) => {
  assignTarget.value = community;
  selectedGroupId.value = '';
};

const closeAssignModal = () => {
  assignTarget.value = null;
  selectedGroupId.value = '';
};

const assignGroup = async () => {
  if (!assignTarget.value || !selectedGroupId.value) return;
  try {
    const response = await communities.assignGroup(assignTarget.value.id, Number(selectedGroupId.value));
    assignTarget.value = response.community;
    await groups.fetchGroups();
    toasts.push(`${response.assignedStudents} students added from the selected group.`);
    selectedGroupId.value = '';
  } catch (err) {
    toasts.push(err.message || 'Could not assign group.');
  }
};

const unassignGroup = async (groupId) => {
  if (!assignTarget.value) return;
  try {
    const community = await communities.unassignGroup(assignTarget.value.id, groupId);
    assignTarget.value = community;
    toasts.push('Class group unlinked.');
  } catch (err) {
    toasts.push(err.message || 'Could not unassign group.');
  }
};

onMounted(async () => {
  await Promise.all([
    communities.fetchCommunities(),
    groups.fetchGroups(),
  ]);
});
</script>

<style scoped>
.admin-communities-page {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.page-header {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  align-items: flex-start;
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
}

.page-description {
  margin: 0.5rem 0 0;
  color: #64748b;
  max-width: 720px;
}

.table-wrapper {
  background: white;
  border-radius: 16px;
  border: 1px solid rgba(0, 0, 0, 0.06);
  overflow: hidden;
}

.communities-table {
  width: 100%;
  border-collapse: collapse;
}

.communities-table th,
.communities-table td {
  padding: 1rem;
  text-align: left;
  border-bottom: 1px solid rgba(0, 0, 0, 0.06);
}

.communities-table th {
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #64748b;
}

.linked-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.linked-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  padding: 0.25rem 0.625rem;
  border-radius: 999px;
  background: #f1f5f9;
  font-size: 0.75rem;
}

.linked-chip.removable button {
  border: none;
  background: transparent;
  cursor: pointer;
  color: #dc2626;
}

.actions-cell {
  display: flex;
  gap: 0.5rem;
}

.action-icon {
  width: 32px;
  height: 32px;
  border: none;
  border-radius: 8px;
  background: #f8fafc;
  cursor: pointer;
}

.action-icon.danger {
  color: #dc2626;
}

.empty-row {
  text-align: center;
  color: #64748b;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 50;
}

.modal-card {
  width: min(480px, 92vw);
  background: white;
  border-radius: 16px;
  padding: 1.5rem;
}

.modal-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  margin-top: 1rem;
}

.modal-form label {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  font-size: 0.875rem;
  font-weight: 600;
}

.textarea,
.select {
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  padding: 0.75rem;
  font: inherit;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
}

.small {
  font-size: 0.8rem;
}
</style>
