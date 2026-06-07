import { apiClient } from './apiClient';

export const searchService = {
  async search(query, type = 'all') {
    const response = await apiClient.get('/api/search', { params: { q: query, type } });
    return response;
  },
};
