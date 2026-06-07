<template>
  <Teleport to="body">
    <div v-if="modelValue" class="overlay" @click.self="$emit('update:modelValue', false)">
      <section class="modal"><slot /></section>
    </div>
  </Teleport>
</template>
<script setup>
defineProps({ modelValue: Boolean });
defineEmits(['update:modelValue']);
</script>
<style scoped>
.overlay { position: fixed; inset: 0; z-index: 40; display: grid; place-items: center; padding: 1rem; background: color-mix(in srgb, var(--secondary-color) 45%, transparent); }
.modal { width: min(100%, 30rem); border-radius: var(--radius-lg); padding: 1.2rem; background: var(--card-color); box-shadow: var(--shadow-md); }
</style>
