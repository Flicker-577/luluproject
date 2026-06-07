<template>
  <div class="profile-page">
    <div class="profile-shell">
      <!-- Profile Header -->
      <div class="profile-header">
        <div class="profile-avatar">
          <span class="avatar-initials">{{ getInitials(form.name || auth.user?.name) }}</span>
        </div>
        <div class="profile-header-info">
          <h1>{{ accountLabel }}</h1>
          <p class="muted">Manage your personal information and preferences</p>
        </div>
      </div>

      <BaseCard class="form-card">
        <div class="form-heading">
          <div>
            <p class="eyebrow">Edit Profile</p>
            <h2>Personal Information</h2>
          </div>
          <span class="status-pill" :class="{ dirty: isDirty }">
            {{ isDirty ? 'Unsaved changes' : 'Saved' }}
          </span>
        </div>

        <form class="profile-form" @submit.prevent="saveProfile">
          <div class="form-grid">
            <div class="form-group full-width">
              <BaseInput v-model="form.name" label="Full name" placeholder="Your full name" />
            </div>
            
            <div class="form-group full-width">
              <BaseInput v-model="form.email" label="Email address" type="email" placeholder="you@example.com" />
            </div>
            
            <div class="form-group">
              <BaseInput
                v-model="form.course"
                :label="isAdmin ? 'Department / office' : 'Course / major'"
                :placeholder="isAdmin ? 'Academic Administration' : 'Computer Science'"
              />
            </div>
            
            <div class="form-group">
              <BaseInput
                v-model="form.classGroup"
                :label="isAdmin ? 'Primary oversight' : 'Class group'"
                :placeholder="isAdmin ? 'Platform oversight' : 'BCS 1'"
              />
            </div>
          </div>

          <div class="form-actions">
            <BaseButton type="submit" :loading="saving" :disabled="!isDirty">
              <Save :size="16" /> Save profile
            </BaseButton>
            <BaseButton type="button" variant="ghost" :disabled="!isDirty || saving" @click="resetForm">
              <RotateCcw :size="16" /> Reset
            </BaseButton>
          </div>
        </form>
      </BaseCard>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { RotateCcw, Save } from '@lucide/vue';
import BaseButton from '../core/BaseButton.vue';
import BaseCard from '../core/BaseCard.vue';
import BaseInput from '../core/BaseInput.vue';
import { useAuthStore } from '../../../stores/authStore';
import { useToastStore } from '../../../stores/toastStore';

const props = defineProps({
  accountLabel: { type: String, default: 'Profile' },
});

const auth = useAuthStore();
const toasts = useToastStore();
const saving = ref(false);

const form = reactive({
  name: '',
  email: '',
  course: '',
  classGroup: '',
  bio: '',
});

const isAdmin = computed(() => auth.user?.role === 'Admin');

const snapshot = computed(() => ({
  name: auth.user?.name || '',
  email: auth.user?.email || '',
  course: auth.user?.course || '',
  classGroup: auth.user?.classGroup || '',
  bio: auth.user?.bio || '',
}));

const isDirty = computed(() => JSON.stringify(form) !== JSON.stringify(snapshot.value));

const getInitials = (name) => {
  if (!name) return 'U';
  return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
};

const resetForm = () => {
  Object.assign(form, snapshot.value);
};

const saveProfile = async () => {
  if (!isDirty.value) return;

  saving.value = true;
  try {
    await auth.updateProfile({ ...form });
    resetForm();
    toasts.success('Profile updated successfully.');
  } catch (error) {
    toasts.error(error.message || 'Profile could not be updated.');
  } finally {
    saving.value = false;
  }
};

// Watch for auth user changes
watch(
  () => auth.user,
  () => resetForm(),
  { immediate: true, deep: true },
);
</script>

<style scoped>
.profile-page {
  width: 100%;
  min-height: 100%;
  padding: 0;
}

