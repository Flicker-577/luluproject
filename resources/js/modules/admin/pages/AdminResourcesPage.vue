<template>
  <div class="admin-resources-page">
    <!-- Page Header -->
    <div class="page-header">
      <div>
        <div class="header-badge">Resource Management</div>
        <h1 class="page-title">Approve shared academic files</h1>
        <p class="page-description">Review, approve, or reject student‑uploaded study materials.</p>
      </div>
      <BaseButton variant="primary" icon="CheckCheck" @click="approveAll">
        Approve All Pending
      </BaseButton>
    </div>

    <!-- Stats Row -->
    <div class="stats-row">
      <div class="stat-chip">
        <FileText :size="16" />
        <span class="stat-value">{{ totalResources }}</span>
        <span class="stat-label">Total Resources</span>
      </div>
      <div class="stat-chip success">
        <CheckCircle :size="16" />
        <span class="stat-value">{{ approvedCount }}</span>
        <span class="stat-label">Approved</span>
      </div>
      <div class="stat-chip warning">
        <Clock :size="16" />
        <span class="stat-value">{{ pendingCount }}</span>
        <span class="stat-label">Pending</span>
      </div>
      <div class="stat-chip danger">
        <XCircle :size="16" />
        <span class="stat-value">{{ rejectedCount }}</span>
        <span class="stat-label">Rejected</span>
      </div>
    </div>

    <!-- Search and Filter Bar -->
    <div class="search-filter-bar">
      <div class="search-wrapper">
        <Search :size="18" class="search-icon" />
        <input 
          v-model="searchQuery" 
          type="text" 
          placeholder="Search by name, uploader, or type..." 
          class="search-input"
        />
        <button v-if="searchQuery" class="clear-search" @click="searchQuery = ''">
          <X :size="14" />
        </button>
      </div>
      
      <div class="filter-group">
        <select v-model="statusFilter" class="filter-select">
          <option value="all">All Status</option>
          <option value="approved">Approved</option>
          <option value="pending">Pending</option>
          <option value="rejected">Rejected</option>
        </select>
        
        <select v-model="typeFilter" class="filter-select">
          <option value="all">All Types</option>
          <option value="PDF">PDF</option>
          <option value="DOC">DOC</option>
          <option value="DOCX">DOCX</option>
          <option value="PPT">PPT</option>
          <option value="PPTX">PPTX</option>
          <option value="XLS">XLS</option>
          <option value="XLSX">XLSX</option>
          <option value="SHEET">Spreadsheet</option>
          <option value="IMAGE">Image</option>
        </select>
        
        <select v-model="sortBy" class="filter-select">
          <option value="date">Newest First</option>
          <option value="name">Sort by Name</option>
          <option value="type">Sort by Type</option>
        </select>
      </div>
    </div>

    <!-- Resources Table -->
    <div class="table-wrapper">
      <table class="resources-table">
        <thead>
          <tr>
            <th class="col-name">Resource Name</th>
            <th class="col-type">Type</th>
            <th class="col-uploader">Uploaded By</th>
            <th class="col-group">Group</th>
            <th class="col-date">Date</th>
            <th class="col-status">Status</th>
            <th class="col-actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="resource in paginatedResources" :key="resource.id" :class="resource.status">
            <td class="col-name">
              <div class="resource-name-cell">
                <div class="file-icon" :class="getFileIconClass(resource.type)">
                  <component :is="getFileIcon(resource.type)" :size="18" />
                </div>
                <div class="resource-info">
                  <strong>{{ resource.name }}</strong>
                  <span class="resource-size">{{ resource.size }}</span>
                </div>
              </div>
            </td>
            <td class="col-type">
              <span class="type-badge" :class="getTypeBadgeClass(resource.type)">
                {{ resource.type }}
              </span>
            </td>
            <td class="col-uploader">
              <div class="uploader-info">
                <div class="uploader-avatar">
                  <span>{{ getInitials(resource.uploaderName) }}</span>
                </div>
                <span>{{ resource.uploaderName || 'Unknown' }}</span>
              </div>
            </td>
            <td class="col-group">
              <span class="group-name">{{ resource.groupName || '—' }}</span>
            </td>
            <td class="col-date">
              <span>{{ formatDate(resource.date) }}</span>
            </td>
            <td class="col-status">
              <span class="status-pill" :class="resource.status">
                <component :is="getStatusIcon(resource.status)" :size="12" />
                {{ resource.status }}
              </span>
            </td>
            <td class="col-actions">
              <div class="actions-cell">
                <button class="action-icon" @click="openReviewModal(resource)" title="Review">
                  <Eye :size="16" />
                </button>
                <button class="action-icon" @click="openResource(resource)" title="Open">
                  <ExternalLink :size="16" />
                </button>
                <button class="action-icon" @click="downloadResource(resource)" title="Download">
                  <Download :size="16" />
                </button>
                <button class="action-icon danger" @click="deleteResource(resource)" title="Delete">
                  <Trash2 :size="16" />
                </button>
              </div>
            </td>
          </tr>
          
          <tr v-if="filteredResources.length === 0">
            <td colspan="7" class="empty-row">
              <div class="empty-state">
                <FolderOpen :size="48" class="empty-icon" />
                <h4>No resources found</h4>
                <p>Try adjusting your search or filters</p>
                <BaseButton variant="primary" size="small" @click="clearFilters">
                  Clear Filters
                </BaseButton>
              </div>
            </td>
          </tr>
        </tbody>
       </table>
    </div>

    <!-- Pagination -->
    <div v-if="filteredResources.length > 0" class="pagination">
      <button 
        class="pagination-btn" 
        :disabled="currentPage === 1" 
        @click="currentPage--"
      >
        Previous
      </button>
      <div class="pagination-info">
        Page {{ currentPage }} of {{ totalPages }}
        <span class="total-count">({{ filteredResources.length }} resources)</span>
      </div>
      <button 
        class="pagination-btn" 
        :disabled="currentPage === totalPages" 
        @click="currentPage++"
      >
        Next
      </button>
    </div>

    <!-- Review Modal -->
    <Teleport to="body">
      <div v-if="reviewModalOpen" class="modal-overlay" @click.self="closeReviewModal">
        <div class="modal-container">
          <div class="modal-header">
            <div>
              <div class="modal-eyebrow">Review Resource</div>
              <h2 class="modal-title">{{ selectedResource?.name }}</h2>
            </div>
            <button class="modal-close" @click="closeReviewModal">
              <X :size="20" />
            </button>
          </div>
          
          <div class="modal-body">
            <!-- File Preview -->
            <div class="preview-section">
              <div class="file-preview">
                <div class="file-preview-icon" :class="getFileIconClass(selectedResource?.type)">
                  <component :is="getFileIcon(selectedResource?.type)" :size="32" />
                </div>
                <div class="file-preview-info">
                  <strong>{{ selectedResource?.name }}</strong>
                  <span>{{ selectedResource?.type }} • {{ selectedResource?.size }}</span>
                </div>
              </div>
            </div>

            <!-- Resource Details -->
            <div class="info-section">
              <div class="info-row">
                <label>Uploaded by</label>
                <p>{{ selectedResource?.uploaderName || 'Unknown' }}</p>
              </div>
              <div class="info-row">
                <label>Upload date</label>
                <p>{{ formatDate(selectedResource?.date) }}</p>
              </div>
              <div class="info-row">
                <label>Group</label>
                <p>{{ selectedResource?.groupName || '—' }}</p>
              </div>
              <div class="info-row">
                <label>Description</label>
                <p>{{ selectedResource?.description || 'No description provided.' }}</p>
              </div>
            </div>

            <!-- Moderation Decision -->
            <div class="action-section">
              <label>Moderation Decision</label>
              <div class="decision-buttons">
                <button
                  class="decision-btn approve"
                  :class="{ active: selectedResource?.status === 'approved' }"
                  @click="updateStatus('approved')"
                >
                  <CheckCircle :size="16" /> Approve
                </button>
                <button
                  class="decision-btn reject"
                  :class="{ active: selectedResource?.status === 'rejected' }"
                  @click="updateStatus('rejected')"
                >
                  <XCircle :size="16" /> Reject
                </button>
                <button
                  class="decision-btn pending"
                  :class="{ active: selectedResource?.status === 'pending' }"
                  @click="updateStatus('pending')"
                >
                  <Clock :size="16" /> Mark Pending
                </button>
              </div>
            </div>
          </div>
          
          <div class="modal-footer">
            <BaseButton type="button" variant="secondary" @click="closeReviewModal">
              Cancel
            </BaseButton>
            <BaseButton type="button" variant="primary" @click="saveReview">
              Save Changes
            </BaseButton>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import {
  CheckCircle,
  CheckCheck,
  Clock,
  Download,
  Eye,
  ExternalLink,
  File,
  FileSpreadsheet,
  FileText,
  FileCode,
  FolderOpen,
  Search,
  Trash2,
  X,
  XCircle,
} from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import { useResourceStore } from '../../../stores/resourceStore';
import { useToastStore } from '../../../stores/toastStore';
import { downloadResourceFile, openResourceFile } from '../../../utils/resourceFiles';
import { useGroupStore } from '../../../stores/groupStore';

