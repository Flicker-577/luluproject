<template>
  <div class="group-chat-page">
    <div v-if="isCommunity" class="community-banner">
      <div>
        <strong>{{ group?.name }}</strong>
        <p class="muted">
          Community space
          <span v-if="group?.linkedGroups?.length">
            · Linked to {{ group.linkedGroups.map((item) => item.courseName || item.name).join(', ') }}
          </span>
        </p>
      </div>
      <button v-if="group?.canLeave" type="button" class="leave-community-btn" @click="leaveCommunity">
        Leave community
      </button>
      <button v-else-if="group?.canJoin" type="button" class="join-community-btn" @click="joinCommunity">
        Rejoin community
      </button>
    </div>

    <!-- Tabs -->
    <div class="tabs-wrapper">
      <div class="tabs">
        <button
          v-for="tab in tabs"
          :key="tab"
          class="tab"
          :class="{ active: active === tab }"
          @click="active = tab"
        >
          <component :is="tabIcon(tab)" :size="16" class="tab-icon" />
          {{ tab }}
        </button>
      </div>
    </div>

    <!-- Scrollable Content Area -->
    <div class="scrollable-content">
      <!-- Chat Tab -->
      <div v-if="active === 'Chat'" class="chat-container">
        <div ref="messagesContainer" class="chat-messages-scroll">
          <div v-if="announcements.length" class="announcements-stack">
            <div
              v-for="announcement in announcements"
              :key="announcement.id"
              class="announcement-banner"
            >
              <div class="announcement-head">
                <Megaphone :size="18" />
                <div>
                  <strong>{{ announcement.title }}</strong>
                  <span class="announcement-meta">
                    Official · {{ announcement.authorName }} · {{ announcement.time }}
                  </span>
                </div>
                <button
                  v-if="auth.isAdmin"
                  type="button"
                  class="announcement-remove"
                  title="Remove announcement"
                  @click="removeAnnouncement(announcement)"
                >
                  <X :size="14" />
                </button>
              </div>
              <p>{{ announcement.body }}</p>
            </div>
          </div>

          <div v-if="currentMessages.length === 0 && !announcements.length" class="empty-chat">
            <MessageSquare :size="42" class="empty-icon" />
            <h4>No messages yet</h4>
            <p class="muted">Start the conversation by sending a message below</p>
          </div>
          <div class="messages-list">
            <div
              v-for="message in currentMessages"
              :key="message.id"
              class="message-clean"
              :class="{
                self: message.authorId === auth.user?.id,
                'has-reply': message.replyTo,
                'has-attachment': message.attachment,
              }"
            >
              <div class="message-content-clean">
                <div class="message-head">
                  <strong class="author-name">{{ messageAuthorName(message) }}</strong>
                  <span class="message-time">{{ formatTime(message.createdAt) }}</span>
                  <button class="reply-action" type="button" @click="startReply(message)">
                    <Reply :size="14" /><span>Reply</span>
                  </button>
                  <button
                    v-if="message.authorId === auth.user?.id"
                    class="reply-action danger"
                    type="button"
                    title="Delete message"
                    @click="deleteMessage(message)"
                  >
                    <Trash2 :size="14" /><span>Delete</span>
                  </button>
                </div>

                <!-- Reply Preview -->
                <div v-if="message.replyTo" class="reply-preview">
                  <div class="reply-indicator">
                    <CornerDownRight :size="14" />
                    <small>Replying to {{ message.replyTo.authorName }}</small>
                  </div>
                  <p class="reply-text">{{ messageSnippet(message.replyTo.body) }}</p>
                </div>

                <!-- Message Body -->
                <div v-if="message.body && !isMediaOnlyMessage(message)" class="message-body">{{ message.body }}</div>

                <!-- Photo Attachment -->
                <div v-if="message.attachment && isPhotoAttachment(message.attachment)" class="attachment-photo">
                  <img
                    :src="attachmentViewUrl(message.attachment)"
                    :alt="message.attachment.name"
                    class="photo-preview"
                    @click="openResource(message.attachment)"
                  />
                  <div v-if="message.authorId !== auth.user?.id" class="attachment-actions inline">
                    <button type="button" class="download-btn" title="Open" @click="openResource(message.attachment)">
                      <ExternalLink :size="16" />
                    </button>
                    <button type="button" class="download-btn" title="Download" @click="downloadResource(message.attachment)">
                      <Download :size="16" />
                    </button>
                  </div>
                </div>

                <!-- Voice Note Attachment -->
                <div v-else-if="message.attachment && isAudioAttachment(message.attachment)" class="attachment-audio">
                  <AuthenticatedAudio
                    :key="`audio-${message.attachment.resourceId || message.attachment.id || message.id}`"
                    :media="message.attachment"
                  />
                  <div v-if="message.authorId !== auth.user?.id" class="attachment-actions inline">
                    <button type="button" class="download-btn" title="Download voice note" @click="downloadResource(message.attachment)">
                      <Download :size="16" />
                    </button>
                  </div>
                </div>

                <!-- File Attachment Card -->
                <div v-else-if="message.attachment" class="attachment-card">
                  <div class="attachment-icon">
                    <component :is="getFileIcon(message.attachment.type)" :size="20" />
                  </div>
                  <div class="attachment-info">
                    <strong>{{ message.attachment.name }}</strong>
                    <span>{{ message.attachment.type }} · {{ message.attachment.size }}</span>
                  </div>
                  <div v-if="message.authorId !== auth.user?.id" class="attachment-actions">
                    <button
                      type="button"
                      class="download-btn"
                      title="Open in new window"
                      @click="openResource(message.attachment)"
                    >
                      <ExternalLink :size="16" />
                    </button>
                    <button
                      type="button"
                      class="download-btn"
                      title="Download"
                      @click="downloadResource(message.attachment)"
                    >
                      <Download :size="16" />
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Compose Area -->
        <form class="chat-compose-fixed" @submit.prevent="send">
          <transition name="reply-slide">
            <div v-if="replyingTo" class="compose-reply">
              <div class="reply-content">
                <CornerUpLeft :size="14" />
                <div>
                  <small>Replying to <strong>{{ messageAuthorName(replyingTo) }}</strong></small>
                  <span>{{ messageSnippet(replyingTo.body) }}</span>
                </div>
              </div>
              <button type="button" class="cancel-reply" @click="cancelReply">
                <X :size="16" />
              </button>
            </div>
          </transition>

          <div v-if="recording" class="recording-banner">
            <span class="recording-dot" />
            <span>Recording voice note… {{ recordingSeconds }}s</span>
            <button type="button" class="recording-stop" @click="stopVoiceNote">Stop & send</button>
            <button type="button" class="recording-cancel" @click="cancelVoiceNote">Cancel</button>
          </div>

          <div class="compose-actions">
            <button
              type="button"
              class="attach-btn"
              :disabled="uploading || recording"
              title="Upload file"
              @click="upload"
            >
              <Upload :size="18" />
            </button>
            <button
              type="button"
              class="attach-btn"
              :disabled="uploading || recording"
              title="Send photo"
              @click="pickPhoto"
            >
              <Image :size="18" />
            </button>
            <button
              type="button"
              class="attach-btn"
              :disabled="uploading || recording"
              title="Upload audio file"
              @click="pickAudioFile"
            >
              <FileAudio :size="18" />
            </button>
            <button
              type="button"
              class="attach-btn"
              :class="{ recording: recording }"
              :disabled="uploading"
              :title="recording ? 'Recording…' : 'Record voice note'"
              @click="toggleVoiceNote"
            >
              <Mic :size="18" />
            </button>
            <BaseInput
              v-model="draft"
              placeholder="Type your message..."
              class="compose-input"
              :disabled="recording"
              @keydown.enter.exact.prevent="send"
            />
            <BaseButton type="submit" icon="Send" :disabled="!draft.trim() || sending || recording" class="send-btn">
              {{ sending ? 'Sending...' : 'Send' }}
            </BaseButton>
          </div>
        </form>
      </div>

      <!-- Resources Tab -->
      <div v-if="active === 'Resources'" class="resources-tab">
        <div class="resources-header">
          <div class="resource-search">
            <Search :size="16" />
            <input v-model="resourceSearch" type="search" placeholder="Search resources" />
          </div>
          <div class="filter-group">
            <Filter :size="18" class="filter-icon" />
            <select v-model="type" class="filter-select">
              <option>All</option>
              <option>IMAGE</option>
              <option>AUDIO</option>
              <option>PDF</option>
              <option>DOC</option>
              <option>DOCX</option>
              <option>PPT</option>
              <option>PPTX</option>
              <option>XLS</option>
              <option>XLSX</option>
              <option>SHEET</option>
            </select>
          </div>
          <BaseButton variant="secondary" :disabled="uploading" @click="uploadResourceOnly" class="upload-btn">
            <Upload :size="16" /> {{ uploading ? 'Uploading...' : 'Upload Resource' }}
          </BaseButton>
        </div>

        <div v-if="filteredResources.length === 0" class="empty-state">
          <FolderOpen :size="48" />
          <h4>No resources yet</h4>
          <p class="muted">Upload study materials to share with the group</p>
        </div>

        <div v-else class="resources-grid">
          <div
            v-for="resource in filteredResources"
            :key="resource.id"
            class="resource-card"
            :class="resource.type?.toLowerCase()"
          >
            <div v-if="isPhotoAttachment(resource)" class="resource-media">
              <img
                :src="attachmentViewUrl(resource)"
                :alt="resource.name"
                class="resource-photo-thumb"
                @click="openResource(resource)"
              />
            </div>
            <div v-else-if="isAudioAttachment(resource)" class="resource-media audio">
              <AuthenticatedAudio :key="`resource-audio-${resource.id}`" :media="resource" />
            </div>
            <div v-else class="resource-icon">
              <component :is="getFileIcon(resource.type)" :size="32" />
            </div>
            <div class="resource-details">
              <strong>{{ resource.name }}</strong>
              <span class="resource-meta">{{ resourceLabel(resource) }} · {{ resource.size || '—' }}</span>
            </div>
            <div class="resource-actions">
              <button class="resource-action-btn" @click="openResource(resource)" title="Open">
                <ExternalLink :size="18" />
              </button>
              <button
                v-if="!isResourceOwner(resource, auth.user?.id)"
                class="resource-action-btn"
                @click="downloadResource(resource)"
                title="Download"
              >
                <Download :size="18" />
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Members Tab -->
      <div v-if="active === 'Members'" class="members-tab">
        <div class="members-stats">
          <Users :size="20" />
          <span>{{ members.length }} active members</span>
        </div>
        <div class="members-grid">
          <div v-for="member in members" :key="member.id" class="member-card">
            <div class="member-avatar">
              <BaseAvatar :initials="member.avatar" size="lg" />
              <div class="member-status online"></div>
            </div>
            <div class="member-info">
              <strong>{{ member.name }}</strong>
              <p class="muted">{{ member.course }}</p>
            </div>
            <span class="member-role" :class="member.role === 'Admin' ? 'admin' : 'member'">
              {{ member.role }}
            </span>
          </div>
        </div>
      </div>

    </div>

    <input
      ref="fileInput"
      type="file"
      class="sr-only"
      accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.csv,image/*,audio/*,.webm,.mp3,.wav,.ogg,.m4a,.aac"
      @change="onFileSelected"
    />
    <input
      ref="photoInput"
      type="file"
      class="sr-only"
      accept="image/*"
      @change="onPhotoSelected"
    />
    <input
      ref="audioInput"
      type="file"
      class="sr-only"
      accept="audio/*,.webm,.mp3,.wav,.ogg,.m4a,.aac"
      @change="onAudioFileSelected"
    />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch, nextTick } from 'vue';
import { useRouter } from 'vue-router';
import {
  Download,
  FileText,
  Reply,
  X,
  Users,
  CornerDownRight,
  CornerUpLeft,
  File as FileIcon,
  FileSpreadsheet,
  FileCode,
  Filter,
  Upload,
  FolderOpen,
  ExternalLink,
  MessageSquare,
  Folder,
  Circle,
  Trash2,
  Search,
  Image,
  Mic,
  FileAudio,
  Megaphone,
} from '@lucide/vue';
import AuthenticatedAudio from '../../../shared/components/media/AuthenticatedAudio.vue';
import BaseAvatar from '../../../shared/components/core/BaseAvatar.vue';
import BaseButton from '../../../shared/components/core/BaseButton.vue';
import BaseInput from '../../../shared/components/core/BaseInput.vue';
import { useAuthStore } from '../../../stores/authStore';
import { useCommunityStore } from '../../../stores/communityStore';
import { useDiscussionStore } from '../../../stores/discussionStore';
import { useGroupStore } from '../../../stores/groupStore';
import { useResourceStore } from '../../../stores/resourceStore';
import { useToastStore } from '../../../stores/toastStore';
import { useUnreadMessageStore } from '../../../stores/unreadMessageStore';
import {
  attachmentViewUrl,
  detectMediaKind,
  downloadResourceFile,
  isAudioAttachment,
  isPhotoAttachment,
  isResourceOwner,
  mediaMessageBody,
  openResourceFile,
} from '../../../utils/resourceFiles';
import {
  blobToVoiceFile,
  createVoiceRecorder,
  verifyRecordedBlob,
} from '../../../utils/voiceRecorder';
import { announcementService } from '../../../services/announcementService';

const props = defineProps({ id: String });
const router = useRouter();
const active = ref('Chat');
const draft = ref('');
const type = ref('All');
const resourceSearch = ref('');
const replyingTo = ref(null);
const messagesContainer = ref(null);
const fileInput = ref(null);
const photoInput = ref(null);
const audioInput = ref(null);
const sending = ref(false);
const uploading = ref(false);
const recording = ref(false);
const recordingSeconds = ref(0);
const refreshTimer = ref(null);
const recordingTimer = ref(null);
let voiceRecorder = null;
let voiceNoteSending = false;
const uploadMode = ref('chat');
const announcements = ref([]);

const groups = useGroupStore();
const communities = useCommunityStore();
const discussions = useDiscussionStore();
const resources = useResourceStore();
const toasts = useToastStore();
const auth = useAuthStore();
const unread = useUnreadMessageStore();

const group = computed(() => groups.groups.find((item) => String(item.id) === String(props.id)));
const isCommunity = computed(() => group.value?.type === 'community');
const members = computed(() => group.value?.members || []);
const currentMessages = computed(() => discussions.messages[props.id] || []);
const filteredResources = computed(() => {
  const query = resourceSearch.value.trim().toLowerCase();

  return resources.resources.filter((file) => {
    const matchesGroup = String(file.groupId) === String(props.id);
    const matchesType = type.value === 'All' || file.type === type.value;
    const matchesSearch = !query
      || file.name?.toLowerCase().includes(query)
      || file.uploaderName?.toLowerCase().includes(query)
      || file.description?.toLowerCase().includes(query);

    return matchesGroup && matchesType && matchesSearch;
  });
});

const author = (id) => members.value.find((user) => user.id === id) || (auth.user?.id === id ? auth.user : null);
const messageAuthorName = (message) => author(message.authorId)?.name || message.authorName || 'Student';
const messageSnippet = (body) => (body.length > 72 ? `${body.slice(0, 72)}...` : body);
const formatTime = (dateStr) => {
  if (!dateStr || !String(dateStr).includes('-')) return dateStr || '';
  const date = new Date(dateStr);
  return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};

const tabIcon = (tab) => {
  const icons = { Chat: MessageSquare, Resources: Folder, Members: Users };
  return icons[tab] || Circle;
};

const tabs = ['Chat', 'Resources', 'Members'];

const getFileIcon = (type) => {
  switch (type) {
    case 'PDF':
      return FileText;
    case 'DOC':
    case 'DOCX':
      return FileCode;
    case 'SHEET':
    case 'XLS':
    case 'XLSX':
      return FileSpreadsheet;
    case 'PPT':
    case 'PPTX':
      return FileText;
    case 'IMAGE':
      return Image;
    case 'AUDIO':
      return Mic;
    default:
      return FileIcon;
  }
};

const resourceLabel = (resource) => {
  if (isPhotoAttachment(resource)) return 'Photo';
  if (isAudioAttachment(resource)) return 'Voice note';
  return resource.type;
};

const scrollToBottom = async () => {
  await nextTick();
  if (messagesContainer.value) {
    messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
  }
};

const leaveCommunity = async () => {
  if (!group.value || !window.confirm(`Leave "${group.value.name}"?`)) return;

  try {
    await communities.leaveCommunity(group.value.id);
    await groups.fetchGroups();
    toasts.push(`You left "${group.value.name}".`);
    router.push('/communities');
  } catch (err) {
    toasts.push(err.message || 'Could not leave this community.');
  }
};

const joinCommunity = async () => {
  if (!group.value) return;

  try {
    await communities.joinCommunity(group.value.id);
    await groups.fetchGroups();
    toasts.push(`You rejoined "${group.value.name}".`);
  } catch (err) {
    toasts.push(err.message || 'Could not rejoin this community.');
  }
};

const markGroupAsRead = async () => {
  if (active.value !== 'Chat' || !group.value) return;
  try {
    await unread.markGroupRead(props.id);
  } catch {
    // Non-blocking: chat still works if mark-read fails.
  }
};

const load = async () => {
  await Promise.all([
    groups.fetchGroups(),
    communities.fetchCommunities(),
  ]);

  if (!group.value) {
    const fallbackPath = groups.resolveClassGroupPath(auth.user?.courseId);
    toasts.push('That group is not available for your account.');
    router.replace(fallbackPath || '/dashboard');
    return;
  }

  try {
    await Promise.all([
      discussions.fetchPosts(props.id),
      discussions.fetchMessages(props.id),
      resources.fetchResources({ groupId: props.id }),
      fetchAnnouncements(),
    ]);
    await markGroupAsRead();
    await scrollToBottom();
  } catch (err) {
    toasts.push(err.message || 'Could not load this group.');
    const fallbackPath = groups.resolveClassGroupPath(auth.user?.courseId);
    router.replace(fallbackPath || '/dashboard');
  }
};

const fetchAnnouncements = async () => {
  try {
    announcements.value = await announcementService.list(props.id);
  } catch {
    announcements.value = [];
  }
};

const removeAnnouncement = async (announcement) => {
  if (!window.confirm('Remove this official announcement?')) return;
  try {
    await announcementService.destroy(announcement.id);
    announcements.value = announcements.value.filter((item) => item.id !== announcement.id);
    toasts.push('Announcement removed.');
  } catch (err) {
    toasts.push(err.message || 'Could not remove announcement.');
  }
};

const refreshMessages = async () => {
  if (!group.value) return;
  try {
    await discussions.fetchMessages(props.id);
    if (active.value === 'Chat') {
      await markGroupAsRead();
    }
  } catch (err) {
    toasts.push(err.message || 'Could not refresh group messages.');
  }
};

const replyPayload = computed(() => {
  if (!replyingTo.value) return null;
  return {
    id: replyingTo.value.id,
    authorName: author(replyingTo.value.authorId)?.name || 'Student',
    body: replyingTo.value.body,
  };
});

const send = async () => {
  if (!draft.value.trim()) return;
  sending.value = true;
  try {
    await discussions.sendMessage(props.id, draft.value, { replyTo: replyPayload.value });
    await refreshMessages();
    draft.value = '';
    replyingTo.value = null;
    await scrollToBottom();
  } catch (err) {
    toasts.push(err.message || 'Message could not be sent.');
  } finally {
    sending.value = false;
  }
};

const deleteMessage = async (message) => {
  if (message.authorId !== auth.user?.id) return;
  if (!window.confirm('Delete this message?')) return;

  try {
    await discussions.deleteMessage(props.id, message.id);
    if (message.attachment) {
      resources.resources = resources.resources.filter((resource) => resource.messageId !== message.id);
    }
    toasts.push('Message deleted.');
  } catch (err) {
    toasts.push(err.message || 'Message could not be deleted.');
  }
};

const startReply = (message) => {
  replyingTo.value = message;
};
const cancelReply = () => {
  replyingTo.value = null;
};

const downloadResource = async (attachment) => {
  try {
    await downloadResourceFile(attachment);
  } catch (err) {
    toasts.push(err.message || `Could not download ${attachment?.name || 'file'}.`);
  }
};

const openResource = (resource) => {
  try {
    openResourceFile(resource);
  } catch (err) {
    toasts.push(err.message || `Could not open ${resource?.name || 'file'}.`);
  }
};

const isMediaOnlyMessage = (message) => {
  if (!message.attachment) return false;
  const body = message.body?.trim() || '';
  if (isPhotoAttachment(message.attachment)) {
    return body === 'Shared a photo' || body.startsWith('Shared resource:');
  }
  if (isAudioAttachment(message.attachment)) {
    return body === 'Voice note' || body === 'Shared audio';
  }
  return false;
};

const shareMediaFile = async (file, body, mediaKind) => {
  uploading.value = true;
  try {
    const groupId = Number(props.id);
    const resource = await resources.createResource({
      groupId,
      name: file.name,
      file,
    });

    await discussions.sendMessage(groupId, body, {
      attachment: {
        resourceId: resource.id,
        name: resource.name,
        type: resource.type,
        size: resource.size,
        url: resource.url,
        mediaKind,
      },
    });

    await Promise.all([
      resources.fetchResources({ groupId }),
      discussions.fetchMessages(groupId),
    ]);
    await scrollToBottom();
    toasts.push(mediaKind === 'photo' ? 'Photo shared with the group.' : mediaKind === 'audio' ? 'Audio shared with the group.' : `Resource "${resource.name}" shared.`);
  } catch (err) {
    throw err;
  } finally {
    uploading.value = false;
  }
};

const upload = () => {
  uploadMode.value = 'chat';
  fileInput.value?.click();
};

const uploadResourceOnly = () => {
  uploadMode.value = 'resources';
  fileInput.value?.click();
};

const uploadResourceFileOnly = async (file) => {
  uploading.value = true;
  try {
    const groupId = Number(props.id);
    const resource = await resources.createResource({
      groupId,
      name: file.name,
      file,
    });
    await resources.fetchResources({ groupId });
    const mediaKind = detectMediaKind(file);
    const label = mediaKind === 'photo' ? 'Photo' : mediaKind === 'audio' ? 'Audio' : 'Resource';
    toasts.push(`${label} "${resource.name}" uploaded to resources.`);
  } finally {
    uploading.value = false;
  }
};

const pickPhoto = () => {
  photoInput.value?.click();
};

const pickAudioFile = () => {
  audioInput.value?.click();
};

const onAudioFileSelected = async (event) => {
  const [file] = event.target.files || [];
  event.target.value = '';
  if (!file) return;

  try {
    await shareMediaFile(file, 'Shared audio', 'audio');
  } catch (err) {
    toasts.push(err.message || 'Audio could not be uploaded.');
  }
};

const onFileSelected = async (event) => {
  const [file] = event.target.files || [];
  event.target.value = '';
  if (!file) return;

  const mediaKind = detectMediaKind(file);

  try {
    if (uploadMode.value === 'resources') {
      await uploadResourceFileOnly(file);
      return;
    }
    await shareMediaFile(file, mediaMessageBody(file, mediaKind), mediaKind);
  } catch (err) {
    toasts.push(err.message || 'Resource could not be uploaded.');
  }
};

const onPhotoSelected = async (event) => {
  const [file] = event.target.files || [];
  event.target.value = '';
  if (!file) return;

  try {
    await shareMediaFile(file, 'Shared a photo', 'photo');
  } catch (err) {
    toasts.push(err.message || 'Photo could not be uploaded.');
  }
};

const clearRecordingTimer = () => {
  if (recordingTimer.value) {
    clearInterval(recordingTimer.value);
    recordingTimer.value = null;
  }
};

const cleanupRecording = () => {
  clearRecordingTimer();
  voiceRecorder = null;
  recording.value = false;
  recordingSeconds.value = 0;
};

const sendRecordedVoiceNote = async (result) => {
  if (!result?.blob || voiceNoteSending) return;
  voiceNoteSending = true;

  try {
    if (result.blob.size < 500) {
      toasts.push('Recording was too short. Speak for at least 1 second and try again.');
      return;
    }

    const hasAudio = await verifyRecordedBlob(result.blob);
    if (!hasAudio) {
      toasts.push('No voice was captured. Check your microphone and try again.');
      return;
    }

    const file = blobToVoiceFile(result.blob, result.mimeType);
    await shareMediaFile(file, 'Shared audio', 'audio');
  } catch (err) {
    toasts.push(err.message || 'Voice note could not be sent.');
  } finally {
    voiceNoteSending = false;
  }
};

const startVoiceNote = async () => {
  try {
    voiceRecorder = createVoiceRecorder();
    voiceNoteSending = false;
    await voiceRecorder.start();
    recording.value = true;
    recordingSeconds.value = 0;
    recordingTimer.value = window.setInterval(() => {
      recordingSeconds.value += 1;
    }, 1000);
  } catch (err) {
    cleanupRecording();
    toasts.push(err.message || 'Microphone access is required to record voice notes.');
  }
};

const stopVoiceNote = async () => {
  if (recordingSeconds.value < 1) {
    toasts.push('Keep recording for at least 1 second before sending.');
    return;
  }

  if (!voiceRecorder?.isRecording) {
    cleanupRecording();
    return;
  }

  recording.value = false;
  clearRecordingTimer();

  const result = await voiceRecorder.stop();
  cleanupRecording();
  await sendRecordedVoiceNote(result);
};

const cancelVoiceNote = async () => {
  if (voiceRecorder?.isRecording) {
    recording.value = false;
    clearRecordingTimer();
    await voiceRecorder.cancel();
    cleanupRecording();
    return;
  }
  cleanupRecording();
};

const toggleVoiceNote = () => {
  if (recording.value) {
    stopVoiceNote();
    return;
  }
  startVoiceNote();
};

watch(currentMessages, () => {
  scrollToBottom();
});

watch(active, (tab) => {
  if (tab === 'Chat') {
    markGroupAsRead();
  }
});

onMounted(() => {
  load();
  refreshTimer.value = window.setInterval(() => {
    if (active.value === 'Chat' && !recording.value && !uploading.value) {
      refreshMessages();
    }
  }, 15000);
});
watch(() => props.id, load);

onBeforeUnmount(() => {
  if (refreshTimer.value) window.clearInterval(refreshTimer.value);
  cancelVoiceNote();
});
</script>

<style scoped>
/* Modern Design Variables */
.group-chat-page {
  --bubble-radius: 1.25rem;
  --bubble-shadow: 0 2px 8px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.03);
  display: flex;
  flex-direction: column;
  height: 100%;
}

