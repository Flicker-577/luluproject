<template>
  <div class="resources-page">
    <!-- Page Header -->
    <div class="page-header">
      <div>
        <div class="header-badge">Resources</div>
        <h1 class="page-title">Shared academic files</h1>
        <p class="page-description">Browse, download, and manage study materials shared by your peers.</p>
      </div>
      <div class="header-actions">
        <div class="filter-group">
          <Filter :size="16" class="filter-icon" />
          <select v-model="filters.type" @change="load" class="filter-select">
            <option>All</option>
            <option>IMAGE</option>
            <option>AUDIO</option>
            <option>PDF</option>
            <option>DOC</option>
            <option>DOCX</option>
            <option>PPT</option>
            <option>PPTX</option>
            <option>XLS</option>
            <option>XLSX</option>
            <option>SHEET</option>
          </select>
        </div>
        <BaseButton variant="primary" @click="upload">
          <Upload :size="16" /> Upload Resource
        </BaseButton>
        <input
          ref="fileInput"
          type="file"
          class="sr-only"
          accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.csv,image/*,audio/*,.webm,.mp3,.wav,.ogg,.m4a"
          @change="onFileSelected"
        />
      </div>
    </div>

    <!-- Stats Row -->
    <div class="stats-row">
      <div class="stat-chip">
        <FileText :size="16" />
        <span class="stat-value">{{ resources.resources.length }}</span>
        <span class="stat-label">Total Files</span>
      </div>
      <div class="stat-chip">
        <File :size="16" />
        <span class="stat-value">{{ pdfCount }}</span>
        <span class="stat-label">PDFs</span>
      </div>
      <div class="stat-chip">
        <FileCode :size="16" />
        <span class="stat-value">{{ docCount }}</span>
        <span class="stat-label">Documents</span>
      </div>
      <div class="stat-chip">
        <FileSpreadsheet :size="16" />
        <span class="stat-value">{{ sheetCount }}</span>
        <span class="stat-label">Spreadsheets</span>
      </div>
      <div class="stat-chip">
        <FileText :size="16" />
        <span class="stat-value">{{ photoCount }}</span>
        <span class="stat-label">Photos</span>
      </div>
      <div class="stat-chip">
        <File :size="16" />
        <span class="stat-value">{{ audioCount }}</span>
        <span class="stat-label">Voice notes</span>
      </div>
    </div>

    <!-- Resources Table -->
    <div class="table-wrapper">
      <div v-if="resources.resources.length === 0" class="empty-state">
        <div class="empty-icon-wrapper">
          <FolderOpen :size="48" stroke-width="1.5" />
        </div>
        <h4>No resources yet</h4>
        <p class="muted">Upload study materials to share with your group.</p>
        <BaseButton variant="primary" @click="upload">
          <Upload :size="16" /> Upload first resource
        </BaseButton>
      </div>

      <div v-else>
        <table class="resources-table">
          <thead>
            <tr>
              <th class="col-name">File Name</th>
              <th class="col-type">Type</th>
              <th class="col-size">Size</th>
              <th class="col-date">Date Uploaded</th>
              <th class="col-group">Group</th>
              <th class="col-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="resource in resources.resources" :key="resource.id">
              <td class="col-name">
                <div class="resource-name-cell">
                  <img
                    v-if="isPhotoAttachment(resource)"
                    :src="attachmentViewUrl(resource)"
                    :alt="resource.name"
                    class="resource-thumb"
                    @click="openResource(resource)"
                  />
                  <div v-else class="file-icon" :class="resource.type.toLowerCase()">
                    <component :is="getFileIcon(resource.type)" :size="18" />
                  </div>
                  <div class="resource-name-meta">
                    <span class="file-name">{{ resource.name }}</span>
                    <AuthenticatedAudio
                      v-if="isAudioAttachment(resource)"
                      :key="`resource-audio-${resource.id}`"
                      class="resource-audio-inline"
                      :media="resource"
                    />
                  </div>
                </div>
              </td>
              <td class="col-type">
                <span class="type-badge" :class="resource.type.toLowerCase()">
                  {{ resourceTypeLabel(resource) }}
                </span>
              </td>
              <td class="col-size">{{ resource.size || '—' }}</td>
              <td class="col-date">{{ formatDate(resource.date) }}</td>
              <td class="col-group">
                <span class="group-name">{{ resource.groupName || 'General' }}</span>
              </td>
              <td class="col-actions">
                <div class="actions-cell">
                  <button
                    v-if="!isResourceOwner(resource, auth.user?.id)"
                    class="action-icon"
                    @click="downloadResource(resource)"
                    title="Download"
                  >
                    <Download :size="16" />
                  </button>
                  <button class="action-icon" @click="openResource(resource)" title="Open">
                    <ExternalLink :size="16" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { 
  Upload, 
  Filter, 
  Download, 
  ExternalLink, 
  FolderOpen, 
  FileText, 
  File, 
  FileSpreadsheet, 
  FileCode 
} from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import AuthenticatedAudio from '../../../shared/components/media/AuthenticatedAudio.vue';
import { useResourceStore } from '../../../stores/resourceStore';
import { useToastStore } from '../../../stores/toastStore';
import { useGroupStore } from '../../../stores/groupStore';
import { useAuthStore } from '../../../stores/authStore';
import {
  attachmentViewUrl,
  detectMediaKind,
  downloadResourceFile,
  isAudioAttachment,
  isPhotoAttachment,
  isResourceOwner,
  openResourceFile,
} from '../../../utils/resourceFiles';

const resources = useResourceStore();
const groups = useGroupStore();
const toasts = useToastStore();
const auth = useAuthStore();

const filters = reactive({ type: 'All' });
const fileInput = ref(null);

// Computed stats
const pdfCount = computed(() => resources.resources.filter(r => r.type === 'PDF').length);
const docCount = computed(() => resources.resources.filter(r => ['DOC', 'DOCX'].includes(r.type)).length);
const sheetCount = computed(() => resources.resources.filter(r => ['SHEET', 'XLS', 'XLSX'].includes(r.type)).length);
const photoCount = computed(() => resources.resources.filter(r => r.type === 'IMAGE').length);
const audioCount = computed(() => resources.resources.filter(r => r.type === 'AUDIO').length);

const resourceTypeLabel = (resource) => {
  if (isPhotoAttachment(resource)) return 'Photo';
  if (isAudioAttachment(resource)) return 'Voice note';
  return resource.type;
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
    case 'IMAGE': return FileText;
    case 'AUDIO': return File;
    default: return File;
  }
};

const formatDate = (dateStr) => {
  if (!dateStr) return 'Just now';
  const date = new Date(dateStr);
  const now = new Date();
  const diffMs = now - date;
  const diffDays = Math.floor(diffMs / 86400000);
  
  if (diffDays === 0) return 'Today';
  if (diffDays === 1) return 'Yesterday';
  if (diffDays < 7) return `${diffDays} days ago`;
  return date.toLocaleDateString();
};

const load = async () => {
  await resources.fetchResources(filters);
  // Enhance resources with group names
  resources.resources.forEach(r => {
    if (r.groupId && groups.groups.length) {
      const group = groups.groups.find(g => String(g.id) === String(r.groupId));
      if (group) r.groupName = group.name;
    }
  });
};

const upload = async () => {
  if (!groups.groups.length) await groups.fetchGroups();
  fileInput.value?.click();
};

const onFileSelected = async (event) => {
  const [file] = event.target.files || [];
  event.target.value = '';
  if (!file) return;

  if (!groups.groups.length) await groups.fetchGroups();
  const defaultGroup = groups.joinedGroups?.[0] || groups.groups[0];
  const mediaKind = detectMediaKind(file);
  const resource = await resources.createResource({
    groupId: defaultGroup?.id || null,
    name: file.name,
    file,
  });
  const label = mediaKind === 'photo' ? 'Photo' : mediaKind === 'audio' ? 'Voice note' : 'Resource';
  toasts.push(`${label} "${resource.name}" uploaded.`);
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

onMounted(async () => {
  if (!groups.groups.length) await groups.fetchGroups();
  await load();
});
</script>

<style scoped>
.resources-page {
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

.header-actions {
  display: flex;
  gap: 12px;
  align-items: center;
  flex-wrap: wrap;
}

/* Filter Group */
.filter-group {
  display: flex;
  align-items: center;
  gap: 8px;
  background: var(--surface-color);
  padding: 0 16px;
  border-radius: 12px;
  border: 1px solid var(--border-color);
  height: 44px;
}