const resourcesStore = useResourceStore();
const groupsStore = useGroupStore();
const toasts = useToastStore();

// Data
const resources = ref([]);
const searchQuery = ref('');
const statusFilter = ref('all');
const typeFilter = ref('all');
const sortBy = ref('date');
const reviewModalOpen = ref(false);
const selectedResource = ref(null);
const currentPage = ref(1);
const itemsPerPage = 10;

// Get initials
const getInitials = (name) => {
  if (!name) return 'U';
  return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
};

// Load resources
const loadResources = async () => {
  if (!groupsStore.groups.length) await groupsStore.fetchGroups();
  await resourcesStore.fetchResources({ admin: 1 });
  resources.value = resourcesStore.resources.map((r) => ({
    ...r,
    groupName: r.groupName || groupsStore.groups.find(g => String(g.id) === String(r.groupId))?.name || 'General',
  }));
};

// Computed
const totalResources = computed(() => resources.value.length);
const approvedCount = computed(() => resources.value.filter(r => r.status === 'approved').length);
const pendingCount = computed(() => resources.value.filter(r => r.status === 'pending').length);
const rejectedCount = computed(() => resources.value.filter(r => r.status === 'rejected').length);

const filteredResources = computed(() => {
  let filtered = [...resources.value];
  const query = searchQuery.value.trim().toLowerCase();
  
  if (query) {
    filtered = filtered.filter(r =>
      r.name?.toLowerCase().includes(query) ||
      r.uploaderName?.toLowerCase().includes(query) ||
      r.type?.toLowerCase().includes(query)
    );
  }
  
  if (statusFilter.value !== 'all') {
    filtered = filtered.filter(r => r.status === statusFilter.value);
  }
  
  if (typeFilter.value !== 'all') {
    filtered = filtered.filter(r => r.type === typeFilter.value);
  }
  
  // Sort
  if (sortBy.value === 'date') {
    filtered.sort((a, b) => new Date(b.date) - new Date(a.date));
  } else if (sortBy.value === 'name') {
    filtered.sort((a, b) => a.name?.localeCompare(b.name));
  } else if (sortBy.value === 'type') {
    filtered.sort((a, b) => a.type?.localeCompare(b.type));
  }
  
  return filtered;
});