.community-banner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.875rem 1rem;
  margin-bottom: 0.75rem;
  border-radius: 14px;
  background: rgba(13, 148, 136, 0.08);
  border: 1px solid rgba(13, 148, 136, 0.12);
}

.community-banner p {
  margin: 0.25rem 0 0;
  font-size: 0.85rem;
}

.leave-community-btn,
.join-community-btn {
  border: none;
  border-radius: 10px;
  padding: 0.625rem 1rem;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
}

.leave-community-btn {
  background: rgba(239, 68, 68, 0.08);
  color: #dc2626;
}

.join-community-btn {
  background: #0d9488;
  color: white;
}

/* Scrollable Content Area */
.scrollable-content {
  flex: 1;
  overflow-y: auto;
  padding-bottom: 1rem;
}

.scrollable-content::-webkit-scrollbar {
  width: 6px;
}

.scrollable-content::-webkit-scrollbar-track {
  background: var(--gray-light);
  border-radius: 3px;
}

.scrollable-content::-webkit-scrollbar-thumb {
  background: var(--primary-color);
  border-radius: 3px;
}

/* Tabs */
.tabs-wrapper {
  margin-bottom: 1.5rem;
  flex-shrink: 0;
}

.tabs {
  display: flex;
  gap: 0.25rem;
  background: var(--card-color);
  border-radius: 2rem;
  padding: 0.25rem;
  box-shadow: var(--shadow-sm);
}

