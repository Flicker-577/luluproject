import { defineStore } from 'pinia';
import { resourceService } from '../services/resourceService';

export const useResourceStore = defineStore('resources', {
  state: () => ({ resources: [], loading: false }),
  actions: {
    async fetchResources(filters = {}) {
      this.loading = true;
      try {
        const incoming = await resourceService.fetchResources(filters);
        const existingById = Object.fromEntries(this.resources.map((resource) => [resource.id, resource]));

        this.resources = incoming.map((resource) => {
          const previous = existingById[resource.id];
          if (
            previous
            && previous.name === resource.name
            && previous.type === resource.type
            && previous.size === resource.size
            && previous.status === resource.status
          ) {
            return previous;
          }
          return resource;
        });
      } finally {
        this.loading = false;
      }
    },
    async createResource(payload, onProgress = null) {
      const resource = await resourceService.create(payload, onProgress);
      this.resources = [resource, ...this.resources.filter((item) => item.id !== resource.id)];
      return resource;
    },
    async updateResource(id, payload) {
      const resource = await resourceService.update(id, payload);
      this.resources = this.resources.map((item) => (item.id === id ? resource : item));
      return resource;
    },
    async deleteResource(id) {
      await resourceService.destroy(id);
      this.resources = this.resources.filter((item) => item.id !== id);
    },
  },
});
