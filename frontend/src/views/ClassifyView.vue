<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount, nextTick } from 'vue'
import {
  NON_MEDICAL_DISCLAIMER,
  PHOTO_GUIDELINES,
  stagedLandingUpload,
  validateSkinImageFile,
} from '@/services/mockStore'
import { runClassification } from '@/services/dataStore'
import { isAuthenticated, setPostLoginDestination } from '@/services/authStore'
import { loadSamplePhoto } from '@/services/sampleImages'
import type { ClassificationRecord } from '@/types/hydravision'
import AppShell from '@/components/AppShell.vue'
import GuestShell from '@/components/GuestShell.vue'
import HvIcon from '@/components/HvIcon.vue'

// Tamu tetap bisa cek kulit, tapi tanpa menu akun dan tanpa riwayat
const shell = computed(() => (isAuthenticated.value ? AppShell : GuestShell))

type ViewStage = 'upload' | 'loading' | 'result'

const stage = ref<ViewStage>('upload')
const fileInputRef = ref<HTMLInputElement | null>(null)
const isDragging = ref(false)
const fileName = ref<string | null>(null)
const previewDataUrl = ref<string | null>(null)
// Foto sampel tidak pernah masuk riwayat, walaupun user sudah login
const isSample = ref(false)
const willSave = computed(() => isAuthenticated.value && !isSample.value)
const errorMessage = ref<string | null>(null)
const loadingStep = ref('Menyiapkan foto...')
const resultRecord = ref<ClassificationRecord | null>(null)

// Camera device & capture state
const isCameraActive = ref(false)
const isCameraLoading = ref(false)
const availableCameras = ref<{ deviceId: string; label: string }[]>([])
const selectedCameraId = ref<string>('')
const videoRef = ref<HTMLVideoElement | null>(null)
let mediaStream: MediaStream | null = null

async function startCamera() {
  errorMessage.value = null
  if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    errorMessage.value = 'Browser Anda tidak mendukung akses kamera.'
    return
  }

  isCameraActive.value = true
  isCameraLoading.value = true

  try {
    const constraints: MediaStreamConstraints = {
      video: selectedCameraId.value
        ? { deviceId: { exact: selectedCameraId.value }, width: { ideal: 1920 }, height: { ideal: 1080 } }
        : { width: { ideal: 1920 }, height: { ideal: 1080 } },
      audio: false,
    }

    const stream = await navigator.mediaDevices.getUserMedia(constraints)
    mediaStream = stream

    await nextTick()
    if (videoRef.value) {
      videoRef.value.srcObject = stream
      await videoRef.value.play().catch(() => {})
    }

    const devices = await navigator.mediaDevices.enumerateDevices()
    const videoInputs = devices.filter((d) => d.kind === 'videoinput')
    availableCameras.value = videoInputs.map((d, index) => ({
      deviceId: d.deviceId,
      label: d.label || `Kamera ${index + 1}`,
    }))

    const activeTrack = stream.getVideoTracks()[0]
    if (activeTrack) {
      const settings = activeTrack.getSettings()
      if (settings.deviceId) {
        selectedCameraId.value = settings.deviceId
      }
    }
  } catch (err: any) {
    isCameraActive.value = false
    if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
      errorMessage.value = 'Akses kamera belum diizinkan. Silakan izinkan melalui pengaturan browser Anda.'
    } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
      errorMessage.value = 'Kamera tidak ditemukan.'
    } else {
      errorMessage.value = `Kamera gagal dibuka: ${err.message || 'terjadi kesalahan.'}`
    }
  } finally {
    isCameraLoading.value = false
  }
}

async function switchCamera() {
  if (!selectedCameraId.value) return
  stopCameraStream()
  await startCamera()
}

function stopCameraStream() {
  if (mediaStream) {
    mediaStream.getTracks().forEach((track) => track.stop())
    mediaStream = null
  }
  if (videoRef.value) {
    videoRef.value.srcObject = null
  }
}

function closeCamera() {
  stopCameraStream()
  isCameraActive.value = false
  isCameraLoading.value = false
}