const totalPages = computed(() => Math.ceil(filteredResources.value.length / itemsPerPage));

const paginatedResources = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage;
  const end = start + itemsPerPage;
  return filteredResources.value.slice(start, end);
});

// Reset pagination when filters change
const resetPagination = () => {
  currentPage.value = 1;
};

watch([searchQuery, statusFilter, typeFilter, sortBy], resetPagination);

// Helper Methods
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

const getFileIconClass = (type) => {
  switch (type) {
    case 'PDF': return 'file-pdf';
    case 'DOC':
    case 'DOCX': return 'file-doc';
    case 'SHEET':
    case 'XLS':
    case 'XLSX': return 'file-sheet';
    case 'PPT':
    case 'PPTX': return 'file-ppt';
    default: return 'file-default';
  }
};

const getTypeBadgeClass = (type) => {
  switch (type) {
    case 'PDF': return 'type-pdf';
    case 'DOC':
    case 'DOCX': return 'type-doc';
    case 'SHEET':
    case 'XLS':
    case 'XLSX': return 'type-sheet';
    case 'PPT':
    case 'PPTX': return 'type-ppt';
    default: return 'type-default';
  }
};

const getStatusIcon = (status) => {
  if (status === 'approved') return CheckCircle;
  if (status === 'pending') return Clock;
  return XCircle;
};

