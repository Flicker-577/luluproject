<template>
  <div class="guest-layout">
    <aside class="guest-aside">
      <BrandLogo to="/" size="lg" />
      <p class="guest-tagline">
        Structured collaboration for university courses, groups, and communities.
      </p>
      <ul class="guest-points">
        <li>Course-based group chat and resources</li>
        <li>Cross-course communities</li>
        <li>Official announcements and notifications</li>
      </ul>
      <RouterLink to="/" class="guest-back-link">← Back to public site</RouterLink>
    </aside>

    <main class="guest-main">
      <RouterView />
    </main>
  </div>
</template>

<script setup>
import BrandLogo from '../core/BrandLogo.vue';
</script>

<style scoped>
.guest-layout {
  min-height: 100vh;
  height: 100vh;
  overflow-y: auto;
  display: grid;
  grid-template-columns: minmax(280px, 380px) minmax(0, 1fr);
  background: var(--background-color);
}

.guest-aside {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  padding: clamp(2rem, 5vw, 3rem);
  color: white;
  background: linear-gradient(180deg, #0d9488 0%, #0f766e 100%);
}

.guest-aside :deep(.brand-logo-title),
.guest-aside :deep(.brand-logo-subtitle) {
  color: white;
}

.guest-aside :deep(.brand-logo-subtitle) {
  color: rgba(255, 255, 255, 0.82);
}

.guest-tagline {
  margin: 0;
  line-height: 1.7;
  color: rgba(255, 255, 255, 0.92);
  font-size: 0.95rem;
}

.guest-points {
  margin: 0;
  padding-left: 1.1rem;
  color: rgba(255, 255, 255, 0.88);
  line-height: 1.8;
  font-size: 0.9rem;
}

.guest-back-link {
  margin-top: auto;
  color: white;
  font-weight: 600;
  font-size: 0.9rem;
  opacity: 0.92;
  transition: opacity 0.2s ease;
}

.guest-back-link:hover {
  opacity: 1;
  text-decoration: underline;
}

.guest-main {
  display: grid;
  place-items: center;
  padding: clamp(1.5rem, 4vw, 3rem);
  background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
}

@media (max-width: 920px) {
  .guest-layout {
    grid-template-columns: 1fr;
    height: auto;
    min-height: 100vh;
  }

  .guest-aside {
    padding: 1.5rem;
  }

  .guest-points,
  .guest-back-link {
    display: none;
  }

  .guest-main {
    padding: 1.5rem 1rem 2rem;
  }
}
</style>