function capturePhoto() {
  if (!videoRef.value) return
  const video = videoRef.value
  const width = video.videoWidth || 640
  const height = video.videoHeight || 480

  const canvas = document.createElement('canvas')
  canvas.width = width
  canvas.height = height

  const ctx = canvas.getContext('2d')
  if (!ctx) {
    errorMessage.value = 'Foto dari kamera gagal diproses.'
    return
  }

  ctx.drawImage(video, 0, 0, width, height)
  const dataUrl = canvas.toDataURL('image/jpeg', 0.95)

  const timestamp = new Date().toISOString().slice(0, 19).replace(/[:T]/g, '-')
  fileName.value = `kamera-kulit-${timestamp}.jpg`
  previewDataUrl.value = dataUrl
  isSample.value = false

  closeCamera()
}

onBeforeUnmount(() => {
  stopCameraStream()
})

onMounted(() => {
  if (stagedLandingUpload.dataUrl && stagedLandingUpload.fileName) {
    fileName.value = stagedLandingUpload.fileName
    previewDataUrl.value = stagedLandingUpload.dataUrl
    stagedLandingUpload.fileName = null
    stagedLandingUpload.dataUrl = null
    const shouldRun = stagedLandingUpload.autoRun && isAuthenticated.value
    stagedLandingUpload.autoRun = false
    if (shouldRun) processClassification()
  }
})

/** Simpan foto sementara di memori, supaya dianalisis ulang dan masuk riwayat setelah login. */
function prepareSaveAfterLogin() {
  stagedLandingUpload.fileName = fileName.value
  stagedLandingUpload.dataUrl = previewDataUrl.value
  stagedLandingUpload.autoRun = true
  setPostLoginDestination('/classify')
}

function openPicker() {
  errorMessage.value = null
  fileInputRef.value?.click()
}

function handleFile(file: File) {
  errorMessage.value = null
  const check = validateSkinImageFile(file)
  if (!check.ok) {
    errorMessage.value = check.error
    return
  }
  const reader = new FileReader()
  reader.onload = () => {
    fileName.value = file.name
    previewDataUrl.value = typeof reader.result === 'string' ? reader.result : null
    isSample.value = false
  }
  reader.readAsDataURL(file)
}

function onFileChange(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (file) handleFile(file)
  input.value = ''
}

function onDrop(event: DragEvent) {
  isDragging.value = false
  const file = event.dataTransfer?.files?.[0]
  if (file) handleFile(file)
}

function clearPhoto() {
  fileName.value = null
  previewDataUrl.value = null
  isSample.value = false
  errorMessage.value = null
  closeCamera()
}

async function loadDemoSample(variant: 'hydrated' | 'dry') {
  errorMessage.value = null
  try {
    const sampleName = variant === 'hydrated' ? 'sampel-terhidrasi.jpg' : 'sampel-kering.jpg'
    const photo = await loadSamplePhoto(`/images/${sampleName}`)
    fileName.value = sampleName
    previewDataUrl.value = photo
    isSample.value = true
  } catch {
    errorMessage.value = 'Sampel gagal dimuat. Silakan unggah foto Anda sendiri.'
  }
}

async function processClassification() {
  if (!previewDataUrl.value || !fileName.value) {
    errorMessage.value = 'Silakan pilih foto kulit terlebih dahulu.'
    return
  }
  errorMessage.value = null
  stage.value = 'loading'
  loadingStep.value = 'Mengirim foto...'

  const timer = window.setTimeout(() => {
    loadingStep.value = 'Menganalisis kondisi kulit...'
  }, 650)

  const res = await runClassification({
    fileName: fileName.value,
    imageDataUrl: previewDataUrl.value,
    isSample: isSample.value,
  })
  window.clearTimeout(timer)

  if (!res.ok) {
    stage.value = 'upload'
    errorMessage.value = res.error
    return
  }

  resultRecord.value = res.record
  stage.value = 'result'
}

function resetForNewCheck() {
  resultRecord.value = null
  clearPhoto()
  stage.value = 'upload'
}
</script>

