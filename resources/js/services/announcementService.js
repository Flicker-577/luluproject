import { apiClient } from './apiClient';

export const announcementService = {
  async list(groupId) {
    const response = await apiClient.get('/api/announcements', { params: { groupId } });
    return response.announcements || [];
  },
  async create(payload) {
    const response = await apiClient.post('/api/admin/announcements', payload);
    return response.announcement;
  },
  async destroy(id) {
    return apiClient.delete(`/api/admin/announcements/${id}`);
  },
};
