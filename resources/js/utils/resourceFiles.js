const apiBaseUrl = (import.meta.env.VITE_API_BASE_URL || '').replace(/\/$/, '');

const mediaCache = new Map();

const getCookie = (name) => {
  const value = `; ${document.cookie}`;
  const parts = value.split(`; ${name}=`);
  return parts.length === 2 ? decodeURIComponent(parts.pop().split(';').shift()) : null;
};

const absoluteUrl = (path) => {
  if (!path) return null;
  if (path.startsWith('http')) return path;
  return `${apiBaseUrl}${path}`;
};

export const getResourceMediaKey = (resource) => {
  const id = resource?.id ?? resource?.resourceId;
  return id ? String(id) : '';
};

export const resolveResourceUrls = (resource) => {
  if (!resource) return null;

  const id = resource.id ?? resource.resourceId;
  const name = resource.name || 'download';

  if (id) {
    return {
      name,
      viewUrl: absoluteUrl(resource.viewUrl || `/api/resources/${id}/file`),
      downloadUrl: absoluteUrl(resource.downloadUrl || `/api/resources/${id}/download`),
    };
  }

  const viewUrl = absoluteUrl(resource.viewUrl || resource.url);
  if (!viewUrl) return null;

  return {
    name,
    viewUrl,
    downloadUrl: absoluteUrl(resource.downloadUrl) || viewUrl,
  };
};

export const openResourceFile = (resource) => {
  const urls = resolveResourceUrls(resource);
  if (!urls?.viewUrl) {
    throw new Error(`No file is available for "${resource?.name || 'this resource'}".`);
  }

  window.open(urls.viewUrl, '_blank', 'noopener');
};

export const attachmentViewUrl = (attachment) => resolveResourceUrls(attachment)?.viewUrl || null;

export const isResourceOwner = (resource, userId) => {
  if (!resource || userId == null) return false;
  const ownerId = resource.uploaderId ?? resource.authorId;
  return ownerId != null && String(ownerId) === String(userId);
};

export const isPhotoAttachment = (attachment) => {
  if (!attachment) return false;
  const kind = attachment.mediaKind || (attachment.type === 'IMAGE' ? 'photo' : null);
  return kind === 'photo';
};

export const isAudioAttachment = (attachment) => {
  if (!attachment) return false;
  const kind = attachment.mediaKind || (attachment.type === 'AUDIO' ? 'audio' : null);
  return kind === 'audio';
};

export const detectMediaKind = (file) => {
  if (!file?.type) {
    const name = file?.name?.toLowerCase() || '';
    if (/\.(webm|mp3|wav|ogg|m4a|aac)$/.test(name)) return 'audio';
    return 'file';
  }
  if (file.type.startsWith('image/')) return 'photo';
  if (file.type.startsWith('audio/') || file.type === 'video/webm') return 'audio';
  return 'file';
};

export const mediaMessageBody = (file, mediaKind) => {
  if (mediaKind === 'photo') return 'Shared a photo';
  if (mediaKind === 'audio') return 'Shared audio';
  return `Shared resource: ${file.name}`;
};

export function getCachedMediaUrl(resource) {
  const cacheKey = getResourceMediaKey(resource);
  if (!cacheKey) return null;
  return mediaCache.get(cacheKey)?.url ?? null;
}

export async function loadAuthenticatedMediaUrl(resource) {
  const cacheKey = getResourceMediaKey(resource);
  if (cacheKey && mediaCache.has(cacheKey)) {
    const entry = mediaCache.get(cacheKey);
    if (entry.url) return entry.url;
    if (entry.promise) return entry.promise;
  }

  const urls = resolveResourceUrls(resource);
  if (!urls?.viewUrl) {
    throw new Error('No media URL available.');
  }

  const loadPromise = (async () => {
    const response = await fetch(urls.viewUrl, {
      credentials: 'include',
      headers: {
        Accept: '*/*',
        'X-XSRF-TOKEN': getCookie('XSRF-TOKEN') || '',
      },
    });

    if (!response.ok) {
      throw new Error('Could not load media file.');
    }

    const blob = await response.blob();
    const fallbackType = isAudioAttachment(resource) ? 'audio/webm' : blob.type;
    let type = blob.type && blob.type !== 'application/octet-stream' ? blob.type : fallbackType;
    if (isAudioAttachment(resource) && type.includes('webm')) {
      type = 'audio/webm';
    }
    const playableBlob = blob.type === type ? blob : new Blob([blob], { type });
    const url = URL.createObjectURL(playableBlob);

    if (cacheKey) {
      mediaCache.set(cacheKey, { url });
    }

    return url;
  })();

  if (cacheKey) {
    mediaCache.set(cacheKey, { url: null, promise: loadPromise });
  }

  try {
    return await loadPromise;
  } catch (error) {
    if (cacheKey) {
      mediaCache.delete(cacheKey);
    }
    throw error;
  }
}

export function releaseAuthenticatedMediaUrl() {
  // Blob URLs are cached for the page session to avoid refetch loops on remount.
}

export function revokeMediaUrl(url) {
  if (url?.startsWith('blob:')) {
    URL.revokeObjectURL(url);
  }
}

export const downloadResourceFile = async (resource) => {
  const urls = resolveResourceUrls(resource);
  if (!urls?.downloadUrl) {
    throw new Error(`No file is available for "${resource?.name || 'this resource'}".`);
  }

  const response = await fetch(urls.downloadUrl, {
    credentials: 'include',
    headers: {
      Accept: '*/*',
      'X-XSRF-TOKEN': getCookie('X-XSRF-TOKEN') || '',
    },
  });

  if (!response.ok) {
    throw new Error('Could not download this file.');
  }

  const blob = await response.blob();
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = urls.name;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(link.href);
};
