<template>
  <section class="page groups-page">
    <!-- Hero Section -->
    <div class="hero-section">
      <div class="hero-backdrop"></div>
      <div class="page-header">
        <div class="header-content">
          <div class="eyebrow-wrapper">
            <span class="eyebrow">My Groups</span>
            <span class="badge gradient">{{ groups.joinedGroups.length }} active</span>
          </div>
          <h1 class="title">Class and joined academic spaces</h1>
          <p class="description muted">Access your courses, communities, and collaborative workspaces.</p>
        </div>
      </div>
    </div>

    <!-- Groups Grid -->
    <div class="groups-container">
      <div v-if="groups.joinedGroups.length === 0" class="empty-state">
        <div class="empty-icon-wrapper">
          <Users :size="48" stroke-width="1.5" />
        </div>
        <h4>No groups yet</h4>
        <p class="muted">You haven't joined any groups or communities yet.</p>
      </div>

      <div v-else class="groups-grid">
        <div
          v-for="group in groups.joinedGroups"
          :key="group.id"
          class="group-card"
          :class="{ community: group.type === 'community' }"
          @click="$router.push(`/groups/${group.id}`)"
        >
          <div class="card-header">
            <div class="group-badge">
              <span class="badge primary">{{ group.code }}</span>
              <span v-if="group.type === 'community'" class="badge community">Community</span>
            </div>
            <span class="member-count">
              <Users :size="14" />
              {{ group.members?.length || 0 }} members
            </span>
          </div>
          <h3 class="group-name">{{ group.name }}</h3>
          <p class="group-description muted">{{ group.description || 'No description provided.' }}</p>
          <div class="card-footer">
            <BaseButton variant="primary" size="small">Open workspace →</BaseButton>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { onMounted } from 'vue';
import { Users } from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import { useGroupStore } from '../../../stores/groupStore';

const groups = useGroupStore();

onMounted(() => {
  if (!groups.groups.length) groups.fetchGroups();
});
</script>

<style scoped>
.groups-page {
  padding: 0;
}

/* Hero Section */
.hero-section {
  position: relative;
  margin-bottom: 2rem;
  border-radius: 1.5rem;
  overflow: hidden;
}

.hero-backdrop {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
  opacity: 0.06;
  border-radius: 1.5rem;
  pointer-events: none;
}

.page-header {
  position: relative;
  padding: 1.5rem;
  background: rgba(255, 255, 255, 0.7);
  backdrop-filter: blur(12px);
  border-radius: 1.5rem;
  border: 1px solid rgba(255, 255, 255, 0.3);
}

.header-content {
  max-width: 600px;
}

.eyebrow-wrapper {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 0.75rem;
  flex-wrap: wrap;
}

.eyebrow {
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--primary-color);
}

.badge.gradient {
  background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
  color: white;
  padding: 0.2rem 0.7rem;
  border-radius: 2rem;
  font-size: 0.7rem;
  font-weight: 600;
}

.title {
  font-size: clamp(1.5rem, 4vw, 2.2rem);
  font-weight: 800;
  margin: 0.25rem 0 0.5rem;
  color: var(--text-color);
}

.description {
  font-size: 0.9rem;
  line-height: 1.5;
  margin: 0;
}

/* Groups Container */
.groups-container {
  background: var(--card-color);
  border-radius: 1rem;
  padding: 0.25rem;
}

.groups-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 1.25rem;
}

.group-card {
  background: var(--surface-color);
  border: 1px solid var(--border-color);
  border-radius: 1rem;
  padding: 1.25rem;
  transition: all 0.25s ease;
  cursor: pointer;
}

.group-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-md);
  border-color: var(--primary-light);
  background: var(--card-color);
}

.group-card.community {
  border-left: 4px solid var(--primary-color);
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.group-badge {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.badge {
  display: inline-block;
  padding: 0.2rem 0.6rem;
  border-radius: 0.5rem;
  font-size: 0.7rem;
  font-weight: 600;
}

.badge.primary {
  background: var(--primary-soft);
  color: var(--primary-dark);
}

.badge.community {
  background: var(--secondary-soft);
  color: var(--secondary-dark);
}

.member-count {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.75rem;
  color: var(--muted-color);
}

.group-name {
  font-size: 1.1rem;
  font-weight: 700;
  margin: 0 0 0.5rem 0;
  color: var(--text-color);
}

.group-description {
  font-size: 0.85rem;
  line-height: 1.4;
  margin: 0 0 1rem 0;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.card-footer {
  display: flex;
  justify-content: flex-end;
  padding-top: 0.75rem;
  border-top: 1px solid var(--border-color);
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 4rem 2rem;
  background: var(--surface-color);
  border-radius: 1rem;
  border: 1px solid var(--border-color);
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
  font-size: 1.2rem;
  margin: 0 0 0.5rem;
  color: var(--text-color);
}

/* Responsive */
@media (max-width: 768px) {
  .groups-grid {
    grid-template-columns: 1fr;
  }
  
  .hero-section {
    margin-bottom: 1rem;
  }
  
  .page-header {
    padding: 1rem;
  }
  
  .title {
    font-size: 1.5rem;
  }
}
</style>