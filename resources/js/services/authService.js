import { apiClient } from './apiClient';

export const authService = {
  async currentUser() {
    return apiClient.get('/api/user');
  },
  async login(credentials) {
    await apiClient.csrf();
    return apiClient.post('/api/login', credentials);
  },
  async register(payload) {
    await apiClient.csrf();
    return apiClient.post('/api/register', payload);
  },
  async updateProfile(payload) {
    await apiClient.csrf();
    return apiClient.put('/api/user', payload);
  },
  async logout() {
    await apiClient.csrf();
    return apiClient.post('/api/logout');
  },
};
