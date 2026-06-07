import { defineStore } from 'pinia';

let seed = 1;

const DEFAULT_DURATION = 3800;

export const useToastStore = defineStore('toasts', {
  state: () => ({ items: [] }),
  actions: {
    push(message, type = 'success', duration = DEFAULT_DURATION) {
      const id = seed++;
      const item = {
        id,
        message,
        type: ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info',
        duration,
      };

      this.items.push(item);

      setTimeout(() => this.dismiss(id), duration);
    },
    success(message, duration) {
      this.push(message, 'success', duration);
    },
    error(message, duration) {
      this.push(message, 'error', duration);
    },
    warning(message, duration) {
      this.push(message, 'warning', duration);
    },
    info(message, duration) {
      this.push(message, 'info', duration);
    },
    dismiss(id) {
      this.items = this.items.filter((item) => item.id !== id);
    },
    clear() {
      this.items = [];
    },
  },
});
