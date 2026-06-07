<template>
  <div class="home-page">
    <!-- Hero -->
    <section class="home-hero">
      <div class="home-hero-bg"></div>
      <div class="home-container home-hero-grid">
        <div class="home-hero-content">
          <p class="public-eyebrow">University academic workspace</p>
          <h1 class="home-headline">
            One place for your course groups, resources, and communities.
          </h1>
          <p class="home-subline">
            AcadCollab connects classmates with structured groups, moderated file sharing,
            official announcements, and cross-course communities — backed by a real university API.
          </p>
          <div class="public-actions home-actions">
            <RouterLink to="/register" class="btn btn-primary">Get started free</RouterLink>
            <RouterLink to="/login" class="btn btn-outline home-btn-light">Sign in</RouterLink>
          </div>
          <div class="home-trust-row">
            <div v-for="stat in trustStats" :key="stat.label" class="home-trust-item">
              <strong>{{ stat.value }}</strong>
              <span>{{ stat.label }}</span>
            </div>
          </div>
        </div>
        <div class="home-hero-visual">
          <HomeShowcase />
        </div>
      </div>
    </section>

    <!-- Features bento -->
    <section class="home-section">
      <div class="home-container">
        <div class="home-section-head">
          <p class="public-eyebrow">Platform features</p>
          <h2 class="public-section-title">Designed for coursework, not casual chat</h2>
          <p class="public-lead home-section-lead">
            Every tool is scoped to your course or community, with admin oversight and academic context built in.
          </p>
        </div>
        <div class="home-bento">
          <article
            v-for="(feature, index) in features"
            :key="feature.title"
            class="home-bento-card"
            :class="{ 'home-bento-card--wide': index === 0 }"
          >
            <div class="public-card-icon" :class="feature.tone">
              <component :is="feature.icon" :size="22" />
            </div>
            <h3>{{ feature.title }}</h3>
            <p>{{ feature.text }}</p>
          </article>
        </div>
      </div>
    </section>

    <!-- How it works -->
    <section class="home-section home-section--muted">
      <div class="home-container">
        <div class="home-section-head home-section-head--center">
          <p class="public-eyebrow">How it works</p>
          <h2 class="public-section-title">From registration to collaboration in minutes</h2>
        </div>
        <ol class="home-steps">
          <li v-for="(step, index) in steps" :key="step.title" class="home-step">
            <span class="home-step-num">{{ index + 1 }}</span>
            <div>
              <h3>{{ step.title }}</h3>
              <p>{{ step.text }}</p>
            </div>
          </li>
        </ol>
      </div>
    </section>

    <!-- CTA -->
    <section class="home-cta">
      <div class="home-container home-cta-inner">
        <div>
          <h2>Ready to join your academic group?</h2>
          <p>Create your student account and start collaborating with classmates today.</p>
        </div>
        <div class="public-actions home-cta-actions">
          <RouterLink to="/register" class="btn btn-primary">Create account</RouterLink>
          <RouterLink to="/about" class="btn btn-outline home-btn-light">About AcadCollab</RouterLink>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import {
  Bell,
  FolderOpen,
  Megaphone,
  MessageSquare,
  Network,
  Search,
  ShieldCheck,
  Users,
} from '@lucide/vue';
import HomeShowcase from '../components/HomeShowcase.vue';

const trustStats = [
  { value: 'Groups', label: 'Per course' },
  { value: 'Resources', label: 'Moderated uploads' },
  { value: 'Communities', label: 'Cross-course' },
  { value: 'Search', label: 'Academic-wide' },
];

const features = [
  {
    icon: Users,
    title: 'Course groups',
    text: 'Students join their class group automatically. Chat, share files, and stay aligned with classmates.',
    tone: '',
  },
  {
    icon: Network,
    title: 'Communities',
    text: 'Admins link class groups into cross-course communities for wider collaboration.',
    tone: 'blue',
  },
  {
    icon: FolderOpen,
    title: 'Resource library',
    text: 'Upload PDFs, images, and voice notes with moderation and secure storage.',
    tone: 'amber',
  },
  {
    icon: Megaphone,
    title: 'Official announcements',
    text: 'Pinned admin notices appear at the top of group and community spaces.',
    tone: 'amber',
  },
  {
    icon: Bell,
    title: 'Smart notifications',
    text: 'Get alerted when resources are approved, topics are posted, or announcements go live.',
    tone: 'blue',
  },
  {
    icon: Search,
    title: 'Global search',
    text: 'Find resources, topics, and announcements across every group you can access.',
    tone: '',
  },
  {
    icon: MessageSquare,
    title: 'Group chat',
    text: 'Reply threads, photos, and voice notes — scoped to your academic group.',
    tone: '',
  },
  {
    icon: ShieldCheck,
    title: 'Admin oversight',
    text: 'Courses, students, communities, and engagement reports from one console.',
    tone: 'blue',
  },
];

const steps = [
  {
    title: 'Register with your course',
    text: 'Sign up with your university email and course. You are placed in the right academic group automatically.',
  },
  {
    title: 'Collaborate in your group',
    text: 'Chat with classmates, upload study materials, and receive official announcements from admins.',
  },
  {
    title: 'Join communities & search',
    text: 'Participate in cross-course communities and use academic search to find shared content fast.',
  },
];
</script>

<style scoped>
.home-page {
  margin: 0;
  padding: 0;
  max-width: none;
}

.home-container {
  width: min(1100px, 100%);
  margin: 0 auto;
  padding: 0 1.5rem;
}

/* Hero */
.home-hero {
  position: relative;
  overflow: hidden;
  padding: clamp(2.5rem, 6vw, 4.5rem) 0 clamp(3rem, 7vw, 5rem);
}

