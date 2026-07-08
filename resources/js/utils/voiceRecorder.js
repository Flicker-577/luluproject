const MIME_CANDIDATES = [
  'audio/webm;codecs=opus',
  'audio/webm',
  'video/webm;codecs=vp8,opus',
  'video/webm',
  'audio/ogg;codecs=opus',
  'audio/mp4',
];

export const getSupportedRecorderMimeType = () => {
  if (!window.MediaRecorder?.isTypeSupported) return '';
  return MIME_CANDIDATES.find((type) => MediaRecorder.isTypeSupported(type)) || '';
};

export const normalizeRecordedMimeType = (mimeType = '') => {
  const mime = mimeType.toLowerCase();
  if (mime.includes('webm')) return 'audio/webm';
  if (mime.includes('ogg')) return 'audio/ogg';
  if (mime.includes('mp4') || mime.includes('m4a')) return 'audio/mp4';
  if (mime.startsWith('audio/')) return mime.split(';')[0];
  return 'audio/webm';
};

export const extensionForMimeType = (mimeType = '') => {
  const mime = normalizeRecordedMimeType(mimeType);
  if (mime.includes('ogg')) return 'ogg';
  if (mime.includes('mp4')) return 'm4a';
  return 'webm';
};

const wait = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms));

// A few hundred bytes of opus already contains real audio. We mainly want to
// reject completely empty captures, not valid short notes.
const MIN_AUDIO_BYTES = 1200;

export const verifyRecordedBlob = (blob) => new Promise((resolve) => {
  if (!blob?.size) {
    resolve(false);
    return;
  }

  // MediaRecorder blobs are valid even when the browser cannot report a finite
  // duration up front (Chrome/Edge report Infinity for webm/opus). Treat a
  // reasonably sized blob as good audio without blocking on metadata.
  if (blob.size >= MIN_AUDIO_BYTES) {
    resolve(true);
    return;
  }

  const url = URL.createObjectURL(blob);
  const audio = new Audio();
  let settled = false;

  const finish = (ok) => {
    if (settled) return;
    settled = true;
    window.clearTimeout(timeout);
    URL.revokeObjectURL(url);
    audio.removeAttribute('src');
    audio.load();
    resolve(ok);
  };

  const timeout = window.setTimeout(() => {
    finish(blob.size > 600);
  }, 2500);

  audio.preload = 'metadata';
  audio.onloadedmetadata = () => {
    // Infinity duration still means audio exists, just unknown length.
    finish(audio.duration === Infinity || (Number.isFinite(audio.duration) && audio.duration > 0.05) || blob.size > 600);
  };
  audio.onerror = () => finish(blob.size > 600);
  audio.src = url;
});

export function createVoiceRecorder() {
  let stream = null;
  let recorder = null;
  let chunks = [];
  let cancelled = false;
  let startedAt = 0;

  const stopStream = () => {
    stream?.getTracks().forEach((track) => track.stop());
    stream = null;
  };

  const reset = () => {
    stopStream();
    recorder = null;
    chunks = [];
    cancelled = false;
    startedAt = 0;
  };

  const start = async () => {
    reset();

    if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
      throw new Error('Voice notes are not supported in this browser.');
    }

    stream = await navigator.mediaDevices.getUserMedia({
      audio: {
        channelCount: { ideal: 1 },
        echoCancellation: true,
        noiseSuppression: true,
        autoGainControl: true,
      },
    });

    const mimeType = getSupportedRecorderMimeType();
    const recorderOptions = mimeType ? { mimeType, audioBitsPerSecond: 128000 } : { audioBitsPerSecond: 128000 };

    try {
      recorder = new MediaRecorder(stream, recorderOptions);
    } catch {
      recorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);
    }

    chunks = [];
    cancelled = false;

    recorder.ondataavailable = (event) => {
      if (event.data?.size > 0) {
        chunks.push(event.data);
      }
    };

    return new Promise((resolve, reject) => {
      recorder.onstart = () => {
        startedAt = Date.now();
        resolve(recorder.mimeType || mimeType || 'audio/webm');
      };
      recorder.onerror = () => {
        reset();
        reject(new Error('Recording failed.'));
      };
      recorder.start();
    });
  };

  const stop = async () => {
    if (!recorder || recorder.state === 'inactive') {
      reset();
      return null;
    }

    const activeRecorder = recorder;

    await new Promise((resolve) => {
      activeRecorder.addEventListener('stop', () => resolve(), { once: true });
      try {
        activeRecorder.requestData();
      } catch {
        // Some browsers throw if requestData is unsupported mid-recording.
      }
      activeRecorder.stop();
    });

    await wait(200);

    const recordedChunks = [...chunks];
    const mimeType = activeRecorder.mimeType || chunks.find((chunk) => chunk.type)?.type || 'audio/webm';
    const duration = startedAt ? Math.max(0, (Date.now() - startedAt) / 1000) : 0;

    stopStream();
    recorder = null;
    chunks = [];

    if (cancelled || !recordedChunks.length) {
      return null;
    }

    const blob = new Blob(recordedChunks, { type: mimeType });
    return { blob, mimeType, duration: Math.round(duration * 10) / 10 };
  };

  const cancel = async () => {
    cancelled = true;

    if (!recorder || recorder.state === 'inactive') {
      reset();
      return;
    }

    const activeRecorder = recorder;

    await new Promise((resolve) => {
      activeRecorder.addEventListener('stop', () => resolve(), { once: true });
      try {
        activeRecorder.requestData();
      } catch {
        // Ignore unsupported requestData calls.
      }
      activeRecorder.stop();
    });

    reset();
  };

  return {
    start,
    stop,
    cancel,
    get isRecording() {
      return recorder?.state === 'recording';
    },
  };
}

export const blobToVoiceFile = (blob, mimeType) => {
  const normalizedType = normalizeRecordedMimeType(mimeType);
  const extension = extensionForMimeType(mimeType);

  return new globalThis.File(
    [blob],
    `voice-note-${Date.now()}.${extension}`,
    { type: normalizedType },
  );
};
