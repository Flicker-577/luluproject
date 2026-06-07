<template>
  <div class="home-showcase" aria-hidden="true">
    <div class="showcase-glow showcase-glow--one"></div>
    <div class="showcase-glow showcase-glow--two"></div>
    <div class="showcase-glow showcase-glow--three"></div>

    <div class="showcase-orbit">
      <div class="orbit-ring orbit-ring--outer"></div>
      <div class="orbit-ring orbit-ring--inner"></div>

      <div class="showcase-hub">
        <div class="hub-icon">
          <GraduationCap :size="36" />
        </div>
        <span class="hub-label">Academia</span>
      </div>

      <div
        v-for="(node, index) in nodes"
        :key="node.label"
        class="showcase-node"
        :class="`showcase-node--${index + 1}`"
      >
        <div class="node-card" :style="{ '--delay': `${index * 0.4}s` }">
          <div class="node-icon" :class="node.tone">
            <component :is="node.icon" :size="18" />
          </div>
          <strong>{{ node.label }}</strong>
          <span>{{ node.hint }}</span>
        </div>
      </div>
    </div>

    <div class="showcase-pills">
      <div
        v-for="(pill, index) in pills"
        :key="pill"
        class="showcase-pill"
        :style="{ '--pill-delay': `${index * 0.6}s` }"
      >
        {{ pill }}
      </div>
    </div>
  </div>
</template>

<script setup>
import { FolderOpen, Megaphone, MessageSquare, Network, Users } from '@lucide/vue';
import { GraduationCap } from '@lucide/vue';

const nodes = [
  { icon: Users, label: 'Groups', hint: 'Course chat', tone: 'teal' },
  { icon: Network, label: 'Communities', hint: 'Cross-course', tone: 'blue' },
  { icon: FolderOpen, label: 'Resources', hint: 'Shared files', tone: 'amber' },
  { icon: MessageSquare, label: 'Messages', hint: 'Live threads', tone: 'teal' },
  { icon: Megaphone, label: 'Updates', hint: 'Announcements', tone: 'blue' },
];

const pills = ['Real-time chat', 'Moderated uploads', 'Official notices'];
</script>

<style scoped>
.home-showcase {
  position: relative;
  width: min(100%, 400px);
  aspect-ratio: 1;
  margin-inline: auto;
  display: grid;
  place-items: center;
  padding: 1rem;
  border-radius: 1.5rem;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.14);
  backdrop-filter: blur(8px);
}

.showcase-glow {
  position: absolute;
  border-radius: 50%;
  filter: blur(40px);
  opacity: 0.45;
  animation: glow-drift 8s ease-in-out infinite;
}

.showcase-glow--one {
  width: 180px;
  height: 180px;
  top: 8%;
  left: 10%;
  background: rgba(13, 148, 136, 0.35);
}

.showcase-glow--two {
  width: 140px;
  height: 140px;
  bottom: 12%;
  right: 8%;
  background: rgba(15, 118, 110, 0.28);
  animation-delay: -2.5s;
}

.showcase-glow--three {
  width: 100px;
  height: 100px;
  top: 42%;
  right: 18%;
  background: rgba(245, 158, 11, 0.22);
  animation-delay: -4s;
}

.showcase-orbit {
  position: relative;
  width: 100%;
  height: 100%;
  display: grid;
  place-items: center;
}

.orbit-ring {
  position: absolute;
  border-radius: 50%;
  border: 1px dashed rgba(13, 148, 136, 0.22);
  animation: orbit-spin 24s linear infinite;
}

.orbit-ring--outer {
  inset: 6%;
}

.orbit-ring--inner {
  inset: 22%;
  animation-direction: reverse;
  animation-duration: 18s;
  border-color: rgba(13, 148, 136, 0.14);
}

.showcase-hub {
  position: relative;
  z-index: 2;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
  animation: hub-float 5s ease-in-out infinite;
}

.hub-icon {
  width: 88px;
  height: 88px;
  display: grid;
  place-items: center;
  border-radius: 24px;
  color: white;
  background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
  box-shadow:
    0 12px 32px rgba(13, 148, 136, 0.35),
    0 0 0 8px rgba(13, 148, 136, 0.08);
  animation: hub-pulse 3s ease-in-out infinite;
}

.hub-label {
  font-size: 0.85rem;
  font-weight: 700;
  color: #ffffff;
  letter-spacing: 0.02em;
}

.showcase-node {
  position: absolute;
}

.showcase-node--1 { top: 4%; left: 50%; transform: translateX(-50%); }
.showcase-node--2 { top: 28%; right: 0; }
.showcase-node--3 { bottom: 18%; right: 6%; }
.showcase-node--4 { bottom: 18%; left: 6%; }
.showcase-node--5 { top: 28%; left: 0; }

.node-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.2rem;
  min-width: 96px;
  padding: 0.65rem 0.75rem;
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.88);
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255, 255, 255, 0.6);
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
  text-align: center;
  transition: transform 0.3s ease;
  animation: node-float 6s ease-in-out infinite;
  animation-delay: var(--delay);
}

.node-card:hover {
  transform: translateY(-4px) scale(1.03);
}

.node-icon {
  width: 34px;
  height: 34px;
  display: grid;
  place-items: center;
  border-radius: 10px;
  margin-bottom: 0.15rem;
}

.node-icon.teal {
  background: var(--primary-soft);
  color: var(--primary-dark);
}

.node-icon.blue {
  background: #e0f2fe;
  color: #0284c7;
}

.node-icon.amber {
  background: var(--secondary-soft);
  color: var(--secondary-dark);
}

.node-card strong {
  font-size: 0.72rem;
  color: var(--text-color);
}

.node-card span {
  font-size: 0.62rem;
  color: var(--muted-color);
}

.showcase-pills {
  position: absolute;
  bottom: -0.5rem;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.45rem;
  width: 110%;
}

.showcase-pill {
  padding: 0.35rem 0.7rem;
  border-radius: 999px;
  font-size: 0.68rem;
  font-weight: 600;
  color: var(--primary-dark);
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid rgba(13, 148, 136, 0.18);
  box-shadow: 0 4px 14px rgba(13, 148, 136, 0.1);
  animation: pill-rise 4s ease-in-out infinite;
  animation-delay: var(--pill-delay);
}

@keyframes glow-drift {
  0%, 100% { transform: translate(0, 0) scale(1); }
  50% { transform: translate(12px, -16px) scale(1.08); }
}

@keyframes orbit-spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

@keyframes hub-float {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-8px); }
}

@keyframes hub-pulse {
  0%, 100% {
    box-shadow:
      0 12px 32px rgba(13, 148, 136, 0.35),
      0 0 0 8px rgba(13, 148, 136, 0.08);
  }
  50% {
    box-shadow:
      0 16px 40px rgba(13, 148, 136, 0.42),
      0 0 0 14px rgba(13, 148, 136, 0.05);
  }
}

@keyframes node-float {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-10px); }
}

@keyframes pill-rise {
  0%, 100% { transform: translateY(0); opacity: 0.85; }
  50% { transform: translateY(-5px); opacity: 1; }
}

@media (max-width: 900px) {
  .home-showcase {
    width: min(100%, 340px);
    margin-top: 1.5rem;
  }

  .showcase-node--2,
  .showcase-node--5 {
    top: 22%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .showcase-glow,
  .orbit-ring,
  .showcase-hub,
  .hub-icon,
  .node-card,
  .showcase-pill {
    animation: none !important;
  }
}
</style>
