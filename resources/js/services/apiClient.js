const apiBaseUrl = (import.meta.env.VITE_API_BASE_URL || '').replace(/\/$/, '');

const getCookie = (name) => {
  const value = `; ${document.cookie}`;
  const parts = value.split(`; ${name}=`);
  return parts.length === 2 ? decodeURIComponent(parts.pop().split(';').shift()) : null;
};

const request = async (path, options = {}) => {
  const isFormData = options.body instanceof FormData;
  const response = await fetch(`${apiBaseUrl}${path}`, {
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
      'X-XSRF-TOKEN': getCookie('XSRF-TOKEN') || '',
      ...options.headers,
    },
    ...options,
  });

  const body = response.status === 204 ? null : await response.json().catch(() => null);

  if (!response.ok) {
    const message = body?.message || Object.values(body?.errors || {})[0]?.[0] || 'Request failed.';
    throw new Error(message);
  }

  return body;
};

export const apiClient = {
  async csrf() {
    await fetch(`${apiBaseUrl}/sanctum/csrf-cookie`, {
      credentials: 'include',
      headers: { Accept: 'application/json' },
    });
  },
  get(path) {
    return request(path);
  },
  post(path, data = {}) {
    return request(path, {
      method: 'POST',
      body: data instanceof FormData ? data : JSON.stringify(data),
    });
  },
  put(path, data = {}) {
    return request(path, {
      method: 'PUT',
      body: JSON.stringify(data),
    });
  },
  delete(path) {
    return request(path, {
      method: 'DELETE',
    });
  },
};