.tab {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  padding: 0.75rem 1.25rem;
  border-radius: 1.75rem;
  background: transparent;
  color: var(--muted-color);
  font-weight: 600;
  transition: all 0.3s ease;
  cursor: pointer;
}

.tab-icon {
  transition: transform 0.2s ease;
}

.tab:hover:not(.active) {
  background: var(--secondary-soft);
  color: var(--secondary-dark);
}

.tab.active {
  background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
  color: white;
  box-shadow: 0 4px 12px color-mix(in srgb, var(--primary-color) 30%, transparent);
}

.tab.active .tab-icon {
  transform: scale(1.1);
}

/* Chat Container - Fixed Layout */
.chat-container {
  display: flex;
  flex-direction: column;
  height: 100%;
  min-height: 500px;
  background: var(--card-color);
  border-radius: 1rem;
  overflow: hidden;
  box-shadow: var(--shadow-sm);
}

.chat-messages-scroll {
  flex: 1;
  overflow-y: auto;
  padding: 1.25rem 1.5rem;
  background: var(--surface-color);
  scroll-behavior: smooth;
  min-height: 300px;
}

.announcements-stack {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  margin-bottom: 1.25rem;
}

.announcement-banner {
  padding: 0.9rem 1rem;
  border-radius: var(--radius-md);
  border: 1px solid #f59e0b;
  background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
}

