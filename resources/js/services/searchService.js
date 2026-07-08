import { apiClient } from './apiClient';

export const searchService = {
  async search(query, type = 'all') {
    const params = new URLSearchParams({ q: query ?? '', type: type ?? 'all' });
    const response = await apiClient.get(`/api/search?${params.toString()}`);
    return response;
  },
};
