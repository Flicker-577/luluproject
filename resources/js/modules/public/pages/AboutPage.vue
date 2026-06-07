<template>
  <section class="public-page public-page--narrow">
    <div class="public-hero">
      <div class="public-hero-backdrop"></div>
      <div class="public-hero-panel">
        <div>
          <p class="public-eyebrow">About Academia</p>
          <h1 class="public-title">A collaboration platform designed for university coursework</h1>
          <p class="public-lead">
            Academia was built to give students a structured place to work together while giving administrators
            the tools to organize courses, moderate content, and measure participation.
          </p>
        </div>
      </div>
    </div>

    <div class="public-card-grid public-card-grid--2">
      <article class="public-card">
        <div class="public-card-icon">
          <Users :size="22" />
        </div>
        <h3>For students</h3>
        <ul>
          <li>Join your course group automatically after registration</li>
          <li>Chat, upload resources, and participate in communities</li>
          <li>Receive official announcements and academic notifications</li>
          <li>Search shared materials and discussion topics across groups</li>
        </ul>
      </article>

      <article class="public-card">
        <div class="public-card-icon amber">
          <ShieldCheck :size="22" />
        </div>
        <h3>For administrators</h3>
        <ul>
          <li>Manage courses, students, class groups, and communities</li>
          <li>Publish pinned announcements to selected groups</li>
          <li>Approve or reject uploaded resources</li>
          <li>Review engagement and platform activity reports</li>
        </ul>
      </article>
    </div>

    <article class="public-card" style="margin-top: 1rem;">
      <div class="public-card-icon blue">
        <GraduationCap :size="22" />
      </div>
      <h3>Technical foundation</h3>
      <p>
        The frontend is a Vue 3 single-page application backed by a Laravel API with Sanctum session authentication,
        real file storage, and role-based access across groups and communities.
      </p>
    </article>

    <div class="public-actions">
      <RouterLink to="/" class="btn btn-outline">Back to home</RouterLink>
      <RouterLink to="/register" class="btn btn-primary">Create account</RouterLink>
    </div>
  </section>
</template>

<script setup>
import { GraduationCap, ShieldCheck, Users } from '@lucide/vue';
</script>
