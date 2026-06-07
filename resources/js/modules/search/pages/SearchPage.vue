<template>
  <section class="page search-page">
    <div class="page-header">
      <div>
        <p class="eyebrow">Academic search</p>
        <h1 class="title">Find resources and topics</h1>
        <p class="muted">Search across your groups and communities.</p>
      </div>
    </div>

    <BaseCard class="search-card">
      <div class="search-bar">
        <Search :size="18" />
        <input
          v-model="query"
          type="search"
          placeholder="Search resources, topics, announcements..."
          @keydown.enter="runSearch"
        />
        <select v-model="filterType">
          <option value="all">All</option>
          <option value="resources">Resources</option>
          <option value="topics">Topics</option>
          <option value="announcements">Announcements</option>
        </select>
        <BaseButton :disabled="query.trim().length < 2 || loading" @click="runSearch">Search</BaseButton>
      </div>
    </BaseCard>

    <p v-if="searched && !loading && total === 0" class="muted empty-note">No results for "{{ lastQuery }}".</p>

    <div v-if="results.resources.length" class="result-section">
      <h3>Resources ({{ results.resources.length }})</h3>
      <ListView>
        <BaseCard v-for="item in results.resources" :key="`r-${item.id}`" class="result-card" @click="openResult(item)">
          <div class="result-head">
            <FileText :size="18" />
            <strong>{{ item.title }}</strong>
            <span class="badge">{{ item.time }}</span>
          </div>
          <p class="muted">{{ item.snippet || 'No description' }}</p>
          <small class="meta">{{ item.groupName || 'General' }} · {{ item.uploaderName || 'Unknown' }}</small>
        </BaseCard>
      </ListView>
    </div>

    <div v-if="results.topics.length" class="result-section">
      <h3>Discussion topics ({{ results.topics.length }})</h3>
      <ListView>
        <BaseCard v-for="item in results.topics" :key="`t-${item.id}`" class="result-card" @click="openResult(item)">
          <div class="result-head">
            <MessageSquare :size="18" />
            <strong>{{ item.title }}</strong>
            <span class="badge">{{ item.time }}</span>
          </div>
          <p class="muted">{{ item.snippet }}</p>
          <small class="meta">{{ item.groupName }} · {{ item.authorName }}</small>
        </BaseCard>
      </ListView>
    </div>

    <div v-if="results.announcements.length" class="result-section">
      <h3>Announcements ({{ results.announcements.length }})</h3>
      <ListView>
        <BaseCard v-for="item in results.announcements" :key="`a-${item.id}`" class="result-card" @click="openResult(item)">
          <div class="result-head">
            <Megaphone :size="18" />
            <strong>{{ item.title }}</strong>
            <span class="badge">{{ item.time }}</span>
          </div>
          <p class="muted">{{ item.snippet }}</p>
          <small class="meta">{{ item.groupName }} · {{ item.authorName }}</small>
        </BaseCard>
      </ListView>
    </div>
  </section>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { FileText, Megaphone, MessageSquare, Search } from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import BaseCard from '../../../shared/components/core/BaseCard.vue';
import ListView from '../../../shared/components/data/ListView.vue';
import { searchService } from '../../../services/searchService';

const route = useRoute();
const router = useRouter();
const query = ref('');
const filterType = ref('all');
const loading = ref(false);
const searched = ref(false);
const lastQuery = ref('');
const results = ref({ resources: [], topics: [], announcements: [] });

const total = computed(() => (
  results.value.resources.length
  + results.value.topics.length
  + results.value.announcements.length
));

const runSearch = async () => {
  const trimmed = query.value.trim();
  if (trimmed.length < 2) return;

  loading.value = true;
  searched.value = true;
  lastQuery.value = trimmed;

  try {
    const response = await searchService.search(trimmed, filterType.value);
    results.value = response.results || { resources: [], topics: [], announcements: [] };
    router.replace({ name: 'search', query: { q: trimmed, type: filterType.value } });
  } finally {
    loading.value = false;
  }
};

const openResult = (item) => {
  if (item.link) router.push(item.link);
};

onMounted(() => {
  if (route.query.q) {
    query.value = String(route.query.q);
    filterType.value = route.query.type ? String(route.query.type) : 'all';
    runSearch();
  }
});

watch(() => route.query.q, (value) => {
  if (value && value !== lastQuery.value) {
    query.value = String(value);
    runSearch();
  }
});
</script>

<style scoped>
.search-card {
  margin-bottom: 1.5rem;
}

.search-bar {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.search-bar input {
  flex: 1;
  border: 1px solid var(--border-color);
  border-radius: var(--radius-sm);
  padding: 0.65rem 0.85rem;
  background: var(--surface-color);
}

.search-bar select {
  border: 1px solid var(--border-color);
  border-radius: var(--radius-sm);
  padding: 0.55rem 0.65rem;
  background: var(--card-color);
}

.result-section {
  margin-bottom: 1.5rem;
}

.result-section h3 {
  margin: 0 0 0.75rem;
  font-size: 1rem;
}

.result-card {
  cursor: pointer;
}

.result-head {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.35rem;
}

.result-head strong {
  flex: 1;
}

.meta {
  color: var(--muted-color);
}

.empty-note {
  text-align: center;
  padding: 2rem 0;
}
</style>
