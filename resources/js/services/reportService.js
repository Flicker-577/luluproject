import { apiClient } from './apiClient';

export const reportService = {
  adminSummary() {
    return apiClient.get('/api/admin/dashboard-summary');
  },
  reports() {
    return apiClient.get('/api/admin/reports');
  },
  engagement(groupId = null) {
    return apiClient.get('/api/admin/reports/engagement', {
      params: groupId ? { groupId } : {},
    });
  },
};
