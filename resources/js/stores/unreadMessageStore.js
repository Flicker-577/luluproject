import { defineStore } from 'pinia';
import { discussionService } from '../services/discussionService';

export const useUnreadMessageStore = defineStore('unreadMessages', {
  state: () => ({
    counts: {},
    totals: { class: 0, community: 0, all: 0 },
    loading: false,
  }),
  getters: {
    countForGroup: (state) => (groupId) => state.counts[String(groupId)] || 0,
    badgeForGroup: (state) => (groupId) => {
      const count = state.counts[String(groupId)] || 0;
      if (!count) return null;
      return count > 9 ? '9+' : String(count);
    },
    classBadge: (state) => {
      const count = state.totals.class || 0;
      if (!count) return null;
      return count > 9 ? '9+' : String(count);
    },
    communityBadge: (state) => {
      const count = state.totals.community || 0;
      if (!count) return null;
      return count > 9 ? '9+' : String(count);
    },
  },
  actions: {
    async fetchCounts() {
      this.loading = true;
      try {
        const { counts, totals } = await discussionService.fetchUnreadCounts();
        this.counts = counts;
        this.totals = totals;
      } finally {
        this.loading = false;
      }
    },
    async markGroupRead(groupId) {
      await discussionService.markGroupRead(groupId);
      await this.fetchCounts();
    },
  },
});