<template>
  <component :is="shell">
    <div class="classify-page">
      <header class="page-head">
        <div>
          <h1>Cek Kondisi Kulit</h1>
          <p class="page-sub">
            Unggah satu foto kulit dari mikroskop digital untuk mengetahui apakah kulit Anda
            <strong>Terhidrasi</strong> atau <strong>Kering</strong>.
          </p>
        </div>
      </header>

      <!-- FR-15 / FR-09 Error alert -->
      <div v-if="errorMessage" class="notice notice-error" role="alert">
        <HvIcon name="alert" :size="19" />
        <div>
          <strong>Terjadi kesalahan.</strong>
          <p>{{ errorMessage }}</p>
        </div>
      </div>

      <!-- STAGE 1: Upload, Preview, Photo Guidelines (FR-08 to FR-12) -->
      <section v-if="stage === 'upload'" class="classify-grid">
        <div class="vanity-tray upload-tray">
          <input
            ref="fileInputRef"
            type="file"
            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
            class="sr-only"
            @change="onFileChange"
          />

          <div
            v-if="!previewDataUrl && !isCameraActive"
            class="vanity-tray-well drop-well"
            :class="{ 'is-dragging': isDragging }"
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="onDrop"
          >
            <div class="drop-inner" @click="openPicker">
              <HvIcon name="upload" :size="28" class="drop-glyph" />
              <h2>Pilih atau Ambil Foto Mikroskop</h2>
              <p>Seret foto ke area ini, pilih file (JPG/PNG, maks. 5 MB), atau hubungkan mikroskop digital lalu buka kamera.</p>
              <div class="drop-actions-row">
                <button type="button" class="btn btn-primary btn-lg" @click.stop="openPicker">
                  <HvIcon name="upload" :size="18" />
                  <span>Pilih Foto</span>
                </button>
                <button type="button" class="btn btn-clay btn-lg" @click.stop="startCamera">
                  <HvIcon name="camera" :size="18" />
                  <span>Buka Kamera</span>
                </button>
              </div>
            </div>

            <div class="sample-bar">
              <span>Belum memiliki foto? Gunakan foto sampel:</span>
              <div class="sample-btns">
                <button
                  type="button"
                  class="btn btn-ceramic btn-sm"
                  @click="loadDemoSample('hydrated')"
                >
                  Sampel Terhidrasi
                </button>
                <button
                  type="button"
                  class="btn btn-ceramic btn-sm"
                  @click="loadDemoSample('dry')"
                >
                  Sampel Kering
                </button>
              </div>
            </div>
          </div>

          <!-- Camera Live Viewfinder State -->
          <div
            v-else-if="!previewDataUrl && isCameraActive"
            class="vanity-tray-well camera-well"
          >
            <div class="camera-dish">
              <div class="camera-header">
                <div class="camera-select-wrap">
                  <label for="camera-select" class="camera-select-label">
                    <HvIcon name="camera" :size="16" />
                    <span>Pilih mikroskop digital:</span>
                  </label>
                  <select
                    id="camera-select"
                    v-model="selectedCameraId"
                    class="camera-select"
                    @change="switchCamera"
                  >
                    <option
                      v-for="cam in availableCameras"
                      :key="cam.deviceId"
                      :value="cam.deviceId"
                    >
                      {{ cam.label }}
                    </option>
                  </select>
                </div>
                <button type="button" class="btn btn-ceramic btn-sm" @click="closeCamera">
                  <HvIcon name="x" :size="15" />
                  <span>Tutup Kamera</span>
                </button>
              </div>

              <div class="camera-viewfinder">
                <video
                  ref="videoRef"
                  autoplay
                  playsinline
                  muted
                  class="camera-video"
                ></video>
                <div class="viewfinder-overlay">
                  <div class="target-bracket target-tl"></div>
                  <div class="target-bracket target-tr"></div>
                  <div class="target-bracket target-bl"></div>
                  <div class="target-bracket target-br"></div>
                  <span class="target-hint">Arahkan area kulit ke dalam kotak</span>
                </div>
                <div v-if="isCameraLoading" class="camera-loader">
                  <HvIcon name="refresh" :size="24" class="spin-icon" />
                  <span>Membuka kamera...</span>
                </div>
              </div>

              <div class="camera-actions">
                <button
                  type="button"
                  class="btn btn-primary btn-lg capture-btn"
                  :disabled="isCameraLoading"
                  @click="capturePhoto"
                >
                  <HvIcon name="camera" :size="19" />
                  <span>Ambil Foto</span>
                </button>
              </div>
            </div>
          </div>

          <!-- FR-10 & FR-11: Preview + Replace/Remove before classification -->
          <div v-else-if="previewDataUrl" class="vanity-tray-well preview-well">
            <div class="preview-dish">
              <div class="preview-image-box">
                <img :src="previewDataUrl" :alt="`Pratinjau ${fileName}`" class="preview-img" />
              </div>

              <div class="preview-meta">
                <div>
                  <strong class="file-name">{{ fileName }}</strong>
                  <p class="file-hint">Pastikan foto terlihat jelas dan memiliki pencahayaan yang cukup.</p>
                </div>

                <div class="preview-actions">
                  <button type="button" class="btn btn-ceramic" @click="openPicker">
                    <HvIcon name="upload" :size="16" />
                    <span>Ganti Foto</span>
                  </button>
                  <button type="button" class="btn btn-clay" @click="startCamera">
                    <HvIcon name="camera" :size="16" />
                    <span>Foto Ulang</span>
                  </button>
                  <button type="button" class="btn btn-danger" @click="clearPhoto">
                    <HvIcon name="trash" :size="16" />
                    <span>Hapus</span>
                  </button>
                </div>

                <button
                  type="button"
                  class="btn btn-primary btn-lg process-btn"
                  @click="processClassification"
                >
                  <HvIcon name="scan" :size="18" />
                  <span>Mulai Analisis</span>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- FR-12: Panduan Foto always visible alongside upload -->
        <aside class="ceramic-panel guide-panel">
          <h2>Panduan Foto</h2>
          <p class="guide-intro">
            Agar hasil lebih akurat, perhatikan empat hal berikut:
          </p>
          <ul class="guide-list">
            <li v-for="item in PHOTO_GUIDELINES" :key="item.id">
              <HvIcon
                :name="item.icon"
                :size="18"
                class="guide-glyph"
              />
              <div>
                <strong>{{ item.title }}</strong>
                <p>{{ item.detail }}</p>
              </div>
            </li>
          </ul>
          <hr class="guide-divider" />
          <p class="guide-note">{{ NON_MEDICAL_DISCLAIMER }}</p>
        </aside>
      </section>

      <!-- STAGE 2: FR-14 Loading Indicator -->
      <section v-else-if="stage === 'loading'" class="loading-stage ceramic-panel" aria-live="polite">
        <div class="loading-preview">
          <img v-if="previewDataUrl" :src="previewDataUrl" alt="Foto sedang diproses" />
        </div>
        <div class="loading-copy">
          <h2>Sedang Menganalisis Kulit Anda</h2>
          <p>{{ loadingStep }}</p>
          <div class="loading-bar" aria-hidden="true">
            <div class="loading-bar-fill"></div>
          </div>
          <p class="loading-sub">
            {{
              willSave
                ? 'Mohon tunggu sebentar. Hasil akan tersimpan otomatis di riwayat.'
                : 'Mohon tunggu sebentar.'
            }}
          </p>
        </div>
      </section>

      <!-- STAGE 3: FR-16 to FR-20 Results View -->
      <section v-else-if="stage === 'result' && resultRecord" class="result-stage">
        <div class="vanity-tray result-tray">
          <div class="vanity-tray-well result-photo-well">
            <img
              :src="resultRecord.imageDataUrl"
              :alt="`Foto hasil analisis ${resultRecord.label}`"
              class="result-photo"
            />
          </div>

          <div class="vanity-tray-well result-card-well">
            <article class="result-dish">
              <div class="result-badges">
                <span
                  class="badge"
                  :class="
                    resultRecord.label === 'Terhidrasi'
                      ? 'badge-hydrated-solid'
                      : 'badge-dry-solid'
                  "
                >
                  <HvIcon name="droplet" :size="14" />
                  <span>Hasil Analisis</span>
                </span>
                <span v-if="isSample" class="badge badge-neutral">Foto Sampel</span>
                <span v-else-if="isAuthenticated" class="badge badge-active">
                  <HvIcon name="check-circle" :size="14" />
                  <span>Sudah Tersimpan</span>
                </span>
              </div>

              <h2 class="result-verdict tabular">{{ resultRecord.label }}</h2>

              <div class="confidence-block">
                <div class="confidence-row">
                  <span>Tingkat Keyakinan AI</span>
                  <strong class="tabular">{{ resultRecord.confidence }}%</strong>
                </div>
                <div
                  class="confidence-track"
                  role="progressbar"
                  :aria-valuenow="resultRecord.confidence"
                  aria-valuemin="0"
                  aria-valuemax="100"
                >
                  <div
                    class="confidence-fill"
                    :class="resultRecord.label === 'Terhidrasi' ? 'is-indigo' : 'is-clay'"
                    :style="{ width: `${resultRecord.confidence}%` }"
                  ></div>
                </div>
              </div>

              <div class="result-actions">
                <button
                  v-if="!isSample"
                  type="button"
                  class="btn btn-primary"
                  @click="resetForNewCheck"
                >
                  <HvIcon name="refresh" :size="16" />
                  <span>Cek Foto Lain</span>
                </button>
                <RouterLink
                  v-if="willSave"
                  :to="`/history/${resultRecord.id}`"
                  class="btn btn-ceramic"
                >
                  Lihat di Riwayat
                </RouterLink>
              </div>
            </article>
          </div>
        </div>

        <!-- Foto sampel: cuma contoh, tidak disimpan -->
        <div v-if="isSample" class="ceramic-panel guest-save">
          <div>
            <h2>Hasil Analisis Foto Sampel</h2>
            <p>Hasil ini hanya merupakan contoh dan tidak disimpan ke riwayat.</p>
          </div>
          <div class="guest-save-actions">
            <button type="button" class="btn btn-primary" @click="resetForNewCheck">
              Cek Kulit Anda
            </button>
          </div>
        </div>

        <!-- Tamu: hasil belum tersimpan, ajak login -->
        <div v-else-if="!isAuthenticated" class="ceramic-panel guest-save">
          <div>
            <h2>Hasil ini belum tersimpan</h2>
            <p>Silakan login untuk menyimpan hasil dan memantau kondisi kulit Anda.</p>
          </div>
          <div class="guest-save-actions">
            <RouterLink to="/login" class="btn btn-primary" @click="prepareSaveAfterLogin">
              Login & Simpan
            </RouterLink>
            <RouterLink to="/register" class="btn btn-ceramic" @click="prepareSaveAfterLogin">
              Daftar Akun
            </RouterLink>
          </div>
        </div>

        <!-- FR-18: Care recommendations synced with Admin -->
        <div class="ceramic-panel care-panel">
          <h2>Saran Perawatan untuk Kulit {{ resultRecord.label }}</h2>
          <ul class="care-list">
            <li v-for="(rec, idx) in resultRecord.recommendationsSnapshot" :key="idx">
              <h3>{{ rec.title }}</h3>
              <p>{{ rec.body }}</p>
            </li>
          </ul>
        </div>

        <!-- FR-19: Mandatory Non-Medical Disclaimer -->
        <div class="notice notice-disclaimer" role="note">
          <HvIcon name="info" :size="19" />
          <div>
            <strong>Disclaimer:</strong>
            {{ NON_MEDICAL_DISCLAIMER }}
          </div>
        </div>
      </section>
    </div>
  </component>
