<template>
  <div class="admin-layout" :class="{ 'sidebar-open': sidebarOpen }">
    <!-- Mobile Menu Overlay -->
    <div v-if="sidebarOpen" class="admin-overlay" @click="closeSidebar"></div>
    
    <!-- Admin Sidebar -->
    <aside class="admin-sidebar" :class="{ 'sidebar-mobile-open': sidebarOpen }">
      <div class="admin-sidebar-header">
        <RouterLink to="/admin" class="admin-brand" @click="closeSidebar">
          <ShieldCheck :size="24" />
          <span>Admin Console</span>
        </RouterLink>
        <button class="mobile-close-btn" @click="closeSidebar">
          <X :size="24" />
        </button>
      </div>
      
      <nav class="admin-nav">
        <RouterLink 
          v-for="item in visibleNavItems" 
          :key="item.to" 
          :to="item.to" 
          class="admin-nav-item"
          :class="{ active: isActive(item.to) }"
          @click="closeSidebar"
        >
          <component :is="item.icon" :size="19" />
          <span>{{ item.label }}</span>
        </RouterLink>
      </nav>
      
      <div class="admin-sidebar-footer">
        <button class="admin-logout-btn" @click="logout">
          <LogOut :size="19" />
          <span>Logout</span>
        </button>
      </div>
    </aside>
    
    <!-- Main Content Area -->
    <div class="admin-workspace">
      <header class="admin-topbar">
        <!-- Hamburger Menu Button -->
        <button class="mobile-menu-btn" @click="toggleSidebar">
          <Menu :size="22" />
        </button>
        
        <div class="admin-topbar-title">
          <strong>Academia Administration</strong>
          <p class="muted">Backend moderation, oversight, and reporting workspace</p>
        </div>
        <div class="admin-topbar-actions">
          <div class="admin-user-info">
            <div class="admin-avatar">
              <span>{{ getInitials(auth.user?.name) }}</span>
            </div>
            <div class="admin-user-details">
              <span class="admin-user-name">{{ auth.user?.name || 'Admin User' }}</span>
              <span class="admin-user-role">{{ auth.isSuperAdmin ? 'Super Admin' : (auth.universityName || 'University Admin') }}</span>
            </div>
          </div>
          <span class="admin-badge">{{ auth.isSuperAdmin ? 'Platform' : 'Admin mode' }}</span>
        </div>
      </header>
      
      <!-- Only this main section scrolls -->
      <main class="admin-main">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { 
  BarChart3, 
  BookOpen, 
  Building2,
  FileCheck, 
  LayoutDashboard, 
  LogOut, 
  School, 
  ShieldCheck, 
  Users,
  Network,
  Menu,
  X
} from '@lucide/vue';
import { useAuthStore } from '../../../stores/authStore';

const router = useRouter();
const route = useRoute();
const auth = useAuthStore();
const sidebarOpen = ref(false);

const adminNavItems = [
  { to: '/admin', label: 'Overview', icon: LayoutDashboard },
  { to: '/admin/universities', label: 'Universities', icon: Building2, superAdminOnly: true },
  { to: '/admin/students', label: 'Students', icon: Users },
  { to: '/admin/courses', label: 'Courses', icon: BookOpen },
  { to: '/admin/groups', label: 'Class Groups', icon: School },
  { to: '/admin/communities', label: 'Communities', icon: Network },
  { to: '/admin/resources', label: 'Resources', icon: FileCheck },
  { to: '/admin/reports', label: 'Reports', icon: BarChart3 },
  { to: '/admin/profile', label: 'Profile', icon: BarChart3 },
];

const visibleNavItems = computed(() => adminNavItems.filter(
  (item) => !item.superAdminOnly || auth.isSuperAdmin,
));

const isActive = (path) => {
  if (path === '/admin') return route.path === '/admin';
  return route.path.startsWith(path);
};

const getInitials = (name) => {
  if (!name) return 'AD';
  return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
};

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value;
};

const closeSidebar = () => {
  sidebarOpen.value = false;
};

const logout = async () => {
  await auth.logout();
  router.push('/login');
};

watch(() => route.path, () => {
  if (window.innerWidth < 768) {
    closeSidebar();
  }
});
</script>

<style scoped>
.admin-layout {
  display: flex;
  height: 100vh;
  overflow: hidden;
  background: var(--background-color);
}

/* Overlay */
.admin-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.5);
  z-index: 39;
  animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

/* Sidebar Styles */
.admin-sidebar {
  position: fixed;
  left: 0;
  top: 0;
  width: 280px;
  height: 100vh;
  display: flex;
  flex-direction: column;
  background: linear-gradient(180deg, var(--primary-color) 0%, var(--primary-dark) 100%);
  color: rgba(255, 255, 255, 0.9);
  border-right: 1px solid rgba(255, 255, 255, 0.08);
  box-shadow: 4px 0 24px rgba(15, 118, 110, 0.18);
  z-index: 40;
  transition: transform 0.3s ease;
  transform: translateX(0);
  overflow-y: auto;
}

.admin-sidebar-header {
  padding: 24px 20px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.12);
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.admin-brand {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 1.1rem;
  font-weight: 700;
  color: #ffffff;
  text-decoration: none;
}

.admin-brand svg {
  width: 44px;
  height: 44px;
  padding: 10px;
  background: rgba(255, 255, 255, 0.16);
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 14px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
}

.admin-brand span {
  color: #ffffff;
}

.mobile-close-btn {
  display: none;
  background: rgba(255, 255, 255, 0.1);
  border: none;
  color: rgba(255, 255, 255, 0.85);
  cursor: pointer;
  padding: 8px;
  border-radius: 8px;
  transition: all 0.2s;
}

