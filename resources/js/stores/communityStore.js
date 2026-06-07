import { defineStore } from 'pinia';
import { communityService } from '../services/communityService';

export const useCommunityStore = defineStore('communities', {
  state: () => ({ communities: [], loading: false }),
  getters: {
    joinedCommunities: (state) => state.communities.filter((community) => community.joined),
  },
  actions: {
    async fetchCommunities() {
      this.loading = true;
      try {
        this.communities = await communityService.fetchCommunities();
      } finally {
        this.loading = false;
      }
    },
    async createCommunity(payload) {
      const community = await communityService.create(payload);
      this.communities = [community, ...this.communities.filter((item) => item.id !== community.id)];
      return community;
    },
    async updateCommunity(id, payload) {
      const community = await communityService.update(id, payload);
      this.communities = this.communities.map((item) => (item.id === id ? community : item));
      return community;
    },
    async deleteCommunity(id) {
      await communityService.destroy(id);
      this.communities = this.communities.filter((item) => item.id !== id);
    },
    async assignGroup(communityId, groupId) {
      const response = await communityService.assignGroup(communityId, groupId);
      this.communities = this.communities.map((item) => (
        item.id === String(communityId) ? response.community : item
      ));
      return response;
    },
    async unassignGroup(communityId, groupId) {
      const community = await communityService.unassignGroup(communityId, groupId);
      this.communities = this.communities.map((item) => (item.id === community.id ? community : item));
      return community;
    },
    async leaveCommunity(id) {
      await communityService.leave(id);
      this.communities = this.communities.filter((item) => item.id !== String(id));
    },
    async joinCommunity(id) {
      const community = await communityService.join(id);
      this.communities = [community, ...this.communities.filter((item) => item.id !== community.id)];
      return community;
    },
  },
});
