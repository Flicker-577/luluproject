import { apiClient } from './apiClient';

export const courseService = {
  async list(search = '', admin = false, universityId = null) {
    const queryParts = [];
    if (admin) queryParts.push('admin=1');
    if (search) queryParts.push(`search=${encodeURIComponent(search)}`);
    if (universityId) queryParts.push(`university=${encodeURIComponent(universityId)}`);
    const query = queryParts.length ? `?${queryParts.join('&')}` : '';
    return apiClient.get(`/api/courses${query}`);
  },
  async create(payload) {
    await apiClient.csrf();
    return apiClient.post('/api/admin/courses', payload);
  },
  async update(id, payload) {
    await apiClient.csrf();
    return apiClient.put(`/api/admin/courses/${id}`, payload);
  },
  async destroy(id) {
    await apiClient.csrf();
    return apiClient.delete(`/api/admin/courses/${id}`);
  },
};
