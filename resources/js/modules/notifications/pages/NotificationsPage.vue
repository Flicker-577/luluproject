<template>
  <section class="page notifications-page">
    <div class="page-header">
      <div>
        <p class="eyebrow">Activity</p>
        <h1 class="title">Notifications</h1>
        <p class="muted">Approvals, topics, and official announcements.</p>
      </div>
      <BaseButton v-if="unreadCount" variant="secondary" @click="markAllRead">
        Mark all read ({{ unreadCount }})
      </BaseButton>
    </div>

    <ListView>
      <BaseCard
        v-for="item in items"
        :key="item.id"
        class="notification-card"
        :class="{ unread: !item.isRead }"
        @click="openNotification(item)"
      >
        <div class="split">
          <div class="notification-head">
            <component :is="typeIcon(item.type)" :size="18" />
            <strong>{{ item.title }}</strong>
          </div>
          <span class="badge">{{ item.time }}</span>
        </div>
        <p class="muted">{{ item.body }}</p>
        <small v-if="item.groupName" class="group-tag">{{ item.groupName }}</small>
      </BaseCard>
    </ListView>

    <p v-if="!items.length" class="muted empty-note">No notifications yet.</p>
  </section>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { Bell, CheckCircle, FileText, Megaphone, MessageSquare, XCircle } from '@lucide/vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import BaseCard from '../../../shared/components/core/BaseCard.vue';
import ListView from '../../../shared/components/data/ListView.vue';
import { notificationService } from '../../../services/notificationService';

const router = useRouter();
const items = ref([]);
const unreadCount = ref(0);

const typeIcon = (type) => {
  const icons = {
    resource_moderation: FileText,
    new_topic: MessageSquare,
    announcement: Megaphone,
    general: Bell,
  };
  return icons[type] || Bell;
};

const loadNotifications = async () => {
  items.value = await notificationService.list();
  unreadCount.value = await notificationService.unreadCount();
};

const openNotification = async (item) => {
  if (!item.isRead) {
    await notificationService.markRead(item.id);
    item.isRead = true;
    item.readAt = new Date().toISOString();
    unreadCount.value = Math.max(0, unreadCount.value - 1);
  }
  if (item.link) router.push(item.link);
};

const markAllRead = async () => {
  await notificationService.markAllRead();
  items.value = items.value.map((item) => ({ ...item, isRead: true }));
  unreadCount.value = 0;
};

onMounted(loadNotifications);
</script>

<style scoped>
.notification-card {
  cursor: pointer;
  border-left: 3px solid transparent;
}

.notification-card.unread {
  border-left-color: var(--primary-color);
  background: var(--primary-soft);
}

.notification-head {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.group-tag {
  display: inline-block;
  margin-top: 0.35rem;
  color: var(--muted-color);
}

.empty-note {
  text-align: center;
  padding: 2rem 0;
}
</style>
