<template>
  <section class="page">
    <div class="page-header"><div><p class="eyebrow">Discussions</p><h1 class="title">Review academic conversations</h1></div><BaseButton @click="toasts.push('Selected thread approved.')">Approve selected</BaseButton></div>
    <ListView>
      <BaseCard v-for="post in discussions.posts" :key="post.id">
        <div class="split"><strong>{{ post.title }}</strong><span class="badge">{{ post.comments.length }} replies</span></div>
        <p class="muted">{{ post.body }}</p>
        <div class="cluster"><span class="badge warning">Moderation ready</span><BaseButton variant="secondary" @click="toasts.push('Thread marked as reviewed.')">Mark reviewed</BaseButton></div>
      </BaseCard>
    </ListView>
  </section>
</template>
<script setup>
import { onMounted } from 'vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import BaseCard from '../../../shared/components/core/BaseCard.vue';
import ListView from '../../../shared/components/data/ListView.vue';
import { useDiscussionStore } from '../../../stores/discussionStore';
import { useToastStore } from '../../../stores/toastStore';
const discussions = useDiscussionStore();
const toasts = useToastStore();
onMounted(() => discussions.fetchPosts());
</script>