.profile-shell {
  display: flex;
  flex-direction: column;
  max-width: 800px;
  margin: 0 auto;
  gap: 1.5rem;
}

/* Profile Header */
.profile-header {
  display: flex;
  align-items: center;
  gap: 1.5rem;
  padding: 1.5rem;
  background: var(--card-color);
  border: 1px solid var(--border-color);
  border-radius: 1rem;
  box-shadow: var(--shadow-sm);
}

.profile-avatar {
  width: 80px;
  height: 80px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
  border-radius: 50%;
  color: white;
  font-weight: 700;
  font-size: 2rem;
  flex-shrink: 0;
}

.avatar-initials {
  font-size: 2rem;
  font-weight: 600;
}

.profile-header-info {
  flex: 1;
}

.profile-header-info h1 {
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0 0 0.25rem;
  color: var(--text-color);
}

.profile-header-info p {
  margin: 0;
  font-size: 0.85rem;
}

/* Form Card */
.form-card {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  width: 100%;
  padding: 1.5rem;
  border-radius: 1rem;
}

.form-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid var(--border-color);
}

.form-heading .eyebrow {
  margin: 0 0 0.25rem;
  color: var(--primary-color);
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.5px;
  text-transform: uppercase;
}

.form-heading h2 {
  margin: 0;
  color: var(--text-color);
  font-size: 1.25rem;
  font-weight: 600;
}

.status-pill {
  flex: 0 0 auto;
  border: 1px solid var(--border-color);
  border-radius: 2rem;
  padding: 0.3rem 0.8rem;
  color: var(--muted-color);
  background: var(--surface-color);
  font-size: 0.7rem;
  font-weight: 600;
  transition: all 0.2s ease;
}

.status-pill.dirty {
  background: var(--warning-soft);
  color: var(--warning-dark);
  border-color: var(--warning-color);
}

/* Form */
.profile-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1rem;
}

.form-group {
  display: flex;
  flex-direction: column;
}

.form-group.full-width {
  grid-column: span 2;
}

/* Override BaseInput styles for consistency */
.form-group :deep(.field) {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.form-group :deep(.field span) {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--text-color);
}

.form-group :deep(input),
.form-group :deep(textarea) {
  width: 100%;
  padding: 0.75rem;
  border: 1px solid var(--border-color);
  border-radius: 0.5rem;
  font-size: 0.9rem;
  background: var(--card-color);
  color: var(--text-color);
  transition: all 0.2s;
}

.form-group :deep(input):focus,
.form-group :deep(textarea):focus {
  outline: none;
  border-color: var(--primary-color);
  box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.1);
}

.form-group :deep(input):disabled,
.form-group :deep(textarea):disabled {
  background: var(--surface-color);
  cursor: not-allowed;
}

/* Form Actions */
.form-actions {
  display: flex;
  gap: 1rem;
  flex-wrap: wrap;
  padding-top: 1rem;
  margin-top: 0.5rem;
  border-top: 1px solid var(--border-color);
}

/* Responsive */
@media (max-width: 640px) {
  .profile-shell {
    max-width: 100%;
    margin: 0;
  }

  .profile-header {
    flex-direction: column;
    text-align: center;
    padding: 1.25rem;
  }

  .profile-avatar {
    width: 64px;
    height: 64px;
  }

  .avatar-initials {
    font-size: 1.5rem;
  }

  .profile-header-info h1 {
    font-size: 1.25rem;
  }

  .form-card {
    padding: 1rem;
  }

  .form-grid {
    grid-template-columns: 1fr;
    gap: 0.75rem;
  }

  .form-group.full-width {
    grid-column: span 1;
  }

  .form-heading {
    flex-direction: column;
    align-items: stretch;
    gap: 0.5rem;
  }

  .status-pill {
    align-self: flex-start;
  }

  .form-actions {
    flex-direction: column;
  }
  
  .form-actions button {
    width: 100%;
  }
}
</style>