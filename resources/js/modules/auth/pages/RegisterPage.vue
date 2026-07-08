<template>
  <div class="auth-card auth-card--wide">
    <div class="auth-card-header">
      <BrandLogo to="/" size="sm" />
      <h2>Academia</h2>
      <p>Create your student account</p>
    </div>

    <form class="auth-form" @submit.prevent="handleRegister">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <div class="auth-input-group">
            <span class="auth-input-icon"><UserRound :size="20" /></span>
            <input
              v-model="form.name"
              type="text"
              class="form-control"
              placeholder="Enter your full name"
              required
              :disabled="loading"
            >
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Registration Number</label>
          <div class="auth-input-group">
            <span class="auth-input-icon"><Hash :size="20" /></span>
            <input
              v-model="form.regNumber"
              type="text"
              class="form-control"
              placeholder="Enter your registration number"
              required
              :disabled="loading"
            >
          </div>
        </div>
      </div>

      <div class="form-row">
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
          <label class="form-label">Academic Year</label>
          <div class="auth-input-group">
            <span class="auth-input-icon"><CalendarDays :size="20" /></span>
            <select
              v-model="form.year"
              class="form-control"
              required
              :disabled="loading"
            >
              <option value="" disabled>Select year</option>
              <option>Year 1</option>
              <option>Year 2</option>
              <option>Year 3</option>
              <option>Year 4</option>
            </select>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">University</label>
        <div class="auth-input-group">
          <span class="auth-input-icon"><School :size="20" /></span>
          <select
            v-model="form.universityId"
            class="form-control"
            required
            :disabled="loading || universitiesLoading"
            @change="onUniversityChange"
          >
            <option value="" disabled>
              {{ universitiesLoading ? 'Loading universities...' : 'Select your university' }}
            </option>
            <option v-for="university in universities" :key="university.id" :value="university.id">
              {{ university.name }} ({{ university.code }})
            </option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Course</label>
        <div class="course-dropdown" :class="{ open: isDropdownOpen }">
          <div class="auth-input-group">
            <span class="auth-input-icon"><BookOpen :size="20" /></span>
            <input
              v-model="courseSearch"
              type="text"
              class="form-control course-input"
              :placeholder="form.universityId ? 'Search for your course...' : 'Select a university first'"
              :disabled="loading || coursesLoading || !form.universityId"
              @focus="openDropdown"
              @input="onSearchInput"
            >
            <button type="button" class="dropdown-arrow" @click="toggleDropdown">
              <ChevronDown :size="18" />
            </button>
          </div>

          <div v-if="isDropdownOpen" class="dropdown-menu">
            <div v-if="coursesLoading" class="dropdown-loading">
              <div class="spinner-small"></div>
              <span>Loading courses...</span>
            </div>
            <div v-else-if="!form.universityId" class="dropdown-empty">
              <p>Select a university to see its courses</p>
            </div>
            <div v-else-if="filteredCourses.length === 0" class="dropdown-empty">
              <p>No courses found</p>
            </div>
            <div v-else class="dropdown-options">
              <button
                v-for="course in filteredCourses"
                :key="course.id"
                type="button"
                class="dropdown-option"
                :class="{ selected: form.courseId === course.id }"
                @click="selectCourse(course)"
              >
                <span>{{ course.name }}</span>
                <small>{{ course.level }} · {{ course.code }} · {{ course.department }}</small>
              </button>
            </div>
          </div>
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
            placeholder="Create a password"
            required
            :disabled="loading"
          >
        </div>
      </div>

      <button
        type="submit"
        class="btn btn-primary auth-submit"
        :disabled="loading || !isComplete"
      >
        {{ loading ? 'Creating account…' : 'Create account' }}
      </button>

      <div v-if="error" class="auth-alert">
        <CircleAlert :size="18" />
        {{ error }}
      </div>
    </form>

    <div class="auth-footer">
      <p>
        Already have an account?
        <RouterLink to="/login">Sign in</RouterLink>
      </p>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { BookOpen, CalendarDays, ChevronDown, CircleAlert, Hash, Lock, Mail, School, UserRound } from '@lucide/vue';
import BrandLogo from '../../../shared/components/core/BrandLogo.vue';
import { useAuthStore } from '../../../stores/authStore';
import { useToastStore } from '../../../stores/toastStore';
import { courseService } from '../../../services/courseService';
import { universityService } from '../../../services/universityService';

