<template><div class="skeleton" :style="{ height }" /></template>
<script setup>defineProps({ height: { type: String, default: '6rem' } });</script>
<style scoped>
.skeleton { border-radius: var(--radius-md); background: linear-gradient(90deg, var(--surface-color), var(--card-color), var(--surface-color)); background-size: 200% 100%; animation: shimmer 1.2s ease-in-out infinite; }
@keyframes shimmer { to { background-position: -200% 0; } }
</style>