.home-hero-bg {
  position: absolute;
  inset: 0;
  background:
    radial-gradient(ellipse 80% 60% at 70% 20%, rgba(255, 255, 255, 0.14) 0%, transparent 55%),
    linear-gradient(145deg, var(--primary-color) 0%, var(--primary-dark) 55%, #0a5c56 100%);
  pointer-events: none;
}

.home-hero-grid {
  position: relative;
  display: grid;
  grid-template-columns: 1.05fr 0.95fr;
  gap: clamp(2rem, 4vw, 3.5rem);
  align-items: center;
}

.home-hero-content {
  color: #ffffff;
}

.home-hero-content .public-eyebrow {
  color: rgba(255, 255, 255, 0.85);
}

.home-headline {
  margin: 0 0 1rem;
  font-size: clamp(2rem, 4.5vw, 3.15rem);
  font-weight: 800;
  line-height: 1.12;
  letter-spacing: -0.02em;
}

.home-subline {
  margin: 0;
  max-width: 34rem;
  font-size: clamp(0.95rem, 1.8vw, 1.08rem);
  line-height: 1.7;
  color: rgba(255, 255, 255, 0.88);
}

.home-actions {
  margin-top: 1.75rem;
}

.home-btn-light {
  border-color: rgba(255, 255, 255, 0.45) !important;
  color: #ffffff !important;
  background: rgba(255, 255, 255, 0.08) !important;
}

.home-btn-light:hover:not(:disabled) {
  background: rgba(255, 255, 255, 0.18) !important;
  border-color: rgba(255, 255, 255, 0.65) !important;
}

.home-trust-row {
  display: flex;
  flex-wrap: wrap;
  gap: 1.25rem;
  margin-top: 2rem;
  padding-top: 1.75rem;
  border-top: 1px solid rgba(255, 255, 255, 0.18);
}

.home-trust-item {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
  min-width: 5.5rem;
}

.home-trust-item strong {
  font-size: 0.95rem;
  font-weight: 700;
  color: #ffffff;
}

.home-trust-item span {
  font-size: 0.75rem;
  color: rgba(255, 255, 255, 0.72);
}

.home-hero-visual {
  display: flex;
  justify-content: center;
  align-items: center;
}

/* Sections */
.home-section {
  padding: clamp(3rem, 6vw, 4.5rem) 0;
}

.home-section--muted {
  background: var(--surface-color);
  border-block: 1px solid var(--border-color);
}

.home-section-head {
  max-width: 40rem;
  margin-bottom: 2rem;
}

.home-section-head--center {
  max-width: none;
  text-align: center;
  margin-inline: auto;
}

.home-section-lead {
  margin-top: 0.5rem;
}

/* Bento grid */
.home-bento {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1rem;
}

.home-bento-card {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
  padding: 1.35rem;
  border-radius: 1rem;
  background: var(--card-color);
  border: 1px solid var(--border-color);
  box-shadow: var(--shadow-sm);
  transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.home-bento-card:hover {
  transform: translateY(-3px);
  box-shadow: var(--shadow-md);
  border-color: var(--primary-light);
}

.home-bento-card--wide {
  grid-column: span 2;
}

.home-bento-card h3 {
  margin: 0;
  font-size: 1rem;
  font-weight: 700;
}

.home-bento-card p {
  margin: 0;
  font-size: 0.9rem;
  color: var(--muted-color);
  line-height: 1.6;
}

/* Steps */
.home-steps {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1.25rem;
  counter-reset: none;
}

.home-step {
  display: flex;
  gap: 1rem;
  padding: 1.35rem;
  border-radius: 1rem;
  background: var(--card-color);
  border: 1px solid var(--border-color);
  box-shadow: var(--shadow-sm);
}

.home-step-num {
  flex-shrink: 0;
  width: 2.25rem;
  height: 2.25rem;
  display: grid;
  place-items: center;
  border-radius: 50%;
  font-size: 0.9rem;
  font-weight: 800;
  color: var(--primary-dark);
  background: var(--primary-soft);
}

.home-step h3 {
  margin: 0 0 0.35rem;
  font-size: 1rem;
}

.home-step p {
  margin: 0;
  font-size: 0.88rem;
  color: var(--muted-color);
  line-height: 1.6;
}

/* CTA band */
.home-cta {
  padding: clamp(2.5rem, 5vw, 3.5rem) 0;
  background: linear-gradient(135deg, var(--primary-soft) 0%, #ffffff 100%);
  border-top: 1px solid var(--border-color);
}

.home-cta-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 1.5rem;
}

.home-cta h2 {
  margin: 0 0 0.4rem;
  font-size: clamp(1.35rem, 3vw, 1.75rem);
  font-weight: 800;
}

.home-cta p {
  margin: 0;
  color: var(--muted-color);
  max-width: 28rem;
  line-height: 1.6;
}

.home-cta-actions {
  margin-top: 0;
}

@media (max-width: 960px) {
  .home-hero-grid {
    grid-template-columns: 1fr;
    text-align: center;
  }

  .home-subline {
    margin-inline: auto;
  }

  .home-actions,
  .home-cta-actions {
    justify-content: center;
  }

  .home-trust-row {
    justify-content: center;
  }

  .home-bento {
    grid-template-columns: 1fr;
  }

  .home-bento-card--wide {
    grid-column: span 1;
  }

  .home-steps {
    grid-template-columns: 1fr;
  }

  .home-cta-inner {
    flex-direction: column;
    text-align: center;
  }
}

@media (max-width: 600px) {
  .home-trust-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
  }
}
</style>
