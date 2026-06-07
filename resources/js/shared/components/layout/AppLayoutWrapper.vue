<template>
  <div class="app-layout" :class="{ 'menu-open': menuOpen }">
    <!-- Mobile Menu Overlay -->
    <div v-if="menuOpen" class="app-overlay" @click="closeMenu"></div>
    
    <AppSidebar :open="menuOpen" @close="closeMenu" />
    <div class="workspace">
      <AppNavbar @toggle-menu="toggleMenu" />
      <main class="main-content"><RouterView /></main>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import AppNavbar from './AppNavbar.vue';
import AppSidebar from './AppSidebar.vue';
import { useUnreadMessageStore } from '../../../stores/unreadMessageStore';

const route = useRoute();
const menuOpen = ref(false);
const unread = useUnreadMessageStore();

const toggleMenu = () => {
  menuOpen.value = !menuOpen.value;
};

const closeMenu = () => {
  menuOpen.value = false;
};

watch(
  () => route.fullPath,
  () => {
    closeMenu();
    unread.fetchCounts();
  },
);

onMounted(() => {
  unread.fetchCounts();
});
</script>

<style scoped>
.app-layout {
  display: flex;
  height: 100vh;
  overflow: hidden;
  background: var(--background-color);
}

.app-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.5);
  z-index: 35;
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

.workspace {
  flex: 1;
  margin-left: 280px;
  display: flex;
  flex-direction: column;
  height: 100vh;
  overflow: hidden;
  background: #f8fafc;
  transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Navbar stays fixed at top */
.workspace > :first-child {
  flex-shrink: 0;
}

/* Main content - ONLY this scrolls */
.main-content {
  flex: 1;
  overflow-y: auto;
  padding: 24px 32px;
  background: #f8fafc;
}

/* Custom scrollbar for main content */
.main-content::-webkit-scrollbar {
  width: 8px;
}

.main-content::-webkit-scrollbar-track {
  background: #e2e8f0;
  border-radius: 4px;
}

.main-content::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 4px;
}

.main-content::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

@media (max-width: 768px) {
  .workspace {
    margin-left: 0;
  }

  .main-content {
    padding: 20px;
  }

  .app-layout.menu-open {
    overflow: hidden;
    position: fixed;
    inset: 0;
  }
}

@media (max-width: 640px) {
  .main-content {
    padding: 16px;
  }
}
</style>