.announcement-head {
  display: flex;
  align-items: flex-start;
  gap: 0.6rem;
  margin-bottom: 0.45rem;
  color: #92400e;
}

.announcement-head strong {
  display: block;
}

.announcement-meta {
  display: block;
  font-size: 0.75rem;
  color: #b45309;
}

.announcement-banner p {
  margin: 0;
  color: #78350f;
  line-height: 1.5;
}

.announcement-remove {
  margin-left: auto;
  border: none;
  background: transparent;
  color: #b45309;
  cursor: pointer;
  padding: 0.2rem;
}

.messages-list {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.chat-messages-scroll::-webkit-scrollbar {
  width: 6px;
}

.chat-messages-scroll::-webkit-scrollbar-track {
  background: var(--gray-light);
  border-radius: 3px;
}

.chat-messages-scroll::-webkit-scrollbar-thumb {
  background: var(--primary-color);
  border-radius: 3px;
}

/* Compose Area - Fixed at Bottom */
.chat-compose-fixed {
  border-top: 1px solid var(--border-color);
  background: var(--card-color);
  flex-shrink: 0;
}

/* Message Bubble */
.message-clean {
  display: flex;
  max-width: 85%;
  animation: fadeInUp 0.2s ease;
}

.message-clean.self {
  margin-left: auto;
  justify-content: flex-end;
}

.message-content-clean {
  position: relative;
  background: white;
  padding: 0.75rem 1rem;
  border-radius: var(--bubble-radius);
  box-shadow: var(--bubble-shadow);
  transition: all 0.2s ease;
  max-width: 100%;
}

.message-clean.self .message-content-clean {
  background: linear-gradient(135deg, var(--primary-soft), var(--secondary-soft));
  border-bottom-right-radius: 0.25rem;
}

.message-clean:not(.self) .message-content-clean {
  border-bottom-left-radius: 0.25rem;
}

.message-clean:hover .message-content-clean {
  transform: translateY(-1px);
  box-shadow: 0 6px 14px rgba(0, 0, 0, 0.08);
}

/* Message Header */
.message-head {
  display: flex;
  align-items: baseline;
  gap: 0.5rem;
  margin-bottom: 0.35rem;
  flex-wrap: wrap;
}

.author-name {
  font-size: 0.85rem;
  font-weight: 700;
  color: var(--primary-dark);
}

.message-time {
  font-size: 0.7rem;
  color: var(--muted-color);
  letter-spacing: 0.3px;
}

.reply-action {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  padding: 0.2rem 0.5rem;
  border-radius: 2rem;
  background: transparent;
  border: none;
  font-size: 0.7rem;
  font-weight: 500;
  color: var(--muted-color);
  cursor: pointer;
  transition: all 0.2s ease;
}

.reply-action:hover {
  background: rgba(0, 0, 0, 0.05);
  color: var(--secondary-dark);
}

.reply-action.danger:hover {
  color: var(--danger-color);
  background: var(--danger-soft);
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

/* Message Body */
.message-body {
  font-size: 0.9rem;
  line-height: 1.45;
  word-break: break-word;
  color: var(--text-color);
}

/* Reply Preview */
.reply-preview {
  background: rgba(0, 0, 0, 0.02);
  border-left: 3px solid var(--primary-color);
  padding: 0.5rem 0.6rem;
  margin-bottom: 0.6rem;
  border-radius: 0.6rem;
  font-size: 0.8rem;
}

.reply-indicator {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  margin-bottom: 0.2rem;
  color: var(--muted-color);
}

.reply-text {
  color: var(--text-color);
  opacity: 0.75;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* Attachment Card */
.attachment-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-top: 0.6rem;
  padding: 0.5rem 0.7rem;
  background: var(--card-color);
  border-radius: 0.75rem;
  border: 1px solid var(--border-color);
  transition: all 0.2s ease;
  cursor: pointer;
}

.attachment-card:hover {
  background: var(--primary-soft);
  transform: translateX(4px);
}

.attachment-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  background: var(--secondary-soft);
  border-radius: 0.5rem;
  color: var(--secondary-color);
}

.attachment-info {
  flex: 1;
  min-width: 0;
}

.attachment-info strong {
  display: block;
  font-size: 0.85rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.attachment-info span {
  font-size: 0.7rem;
  color: var(--muted-color);
}

.download-btn {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: transparent;
  border: none;
  color: var(--muted-color);
  cursor: pointer;
  transition: all 0.2s ease;
}

.download-btn:hover {
  background: var(--primary-color);
  color: white;
}

/* Compose Area */
.compose-reply {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.6rem 1rem;
  background: var(--primary-soft);
  border-bottom: 1px solid var(--border-color);
  font-size: 0.85rem;
}

.reply-content {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  overflow: hidden;
}

.reply-content div {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.cancel-reply {
  background: transparent;
  border: none;
  cursor: pointer;
  color: var(--muted-color);
  transition: color 0.2s ease;
  padding: 0.25rem;
}

.cancel-reply:hover {
  color: var(--danger-color);
}

.compose-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.9rem 1rem;
  background: var(--card-color);
}

.attach-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 2.5rem;
  height: 2.5rem;
  border: 1px solid var(--border-color);
  border-radius: 50%;
  background: var(--surface-color);
  color: var(--primary-color);
  cursor: pointer;
  transition: all 0.2s ease;
  flex-shrink: 0;
}

.attach-btn:hover:not(:disabled) {
  background: color-mix(in srgb, var(--primary-color) 10%, transparent);
  border-color: var(--primary-color);
}

.attach-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.attach-btn.recording {
  color: var(--danger-color);
  border-color: var(--danger-color);
  animation: pulse-recording 1.2s ease-in-out infinite;
}

.recording-banner {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.65rem 1rem;
  background: color-mix(in srgb, var(--danger-color) 8%, var(--card-color));
  border-top: 1px solid color-mix(in srgb, var(--danger-color) 20%, transparent);
  font-size: 0.85rem;
}

.recording-dot {
  width: 0.55rem;
  height: 0.55rem;
  border-radius: 50%;
  background: var(--danger-color);
  animation: pulse-recording 1.2s ease-in-out infinite;
}

.recording-stop,
.recording-cancel {
  border: none;
  background: transparent;
  cursor: pointer;
  font-size: 0.82rem;
  font-weight: 600;
}

.recording-stop {
  color: var(--primary-color);
}

.recording-cancel {
  color: var(--muted-color);
}

.attachment-photo {
  margin-top: 0.5rem;
}

.photo-preview {
  max-width: min(280px, 100%);
  max-height: 220px;
  border-radius: 0.75rem;
  object-fit: cover;
  cursor: pointer;
  border: 1px solid var(--border-color);
}

.attachment-audio {
  margin-top: 0.5rem;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.attachment-audio audio {
  width: min(320px, 100%);
}

.attachment-actions.inline {
  display: flex;
  gap: 0.35rem;
  margin-top: 0.35rem;
}

@keyframes pulse-recording {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.45; }
}

.attachment-actions {
  display: flex;
  align-items: center;
  gap: 0.35rem;
}

.compose-input {
  flex: 1;
}

.compose-input :deep(input) {
  border-radius: 2rem;
  border: 1px solid var(--border-color);
  background: var(--surface-color);
  padding: 0.7rem 1.2rem;
  font-size: 0.9rem;
  transition: all 0.2s ease;
}

.compose-input :deep(input):focus {
  border-color: var(--primary-color);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary-color) 15%, transparent);
  background: white;
}

