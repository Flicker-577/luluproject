import { apiClient } from './apiClient';

export const groupService = {
  async fetchGroups() {
    const response = await apiClient.get('/api/groups');
    return response.groups || [];
  },
  async fetchGroup(id) {
    const response = await apiClient.get('/api/groups');
    const group = (response.groups || []).find((item) => String(item.id) === String(id));
    return group || null;
  },
  async createClassGroup(payload) {
    await apiClient.csrf();
    const response = await apiClient.post('/api/admin/groups', payload);
    return response;
  },
  async updateClassGroup(id, payload) {
    await apiClient.csrf();
    const response = await apiClient.put(`/api/admin/groups/${id}`, payload);
    return response;
  },
  async destroyClassGroup(id) {
    await apiClient.csrf();
    return apiClient.delete(`/api/admin/groups/${id}`);
  },
};
