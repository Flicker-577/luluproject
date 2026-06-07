<template>
  <header class="navbar">
    <button class="menu-button" type="button" aria-label="Open navigation menu" @click="$emit('toggle-menu')">
      <Menu :size="22" />
    </button>
    <div class="brand-info">
      <strong>Academia</strong>
      <p class="muted">Learning Platform</p>
    </div>
    <form class="search-form" @submit.prevent="goSearch">
      <Search :size="16" />
      <input v-model="searchQuery" type="search" placeholder="Search resources & topics..." />
    </form>
    <div class="navbar-actions">
      <div class="user-info">
        <div class="user-avatar-small">
          <span class="avatar-initials">{{ getInitials(auth.user?.name) }}</span>
        </div>
        <div class="user-details">
          <span class="user-name">{{ auth.user?.name || 'Guest User' }}</span>
          <span class="user-role">{{ auth.user?.role || 'Student' }}</span>
        </div>
      </div>
      <RouterLink to="/notifications" class="icon-link" title="Notifications">
        <Bell :size="20" />
        <span v-if="unreadCount" class="unread-badge">{{ unreadCount > 9 ? '9+' : unreadCount }}</span>
      </RouterLink>
    </div>
  </header>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { Bell, Menu, Search } from '@lucide/vue';
import { useAuthStore } from '../../../stores/authStore';
import { notificationService } from '../../../services/notificationService';

defineEmits(['toggle-menu']);
const auth = useAuthStore();
const router = useRouter();
const searchQuery = ref('');
const unreadCount = ref(0);

const getInitials = (name) => {
  if (!name) return 'GU';
  return name.split(' ').map((n) => n[0]).join('').toUpperCase().slice(0, 2);
};

const goSearch = () => {
  const query = searchQuery.value.trim();
  if (query.length < 2) return;
  router.push({ name: 'search', query: { q: query } });
};

onMounted(async () => {
  try {
    unreadCount.value = await notificationService.unreadCount();
  } catch {
    unreadCount.value = 0;
  }
});
</script>

<style scoped>
.navbar {
  min-height: 5.5rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0 2rem;
  background: var(--card-color);
  border-bottom: 1px solid var(--border-color);
}

.navbar p {
  margin: 0.15rem 0 0;
  font-size: 0.8rem;
}

.brand-info strong {
  font-size: 1.05rem;
  font-weight: 600;
}

.search-form {
  flex: 1;
  max-width: 420px;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.45rem 0.75rem;
  border: 1px solid var(--border-color);
  border-radius: 999px;
  background: var(--surface-color);
}

.search-form input {
  flex: 1;
  border: none;
  background: transparent;
  outline: none;
  font-size: 0.875rem;
}

.navbar-actions {
  display: inline-flex;
  align-items: center;
  gap: 1rem;
}

.menu-button {
  width: 2.5rem;
  height: 2.5rem;
  display: none;
  place-items: center;
  flex: 0 0 auto;
  border: none;
  border-radius: var(--radius-sm);
  color: var(--text-color);
  background: transparent;
  cursor: pointer;
  transition: all 0.2s ease;
}

.menu-button:hover {
  color: var(--primary-color);
  background: var(--primary-soft);
}

.user-info {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.4rem 1rem 0.4rem 0.6rem;
  border-radius: 40px;
  background: var(--surface-color);
  transition: all 0.2s ease;
  cursor: default;
}

.user-info:hover {
  background: var(--primary-soft);
}

.user-avatar-small {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
  border-radius: 50%;
  color: white;
  font-weight: 600;
  font-size: 0.85rem;
}

.user-details {
  display: flex;
  flex-direction: column;
  line-height: 1.3;
}

.user-name {
  font-weight: 600;
  font-size: 0.85rem;
  color: var(--text-color);
}

.user-role {
  font-size: 0.7rem;
  color: var(--muted-color);
  font-weight: 500;
}

.icon-link {
  position: relative;
  width: 2.25rem;
  height: 2.25rem;
  display: grid;
  place-items: center;
  border-radius: var(--radius-sm);
  color: var(--muted-color);
  background: var(--surface-color);
  transition: all 0.2s ease;
}

.icon-link:hover {
  color: var(--primary-color);
  background: var(--primary-soft);
}

.unread-badge {
  position: absolute;
  top: -4px;
  right: -4px;
  min-width: 1.1rem;
  height: 1.1rem;
  padding: 0 0.2rem;
  border-radius: 999px;
  background: var(--danger-color, #dc2626);
  color: #fff;
  font-size: 0.65rem;
  font-weight: 700;
  display: grid;
  place-items: center;
}

@media (max-width: 920px) {
  .navbar {
    padding: 0 1rem;
  }

  .menu-button {
    display: grid;
  }

  .search-form {
    display: none;
  }
}

@media (max-width: 768px) {
  .user-details {
    display: none;
  }

  .user-info {
    padding: 0.4rem;
  }
}

@media (max-width: 560px) {
  .navbar {
    padding: 0 0.75rem;
  }

  .brand-info strong {
    display: block;
    max-width: 11rem;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 0.875rem;
  }

  .brand-info p {
    display: none;
  }
}
</style>