const formatDate = (dateStr) => {
  if (!dateStr) return 'Unknown';
  const date = new Date(dateStr);
  const now = new Date();
  const diffMs = now - date;
  const diffDays = Math.floor(diffMs / 86400000);
  
  if (diffDays === 0) return 'Today';
  if (diffDays === 1) return 'Yesterday';
  if (diffDays < 7) return `${diffDays} days ago`;
  return date.toLocaleDateString();
};

const openReviewModal = (resource) => {
  selectedResource.value = { ...resource };
  reviewModalOpen.value = true;
};

const closeReviewModal = () => {
  reviewModalOpen.value = false;
  selectedResource.value = null;
};

const updateStatus = (newStatus) => {
  if (selectedResource.value) {
    selectedResource.value.status = newStatus;
  }
};

const saveReview = async () => {
  if (selectedResource.value) {
    const updated = await resourcesStore.updateResource(selectedResource.value.id, {
      status: selectedResource.value.status,
      description: selectedResource.value.description,
    });
    const idx = resources.value.findIndex(r => r.id === updated.id);
    if (idx !== -1) resources.value[idx] = updated;
    toasts.push(`Resource "${updated.name}" updated to ${updated.status}.`);
  }
  closeReviewModal();
};

const approveAll = async () => {
  let approvedCount = 0;
  for (const r of resources.value) {
    if (r.status === 'pending') {
      await resourcesStore.updateResource(r.id, { status: 'approved', description: r.description || '' });
      r.status = 'approved';
      approvedCount++;
    }
  }
  toasts.push(`${approvedCount} pending resources approved.`);
};

const deleteResource = async (resource) => {
  if (confirm(`Delete "${resource.name}"? This action cannot be undone.`)) {
    await resourcesStore.deleteResource(resource.id);
    resources.value = resources.value.filter(r => r.id !== resource.id);
    toasts.push(`Resource "${resource.name}" deleted.`);
  }
};

const downloadResource = async (resource) => {
  try {
    await downloadResourceFile(resource);
  } catch (err) {
    toasts.push(err.message || `Could not download "${resource.name}".`);
  }
};

const openResource = (resource) => {
  try {
    openResourceFile(resource);
  } catch (err) {
    toasts.push(err.message || `Could not open "${resource.name}".`);
  }
};

const clearFilters = () => {
  searchQuery.value = '';
  statusFilter.value = 'all';
  typeFilter.value = 'all';
  sortBy.value = 'date';
  currentPage.value = 1;
};

onMounted(() => {
  loadResources();
});
</script>

<style scoped>
.admin-resources-page {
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

.stat-chip.success { border-left: 3px solid var(--success-color); }
.stat-chip.warning { border-left: 3px solid var(--warning-color); }
.stat-chip.danger { border-left: 3px solid var(--danger-color); }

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
  flex-wrap: wrap;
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

.resources-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
  min-width: 900px;
}

.resources-table th,
.resources-table td {
  padding: 1rem 1rem;
  text-align: left;
  border-bottom: 1px solid var(--border-color);
  vertical-align: middle;
}

.resources-table th {
  background: var(--surface-color);
  font-weight: 600;
  color: var(--text-color);
  white-space: nowrap;
}

.resources-table tr:last-child td {
  border-bottom: none;
}

/* Row status styling */
.resources-table tr.pending {
  background: rgba(245, 158, 11, 0.03);
}

.resources-table tr.rejected {
  background: rgba(229, 57, 53, 0.03);
}