.filter-icon {
  color: var(--muted-color);
}

.filter-select {
  border: none;
  background: transparent;
  padding: 8px 4px;
  font-weight: 500;
  color: var(--text-color);
  cursor: pointer;
  font-size: 14px;
}

.filter-select:focus {
  outline: none;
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
  min-width: 800px;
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

/* Column Widths */
.col-name { width: 30%; }
.col-type { width: 10%; }
.col-size { width: 10%; }
.col-date { width: 15%; }
.col-group { width: 20%; }
.col-actions { width: 15%; }

/* Resource Name Cell */
.resource-name-cell {
  display: flex;
  align-items: center;
  gap: 12px;
}

.resource-thumb {
  width: 40px;
  height: 40px;
  object-fit: cover;
  border-radius: 8px;
  cursor: pointer;
  border: 1px solid var(--border-color);
  flex-shrink: 0;
}

.resource-name-meta {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  min-width: 0;
}

.resource-audio-inline {
  width: min(240px, 100%);
  height: 32px;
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

.file-icon.pdf { background: #fee2e2; color: #dc2626; }
.file-icon.doc,
.file-icon.docx { background: #e0f2fe; color: #0284c7; }
.file-icon.sheet,
.file-icon.xls,
.file-icon.xlsx { background: #dcfce7; color: #16a34a; }
.file-icon.ppt,
.file-icon.pptx { background: #ffedd5; color: #ea580c; }
.file-icon.file { background: var(--primary-soft); color: var(--primary-dark); }

.file-name {
  font-weight: 500;
  color: var(--text-color);
  font-size: 0.875rem;
}

/* Type Badge */
.type-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
}

.type-badge.pdf {
  background: #fee2e2;
  color: #dc2626;
}

.type-badge.doc,
.type-badge.docx {
  background: #e0f2fe;
  color: #0284c7;
}

.type-badge.sheet,
.type-badge.xls,
.type-badge.xlsx {
  background: #dcfce7;
  color: #16a34a;
}

.type-badge.ppt,
.type-badge.pptx {
  background: #ffedd5;
  color: #ea580c;
}

/* Size and Date */
.col-size,
.col-date {
  color: var(--muted-color);
  font-size: 0.85rem;
}

/* Group Name */
.group-name {
  color: var(--text-color);
  font-size: 0.85rem;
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

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 60px 20px;
}

.empty-icon-wrapper {
  width: 80px;
  height: 80px;
  margin: 0 auto 1rem;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--primary-soft);
  border-radius: 50%;
  color: var(--primary-color);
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
  
  .header-actions {
    width: 100%;
    justify-content: space-between;
  }
  
  .filter-group {
    flex: 1;
  }
  
  .resources-table th,
  .resources-table td {
    padding: 0.75rem;
  }
  
  .resource-name-cell {
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
  }
  
  .actions-cell {
    flex-direction: column;
  }
  
  .action-icon {
    width: 28px;
    height: 28px;
  }
}
</style>