.mobile-close-btn:hover {
  background: rgba(255, 255, 255, 0.2);
  color: #ffffff;
}

/* Navigation */
.admin-nav {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 20px 16px;
}

.admin-nav-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border-radius: 12px;
  color: rgba(255, 255, 255, 0.82);
  text-decoration: none;
  font-size: 0.9rem;
  font-weight: 500;
  transition: all 0.2s ease;
}

.admin-nav-item svg {
  color: rgba(255, 255, 255, 0.65);
  transition: color 0.2s ease;
}

.admin-nav-item:hover {
  background: rgba(255, 255, 255, 0.12);
  color: #ffffff;
}

.admin-nav-item:hover svg {
  color: #ffffff;
}

.admin-nav-item.active {
  background: rgba(255, 255, 255, 0.18);
  color: #ffffff;
  box-shadow: inset 3px 0 0 #ffffff;
}

.admin-nav-item.active svg {
  color: #ffffff;
}

/* Footer - Only Logout Button */
.admin-sidebar-footer {
  padding: 20px;
  border-top: 1px solid rgba(255, 255, 255, 0.12);
}

.admin-logout-btn {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 16px;
  border: none;
  border-radius: 12px;
  background: transparent;
  color: rgba(255, 255, 255, 0.78);
  font-size: 0.875rem;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
}

.admin-logout-btn:hover {
  background: rgba(255, 255, 255, 0.12);
  color: #ffffff;
}

/* Workspace Styles - Fixed height structure */
.admin-workspace {
  flex: 1;
  margin-left: 280px;
  display: flex;
  flex-direction: column;
  height: 100vh;
  overflow: hidden;
  background: #f8fafc;
}

/* Topbar - Sticky/Static */
.admin-topbar {
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 24px;
  height: 64px;
  background: white;
  border-bottom: 1px solid #e2e8f0;
  z-index: 30;
}

.mobile-menu-btn {
  display: none;
  background: none;
  border: none;
  color: #475569;
  cursor: pointer;
  padding: 8px;
  border-radius: 8px;
  transition: all 0.2s;
  margin-right: 8px;
}

.mobile-menu-btn:hover {
  background: #f1f5f9;
  color: #0d9488;
}

.admin-topbar-title strong {
  font-size: 0.95rem;
  font-weight: 600;
  color: #1e293b;
}

.admin-topbar-title p {
  font-size: 0.75rem;
  color: #64748b;
  margin: 2px 0 0;
}

.admin-topbar-actions {
  display: flex;
  align-items: center;
  gap: 16px;
}

/* User Info in Top Bar */
.admin-user-info {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 6px 12px 6px 8px;
  background: #f1f5f9;
  border-radius: 40px;
  transition: all 0.2s ease;
}

.admin-user-info:hover {
  background: #e2e8f0;
}

.admin-avatar {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
  border-radius: 50%;
  font-weight: 600;
  font-size: 0.85rem;
  color: white;
}

.admin-user-details {
  display: flex;
  flex-direction: column;
  line-height: 1.3;
}

.admin-user-name {
  font-size: 0.85rem;
  font-weight: 600;
  color: #1e293b;
}

.admin-user-role {
  font-size: 0.7rem;
  color: #64748b;
}

.admin-badge {
  padding: 4px 12px;
  background: #fef3c7;
  color: #d97706;
  border-radius: 20px;
  font-size: 0.7rem;
  font-weight: 600;
}

/* MAIN CONTENT - ONLY THIS SCROLLS */
.admin-main {
  flex: 1;
  overflow-y: auto;
  padding: 24px;
  /* Smooth scrolling */
  scroll-behavior: smooth;
}

/* Custom scrollbar for main content */
.admin-main::-webkit-scrollbar {
  width: 8px;
}

.admin-main::-webkit-scrollbar-track {
  background: #e2e8f0;
  border-radius: 4px;
}

.admin-main::-webkit-scrollbar-thumb {
  background: #94a3b8;
  border-radius: 4px;
}

.admin-main::-webkit-scrollbar-thumb:hover {
  background: #64748b;
}

/* Sidebar scrollbar */
.admin-sidebar::-webkit-scrollbar {
  width: 4px;
}

.admin-sidebar::-webkit-scrollbar-track {
  background: transparent;
}

.admin-sidebar::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.25);
  border-radius: 4px;
}

.admin-sidebar::-webkit-scrollbar-thumb:hover {
  background: rgba(255, 255, 255, 0.4);
}

/* Mobile Responsive Styles */
@media (max-width: 768px) {
  .mobile-menu-btn {
    display: flex;
    align-items: center;
    justify-content: center;
  }
  
  .mobile-close-btn {
    display: flex;
    align-items: center;
    justify-content: center;
  }
  
  .admin-sidebar {
    transform: translateX(-100%);
    box-shadow: none;
  }
  
  .admin-sidebar.sidebar-mobile-open {
    transform: translateX(0);
    box-shadow: 2rem 0 3rem rgba(0, 0, 0, 0.2);
  }
  
  .admin-workspace {
    margin-left: 0;
  }
  
  .admin-topbar {
    padding: 0 16px;
  }
  
  .admin-main {
    padding: 16px;
  }
  
  .admin-topbar-title strong {
    font-size: 0.85rem;
  }
  
  .admin-topbar-title p {
    display: none;
  }
}

@media (max-width: 640px) {
  .admin-user-details {
    display: none;
  }
  
  .admin-user-info {
    padding: 6px;
  }
  
  .admin-badge {
    padding: 4px 8px;
    font-size: 0.65rem;
  }
}
</style>
