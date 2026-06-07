<template>
  <div class="auth-card">
    <div class="auth-card-header">
      <BrandLogo to="/" size="sm" />
      <h2>Academia</h2>
      <p>Sign in to your academic workspace</p>
    </div>

    <form class="auth-form" @submit.prevent="handleLogin">
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <div class="auth-input-group">
          <span class="auth-input-icon"><Mail :size="20" /></span>
          <input
            v-model="form.email"
            type="email"
            class="form-control"
            placeholder="Enter your email address"
            required
            :disabled="loading"
          >
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Password</label>
        <div class="auth-input-group">
          <span class="auth-input-icon"><Lock :size="20" /></span>
          <input
            v-model="form.password"
            type="password"
            class="form-control"
            placeholder="Enter your password"
            required
            :disabled="loading"
          >
        </div>
      </div>

      <label class="checkbox-label">
        <input v-model="form.remember" type="checkbox" :disabled="loading">
        Remember me
      </label>

      <button
        type="submit"
        class="btn btn-primary auth-submit"
        :disabled="loading || !form.email || !form.password"
      >
        {{ loading ? 'Signing in…' : 'Sign in' }}
      </button>

      <div v-if="error" class="auth-alert">
        <CircleAlert :size="18" />
        {{ error }}
      </div>
    </form>

    <div class="auth-footer">
      <p>
        Don't have an account?
        <RouterLink to="/register">Sign up</RouterLink>
      </p>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { CircleAlert, Lock, Mail } from '@lucide/vue';
import BrandLogo from '../../../shared/components/core/BrandLogo.vue';
import { useAuthStore } from '../../../stores/authStore';
import { useToastStore } from '../../../stores/toastStore';

const router = useRouter();
const route = useRoute();
const auth = useAuthStore();
const toasts = useToastStore();
const loading = ref(false);
const error = ref('');
const form = reactive({
  email: '',
  password: '',
  remember: false,
});

const handleLogin = async () => {
  loading.value = true;
  error.value = '';

  try {
    const session = await auth.login(form);
    const destination = session.user?.role === 'Admin' ? 'admin dashboard' : 'your dashboard';
    toasts.success(`Welcome back — redirecting to ${destination}.`);
    const postLoginPath = route.query.redirect
      || (session.redirect && session.redirect !== '/' ? session.redirect : null)
      || auth.dashboardPath;
    await router.replace(postLoginPath);
  } catch (err) {
    const message = err.message || 'Login failed. Please try again.';
    error.value = message;
    toasts.error(message);
  } finally {
    loading.value = false;
  }
};
</script>

<style scoped>
.checkbox-label {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 1rem;
  font-size: 0.9rem;
  color: var(--muted-color);
  cursor: pointer;
}
</style>
