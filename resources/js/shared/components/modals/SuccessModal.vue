<template><BaseModal :model-value="modelValue" @update:model-value="$emit('update:modelValue', $event)"><h3>{{ title }}</h3><p class="muted">{{ message }}</p></BaseModal></template>
<script setup>import BaseModal from './BaseModal.vue'; defineProps({ modelValue: Boolean, title: String, message: String }); defineEmits(['update:modelValue']);</script>
