<template>
  <BaseModal :model-value="modelValue" @update:model-value="$emit('update:modelValue', $event)">
    <div class="stack">
      <h3>{{ title }}</h3><p class="muted">{{ message }}</p>
      <div class="cluster"><BaseButton @click="$emit('confirm')">Confirm</BaseButton><BaseButton variant="secondary" @click="$emit('update:modelValue', false)">Cancel</BaseButton></div>
    </div>
  </BaseModal>
</template>
<script setup>
import BaseModal from './BaseModal.vue';
import BaseButton from '../core/BaseButton.vue';
defineProps({ modelValue: Boolean, title: String, message: String });
defineEmits(['update:modelValue', 'confirm']);
</script>
