<template>
  <div class="data-table-container">
    <BaseCard :padded="false" class="data-table-card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th
                v-for="column in columns"
                :key="column.key"
                @click="sort(column.key)"
                :class="{ sorted: sortKey === column.key }"
              >
                <div class="th-content">
                  {{ column.label }}
                  <span class="sort-icon">
                    <ArrowUp
                      v-if="sortKey === column.key && asc"
                      :size="14"
                    />
                    <ArrowDown
                      v-else-if="sortKey === column.key && !asc"
                      :size="14"
                    />
                    <UnfoldVertical
                      v-else
                      :size="14"
                      class="unsorted-icon"
                    />
                  </span>
                </div>
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in pageRows" :key="row.id" class="data-row">
              <td v-for="column in columns" :key="column.key">
                <span class="cell-content">
                  {{ row[column.key] }}
                </span>
              </td>
            </tr>
            <tr v-if="pageRows.length === 0" class="empty-row">
              <td :colspan="columns.length">
                <div class="empty-state">
                  <Database :size="32" />
                  <p>No data available</p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="totalPages > 1" class="pagination">
        <div class="pagination-info">
          Showing <strong>{{ startRow + 1 }}-{{ endRow }}</strong> of <strong>{{ sortedRows.length }}</strong> entries
        </div>
        <div class="pagination-controls">
          <button
            class="page-btn"
            :disabled="page === 1"
            @click="page = Math.max(1, page - 1)"
          >
            <ChevronLeft :size="16" />
            Previous
          </button>
          <div class="page-numbers">
            <button
              v-for="p in visiblePages"
              :key="p"
              class="page-number"
              :class="{ active: page === p }"
              @click="page = p"
            >
              {{ p }}
            </button>
          </div>
          <button
            class="page-btn"
            :disabled="page === totalPages"
            @click="page = Math.min(totalPages, page + 1)"
          >
            Next
            <ChevronRight :size="16" />
          </button>
        </div>
      </div>
    </BaseCard>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import {
  ArrowUp,
  ArrowDown,
  UnfoldVertical,
  ChevronLeft,
  ChevronRight,
  Database,
} from '@lucide/vue';
import BaseCard from '../core/BaseCard.vue';

const props = defineProps({
  rows: { type: Array, default: () => [] },
  columns: { type: Array, default: () => [] },
  pageSize: { type: Number, default: 8 },
});

const page = ref(1);
const sortKey = ref('');
const asc = ref(true);

const sortedRows = computed(() => {
  if (!sortKey.value) return [...props.rows];
  return [...props.rows].sort((a, b) => {
    const aVal = a[sortKey.value] ?? '';
    const bVal = b[sortKey.value] ?? '';
    const comparison = String(aVal).localeCompare(String(bVal));
    return asc.value ? comparison : -comparison;
  });
});

const totalPages = computed(() =>
  Math.max(1, Math.ceil(sortedRows.value.length / props.pageSize))
);

const pageRows = computed(() =>
  sortedRows.value.slice(
    (page.value - 1) * props.pageSize,
    page.value * props.pageSize
  )
);

const startRow = computed(() => (page.value - 1) * props.pageSize);
const endRow = computed(() =>
  Math.min(page.value * props.pageSize, sortedRows.value.length)
);

const visiblePages = computed(() => {
  const total = totalPages.value;
  const current = page.value;
  const delta = 1;
  const range = [];
  for (
    let i = Math.max(2, current - delta);
    i <= Math.min(total - 1, current + delta);
    i++
  ) {
    range.push(i);
  }
  const pages = [1];
  if (range[0] > 2) pages.push('...');
  pages.push(...range);
  if (range[range.length - 1] < total - 1) pages.push('...');
  if (total > 1) pages.push(total);
  return pages;
});

const sort = (key) => {
  if (sortKey.value === key) {
    asc.value = !asc.value;
  } else {
    sortKey.value = key;
    asc.value = true;
  }
  page.value = 1;
};
</script>

<style scoped>
.data-table-container {
  width: 100%;
}

.data-table-card {
  overflow: hidden;
  border-radius: 1rem;
  box-shadow: var(--shadow-sm);
  transition: box-shadow 0.2s ease;
}

.data-table-card:hover {
  box-shadow: var(--shadow-md);
}

.table-wrapper {
  overflow-x: auto;
  scrollbar-width: thin;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
}

.data-table thead tr {
  background: linear-gradient(135deg, var(--primary-soft), var(--secondary-soft));
  border-bottom: 1px solid var(--border-color);
}

.data-table th {
  padding: 1rem 1rem;
  text-align: left;
  font-weight: 600;
  color: var(--primary-dark);
  cursor: pointer;
  user-select: none;
  transition: background 0.2s ease;
}

.data-table th:hover {
  background: rgba(102, 126, 234, 0.1);
}

.th-content {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  justify-content: space-between;
}

.sort-icon {
  display: inline-flex;
  align-items: center;
  opacity: 0.6;
}

.unsorted-icon {
  opacity: 0.3;
}

.data-table td {
  padding: 1rem 1rem;
  border-bottom: 1px solid var(--border-color);
  color: var(--text-color);
}

.data-row {
  transition: background 0.2s ease;
}

.data-row:hover {
  background: var(--primary-soft);
  cursor: pointer;
}

.cell-content {
  display: block;
  word-break: break-word;
}

.empty-row td {
  text-align: center;
  padding: 3rem 1rem;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
  color: var(--muted-color);
}

.empty-state svg {
  opacity: 0.5;
}

/* Pagination */
.pagination {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 1.25rem;
  border-top: 1px solid var(--border-color);
  background: var(--card-color);
  flex-wrap: wrap;
  gap: 1rem;
}

.pagination-info {
  font-size: 0.8rem;
  color: var(--muted-color);
}

.pagination-info strong {
  color: var(--text-color);
  font-weight: 600;
}

.pagination-controls {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.page-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.4rem 0.9rem;
  border-radius: 2rem;
  background: transparent;
  border: 1px solid var(--border-color);
  color: var(--text-color);
  font-weight: 500;
  font-size: 0.8rem;
  cursor: pointer;
  transition: all 0.2s ease;
}

.page-btn:hover:not(:disabled) {
  background: var(--primary-color);
  color: white;
  border-color: var(--primary-color);
}

.page-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.page-numbers {
  display: flex;
  gap: 0.25rem;
}

.page-number {
  min-width: 2rem;
  height: 2rem;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 0.5rem;
  background: transparent;
  border: none;
  color: var(--text-color);
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
}

.page-number:hover {
  background: var(--secondary-soft);
}

.page-number.active {
  background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
  color: white;
  box-shadow: 0 2px 6px rgba(102, 126, 234, 0.3);
}

/* Responsive */
@media (max-width: 640px) {
  .pagination {
    flex-direction: column;
    align-items: stretch;
    text-align: center;
  }
  .pagination-controls {
    justify-content: center;
  }
  .data-table th,
  .data-table td {
    padding: 0.75rem;
  }
}
</style>