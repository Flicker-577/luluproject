<template>
  <button
    class="base-button"
    :type="type"
    :class="[variant, { wide, loading: loading, 'size-small': size === 'small' }]"
    :disabled="disabled || loading"
  >
    <LoaderSpinner v-if="loading" :small="size === 'small'" class="button-spinner" />
    <component 
      :is="iconComponent" 
      v-else-if="icon" 
      :size="size === 'small' ? 16 : 18" 
      class="button-icon" 
    />
    <span class="button-text"><slot /></span>
  </button>
</template>

<script setup>
import { computed } from 'vue';
import LoaderSpinner from '../feedback/LoaderSpinner.vue';
import * as Icons from '@lucide/vue';

const props = defineProps({
  type: { type: String, default: 'button' },
  variant: { type: String, default: 'primary' },
  icon: { type: String, default: null },
  disabled: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  wide: { type: Boolean, default: false },
  size: { type: String, default: 'medium' }, // small, medium
});

const iconComponent = computed(() => {
  if (!props.icon) return null;
  return Icons[props.icon];
});
</script>

<style scoped>
.base-button {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  min-height: 2.75rem;
  padding: 0.65rem 1.25rem;
  border: 1px solid transparent;
  border-radius: 0.5rem;
  font-weight: 600;
  font-size: 0.875rem;
  line-height: 1;
  letter-spacing: 0.3px;
  cursor: pointer;
  transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
  background: var(--primary-color);
  color: white;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

.base-button:focus-visible {
  outline: 2px solid var(--primary-color);
  outline-offset: 2px;
}

/* Size variants */
.base-button.size-small {
  min-height: 2.25rem;
  padding: 0.45rem 1rem;
  font-size: 0.75rem;
  gap: 0.4rem;
}

/* Primary variant */
.base-button.primary {
  background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
  border: none;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

.base-button.primary:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(13, 148, 136, 0.25);
  background: linear-gradient(135deg, var(--primary-light), var(--primary-color));
}

.base-button.primary:active:not(:disabled) {
  transform: translateY(0);
}

/* Secondary variant */
.base-button.secondary {
  background: var(--card-color);
  border: 1px solid var(--border-color);
  color: var(--secondary-color);
  box-shadow: none;
}

.base-button.secondary:hover:not(:disabled) {
  background: var(--secondary-soft);
  border-color: var(--secondary-color);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(15, 61, 145, 0.1);
}

/* Ghost variant */
.base-button.ghost {
  background: transparent;
  border: 1px solid transparent;
  color: var(--muted-color);
  box-shadow: none;
}

.base-button.ghost:hover:not(:disabled) {
  background: var(--surface-color);
  color: var(--primary-color);
  border-color: var(--border-color);
}

/* Danger variant */
.base-button.danger {
  background: linear-gradient(135deg, var(--danger-color), var(--danger-dark));
  border: none;
}

.base-button.danger:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(229, 57, 53, 0.25);
  background: linear-gradient(135deg, var(--danger-light), var(--danger-color));
}

/* Wide (full width) */
.base-button.wide {
  width: 100%;
}

/* Loading state */
.base-button.loading {
  cursor: wait;
  opacity: 0.8;
}

.button-spinner {
  margin-right: 0.25rem;
}

.button-icon {
  flex-shrink: 0;
}

.button-text {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}

/* Disabled state */
.base-button:disabled {
  opacity: 0.55;
  cursor: not-allowed;
  transform: none !important;
  box-shadow: none !important;
  filter: grayscale(0.05);
}

/* Responsive touch target */
@media (max-width: 640px) {
  .base-button {
    min-height: 2.5rem;
    padding: 0.55rem 1rem;
  }
  
  .base-button.size-small {
    min-height: 2rem;
    padding: 0.35rem 0.85rem;
  }
}
</style>