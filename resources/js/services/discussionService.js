import { apiClient } from './apiClient';

const queryString = (filters = {}) => {
  const params = new URLSearchParams();
  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') params.set(key, value);
  });
  const query = params.toString();
  return query ? `?${query}` : '';
};

export const discussionService = {
  async fetchPosts(groupId) {
    const response = await apiClient.get(`/api/discussions/posts${queryString({ groupId })}`);
    return response.posts || [];
  },
  async createPost(payload) {
    await apiClient.csrf();
    const response = await apiClient.post('/api/discussions/posts', payload);
    return response.post;
  },
  async addComment(postId, body) {
    await apiClient.csrf();
    const response = await apiClient.post(`/api/discussions/posts/${postId}/comments`, { body });
    return response.comment;
  },
  async fetchMessages(groupId = '') {
    const response = await apiClient.get(`/api/discussions/messages${queryString({ groupId })}`);
    return response.messages || [];
  },
  async sendMessage(payload) {
    await apiClient.csrf();
    const response = await apiClient.post('/api/discussions/messages', {
      ...payload,
      groupId: Number(payload.groupId),
      replyToId: payload.replyToId ? Number(payload.replyToId) : null,
    });
    return response.message;
  },
  async deleteMessage(id) {
    await apiClient.csrf();
    return apiClient.delete(`/api/discussions/messages/${id}`);
  },
  async fetchUnreadCounts() {
    const response = await apiClient.get('/api/discussions/unread-counts');
    return {
      counts: response.counts || {},
      totals: response.totals || { class: 0, community: 0, all: 0 },
    };
  },
  async markGroupRead(groupId) {
    await apiClient.csrf();
    return apiClient.post('/api/discussions/mark-read', { groupId: Number(groupId) });
  },
};
