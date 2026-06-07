<template>
  <div class="toast-stack" aria-live="polite" aria-relevant="additions">
    <TransitionGroup name="toast">
      <div
        v-for="toast in store.items"
        :key="toast.id"
        class="toast-card"
        :class="toast.type"
        role="status"
      >
        <div class="toast-icon">
          <component :is="iconFor(toast.type)" :size="20" />
        </div>
        <p class="toast-message">{{ toast.message }}</p>
        <button
          type="button"
          class="toast-close"
          aria-label="Dismiss notification"
          @click="store.dismiss(toast.id)"
        >
          <X :size="16" />
        </button>
        <span class="toast-progress" :style="{ animationDuration: `${toast.duration}ms` }"></span>
      </div>
    </TransitionGroup>
  </div>
</template>

<script setup>
import { AlertCircle, AlertTriangle, CheckCircle, Info, X } from '@lucide/vue';
import { useToastStore } from '../../../stores/toastStore';

const store = useToastStore();

const iconFor = (type) => {
  const icons = {
    success: CheckCircle,
    error: AlertCircle,
    warning: AlertTriangle,
    info: Info,
  };
  return icons[type] || Info;
};
</script>

<style scoped>
.toast-stack {
  position: fixed;
  top: 1.25rem;
  right: 1.25rem;
  z-index: 9999;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  width: min(100%, 22rem);
  pointer-events: none;
}

.toast-card {
  position: relative;
  display: grid;
  grid-template-columns: auto 1fr auto;
  align-items: start;
  gap: 0.75rem;
  padding: 0.9rem 0.9rem 0.95rem;
  border-radius: var(--radius-lg);
  background: var(--card-color);
  border: 1px solid var(--border-color);
  box-shadow:
    0 10px 28px rgba(15, 23, 42, 0.12),
    0 4px 10px rgba(15, 23, 42, 0.06);
  overflow: hidden;
  pointer-events: auto;
}

.toast-icon {
  width: 2.1rem;
  height: 2.1rem;
  display: grid;
  place-items: center;
  border-radius: 0.65rem;
  flex-shrink: 0;
}

.toast-message {
  margin: 0.15rem 0 0;
  font-size: 0.9rem;
  line-height: 1.45;
  color: var(--text-color);
  font-weight: 500;
}

.toast-close {
  border: none;
  background: transparent;
  color: var(--muted-color);
  width: 1.75rem;
  height: 1.75rem;
  display: grid;
  place-items: center;
  border-radius: var(--radius-sm);
  cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease;
}

.toast-close:hover {
  background: var(--surface-color);
  color: var(--text-color);
}

.toast-progress {
  position: absolute;
  left: 0;
  bottom: 0;
  height: 3px;
  width: 100%;
  transform-origin: left center;
  animation: toast-timer linear forwards;
}

.toast-card.success {
  background: linear-gradient(135deg, var(--success-soft) 0%, #ecfdf5 100%);
  border-color: rgba(8, 122, 56, 0.35);
  border-left: 4px solid var(--success-color);
  box-shadow:
    0 10px 28px rgba(8, 122, 56, 0.16),
    0 4px 10px rgba(8, 122, 56, 0.08);
}

.toast-card.success .toast-icon {
  background: rgba(8, 122, 56, 0.12);
  color: var(--success-color);
}

.toast-card.success .toast-message {
  color: var(--success-dark);
}

.toast-card.success .toast-close:hover {
  background: rgba(8, 122, 56, 0.1);
  color: var(--success-dark);
}

.toast-card.success .toast-progress {
  background: linear-gradient(90deg, var(--success-color), var(--success-light));
}

.toast-card.error {
  border-color: rgba(229, 57, 53, 0.25);
}

.toast-card.error .toast-icon {
  background: var(--danger-soft);
  color: var(--danger-color);
}

.toast-card.error .toast-progress {
  background: var(--danger-color);
}

.toast-card.warning {
  border-color: rgba(217, 119, 6, 0.25);
}

.toast-card.warning .toast-icon {
  background: var(--secondary-soft);
  color: var(--warning-color);
}

.toast-card.warning .toast-progress {
  background: var(--warning-color);
}

.toast-card.info {
  border-color: rgba(13, 148, 136, 0.25);
}

.toast-card.info .toast-icon {
  background: var(--primary-soft);
  color: var(--primary-dark);
}

.toast-card.info .toast-progress {
  background: var(--primary-color);
}

.toast-enter-active,
.toast-leave-active {
  transition:
    opacity 0.32s cubic-bezier(0.4, 0, 0.2, 1),
    transform 0.38s cubic-bezier(0.22, 1, 0.36, 1);
}

.toast-enter-from {
  opacity: 0;
  transform: translateX(110%);
}

.toast-enter-to {
  opacity: 1;
  transform: translateX(0);
}

.toast-leave-from {
  opacity: 1;
  transform: translateX(0);
}

.toast-leave-to {
  opacity: 0;
  transform: translateX(110%);
}

.toast-card.success.toast-enter-active {
  box-shadow:
    0 12px 32px rgba(8, 122, 56, 0.22),
    0 0 0 1px rgba(8, 122, 56, 0.12);
}

@keyframes toast-timer {
  from {
    transform: scaleX(1);
  }
  to {
    transform: scaleX(0);
  }
}

@media (max-width: 640px) {
  .toast-stack {
    top: auto;
    bottom: 1rem;
    right: 1rem;
    left: 1rem;
    width: auto;
  }
}
</style>
