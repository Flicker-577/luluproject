<template>
  <div class="public-layout">
    <header class="public-header">
      <BrandLogo to="/" @click="closeMenu" />

      <button class="menu-toggle" type="button" aria-label="Toggle menu" @click="menuOpen = !menuOpen">
        <Menu v-if="!menuOpen" :size="22" />
        <X v-else :size="22" />
      </button>

      <nav class="public-nav" :class="{ open: menuOpen }">
        <RouterLink to="/" @click="closeMenu">Home</RouterLink>
        <RouterLink to="/about" @click="closeMenu">About</RouterLink>
        <template v-if="auth.isAuthenticated">
          <RouterLink :to="auth.dashboardPath" class="nav-cta" @click="closeMenu">
            Go to dashboard
          </RouterLink>
        </template>
        <template v-else>
          <RouterLink to="/login" @click="closeMenu">Login</RouterLink>
          <RouterLink to="/register" class="nav-cta" @click="closeMenu">Get started</RouterLink>
        </template>
      </nav>
    </header>

    <main class="public-main">
      <RouterView />
    </main>

    <footer class="public-footer">
      <BrandLogo to="/" size="sm" />
      <p class="muted">Structured collaboration for university courses, groups, and communities.</p>
      <div class="footer-links">
        <RouterLink to="/">Home</RouterLink>
        <RouterLink to="/about">About</RouterLink>
        <RouterLink to="/login">Login</RouterLink>
      </div>
      <small>&copy; {{ year }} Academia</small>
    </footer>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { Menu, X } from '@lucide/vue';
import BrandLogo from '../core/BrandLogo.vue';
import { useAuthStore } from '../../../stores/authStore';

const auth = useAuthStore();
const menuOpen = ref(false);
const year = new Date().getFullYear();

const closeMenu = () => {
  menuOpen.value = false;
};
</script>

<style scoped>
.public-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background: var(--background-color);
  color: var(--text-color);
}

.public-header {
  position: sticky;
  top: 0;
  z-index: 20;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  min-height: 5.5rem;
  padding: 0 2rem;
  background: var(--card-color);
  border-bottom: 1px solid var(--border-color);
}

.menu-toggle {
  display: none;
  border: none;
  background: var(--surface-color);
  color: var(--text-color);
  width: 2.5rem;
  height: 2.5rem;
  border-radius: var(--radius-md);
  cursor: pointer;
}

.public-nav {
  display: flex;
  align-items: center;
  gap: 1.25rem;
}

.public-nav a {
  color: var(--muted-color);
  text-decoration: none;
  font-weight: 600;
  font-size: 0.95rem;
  padding: 0.55rem 0.85rem;
  border-radius: var(--radius-md);
  transition: all 0.2s ease;
}

.public-nav a:hover,
.public-nav a.router-link-active {
  color: var(--primary-color);
  background: rgba(13, 148, 136, 0.08);
}

.nav-cta {
  padding: 0.7rem 1.15rem !important;
  border-radius: var(--radius-md) !important;
  background: var(--gradient-primary) !important;
  color: white !important;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

.nav-cta:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(13, 148, 136, 0.25);
  color: white !important;
  background: var(--gradient-primary) !important;
}

.public-main {
  flex: 1 0 auto;
  overflow-x: hidden;
}

.public-footer {
  padding: 2rem 1.5rem;
  text-align: center;
  border-top: 1px solid var(--border-color);
  background: var(--card-color);
}

.footer-links {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 1rem;
  margin: 1rem 0;
}

.footer-links a {
  color: var(--primary-color);
  text-decoration: none;
  font-size: 0.9rem;
  font-weight: 500;
}

.public-footer .muted {
  margin: 0.75rem 0 0;
  color: var(--muted-color);
}

@media (max-width: 768px) {
  .menu-toggle {
    display: grid;
    place-items: center;
  }

  .public-nav {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    flex-direction: column;
    align-items: stretch;
    padding: 1rem 1.5rem 1.25rem;
    background: var(--card-color);
    border-bottom: 1px solid var(--border-color);
    display: none;
    box-shadow: var(--shadow-md);
  }

  .public-nav.open {
    display: flex;
  }
}
</style>