.send-btn {
  border-radius: 2rem;
  padding: 0.6rem 1.2rem;
  font-weight: 600;
  transition: all 0.2s ease;
}

.send-btn:not(:disabled):hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px color-mix(in srgb, var(--primary-color) 30%, transparent);
}

/* Empty States */
.empty-chat,
.empty-state {
  text-align: center;
  padding: 3rem;
  color: var(--muted-color);
}

.empty-icon {
  display: inline-flex;
  margin-bottom: 1rem;
  color: var(--primary-color);
}

/* Resources Tab */
.resources-tab {
  background: var(--card-color);
  border-radius: 1rem;
  padding: 1.25rem;
  box-shadow: var(--shadow-md);
}

.resources-header {
  display: flex;
  justify-content: flex-start;
  align-items: center;
  margin-bottom: 1.5rem;
  flex-wrap: wrap;
  gap: 1rem;
}

.resource-search {
  min-width: min(100%, 260px);
  flex: 1;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  height: 42px;
  padding: 0 0.85rem;
  background: var(--surface-color);
  border: 1px solid var(--border-color);
  border-radius: 2rem;
  color: var(--muted-color);
}

.resource-search input {
  width: 100%;
  border: none;
  outline: none;
  background: transparent;
  color: var(--text-color);
  font-size: 0.9rem;
}

