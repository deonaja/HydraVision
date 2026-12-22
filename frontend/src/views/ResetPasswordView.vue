<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { completePasswordReset } from '@/services/authStore'
import HvIcon from '@/components/HvIcon.vue'

const route = useRoute()
const router = useRouter()

const token = computed(() => (typeof route.query.token === 'string' ? route.query.token : ''))
const email = computed(() => (typeof route.query.email === 'string' ? route.query.email : ''))
const isLinkComplete = computed(() => Boolean(token.value && email.value))

const newPassword = ref('')
const confirmPassword = ref('')
const errorMessage = ref<string | null>(null)
const loading = ref(false)

async function handleReset() {
  errorMessage.value = null
  if (newPassword.value !== confirmPassword.value) {
    errorMessage.value = 'Konfirmasi password tidak sama.'
    return
  }
  loading.value = true
  const result = await completePasswordReset({
    email: email.value,
    token: token.value,
    password: newPassword.value,
  })
  loading.value = false
  if (!result.ok) {
    errorMessage.value = result.error
    return
  }
  router.replace('/login')
}
</script>

<template>
  <div class="auth-layout">
    <div class="auth-topbar">
      <RouterLink to="/" class="brand-back">
        <span class="brand-mark" aria-hidden="true">
          <HvIcon name="droplet" :size="17" />
        </span>
        <span class="brand-wordmark">HydraVision</span>
      </RouterLink>
      <RouterLink to="/login" class="back-link">
        <HvIcon name="arrow-left" :size="16" />
        <span>Kembali ke Login</span>
      </RouterLink>
    </div>

    <main class="auth-stage">
      <section class="reset-panel ceramic-panel">
        <template v-if="isLinkComplete">
          <h1>Buat Password Baru</h1>
          <p class="auth-sub">
            Buat password baru untuk akun <strong>{{ email }}</strong>.
          </p>

          <div v-if="errorMessage" class="notice notice-error" role="alert">
            <HvIcon name="alert" :size="18" />
            <span>{{ errorMessage }}</span>
          </div>

          <form class="auth-form" novalidate @submit.prevent="handleReset">
            <div class="field">
              <label for="new-pw" class="field-label">Password Baru</label>
              <input
                id="new-pw"
                v-model="newPassword"
                type="password"
                class="field-input"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                required
              />
            </div>

            <div class="field">
              <label for="confirm-new-pw" class="field-label">Konfirmasi Password Baru</label>
              <input
                id="confirm-new-pw"
                v-model="confirmPassword"
                type="password"
                class="field-input"
                autocomplete="new-password"
                placeholder="Ulangi password baru"
                required
              />
            </div>

            <button type="submit" class="btn btn-primary btn-lg submit-btn" :disabled="loading">
              {{ loading ? 'Menyimpan...' : 'Simpan Password Baru' }}
            </button>
          </form>

          <p class="auth-sub">
            Tautan bermasalah?
            <RouterLink to="/forgot-password">Minta tautan baru</RouterLink>
          </p>
        </template>

        <template v-else>
          <h1>Tautan Tidak Valid</h1>
          <p class="auth-sub">
            Tautan reset password tidak lengkap. Silakan minta tautan baru.
          </p>
          <RouterLink to="/forgot-password" class="btn btn-primary btn-lg submit-btn">
            Minta Tautan Baru
          </RouterLink>
        </template>
      </section>
    </main>
  </div>
</template>

<style scoped>
.auth-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  padding: 20px 24px 40px;
}

.auth-topbar {
  max-width: 520px;
  width: 100%;
  margin: 0 auto 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.brand-back {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  text-decoration: none;
  color: var(--ink-espresso);
}

.brand-mark {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  background: var(--clay-body);
  color: var(--ceramic-ivory);
  display: grid;
  place-items: center;
}

.brand-wordmark {
  font-family: var(--font-display);
  font-weight: 700;
  font-size: 1.2rem;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  text-decoration: none;
  font-size: 0.9rem;
  font-weight: 500;
  color: var(--ink-umber);
}

.auth-stage {
  flex: 1;
  display: grid;
  place-items: center;
}

.reset-panel {
  max-width: 520px;
  width: 100%;
  padding: 36px 34px;
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.reset-panel h1 {
  font-size: 1.8rem;
}

.auth-sub {
  color: var(--ink-umber);
  font-size: 0.9375rem;
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.submit-btn {
  width: 100%;
}
</style>
