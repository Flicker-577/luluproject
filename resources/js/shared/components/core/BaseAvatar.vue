<template><span class="avatar" :class="{ small }">{{ initials }}</span></template>
<script setup>defineProps({ initials: { type: String, required: true }, small: Boolean });</script>
<style scoped>
.avatar { width: 2.6rem; height: 2.6rem; display: inline-grid; place-items: center; flex: 0 0 auto; border-radius: 999px; color: var(--primary-contrast-color); background: var(--secondary-color); font-weight: 800; }
.avatar.small { width: 2rem; height: 2rem; font-size: .78rem; }
</style>