.filter-group {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  background: var(--surface-color);
  padding: 0.25rem 0.75rem;
  border-radius: 2rem;
  border: 1px solid var(--border-color);
}

.filter-select {
  border: none;
  background: transparent;
  padding: 0.5rem;
  font-weight: 500;
}

.resources-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 1rem;
}

.resource-card {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem;
  background: var(--surface-color);
  border-radius: 0.75rem;
  transition: all 0.2s ease;
}

.resource-card:hover {
  background: var(--primary-soft);
  transform: translateY(-2px);
  box-shadow: var(--shadow-sm);
}

.resource-icon,
.resource-media {
  width: 52px;
  height: 52px;
  flex-shrink: 0;
}

.resource-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--secondary-soft);
  border-radius: 0.75rem;
  color: var(--secondary-color);
}

.resource-media.audio {
  width: auto;
  min-width: 180px;
  max-width: 220px;
  height: auto;
}

.resource-media.audio audio {
  width: 100%;
  height: 36px;
}

.resource-photo-thumb {
  width: 52px;
  height: 52px;
  object-fit: cover;
  border-radius: 0.75rem;
  cursor: pointer;
  border: 1px solid var(--border-color);
}

.resource-details {
  flex: 1;
  min-width: 0;
}

.resource-details strong {
  display: block;
  font-size: 0.9rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.resource-meta {
  font-size: 0.7rem;
  color: var(--muted-color);
}

.resource-actions {
  display: flex;
  gap: 0.5rem;
}

.resource-action-btn {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: white;
  border: 1px solid var(--border-color);
  color: var(--muted-color);
  cursor: pointer;
  transition: all 0.2s ease;
}

.resource-action-btn:hover {
  background: var(--primary-color);
  color: white;
  border-color: var(--primary-color);
}

/* Members Tab */
.members-tab {
  background: var(--card-color);
  border-radius: 1rem;
  padding: 1.25rem;
}

.members-stats {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 1rem;
  background: var(--primary-soft);
  border-radius: 2rem;
  margin-bottom: 1.5rem;
  font-weight: 600;
}

.members-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 1rem;
}

