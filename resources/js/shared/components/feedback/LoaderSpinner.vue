<template><span class="spinner" :class="{ small }" /></template>
<script setup>defineProps({ small: Boolean });</script>
<style scoped>
.spinner { width: 2rem; height: 2rem; border: 3px solid color-mix(in srgb, var(--primary-color) 20%, transparent); border-top-color: var(--primary-color); border-radius: 999px; animation: spin .8s linear infinite; }
.spinner.small { width: 1rem; height: 1rem; border-width: 2px; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>
