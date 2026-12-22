<script setup lang="ts">
import HvIcon from './HvIcon.vue'
</script>

<template>
  <div class="guest-shell">
    <header class="guest-bar">
      <RouterLink to="/" class="guest-brand">
        <span class="guest-mark" aria-hidden="true">
          <HvIcon name="droplet" :size="17" />
        </span>
        <span class="guest-name">HydraVision</span>
      </RouterLink>
      <nav class="guest-nav" aria-label="Menu akun">
        <RouterLink to="/login" class="btn btn-ceramic btn-sm">Masuk</RouterLink>
        <RouterLink to="/register" class="btn btn-espresso btn-sm">Daftar</RouterLink>
      </nav>
    </header>
    <main class="guest-content">
      <slot />
    </main>
  </div>
</template>

<style scoped>
.guest-shell {
  min-height: 100vh;
}

.guest-bar,
.guest-content {
  width: 100%;
  max-width: 1160px;
  margin: 0 auto;
}

.guest-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 20px 36px 0;
}

.guest-brand {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  text-decoration: none;
  color: var(--ink-espresso);
}

.guest-mark {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  background: var(--clay-body);
  color: var(--ceramic-ivory);
  display: grid;
  place-items: center;
}

.guest-name {
  font-family: var(--font-display);
  font-weight: 700;
  font-size: 1.2rem;
}

.guest-nav {
  display: flex;
  gap: 8px;
}

.guest-content {
  padding: 30px 36px 56px;
}

@media (max-width: 720px) {
  .guest-bar {
    padding: 14px 16px 0;
  }

  .guest-content {
    padding: 22px 16px 40px;
  }
}
</style>