.member-card {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem;
  background: var(--surface-color);
  border-radius: 1rem;
  transition: all 0.2s ease;
}

.member-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-md);
  background: var(--card-color);
}

.member-avatar {
  position: relative;
}

.member-status {
  position: absolute;
  bottom: 2px;
  right: 2px;
  width: 12px;
  height: 12px;
  background: #10b981;
  border-radius: 50%;
  border: 2px solid white;
}

.member-info {
  flex: 1;
}

.member-info strong {
  display: block;
  font-size: 0.95rem;
}

.member-role {
  padding: 0.25rem 0.75rem;
  border-radius: 1rem;
  font-size: 0.7rem;
  font-weight: 600;
}

.member-role.admin {
  background: linear-gradient(135deg, #f59e0b, #f97316);
  color: white;
}

.member-role.member {
  background: var(--secondary-soft);
  color: var(--secondary-dark);
}

/* Animations */
@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(12px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.message-slide-enter-active,
.message-slide-leave-active {
  transition: all 0.3s ease;
}

.message-slide-enter-from {
  opacity: 0;
  transform: translateY(-20px);
}

.message-slide-leave-to {
  opacity: 0;
  transform: translateY(20px);
}

.reply-slide-enter-active,
.reply-slide-leave-active {
  transition: all 0.2s ease;
}

.reply-slide-enter-from,
.reply-slide-leave-to {
  opacity: 0;
  transform: translateY(-100%);
}

/* Responsive */
@media (max-width: 768px) {
  .message-clean {
    max-width: 95%;
  }

  .message-content-clean {
    padding: 0.6rem 0.85rem;
  }

  .message-head {
    gap: 0.35rem;
  }

  .author-name {
    font-size: 0.8rem;
  }

  .message-time {
    font-size: 0.65rem;
  }

  .reply-action span {
    display: none;
  }

  .reply-action {
    padding: 0.2rem 0.4rem;
  }

  .compose-actions {
    padding: 0.7rem;
    gap: 0.5rem;
  }

  .compose-input :deep(input) {
    padding: 0.6rem 1rem;
    font-size: 0.85rem;
  }

  .send-btn {
    padding: 0.5rem 1rem;
  }

  .members-grid,
  .resources-grid {
    grid-template-columns: 1fr;
  }

  .resources-header {
    flex-direction: column;
    align-items: stretch;
  }

  .tabs {
    flex-wrap: wrap;
  }

  .tab {
    flex: 1 1 auto;
    padding: 0.5rem 1rem;
  }

}
</style>
