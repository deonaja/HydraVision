<script setup lang="ts">
import { NON_MEDICAL_DISCLAIMER, PHOTO_GUIDELINES } from '@/services/mockStore'
import { isAuthenticated, isAdmin } from '@/services/authStore'
import HvIcon from '@/components/HvIcon.vue'

// Hasil asli model untuk foto sampel-kering.jpg
const sampleResult = { label: 'Kering', confidence: 100 }
</script>

<template>
  <div class="landing-page">
    <div class="vanity-hero-canvas">
      <header class="top-nav">
        <div class="nav-inner">
          <RouterLink to="/" class="brand">
            <span class="brand-dot" aria-hidden="true">
              <HvIcon name="droplet" :size="17" />
            </span>
            <span class="brand-wordmark">HydraVision</span>
          </RouterLink>

          <nav class="nav-links" aria-label="Navigasi utama">
            <a href="#cara-kerja" class="nav-text-link">Cara Kerja</a>
            <a href="#panduan-foto" class="nav-text-link">Panduan Foto</a>
            <span class="nav-sep" aria-hidden="true"></span>
            <template v-if="isAuthenticated">
              <RouterLink :to="isAdmin ? '/admin' : '/dashboard'" class="btn btn-espresso btn-sm">
                Buka Dashboard
              </RouterLink>
            </template>
            <template v-else>
              <RouterLink to="/login" class="nav-text-link">Masuk</RouterLink>
              <RouterLink to="/register" class="btn btn-espresso btn-sm">Daftar</RouterLink>
            </template>
          </nav>
        </div>
      </header>

      <!-- First viewport: Linen & Clay Vanity Table -->
      <section class="hero-stage">
        <div class="hero-header">
          <h1>Cek Hidrasi Kulit dengan Mikroskop Digital</h1>
          <p class="hero-subtitle">
            Ketahui apakah kulit Anda <strong>Terhidrasi</strong> atau <strong>Kering</strong>,
            lengkap dengan tingkat keyakinan AI dan saran perawatan.
          </p>
        </div>

        <div class="vanity-workspace">
          <!-- Signature sculpted two-compartment terracotta vanity tray plate -->
          <div class="vanity-tray hero-tray">
            <!-- Kiri: ajakan mulai (unggah foto dilakukan di halaman Cek Kulit) -->
            <div class="vanity-tray-well start-well">
              <div class="start-copy">
                <h2>Periksa Kondisi Kulit Anda</h2>
                <p>
                  Siapkan foto dari mikroskop digital. Hasil analisis akan tampil dalam beberapa saat.
                </p>
                <RouterLink to="/classify" class="btn btn-primary btn-lg tray-cta">
                  Mulai Cek Kulit
                </RouterLink>
              </div>
            </div>

            <!-- Kanan: contoh foto mikroskop dan hasilnya -->
            <div class="vanity-tray-well result-well">
              <figure class="sample-photo">
                <img
                  src="/images/sampel-kering.jpg"
                  alt="Contoh foto kulit kering dari mikroskop digital"
                />
                <figcaption>
                  <span class="sample-note">Contoh hasil</span>
                  <span class="sample-row tabular">
                    <strong>{{ sampleResult.label }}</strong>
                    <strong>{{ sampleResult.confidence }}%</strong>
                  </span>
                  <span class="sample-bar" aria-hidden="true">
                    <span :style="{ width: `${sampleResult.confidence}%` }"></span>
                  </span>
                  <span class="sample-note">Tingkat keyakinan AI</span>
                </figcaption>
              </figure>
            </div>
          </div>

          <!-- Side guide column beside the tray -->
          <aside class="guide-column" aria-label="Panduan Foto dan Keterangan">
            <h2>Panduan Foto</h2>
            <ul class="guide-checklist">
              <li>
                <HvIcon name="check-circle" :size="19" />
                <span>Gunakan mikroskop digital</span>
              </li>
              <li>
                <HvIcon name="check-circle" :size="19" />
                <span>Pencahayaan cukup</span>
              </li>
              <li>
                <HvIcon name="check-circle" :size="19" />
                <span>Area kulit jelas</span>
              </li>
              <li>
                <HvIcon name="check-circle" :size="19" />
                <span>Tanpa filter</span>
              </li>
            </ul>
            <hr class="guide-rule" />
            <p class="guide-disclaimer">Bukan diagnosis medis</p>
          </aside>
        </div>

      </section>
    </div>

    <main>

      <!-- Section 2: Continuous workflow strip -->
      <section id="cara-kerja" class="flow-section">
        <div class="section-inner">
          <div class="section-heading">
            <h2>Cara Kerja HydraVision</h2>
            <p>
              Siapkan foto dari mikroskop digital, kemudian ikuti empat langkah berikut.
            </p>
          </div>

          <ol class="flow-track">
            <li class="flow-step">
              <span class="step-index tabular">1</span>
              <h3>Unggah Foto</h3>
              <p>
                Pilih foto mikroskop berformat JPG, JPEG, atau PNG (maksimal 5 MB), kemudian periksa kembali sebelum diproses.
              </p>
            </li>
            <li class="flow-step">
              <span class="step-index tabular">2</span>
              <h3>Analisis oleh AI</h3>
              <p>
                AI menentukan apakah kulit Anda Terhidrasi atau Kering, beserta persentase
                keyakinannya.
              </p>
            </li>
            <li class="flow-step">
              <span class="step-index tabular">3</span>
              <h3>Saran Perawatan</h3>
              <p>
                Anda memperoleh saran perawatan umum sesuai hasil analisis. Hasil ini bukan
                diagnosis medis.
              </p>
            </li>
            <li class="flow-step">
              <span class="step-index tabular">4</span>
              <h3>Simpan ke Riwayat</h3>
              <p>
                Login untuk menyimpan hasil dan memantau perubahan kondisi kulit dari waktu ke
                waktu.
              </p>
            </li>
          </ol>
        </div>
      </section>

      <!-- Section 3: Photo guide & honest non-medical scope -->
      <section id="panduan-foto" class="honesty-section">
        <div class="section-inner honesty-grid">
          <div class="honesty-rules ceramic-panel">
            <h2>Panduan Foto untuk Hasil yang Akurat</h2>
            <p class="honesty-lead">
              Hasil analisis sangat bergantung pada kualitas foto. Sebelum memulai, perhatikan empat hal berikut:
            </p>
            <dl class="rule-list">
              <div v-for="rule in PHOTO_GUIDELINES" :key="rule.id" class="rule-row">
                <dt>
                  <HvIcon
                    :name="rule.icon"
                    :size="18"
                  />
                  <span>{{ rule.title }}</span>
                </dt>
                <dd>{{ rule.detail }}</dd>
              </div>
            </dl>
            <p class="guide-note">
              <HvIcon name="info" :size="18" />
              <span>{{ NON_MEDICAL_DISCLAIMER }}</span>
            </p>
          </div>

          <div class="honesty-scope">
            <div class="vanity-tray scope-clay-tray">
              <div class="vanity-tray-well scope-clay-well">
                <div>
                  <h2>Contoh Foto Kulit</h2>
                  <p class="scope-lead">
                    Perbandingan foto kulit terhidrasi dan kering dari mikroskop digital.
                  </p>
                  <div class="compare-grid">
                    <figure>
                      <img src="/images/sampel-terhidrasi.jpg" alt="Contoh foto kulit terhidrasi" />
                      <figcaption><span class="compare-dot is-indigo"></span>Terhidrasi</figcaption>
                    </figure>
                    <figure>
                      <img src="/images/sampel-kering.jpg" alt="Contoh foto kulit kering" />
                      <figcaption><span class="compare-dot is-clay"></span>Kering</figcaption>
                    </figure>
                  </div>
                </div>
                <div class="scope-account">
                  <h3>Simpan Riwayat Pengecekan</h3>
                  <template v-if="isAuthenticated">
                    <p>Hasil pengecekan Anda tersimpan otomatis dan dapat dilihat kapan saja.</p>
                    <div class="scope-actions">
                      <RouterLink to="/history" class="btn btn-ceramic">Lihat Riwayat</RouterLink>
                    </div>
                  </template>
                  <template v-else>
                    <p>
                      Anda dapat langsung memeriksa kulit tanpa login. Untuk menyimpan hasil ke
                      riwayat, silahkan login atau daftarkan akun baru.
                    </p>
                    <div class="scope-actions">
                      <RouterLink to="/login" class="btn btn-ceramic">Login</RouterLink>
                      <RouterLink to="/register" class="btn btn-espresso">Daftar Akun Baru</RouterLink>
                    </div>
                  </template>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>

    <footer class="site-footer">
      <div class="footer-inner">
        <div class="footer-brand">
          <span class="brand-wordmark">HydraVision</span>
          <p>Aplikasi web klasifikasi kondisi hidrasi kulit berbasis AI melalui foto mikroskop digital.</p>
        </div>
      </div>
    </footer>
  </div>
