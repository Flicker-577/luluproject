import { defineStore } from 'pinia';
import { discussionService } from '../services/discussionService';

const attachmentKey = (attachment) => {
  if (!attachment) return '';
  return String(attachment.resourceId ?? attachment.id ?? '');
};

const sameAttachment = (left, right) => {
  if (!left && !right) return true;
  if (!left || !right) return false;
  return attachmentKey(left) === attachmentKey(right);
};

const messageSnapshot = (messages) => JSON.stringify(
  messages.map((message) => ({
    id: message.id,
    body: message.body,
    attachment: attachmentKey(message.attachment),
    replyTo: message.replyTo?.id ?? null,
  })),
);

export const useDiscussionStore = defineStore('discussions', {
  state: () => ({ posts: [], messages: {}, loading: false }),
  actions: {
    async fetchPosts(groupId) {
      this.loading = true;
      try {
        this.posts = await discussionService.fetchPosts(groupId);
      } finally {
        this.loading = false;
      }
    },
    async fetchMessages(groupId) {
      const key = String(groupId);
      const incoming = await discussionService.fetchMessages(groupId);
      const existing = this.messages[key] || [];

      if (messageSnapshot(existing) === messageSnapshot(incoming)) {
        return;
      }

      const existingById = Object.fromEntries(existing.map((message) => [message.id, message]));

      this.messages[key] = incoming.map((message) => {
        const previous = existingById[message.id];
        if (previous && sameAttachment(previous.attachment, message.attachment)) {
          return { ...message, attachment: previous.attachment };
        }
        return message;
      });
    },
    async fetchAllMessages() {
      const messages = await discussionService.fetchMessages();
      this.messages = messages.reduce((bucket, message) => {
        const groupId = message.groupId || 'general';
        bucket[groupId] = [...(bucket[groupId] || []), message];
        return bucket;
      }, {});
      return messages;
    },
    async sendMessage(groupId, body, options = {}) {
      const item = await discussionService.sendMessage({
        groupId,
        body,
        replyToId: options.replyTo?.id || null,
        attachment: options.attachment || null,
      });
      const key = String(groupId);
      this.messages[key] = [...(this.messages[key] || []), item];
      return item;
    },
    async deleteMessage(groupId, id) {
      await discussionService.deleteMessage(id);
      this.messages[String(groupId)] = (this.messages[String(groupId)] || []).filter((item) => item.id !== id);
    },
    async addComment(postId, body) {
      const comment = await discussionService.addComment(postId, body);
      const post = this.posts.find((item) => item.id === postId);
      if (post) post.comments.push(comment);
      return comment;
    },
  },
});
