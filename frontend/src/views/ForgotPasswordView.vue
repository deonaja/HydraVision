<script setup lang="ts">
import { ref } from 'vue'
import { requestPasswordReset } from '@/services/authStore'
import HvIcon from '@/components/HvIcon.vue'

const email = ref('')
const sentEmail = ref<string | null>(null)
const errorMessage = ref<string | null>(null)
const loading = ref(false)

async function handleRequest() {
  errorMessage.value = null
  loading.value = true
  const target = email.value.trim()
  const result = await requestPasswordReset(target)
  loading.value = false
  if (!result.ok) {
    errorMessage.value = result.error
    return
  }
  sentEmail.value = target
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
        <template v-if="!sentEmail">
          <h1>Reset Password</h1>
          <p class="auth-sub">
            Masukkan email akun Anda. Kami akan mengirimkan tautan untuk membuat password baru.
          </p>

          <div v-if="errorMessage" class="notice notice-error" role="alert">
            <HvIcon name="alert" :size="18" />
            <span>{{ errorMessage }}</span>
          </div>

          <form class="auth-form" novalidate @submit.prevent="handleRequest">
            <div class="field">
              <label for="reset-email" class="field-label">Email Terdaftar</label>
              <input
                id="reset-email"
                v-model="email"
                type="email"
                class="field-input"
                autocomplete="email"
                placeholder="nama@contoh.com"
                required
              />
            </div>
            <button type="submit" class="btn btn-primary btn-lg submit-btn" :disabled="loading">
              {{ loading ? 'Mengirim...' : 'Kirim Tautan Reset' }}
            </button>
          </form>
        </template>

        <template v-else>
          <h1>Periksa Email Anda</h1>
          <p class="auth-sub">
            Jika <strong>{{ sentEmail }}</strong> terdaftar, tautan untuk membuat password baru telah
            dikirim ke alamat tersebut.
          </p>

          <div class="notice notice-info">
            <HvIcon name="mail" :size="18" />
            <span>
              Tautan berlaku selama 60 menit. Jika email belum diterima, periksa folder spam atau
              kirim ulang setelah satu menit.
            </span>
          </div>

          <button type="button" class="btn btn-ceramic" @click="sentEmail = null">
            Kirim Ulang atau Ganti Email
          </button>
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
