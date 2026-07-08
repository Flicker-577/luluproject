import { apiClient } from './apiClient';

export const announcementService = {
  async list(groupId) {
    const query = groupId ? `?groupId=${encodeURIComponent(groupId)}` : '';
    const response = await apiClient.get(`/api/announcements${query}`);
    return response.announcements || [];
  },
  async create(payload) {
    await apiClient.csrf();
    const response = await apiClient.post('/api/admin/announcements', payload);
    return response.announcement;
  },
  async destroy(id) {
    await apiClient.csrf();
    return apiClient.delete(`/api/admin/announcements/${id}`);
  },
};
