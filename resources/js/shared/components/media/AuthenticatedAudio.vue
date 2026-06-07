<template>
  <div class="authenticated-audio">
    <audio
      v-if="src"
      ref="audioEl"
      controls
      preload="auto"
      :src="src"
      @loadedmetadata="fixDuration"
      @durationchange="fixDuration"
    />
    <span v-else-if="loading" class="muted">Loading audio…</span>
    <span v-else-if="error" class="muted">{{ error }}</span>
  </div>
</template>

<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import {
  getCachedMediaUrl,
  getResourceMediaKey,
  loadAuthenticatedMediaUrl,
} from '../../../utils/resourceFiles';

const props = defineProps({
  media: {
    type: Object,
    required: true,
  },
});

const src = ref(null);
const loading = ref(false);
const error = ref(null);
const audioEl = ref(null);
const resourceKey = computed(() => getResourceMediaKey(props.media));
let loadedKey = '';

const fixDuration = () => {
  const audio = audioEl.value;
  if (!audio || audio._durationFixed) return;

  const duration = audio.duration;
  if (Number.isFinite(duration) && duration > 0) {
    audio._durationFixed = true;
    return;
  }

  const onTimeUpdate = () => {
    audio.removeEventListener('timeupdate', onTimeUpdate);
    audio.currentTime = 0;
    audio._durationFixed = true;
  };

  audio.addEventListener('timeupdate', onTimeUpdate);
  audio.currentTime = 1e10;
};

const load = async (key) => {
  if (!key || key === loadedKey) return;

  const cached = getCachedMediaUrl(props.media);
  if (cached) {
    src.value = cached;
    loadedKey = key;
    loading.value = false;
    error.value = null;
    await nextTick();
    fixDuration();
    return;
  }

  loading.value = true;
  error.value = null;

  try {
    src.value = await loadAuthenticatedMediaUrl(props.media);
    loadedKey = key;
    await nextTick();
    fixDuration();
  } catch {
    error.value = 'Could not play this audio.';
    src.value = null;
    loadedKey = '';
  } finally {
    loading.value = false;
  }
};

watch(resourceKey, (key) => {
  load(key);
}, { immediate: true });

watch(src, async (value) => {
  if (!value) return;
  await nextTick();
  if (audioEl.value) {
    audioEl.value._durationFixed = false;
    audioEl.value.load();
  }
});
</script>

<style scoped>
.authenticated-audio audio {
  width: min(320px, 100%);
  height: 36px;
}
</style>
