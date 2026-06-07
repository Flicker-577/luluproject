import { apiClient } from './apiClient';

export const notificationService = {
  async list() {
    const response = await apiClient.get('/api/notifications');
    return response.notifications || [];
  },
  async unreadCount() {
    const response = await apiClient.get('/api/notifications/unread-count');
    return response.count || 0;
  },
  async markRead(id) {
    const response = await apiClient.post(`/api/notifications/${id}/read`);
    return response.notification;
  },
  async markAllRead() {
    return apiClient.post('/api/notifications/read-all');
  },
};
