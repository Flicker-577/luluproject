import { apiClient } from './apiClient';

export const studentService = {
  async list(search = '', status = '') {
    const queryParts = [];
    if (search) queryParts.push(`search=${encodeURIComponent(search)}`);
    if (status) queryParts.push(`status=${encodeURIComponent(status)}`);
    const query = queryParts.length ? `?${queryParts.join('&')}` : '';
    return apiClient.get(`/api/admin/students${query}`);
  },

  async update(id, payload) {
    await apiClient.csrf();
    return apiClient.put(`/api/admin/students/${id}`, payload);
  },
};
