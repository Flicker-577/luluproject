import { apiClient } from './apiClient';

export const communityService = {
  async fetchCommunities() {
    const response = await apiClient.get('/api/communities');
    return response.communities || [];
  },
  async create(payload) {
    await apiClient.csrf();
    const response = await apiClient.post('/api/admin/communities', payload);
    return response.community;
  },
  async update(id, payload) {
    await apiClient.csrf();
    const response = await apiClient.put(`/api/admin/communities/${id}`, payload);
    return response.community;
  },
  async destroy(id) {
    await apiClient.csrf();
    return apiClient.delete(`/api/admin/communities/${id}`);
  },
  async assignGroup(communityId, groupId) {
    await apiClient.csrf();
    const response = await apiClient.post(`/api/admin/communities/${communityId}/groups`, { groupId });
    return response;
  },
  async unassignGroup(communityId, groupId) {
    await apiClient.csrf();
    const response = await apiClient.delete(`/api/admin/communities/${communityId}/groups/${groupId}`);
    return response.community;
  },
  async leave(communityId) {
    await apiClient.csrf();
    return apiClient.post(`/api/communities/${communityId}/leave`);
  },
  async join(communityId) {
    await apiClient.csrf();
    const response = await apiClient.post(`/api/communities/${communityId}/join`);
    return response.community;
  },
};
