import { apiClient } from './apiClient';

const queryString = (filters = {}) => {
  const params = new URLSearchParams();
  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '' && value !== 'All') {
      params.set(key, value);
    }
  });
  const query = params.toString();
  return query ? `?${query}` : '';
};

export const resourceService = {
  async fetchResources(filters = {}) {
    const response = await apiClient.get(`/api/resources${queryString(filters)}`);
    return response.resources || [];
  },
  async create(payload) {
    await apiClient.csrf();
    const data = payload.file
      ? Object.entries(payload).reduce((form, [key, value]) => {
          if (value === undefined || value === null || value === '') return form;
          if (key === 'groupId') {
            form.append(key, String(Number(value)));
            return form;
          }
          if (key === 'file') {
            form.append(key, value, value.name || 'upload');
            return form;
          }
          form.append(key, value);
          return form;
        }, new FormData())
      : payload;
    const response = await apiClient.post('/api/resources', data);
    return response.resource;
  },
  async update(id, payload) {
    await apiClient.csrf();
    const response = await apiClient.put(`/api/admin/resources/${id}`, payload);
    return response.resource;
  },
  async destroy(id) {
    await apiClient.csrf();
    return apiClient.delete(`/api/resources/${id}`);
  },
};
