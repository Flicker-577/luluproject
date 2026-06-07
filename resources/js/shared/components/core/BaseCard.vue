<template><section class="base-card" :class="{ padded }"><slot /></section></template>
<script setup>defineProps({ padded: { type: Boolean, default: true } });</script>
<style scoped>
.base-card { border: 1px solid var(--border-color); border-radius: var(--radius-md); background: var(--card-color); box-shadow: var(--shadow-sm); }
.base-card.padded { padding: 1rem; }
</style>