/* Column Widths */
.col-name { width: 30%; }
.col-type { width: 8%; }
.col-uploader { width: 15%; }
.col-group { width: 15%; }
.col-date { width: 12%; }
.col-status { width: 10%; }
.col-actions { width: 10%; }

/* Resource Name Cell */
.resource-name-cell {
  display: flex;
  align-items: center;
  gap: 12px;
}

.file-icon {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  flex-shrink: 0;
}

.file-icon.file-pdf { background: #fee2e2; color: #dc2626; }
.file-icon.file-doc { background: #dbeafe; color: #2563eb; }
.file-icon.file-sheet { background: #dcfce7; color: #16a34a; }
.file-icon.file-ppt { background: #ffedd5; color: #ea580c; }
.file-icon.file-default { background: var(--primary-soft); color: var(--primary-dark); }

.resource-info {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.resource-info strong {
  font-weight: 600;
  color: var(--text-color);
}

.resource-size {
  font-size: 0.7rem;
  color: var(--muted-color);
}

/* Type Badge */
.type-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
}

.type-badge.type-pdf { background: #fee2e2; color: #dc2626; }
.type-badge.type-doc { background: #dbeafe; color: #2563eb; }
.type-badge.type-sheet { background: #dcfce7; color: #16a34a; }
.type-badge.type-ppt { background: #ffedd5; color: #ea580c; }
.type-badge.type-default { background: var(--primary-soft); color: var(--primary-dark); }

/* Uploader Info */
.uploader-info {
  display: flex;
  align-items: center;
  gap: 8px;
}

.uploader-avatar {
  width: 28px;
  height: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, var(--primary-light), var(--primary-color));
  border-radius: 8px;
  color: white;
  font-weight: 600;
  font-size: 0.7rem;
}

/* Group Name */
.group-name {
  color: var(--text-color);
}

/* Status Pill */
.status-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
  text-transform: capitalize;
}

.status-pill.approved {
  background: var(--success-soft);
  color: var(--success-dark);
}

.status-pill.pending {
  background: var(--warning-soft);
  color: var(--warning-dark);
}

.status-pill.rejected {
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
  max-width: 550px;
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
  font-size: 18px;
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
}

/* Preview Section */
.preview-section {
  margin-bottom: 24px;
}

.file-preview {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 16px;
  background: var(--surface-color);
  border-radius: 12px;
}

.file-preview-icon {
  width: 56px;
  height: 56px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
}

.file-preview-icon.file-pdf { background: #fee2e2; color: #dc2626; }
.file-preview-icon.file-doc { background: #dbeafe; color: #2563eb; }
.file-preview-icon.file-sheet { background: #dcfce7; color: #16a34a; }
.file-preview-icon.file-ppt { background: #ffedd5; color: #ea580c; }

.file-preview-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.file-preview-info strong {
  font-size: 15px;
  color: var(--text-color);
}

.file-preview-info span {
  font-size: 12px;
  color: var(--muted-color);
}

/* Info Section */
.info-section {
  display: flex;
  flex-direction: column;
  gap: 16px;
  margin-bottom: 24px;
}

.info-row label {
  display: block;
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--muted-color);
  margin-bottom: 4px;
}

.info-row p {
  margin: 0;
  font-size: 14px;
  color: var(--text-color);
}

/* Action Section */
.action-section label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: var(--text-color);
  margin-bottom: 12px;
}

.decision-buttons {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.decision-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  border-radius: 40px;
  border: 1px solid var(--border-color);
  background: var(--card-color);
  color: var(--text-color);
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
}

.decision-btn.approve.active {
  background: var(--success-color);
  color: white;
  border-color: var(--success-color);
}

.decision-btn.reject.active {
  background: var(--danger-color);
  color: white;
  border-color: var(--danger-color);
}

.decision-btn.pending.active {
  background: var(--warning-color);
  color: white;
  border-color: var(--warning-color);
}

.decision-btn:hover:not(.active) {
  border-color: var(--primary-color);
  color: var(--primary-color);
}

/* Modal Footer */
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
