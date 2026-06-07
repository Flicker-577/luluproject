<template>
  <aside class="sidebar" :class="{ 'sidebar--open': open }">
    <!-- Brand Section with Logo -->
    <div class="sidebar-brand">
      <div class="logo-wrapper">
        <div class="logo-icon">
          <GraduationCap :size="28" />
        </div>
        <div class="logo-text">
          <span class="logo-title">Academia</span>
          <span class="logo-subtitle">Learning Platform</span>
        </div>
      </div>
      <button class="close-btn" @click="$emit('close')">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
      <RouterLink 
        v-for="item in navItems" 
        :key="item.to" 
        :to="item.to" 
        class="nav-item"
        :class="{ active: isActive(item) }"
        @click="$emit('close')"
      >
        <span class="nav-icon">
          <component :is="item.icon" :size="20" />
        </span>
        <span class="nav-text">{{ item.label }}</span>
        <span v-if="item.badge" class="nav-badge">{{ item.badge }}</span>
      </RouterLink>
    </nav>

    <!-- Footer Actions -->
    <div class="sidebar-footer">
      <RouterLink 
        v-if="auth.isAdmin" 
        to="/admin" 
        class="footer-item admin-link"
        @click="$emit('close')"
      >
        <ShieldCheck :size="20" />
        <span>Admin Console</span>
        <span class="admin-badge">Admin</span>
      </RouterLink>
      
      <button class="footer-item logout-btn" @click="logout">
        <LogOut :size="20" />
        <span>Sign Out</span>
      </button>
    </div>
  </aside>
  
  <!-- Overlay -->
  <div v-if="open" class="sidebar-overlay" @click="$emit('close')"></div>
</template>

<script setup>
import { useRouter, useRoute } from 'vue-router';
import { 
  GraduationCap, 
  LayoutDashboard, 
  LogOut, 
  ShieldCheck, 
  Users, 
  FolderOpen,
  UserRound,
  Network,
  Search,
} from '@lucide/vue';
import { useAuthStore } from '../../../stores/authStore';
import { useGroupStore } from '../../../stores/groupStore';
import { useUnreadMessageStore } from '../../../stores/unreadMessageStore';
import { computed, onMounted } from 'vue';

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['close']);
const router = useRouter();
const route = useRoute();
const auth = useAuthStore();
const groups = useGroupStore();
const unread = useUnreadMessageStore();

const navItems = computed(() => [
  { to: '/dashboard', label: 'Dashboard', icon: LayoutDashboard, match: 'dashboard' },
  { to: '/groups', label: 'My Groups', icon: Users, badge: unread.classBadge, match: 'groups' },
  { to: '/communities', label: 'Communities', icon: Network, badge: unread.communityBadge, match: 'communities' },
  { to: '/resources', label: 'Resources', icon: FolderOpen, match: 'resources' },
  { to: '/search', label: 'Search', icon: Search, match: 'search' },
  { to: '/profile', label: 'Profile', icon: UserRound, match: 'profile' },
]);

const isActive = (item) => {
  if (item.match === 'dashboard') return route.path === '/dashboard';
  if (item.match === 'groups') return route.path === '/groups' || route.path.startsWith('/groups/');
  return route.path.startsWith(item.to);
};

const logout = async () => {
  await auth.logout();
  router.push('/login');
};

onMounted(async () => {
  if (!groups.groups.length) await groups.fetchGroups();
  await unread.fetchCounts();
});
</script>

<style scoped>
/* Sidebar Container */
.sidebar {
  position: fixed;
  inset: 0 auto 0 0;
  z-index: 40;
  width: 280px;
  height: 100vh;
  display: flex;
  flex-direction: column;
  background: linear-gradient(180deg, var(--primary-color) 0%, var(--primary-dark) 100%);
  border-right: 1px solid rgba(255, 255, 255, 0.08);
  box-shadow: 4px 0 24px rgba(15, 118, 110, 0.18);
  transform: translateX(0);
  transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Brand Section */
.sidebar-brand {
  padding: 24px 20px 20px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.12);
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.logo-wrapper {
  display: flex;
  align-items: center;
  gap: 12px;
}

.logo-icon {
  width: 44px;
  height: 44px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.16);
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 14px;
  color: white;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
}

