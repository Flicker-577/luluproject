<template>
  <component :is="tag" :to="to" class="brand-logo" :class="size">
    <div class="brand-logo-icon">
      <GraduationCap :size="iconSize" />
    </div>
    <div v-if="showText" class="brand-logo-text">
      <span class="brand-logo-title">Academia</span>
      <span class="brand-logo-subtitle">Learning Platform</span>
    </div>
  </component>
</template>

<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { GraduationCap } from '@lucide/vue';

const props = defineProps({
  to: { type: String, default: '/' },
  size: { type: String, default: 'md' },
  showText: { type: Boolean, default: true },
});

const tag = computed(() => (props.to ? RouterLink : 'div'));

const iconSize = computed(() => {
  if (props.size === 'lg') return 32;
  if (props.size === 'sm') return 20;
  return 28;
});
</script>

<style scoped>
.brand-logo {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  color: inherit;
  text-decoration: none;
}

.brand-logo-icon {
  width: 44px;
  height: 44px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
  border-radius: 14px;
  color: white;
  box-shadow: 0 4px 12px rgba(13, 148, 136, 0.25);
  flex-shrink: 0;
}

.brand-logo.lg .brand-logo-icon {
  width: 56px;
  height: 56px;
  border-radius: 16px;
}

.brand-logo.sm .brand-logo-icon {
  width: 36px;
  height: 36px;
  border-radius: 12px;
}

.brand-logo-text {
  display: flex;
  flex-direction: column;
}

.brand-logo-title {
  font-size: 1.1rem;
  font-weight: 700;
  color: #1e293b;
  letter-spacing: -0.3px;
  line-height: 1.2;
}

.brand-logo.lg .brand-logo-title {
  font-size: 1.35rem;
}

.brand-logo-subtitle {
  font-size: 0.7rem;
  color: #64748b;
  font-weight: 500;
  letter-spacing: 0.3px;
}
</style>
