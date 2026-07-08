import { apiClient } from './apiClient';

export const universityService = {
  // Public list used during registration.
  async listPublic() {
    const response = await apiClient.get('/api/universities');
    return response.universities || [];
  },
  // Full platform list (Super Admin).
  async list() {
    return apiClient.get('/api/admin/universities');
  },
  async create(payload) {
    await apiClient.csrf();
    const response = await apiClient.post('/api/admin/universities', payload);
    return response.university;
  },
  async update(id, payload) {
    await apiClient.csrf();
    const response = await apiClient.put(`/api/admin/universities/${id}`, payload);
    return response.university;
  },
  async destroy(id) {
    await apiClient.csrf();
    return apiClient.delete(`/api/admin/universities/${id}`);
  },
  async listAdmins() {
    const response = await apiClient.get('/api/admin/university-admins');
    return response.admins || [];
  },
  async createAdmin(universityId, payload) {
    await apiClient.csrf();
    const response = await apiClient.post(`/api/admin/universities/${universityId}/admins`, payload);
    return response.admin;
  },
};