.logo-text {
  display: flex;
  flex-direction: column;
}

.logo-title {
  font-size: 1.1rem;
  font-weight: 700;
  color: #ffffff;
  letter-spacing: -0.3px;
}

.logo-subtitle {
  font-size: 0.7rem;
  color: rgba(255, 255, 255, 0.72);
  font-weight: 500;
  letter-spacing: 0.3px;
}

.close-btn {
  width: 32px;
  height: 32px;
  display: none;
  align-items: center;
  justify-content: center;
  border: none;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 8px;
  color: rgba(255, 255, 255, 0.85);
  cursor: pointer;
  transition: all 0.2s ease;
}

.close-btn:hover {
  background: rgba(255, 255, 255, 0.2);
  color: #ffffff;
}

/* Navigation */
.sidebar-nav {
  flex: 1;
  overflow-y: auto;
  padding: 24px 16px;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  margin: 0;
  border-radius: 12px;
  color: rgba(255, 255, 255, 0.82);
  font-size: 0.9rem;
  font-weight: 500;
  transition: all 0.2s ease;
  position: relative;
  text-decoration: none;
}

.nav-icon {
  width: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: rgba(255, 255, 255, 0.65);
  transition: color 0.2s ease;
}

.nav-text {
  flex: 1;
}

.nav-badge {
  padding: 2px 8px;
  background: #ef4444;
  color: white;
  font-size: 0.65rem;
  font-weight: 600;
  border-radius: 20px;
  line-height: 1.2;
}

.nav-item:hover {
  background: rgba(255, 255, 255, 0.12);
  color: #ffffff;
}

.nav-item:hover .nav-icon {
  color: #ffffff;
}

.nav-item.active {
  background: rgba(255, 255, 255, 0.18);
  color: #ffffff;
  box-shadow: inset 3px 0 0 #ffffff;
}

.nav-item.active .nav-icon {
  color: #ffffff;
}

/* Footer */
.sidebar-footer {
  padding: 20px;
  border-top: 1px solid rgba(255, 255, 255, 0.12);
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.footer-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border-radius: 12px;
  font-size: 0.875rem;
  font-weight: 500;
  transition: all 0.2s ease;
  cursor: pointer;
}

.admin-link {
  color: #f59e0b;
  background: rgba(245, 158, 11, 0.08);
  text-decoration: none;
}

.admin-link:hover {
  background: rgba(245, 158, 11, 0.15);
  transform: translateX(2px);
}

.admin-badge {
  margin-left: auto;
  padding: 2px 8px;
  background: #f59e0b;
  color: white;
  font-size: 0.6rem;
  font-weight: 700;
  border-radius: 20px;
  text-transform: uppercase;
}

.logout-btn {
  border: none;
  background: transparent;
  color: rgba(255, 255, 255, 0.78);
  width: 100%;
  text-align: left;
}

.logout-btn:hover {
  background: rgba(255, 255, 255, 0.12);
  color: #ffffff;
}

/* Scrollbar Styling */
.sidebar-nav::-webkit-scrollbar {
  width: 4px;
}

.sidebar-nav::-webkit-scrollbar-track {
  background: transparent;
}

.sidebar-nav::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.25);
  border-radius: 4px;
}

.sidebar-nav::-webkit-scrollbar-thumb:hover {
  background: rgba(255, 255, 255, 0.4);
}

/* Overlay */
.sidebar-overlay {
  position: fixed;
  inset: 0;
  z-index: 35;
  background: rgba(0, 0, 0, 0.4);
  backdrop-filter: blur(4px);
  animation: fadeIn 0.2s ease;
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

/* Mobile Styles */
@media (max-width: 920px) {
  .sidebar {
    transform: translateX(-100%);
    box-shadow: none;
  }

  .sidebar--open {
    transform: translateX(0);
    box-shadow: 20px 0 40px rgba(0, 0, 0, 0.15);
  }

  .close-btn {
    display: flex;
  }

  .sidebar-brand {
    padding: 16px 20px;
  }
  
  .sidebar-nav {
    padding: 20px 16px;
  }
}
</style>
