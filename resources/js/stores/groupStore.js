import { defineStore } from 'pinia';
import { groupService } from '../services/groupService';

export const useGroupStore = defineStore('groups', {
  state: () => ({ groups: [], activeGroupId: null, loading: false }),
  getters: {
    classGroups: (state) => state.groups.filter((group) => group.type === 'class'),
    communityGroups: (state) => state.groups.filter((group) => group.type === 'community' && group.joined),
    joinedGroups: (state) => state.groups.filter((group) => group.joined),
    primaryClassGroup: (state) => state.groups.find((group) => group.type === 'class') || null,
    classGroupsForCourse: (state) => (courseId) => {
      const classGroups = state.groups.filter((group) => group.type === 'class');
      if (!courseId) return classGroups;
      return classGroups.filter((group) => String(group.courseId) === String(courseId));
    },
    activeGroup: (state) => state.groups.find((group) => group.id === state.activeGroupId),
  },
  actions: {
    async fetchGroups() {
      this.loading = true;
      try {
        this.groups = await groupService.fetchGroups();
      } finally {
        this.loading = false;
      }
    },
    async createClassGroup(payload) {
      const response = await groupService.createClassGroup(payload);
      this.groups = [response.group, ...this.groups.filter((group) => group.id !== response.group.id)];
      return response;
    },
    async updateClassGroup(id, payload) {
      const response = await groupService.updateClassGroup(id, payload);
      this.groups = this.groups.map((group) => (group.id === id ? response.group : group));
      return response;
    },
    async deleteClassGroup(id) {
      await groupService.destroyClassGroup(id);
      this.groups = this.groups.filter((group) => group.id !== id);
    },
    joinGroup(id) {
      const group = this.groups.find((item) => item.id === id);
      if (group) group.joined = true;
    },
    setActiveGroup(id) {
      this.activeGroupId = id;
    },
    resolveClassGroupPath(courseId = null) {
      const classGroups = this.groups.filter((group) => group.type === 'class');
      if (!classGroups.length) {
        return null;
      }

      const matched = courseId
        ? classGroups.find((group) => String(group.courseId) === String(courseId))
        : null;
      const group = matched || classGroups[0];

      return `/groups/${group.id}`;
    },
  },
});