</template>

<style scoped>
.guest-save {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 16px 24px;
  padding: 20px 24px;
}

.guest-save h2 {
  font-size: 1.15rem;
  margin-bottom: 4px;
}

.guest-save p {
  color: var(--ink-umber);
}

.guest-save-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.classify-page {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.page-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 14px;
}

.page-head h1 {
  font-size: clamp(1.65rem, 2.6vw, 2.1rem);
  margin-bottom: 6px;
}

.page-sub {
  color: var(--ink-umber);
  max-width: 60ch;
}

.classify-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(280px, 0.85fr);
  gap: 24px;
  align-items: start;
}

.classify-grid > * {
  min-width: 0;
}

.drop-well {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.drop-well.is-dragging {
  background: #7c361c;
}

.drop-inner {
  border: 1.75px dashed rgba(250, 246, 239, 0.58);
  border-radius: var(--radius-sm);
  padding: 40px 24px;
  text-align: center;
  color: var(--ink-on-clay);
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  cursor: pointer;
}

.drop-inner:hover {
  border-color: rgba(250, 246, 239, 0.92);
  background: rgba(255, 250, 244, 0.05);
}

.drop-glyph {
  color: var(--ink-on-clay);
}

.drop-inner h2 {
  color: var(--ink-on-clay);
  font-size: 1.35rem;
}

.drop-inner p {
  color: rgba(251, 246, 240, 0.88);
  max-width: 44ch;
  font-size: 0.9375rem;
}

.drop-actions-row {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  justify-content: center;
  margin-top: 6px;
}

/* Camera Viewfinder Styles */
.camera-well {
  padding: 20px;
}

.camera-dish {
  width: 100%;
  min-width: 0;
  background: var(--ceramic-ivory);
  border-radius: var(--radius-sm);
  padding: 20px;
  box-shadow: var(--shadow-dish);
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.camera-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
}

.camera-select-wrap {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 1;
  min-width: 220px;
}

.camera-select-label {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.875rem;
  font-weight: 600;
  color: var(--ink-espresso);
  white-space: nowrap;
}

.camera-select {
  flex: 1;
  padding: 7px 12px;
  border-radius: var(--radius-xs);
  border: 1.5px solid var(--ceramic-border-strong);
  background: var(--ceramic-ivory);
  font-size: 0.875rem;
  color: var(--ink-espresso);
  font-family: inherit;
  cursor: pointer;
}

.camera-select:focus {
  outline: none;
  border-color: var(--indigo-primary);
  box-shadow: 0 0 0 2px var(--indigo-tint);
}

.camera-viewfinder {
  position: relative;
  width: 100%;
  aspect-ratio: 4 / 3;
  border-radius: var(--radius-sm);
  overflow: hidden;
  background: var(--ink-espresso);
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1.5px solid var(--clay-body);
}

.camera-video {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.viewfinder-overlay {
  position: absolute;
  inset: 15%;
  pointer-events: none;
  display: flex;
  align-items: flex-end;
  justify-content: center;
}

.target-bracket {
  position: absolute;
  width: 28px;
  height: 28px;
  border: 2px solid rgba(250, 246, 239, 0.86);
}

.target-tl {
  top: 0;
  left: 0;
  border-right: none;
  border-bottom: none;
}

.target-tr {
  top: 0;
  right: 0;
  border-left: none;
  border-bottom: none;
}

.target-bl {
  bottom: 0;
  left: 0;
  border-right: none;
  border-top: none;
}

.target-br {
  bottom: 0;
  right: 0;
  border-left: none;
  border-top: none;
}

.target-hint {
  font-size: 0.875rem;
  color: var(--ceramic-ivory);
  background: rgba(33, 27, 23, 0.72);
  padding: 5px 12px;
  border-radius: var(--radius-pill);
  margin-bottom: 8px;
}

.camera-loader {
  position: absolute;
  inset: 0;
  background: rgba(33, 27, 23, 0.76);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  color: var(--ceramic-ivory);
  font-size: 0.875rem;
}

.spin-icon {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

.camera-actions {
  display: flex;
  justify-content: center;
}

.capture-btn {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.sample-bar {
  background: rgba(250, 246, 239, 0.12);
  border-radius: var(--radius-sm);
  padding: 12px 14px;
  color: var(--ink-on-clay);
  font-size: 0.84rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px;
}

.sample-btns {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.preview-well {
  padding: 24px 16px 16px 22px;
}

.preview-dish {
  width: 100%;
  min-width: 0;
  background: var(--ceramic-ivory);
  border-radius: var(--radius-sm);
  padding: 20px;
  box-shadow: var(--shadow-dish);
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.preview-image-box {
  width: 100%;
  min-width: 0;
  aspect-ratio: 4 / 3;
  border-radius: var(--radius-sm);
  overflow: hidden;
  background: var(--linen-deep);
  border: 1px solid var(--ceramic-border);
}

.preview-img {
  width: 100%;
  height: 100%;
  max-width: 100%;
  object-fit: cover;
  display: block;
}

.preview-meta {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.file-name {
  display: block;
  font-size: 0.95rem;
  color: var(--ink-espresso);
  overflow-wrap: anywhere;
}

.file-hint {
  font-size: 0.85rem;
  color: var(--ink-umber);
  margin-top: 2px;
}

.preview-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.process-btn {
  width: 100%;
}

/* Guide panel */
.guide-panel {
  padding: 24px;
}

.guide-panel h2 {
  font-size: 1.2rem;
  margin-bottom: 8px;
}

.guide-intro {
  font-size: 0.9rem;
  color: var(--ink-umber);
  margin-bottom: 18px;
}

.guide-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.guide-list li {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.guide-glyph {
  flex-shrink: 0;
  margin-top: 2px;
  color: var(--indigo-primary);
}

.guide-list strong {
  display: block;
  font-size: 0.9375rem;
  margin-bottom: 2px;
}

.guide-list p {
  font-size: 0.84rem;
  color: var(--ink-umber);
  line-height: 1.48;
}

.guide-divider {
  border: 0;
  height: 1px;
  background: var(--ceramic-border);
  margin: 18px 0 14px;
}

.guide-note {
  font-size: 0.8125rem;
  color: var(--ink-muted);
  line-height: 1.5;
}

/* Loading stage */
.loading-stage {
  padding: 36px 28px;
  display: grid;
  grid-template-columns: 240px minmax(0, 1fr);
  gap: 28px;
  align-items: center;
}

.loading-preview {
  position: relative;
  aspect-ratio: 4 / 3;
  border-radius: var(--radius-sm);
  overflow: hidden;
  border: 1.5px solid var(--ceramic-border-strong);
}

.loading-preview img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.loading-copy {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.loading-copy h2 {
  font-size: 1.4rem;
}

.loading-bar {
  width: 100%;
  max-width: 420px;
  height: 8px;
  border-radius: 999px;
  background: var(--linen-deep);
  overflow: hidden;
  margin-top: 4px;
}

.loading-bar-fill {
  width: 55%;
  height: 100%;
  background: var(--indigo-primary);
  border-radius: 999px;
  animation: barSlide 1.1s ease-in-out infinite;
}

@keyframes barSlide {
  0% {
    transform: translateX(-80%);
  }
  100% {
    transform: translateX(200%);
  }
}

.loading-sub {
  font-size: 0.875rem;
  color: var(--ink-muted);
}

/* Result stage */
.result-stage {
  display: flex;
  flex-direction: column;
  gap: 22px;
}

.result-tray {
  display: grid;
  grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.05fr);
  gap: 14px;
}

.result-photo-well {
  padding: 22px 16px 16px 20px;
  display: flex;
}

.result-photo {
  width: 100%;
  aspect-ratio: 4 / 3;
  object-fit: cover;
  border-radius: var(--radius-sm);
  display: block;
}

.result-card-well {
  padding: 22px 16px 16px 20px;
  display: flex;
}

.result-dish {
  width: 100%;
  background: var(--ceramic-ivory);
  border-radius: var(--radius-sm);
  padding: 24px;
  box-shadow: var(--shadow-dish);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 18px;
}

.result-badges {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.result-verdict {
  font-size: clamp(2rem, 3.2vw, 2.65rem);
  font-weight: 700;
}

.confidence-block {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.confidence-row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
  font-size: 0.9rem;
  color: var(--ink-umber);
}

.confidence-row strong {
  font-size: 1.35rem;
  color: var(--ink-espresso);
}

.confidence-track {
  height: 10px;
  border-radius: 999px;
  background: var(--linen-deep);
  overflow: hidden;
}

.confidence-fill {
  height: 100%;
  border-radius: 999px;
  transition: width 360ms var(--ease-out);
}

.confidence-fill.is-indigo {
  background: var(--indigo-primary);
}

.confidence-fill.is-clay {
  background: var(--clay-body);
}

.result-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.care-panel {
  padding: 26px 28px;
}

.care-panel h2 {
  font-size: 1.3rem;
  margin-bottom: 16px;
}

.care-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr));
  gap: 18px;
}

.care-list li {
  min-width: 0;
  padding: 16px 18px;
  border-radius: var(--radius-sm);
  background: var(--linen-soft);
  border: 1px solid var(--ceramic-border);
}

.care-list h3 {
  font-size: 1rem;
  margin-bottom: 6px;
}

.care-list p {
  font-size: 0.9rem;
  color: var(--ink-umber);
  line-height: 1.5;
}

@media (max-width: 960px) {
  .classify-grid,
  .result-tray,
  .loading-stage {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 560px) {
  .drop-well,
  .preview-well,
  .result-photo-well,
  .result-card-well {
    padding: 16px 12px 12px 16px;
  }

  .drop-inner {
    padding: 26px 16px;
  }

  .preview-dish,
  .result-dish,
  .guide-panel,
  .care-panel,
  .loading-stage {
    padding: 16px;
  }

  .preview-actions .btn,
  .result-actions .btn,
  .sample-btns .btn {
    flex: 1 1 130px;
  }
}
</style>
