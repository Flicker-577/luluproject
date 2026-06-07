<template>
  <label class="field">
    <span v-if="label">{{ label }}</span>
    <textarea
      v-if="type === 'textarea'"
      :value="modelValue"
      :placeholder="placeholder"
      :rows="rows"
      @input="$emit('update:modelValue', $event.target.value)"
    />
    <input
      v-else
      :value="modelValue"
      :type="type"
      :placeholder="placeholder"
      @input="$emit('update:modelValue', $event.target.value)"
    />
  </label>
</template>
<script setup>
defineProps({
  modelValue: String,
  label: String,
  placeholder: String,
  rows: { type: [Number, String], default: 3 },
  type: { type: String, default: 'text' },
});
defineEmits(['update:modelValue']);
</script>
<style scoped>
.field { display: grid; gap: .45rem; color: var(--secondary-color); font-size: .9rem; font-weight: 700; }
input,
textarea { width: 100%; min-height: 2.75rem; border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: .7rem .85rem; color: var(--text-color); background: var(--card-color); outline: none; }
textarea { resize: vertical; line-height: 1.5; }
input:focus,
textarea:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary-color) 15%, transparent); }
</style>
