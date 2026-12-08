# HydraVision

A web-based **skin hydration classification** application supporting live built-in webcams and external **USB dermatoscopy cameras**, backed by a Laravel 13 REST API and a containerized PyTorch MobileNetV4 inference microservice.

---

## Screenshots

![HydraVision landing page](docs/screenshots/landing.webp)

| Upload or capture a skin photo | MobileNetV4 result with care tips |
| :---: | :---: |
| ![Classify page](docs/screenshots/classify.webp) | ![Classification result](docs/screenshots/result.webp) |
| **User dashboard with saved history** | **Admin: care recommendation content** |
| ![User dashboard](docs/screenshots/dashboard.webp) | ![Admin recommendation management](docs/screenshots/admin-recommendations.webp) |

> Captured from a local Docker run with the seeded demo accounts (fictional names). The skin images are the app's built-in **synthetic sample textures**, so the predicted labels only demonstrate the end-to-end flow (Vue → Laravel → MobileNetV4); they are not a measure of model accuracy.

---

## Architecture Overview

```mermaid
flowchart LR
  Cam["Webcam / USB Dermatoscopy\n(MediaDevices API)"]
  FE["Frontend SPA\nVue 3.5 + TypeScript + Vite\n(:5173)"]
  BE["Backend REST API\nLaravel 13 + Sanctum Auth\n(:8000)"]
  DB[("MySQL 8.0\nScan History & Users\n(:3308)")]
  ML["ML Inference Service\nFastAPI + PyTorch MobileNetV4\n(:5000)"]

  Cam --> FE
  FE -- "/api/* (Vite Proxy / Bearer Token)" --> BE
  BE --> DB
  BE -- "POST /predict (Internal Docker Net)" --> ML
```

---

## Team Ownership & Role Boundaries

HydraVision was built collaboratively by a 3-person engineering team:

| Role | Contributor | Verified Scope |
| :--- | :--- | :--- |
| **Frontend Developer & Docker Dev Integration** | **Made Naradeon (`deonaja`)** | Complete **Vue 3 + TypeScript** frontend (`FR-01` to `FR-26`), live webcam & external USB dermatoscopy capture flow, Laravel Sanctum Bearer auth & Vite `/api` proxy fixes, 404/error UX, and the shared **Docker Compose** development stack. |
| **Backend Developer** | **Arya Wijaya (`jayll0`)** | Laravel 13 REST API, MySQL migrations/seeders, Sanctum authentication, scan history & admin recommendation endpoints (`PR #1`). |
| **ML Engineer** | **Daffa Fairuz (`daffafairuzd`)** | Containerized FastAPI + PyTorch **MobileNetV4** (`mobilenetv4_conv_small.e1200_r224_in1k`) classification microservice (`Terhidrasi` vs. `Kering`) and Laravel `/classify` integration (`PR #2`). |

---

## Tech Stack & Engineering Choices

- **Frontend (`frontend/`):** Vue 3.5, TypeScript 5.7 (`vue-tsc`), Vite 6, Vue Router 4, Axios — strict compile-time typing for API contracts and clean Vite `/api` proxy routing to eliminate local CORS friction.
- **Backend (`backend/`):** Laravel 13 (PHP 8.3+), Laravel Sanctum Bearer token auth, MySQL 8.0 — structured REST endpoints for user auth, scan history persistence, and admin recommendation management.
- **ML Microservice (`ml-service/`):** Python, FastAPI, PyTorch, `timm` (`MobileNetV4`), Pillow — isolated HTTP inference container (`POST /predict`, `GET /health`) keeping heavy ML dependencies decoupled from PHP.
- **Infrastructure (`docker-compose.yml`):** 5-container local stack (`frontend`, `backend`, `ml-service`, `db`, `phpmyadmin`) with MySQL healthcheck gating so services boot cleanly in dependency order.

---

## Quickstart (Docker Compose — Recommended)

### Prerequisites
- Docker Desktop (with Compose v2)

### Run Full Stack
```bash
git clone https://github.com/deonaja/HydraVision.git
cd HydraVision
docker compose up --build
```

Once healthy, access the services locally:
- **Frontend App:** `http://localhost:5173`
- **Backend API:** `http://localhost:8000/api`
- **ML Service Health:** `http://localhost:5000/health`
- **phpMyAdmin:** `http://localhost:8080`

Demo user and admin accounts are seeded on first start (`backend/database/seeders/DatabaseSeeder.php`); the login page has **Isi Demo User / Isi Demo Admin** buttons that fill them in.

> **First build on a slow connection:** the ML image downloads CPU-only PyTorch (~185 MB). If the download is interrupted, run the same command again; finished downloads are reused from the BuildKit pip cache.

> **Note on Camera Permissions:** Live webcam and USB dermatoscopy capture via `navigator.mediaDevices.getUserMedia()` requires a secure context (`http://localhost:5173` or HTTPS in production).

---

## Key REST API Endpoints

| Group | Endpoints | Auth |
| :--- | :--- | :--- |
| **Auth** | `POST /api/auth/register`, `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me`, `PUT /api/auth/profile` | Public / Sanctum Bearer |
| **Classification & History** | `POST /api/classify`, `GET /api/history`, `GET /api/history/{id}`, `DELETE /api/history/{id}` | Sanctum Bearer |
| **Recommendations & Admin** | `GET/POST/PUT/DELETE /api/recommendations`, `GET /api/admin/dashboard`, `GET /api/admin/users` | Sanctum Bearer / Admin |