const router = useRouter();
const auth = useAuthStore();
const toasts = useToastStore();
const loading = ref(false);
const coursesLoading = ref(false);
const universitiesLoading = ref(false);
const error = ref('');
const universities = ref([]);
const courses = ref([]);
const courseSearch = ref('');
const isDropdownOpen = ref(false);
const form = reactive({
  name: '',
  regNumber: '',
  email: '',
  universityId: '',
  courseId: '',
  year: '',
  password: '',
});

const isComplete = computed(() => (
  form.name && form.regNumber && form.email && form.universityId && form.courseId && form.year && form.password
));

const filteredCourses = computed(() => {
  const search = courseSearch.value.trim().toLowerCase();
  if (!search) return courses.value.slice(0, 6);
  return courses.value.filter((course) => (
    [course.name, course.code, course.department].some(
      (value) => value?.toLowerCase().includes(search),
    )
  )).slice(0, 6);
});

const openDropdown = () => {
  if (form.universityId && !coursesLoading.value && courses.value.length > 0) {
    isDropdownOpen.value = true;
  }
};

const onSearchInput = () => {
  if (!isDropdownOpen.value) {
    isDropdownOpen.value = true;
  }
};

const toggleDropdown = () => {
  if (!coursesLoading.value && courses.value.length > 0) {
    isDropdownOpen.value = !isDropdownOpen.value;
  }
};

const selectCourse = (course) => {
  form.courseId = course.id;
  courseSearch.value = `${course.name} (${course.code})`;
  isDropdownOpen.value = false;
};

const handleClickOutside = (event) => {
  const dropdown = document.querySelector('.course-dropdown');
  if (dropdown && !dropdown.contains(event.target)) {
    isDropdownOpen.value = false;
  }
};

const fetchUniversities = async () => {
  universitiesLoading.value = true;
  try {
    universities.value = await universityService.listPublic();
  } catch {
    error.value = 'Universities could not be loaded.';
  } finally {
    universitiesLoading.value = false;
  }
};

const fetchCourses = async () => {
  if (!form.universityId) {
    courses.value = [];
    return;
  }
  coursesLoading.value = true;
  try {
    const response = await courseService.list('', false, form.universityId);
    courses.value = response.courses || [];
  } catch {
    error.value = 'Courses could not be loaded.';
  } finally {
    coursesLoading.value = false;
  }
};

const onUniversityChange = () => {
  // Reset course selection whenever the university changes.
  form.courseId = '';
  courseSearch.value = '';
  isDropdownOpen.value = false;
  fetchCourses();
};

const handleRegister = async () => {
  loading.value = true;
  error.value = '';

  try {
    const session = await auth.register(form);
    toasts.success('Student account created.');
    await router.replace(session.redirect || auth.dashboardPath);
  } catch (err) {
    const message = err.message || 'Registration failed. Please try again.';
    error.value = message;
    toasts.error(message);
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  fetchUniversities();
  document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
});
</script>

<style scoped>
.form-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}

.course-dropdown {
  position: relative;
}

.course-input {
  padding-right: 2.5rem;
}

.dropdown-arrow {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  border: none;
  background: transparent;
  color: var(--muted-color);
  display: grid;
  place-items: center;
  cursor: pointer;
}

.dropdown-menu {
  position: absolute;
  top: calc(100% + 8px);
  left: 0;
  right: 0;
  background: var(--card-color);
  border: 1px solid var(--border-color);
  border-radius: var(--border-radius-lg);
  box-shadow: var(--shadow-lg);
  z-index: 20;
  max-height: 280px;
  overflow: hidden;
}

.dropdown-options {
  max-height: 280px;
  overflow-y: auto;
}

.dropdown-option {
  width: 100%;
  padding: 12px 16px;
  border: none;
  border-bottom: 1px solid var(--border-color);
  background: var(--card-color);
  text-align: left;
  cursor: pointer;
  transition: background 0.2s ease;
}

.dropdown-option:last-child {
  border-bottom: none;
}

.dropdown-option:hover,
.dropdown-option.selected {
  background: var(--primary-soft);
}

.dropdown-option.selected {
  border-left: 3px solid var(--primary-color);
}

.dropdown-option span {
  display: block;
  font-weight: 600;
  font-size: 0.9rem;
}

.dropdown-option small {
  color: var(--muted-color);
  font-size: 0.7rem;
}

.dropdown-loading,
.dropdown-empty {
  padding: 1.25rem;
  text-align: center;
  color: var(--muted-color);
}

.spinner-small {
  width: 20px;
  height: 20px;
  border: 2px solid var(--border-color);
  border-top-color: var(--primary-color);
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  margin: 0 auto 8px;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

@media (max-width: 640px) {
  .form-row {
    grid-template-columns: 1fr;
  }
}
</style>
