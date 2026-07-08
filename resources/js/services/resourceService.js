import { apiClient } from './apiClient';

const apiBaseUrl = (import.meta.env.VITE_API_BASE_URL || '').replace(/\/$/, '');

const getCookie = (name) => {
  const value = `; ${document.cookie}`;
  const parts = value.split(`; ${name}=`);
  return parts.length === 2 ? decodeURIComponent(parts.pop().split(';').shift()) : null;
};

// Upload via XHR so we can report real upload progress to the UI.
const uploadWithProgress = (path, formData, onProgress) => new Promise((resolve, reject) => {
  const xhr = new XMLHttpRequest();
  xhr.open('POST', `${apiBaseUrl}${path}`);
  xhr.withCredentials = true;
  xhr.setRequestHeader('Accept', 'application/json');
  xhr.setRequestHeader('X-XSRF-TOKEN', getCookie('XSRF-TOKEN') || '');

  xhr.upload.onprogress = (event) => {
    if (event.lengthComputable && typeof onProgress === 'function') {
      onProgress(Math.round((event.loaded / event.total) * 100));
    }
  };

  xhr.onload = () => {
    let body = null;
    try {
      body = JSON.parse(xhr.responseText);
    } catch {
      body = null;
    }

    if (xhr.status >= 200 && xhr.status < 300) {
      resolve(body);
    } else {
      const message = body?.message || Object.values(body?.errors || {})[0]?.[0] || 'Upload failed.';
      reject(new Error(message));
    }
  };

  xhr.onerror = () => reject(new Error('Upload failed. Check your connection and try again.'));
  xhr.send(formData);
});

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
  async create(payload, onProgress = null) {
    await apiClient.csrf();

    if (payload.file) {
      const form = Object.entries(payload).reduce((acc, [key, value]) => {
        if (value === undefined || value === null || value === '' || key === 'onProgress') return acc;
        if (key === 'groupId') {
          acc.append(key, String(Number(value)));
          return acc;
        }
        if (key === 'file') {
          acc.append(key, value, value.name || 'upload');
          return acc;
        }
        acc.append(key, value);
        return acc;
      }, new FormData());

      const response = await uploadWithProgress('/api/resources', form, onProgress);
      return response.resource;
    }

    const response = await apiClient.post('/api/resources', payload);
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