</template>

<style scoped>
.landing-page {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

/* Full-bleed sunlit morning vanity flat-lay canvas */
.vanity-hero-canvas {
  position: relative;
  background-color: var(--linen-ground);
  background-image: url("/images/hero-vanity-backdrop.png");
  background-size: cover;
  background-position: center top;
  background-repeat: no-repeat;
}

.top-nav {
  padding: 20px 28px 6px;
}

.nav-inner {
  max-width: 1080px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.brand {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  text-decoration: none;
  color: var(--ink-espresso);
}

.brand-dot {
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
  font-size: 1.25rem;
  letter-spacing: -0.025em;
  color: var(--ink-espresso);
}

.nav-links {
  display: flex;
  align-items: center;
  gap: 22px;
}

.nav-text-link {
  text-decoration: none;
  color: var(--ink-espresso);
  font-size: 0.9375rem;
  font-weight: 500;
}

.nav-text-link:hover {
  color: var(--indigo-primary);
}

.nav-sep {
  width: 1px;
  height: 20px;
  background: var(--ceramic-border-strong);
}

/* First viewport */
.hero-stage {
  max-width: 1080px;
  width: 100%;
  margin: 0 auto;
  padding: 32px 28px 52px;
}

.hero-header {
  text-align: center;
  max-width: 940px;
  margin: 0 auto 30px;
}

.hero-header h1 {
  font-size: clamp(2.05rem, 3.8vw, 3.25rem);
  font-weight: 700;
  letter-spacing: -0.03em;
  line-height: 1.08;
  margin-bottom: 12px;
}

.hero-subtitle {
  font-size: clamp(1rem, 1.35vw, 1.125rem);
  color: var(--ink-umber);
  line-height: 1.5;
}

.hero-subtitle strong {
  color: var(--ink-espresso);
  font-weight: 600;
}

.vanity-workspace {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 216px;
  gap: 28px;
  align-items: center;
}

/* Photographed sculpted terracotta stoneware two-compartment tray */
.hero-tray {
  display: grid;
  grid-template-columns: 59.5% 40.5%;
  gap: 0;
  padding: 0;
  background-color: transparent;
  background-image: url("/images/terracotta-tray-plate.png");
  background-size: 100% 100%;
  background-repeat: no-repeat;
  border: none;
  border-radius: 10px;
  box-shadow: 0 18px 34px rgba(48, 28, 18, 0.22), 0 4px 10px rgba(48, 28, 18, 0.14);
  min-height: 368px;
}

.start-well {
  /* Seated strictly inside the measured sunlit clay floor (clearing top 12.4% & left 6.1% inner walls) */
  padding: 52px 32px 30px 92px;
  display: flex;
  align-items: stretch;
  background: transparent;
  border: none;
  box-shadow: none;
  transition: background-color var(--dur-fast) var(--ease-out);
}

.tray-cta {
  width: 100%;
  max-width: 256px;
  margin-top: 2px;
}

.result-well {
  /* Seated squarely on the measured right-compartment floor (clearing top 12.4% wall & divider shadow) */
  padding: 52px 34px 30px 48px;
  display: flex;
  align-items: stretch;
  background: transparent;
  border: none;
  box-shadow: none;
}

.start-copy {
  width: 100%;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  justify-content: center;
  gap: 12px;
  color: var(--ink-on-clay);
}

.start-copy h2 {
  font-size: clamp(1.4rem, 2.1vw, 1.75rem);
  color: var(--ink-on-clay);
}

.start-copy p {
  max-width: 34ch;
  margin-bottom: 8px;
  line-height: 1.5;
}

.sample-photo {
  position: relative;
  width: 100%;
  min-height: 270px;
  margin: 0;
  overflow: hidden;
  border: 1px solid rgba(118, 56, 28, 0.28);
  border-radius: 9px;
  box-shadow:
    0 1px 2px rgba(48, 16, 6, 0.42),
    4px 6px 14px rgba(54, 19, 8, 0.34);
}

.sample-photo img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.sample-photo figcaption {
  position: absolute;
  left: 10px;
  right: 10px;
  bottom: 10px;
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 12px 14px;
  border-radius: 7px;
  background: var(--ceramic-ivory);
  box-shadow: 0 4px 14px rgba(33, 27, 23, 0.2);
}

.sample-note {
  font-size: 0.82rem;
  color: var(--ink-umber);
}

.sample-row {
  display: flex;
  justify-content: space-between;
  font-family: var(--font-display);
  font-size: 1.3rem;
  line-height: 1.1;
  color: var(--ink-espresso);
}

.sample-bar {
  height: 7px;
  overflow: hidden;
  border-radius: 9px;
  background: var(--linen-deep);
}

.sample-bar span {
  display: block;
  height: 100%;
  background: var(--clay-body);
}

/* Guide column */
.guide-column h2 {
  font-size: 1.125rem;
  font-weight: 700;
  margin-bottom: 14px;
}

.guide-checklist {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.guide-checklist li {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 0.95rem;
  color: var(--ink-espresso);
}

.guide-checklist svg {
  color: var(--ink-espresso);
  flex-shrink: 0;
}

.guide-rule {
  border: 0;
  height: 1px;
  background: var(--ceramic-border-strong);
  margin: 18px 0 14px;
}

.guide-disclaimer {
  font-size: 0.9375rem;
  color: var(--ink-umber);
  font-weight: 500;
}

/* Section 2: Continuous flow */
.flow-section {
  background: var(--linen-soft);
  border-top: 1.5px solid var(--ceramic-border);
  border-bottom: 1.5px solid var(--ceramic-border);
  padding: 64px 28px;
}

.section-inner {
  max-width: 1180px;
  margin: 0 auto;
}

.section-heading {
  max-width: 760px;
  margin-bottom: 36px;
}

.section-heading h2 {
  font-size: clamp(1.65rem, 2.8vw, 2.25rem);
  margin-bottom: 10px;
}

.section-heading p {
  color: var(--ink-umber);
  font-size: 1rem;
}

.flow-track {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 24px;
}

.flow-step {
  padding-top: 20px;
  border-top: 2px solid var(--ceramic-border-strong);
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.step-index {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: var(--indigo-primary);
  color: var(--ceramic-ivory);
  display: grid;
  place-items: center;
  font-weight: 700;
  font-size: 0.875rem;
}

.flow-step h3 {
  font-size: 1.075rem;
}

.flow-step p {
  font-size: 0.9375rem;
  color: var(--ink-umber);
  line-height: 1.55;
}

/* Section 3: Photo guide & scope */
.honesty-section {
  padding: 64px 28px 72px;
}

.honesty-grid {
  display: grid;
  grid-template-columns: 1.15fr 0.85fr;
  gap: 28px;
  align-items: stretch;
}

.honesty-rules {
  padding: 32px;
}

.honesty-rules h2 {
  font-size: clamp(1.45rem, 2.3vw, 1.85rem);
  margin-bottom: 10px;
}

.honesty-lead {
  color: var(--ink-umber);
  margin-bottom: 24px;
  max-width: 60ch;
}

.rule-list {
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.rule-row {
  padding-top: 16px;
  border-top: 1px solid var(--ceramic-border);
}

.rule-row:first-child {
  padding-top: 0;
  border-top: 0;
}

.rule-row dt {
  display: flex;
  align-items: center;
  gap: 9px;
  font-weight: 700;
  color: var(--ink-espresso);
  margin-bottom: 4px;
}

.rule-row dt svg {
  color: var(--indigo-primary);
}

.rule-row dd {
  margin: 0;
  padding-left: 27px;
  color: var(--ink-umber);
  font-size: 0.9375rem;
}

.scope-clay-tray {
  height: 100%;
  display: flex;
}

.scope-clay-well {
  width: 100%;
  padding: 34px 30px 30px 34px;
  color: var(--ink-on-clay);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 24px;
}

.scope-clay-well h2 {
  color: var(--ink-on-clay);
  font-size: clamp(1.45rem, 2.2vw, 1.8rem);
  margin-bottom: 10px;
}

.scope-lead {
  color: rgba(251, 246, 240, 0.94);
  font-size: 0.95rem;
  line-height: 1.6;
}

.scope-account {
  padding-top: 22px;
  border-top: 1px solid rgba(250, 246, 239, 0.28);
}

.scope-account h3 {
  color: var(--ink-on-clay);
  font-size: 1.05rem;
  margin-bottom: 8px;
}

.scope-account p {
  font-size: 0.9rem;
  color: rgba(251, 246, 240, 0.9);
  margin-bottom: 18px;
  line-height: 1.55;
}

.scope-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.compare-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  margin-top: 18px;
}

.compare-grid figure {
  margin: 0;
  overflow: hidden;
  border-radius: 9px;
  background: var(--ceramic-ivory);
  box-shadow:
    0 1px 2px rgba(48, 16, 6, 0.42),
    4px 6px 14px rgba(54, 19, 8, 0.3);
}

.compare-grid img {
  display: block;
  width: 100%;
  aspect-ratio: 4 / 3;
  object-fit: cover;
}

.compare-grid figcaption {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 12px;
  font-size: 0.95rem;
  font-weight: 600;
  color: var(--ink-espresso);
}

.compare-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
}

.compare-dot.is-indigo {
  background: var(--indigo-primary);
}

.compare-dot.is-clay {
  background: var(--clay-body);
}

.guide-note {
  display: flex;
  gap: 10px;
  margin-top: 18px;
  padding: 14px 16px;
  border-radius: 8px;
  background: var(--linen-soft);
  color: var(--ink-umber);
  font-size: 0.9rem;
  line-height: 1.55;
}

.guide-note svg {
  flex-shrink: 0;
  margin-top: 2px;
}

/* Footer */
.site-footer {
  margin-top: auto;
  border-top: 1.5px solid var(--ceramic-border);
  background: var(--linen-rail);
  padding: 28px;
}

.footer-inner {
  max-width: 1180px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 18px;
}

.footer-brand p {
  font-size: 0.875rem;
  color: var(--ink-umber);
  margin-top: 4px;
}

@media (max-width: 1120px) {
  .vanity-hero-canvas {
    background-image: url("/images/linen-tile.png");
    background-size: 340px 340px;
    background-repeat: repeat;
  }
}

@media (max-width: 1020px) {
  .vanity-workspace {
    grid-template-columns: minmax(0, 1fr);
    gap: 22px;
  }

  .guide-column {
    background: var(--ceramic-ivory);
    border: 1.5px solid var(--ceramic-border);
    border-radius: var(--radius-md);
    padding: 20px 22px;
  }

  .guide-checklist {
    flex-direction: row;
    flex-wrap: wrap;
    gap: 12px 24px;
  }

  .flow-track {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .honesty-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 860px) {
  .hero-tray {
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
    padding: 12px;
    min-height: 0;
    background-color: var(--clay-body);
    background-image:
      linear-gradient(160deg, rgba(248, 198, 166, 0.14) 0%, transparent 40%, rgba(56, 18, 6, 0.16) 100%),
      url("/images/terracotta-tile.png");
    background-size: auto, 280px 280px;
    background-repeat: no-repeat, repeat;
    border: 1px solid #7f361b;
  }

  .start-well,
  .result-well {
    padding: 26px 24px 24px 32px;
    background-color: var(--clay-recess);
    background-image:
      linear-gradient(135deg, rgba(36, 10, 2, 0.36) 0%, rgba(44, 14, 4, 0.1) 36%, transparent 72%),
      url("/images/terracotta-tile.png");
    background-size: auto, 280px 280px;
    border: 1px solid rgba(64, 22, 8, 0.42);
    box-shadow:
      inset 14px 16px 22px rgba(34, 9, 2, 0.56),
      inset 4px 5px 8px rgba(32, 8, 2, 0.48),
      inset -2px -2px 5px rgba(232, 158, 118, 0.26);
  }
}

@media (max-width: 720px) {
  .top-nav {
    padding: 16px 16px 8px;
  }

  .nav-links {
    gap: 12px;
  }

  .nav-text-link[href^="#"],
  .nav-sep {
    display: none;
  }

  .hero-stage {
    padding: 20px 16px 38px;
  }

  .guide-checklist {
    flex-direction: column;
    gap: 10px;
  }

  .flow-track {
    grid-template-columns: minmax(0, 1fr);
  }

  .flow-section,
  .honesty-section {
    padding: 40px 16px;
  }

  .honesty-rules {
    padding: 20px;
  }

  .scope-clay-well {
    padding: 24px 18px 20px 22px;
  }
}
</style>
