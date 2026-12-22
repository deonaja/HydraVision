# HydraVision

A web-based **skin hydration classification** application supporting file uploads, live built-in webcams, external **USB digital microscopes / dermatoscopy cameras**, and guest skin checks without login. It is backed by a Laravel 13 REST API and a containerized PyTorch **DenseNet-121** inference microservice that classifies skin surface photos as **Terhidrasi** or **Kering**, complete with AI confidence scores and general care recommendations.

> HydraVision is a supportive tool, **not** a medical diagnostic device. If you have serious or persistent skin concerns, please consult a dermatologist.

---

## Screenshots

![HydraVision landing page](docs/screenshots/landing.webp)

| Upload or capture a skin photo | Classification result with care tips |
| :---: | :---: |
| ![Classify page](docs/screenshots/classify.webp) | ![Classification result](docs/screenshots/result.webp) |
| **User dashboard with saved history** | **Admin: care recommendation content** |
| ![User dashboard](docs/screenshots/dashboard.webp) | ![Admin recommendation management](docs/screenshots/admin-recommendations.webp) |

> Captured from a local run of the current version with the seeded demo accounts (fictional names). The skin images are the two **digital microscope sample photos** bundled with the app, classified by the DenseNet-121 model. The confidence scores apply to these two photos only and are not a measure of model accuracy.

---

## Features & Data Protection

| Feature | Guest | User | Admin |
| :--- | :---: | :---: | :---: |
| Check skin from file upload, camera, or sample photo | ✓ | ✓ | ✓ |
| View result, confidence score, and care recommendations | ✓ | ✓ | ✓ |
| Automatically save results to history | – | ✓ | ✓ |
| View dashboard, filter, and delete history | – | ✓ | ✓ |
| Update name and password | – | ✓ | ✓ |
| Manage user accounts | – | – | ✓ |
| Manage care recommendations | – | – | ✓ |

**Privacy & Data Protection**

- Guest checks and sample photo checks are never saved to the database or disk.
- Image metadata (including GPS location EXIF tags) is stripped before saving uploaded scans.
- History scan images are stored in private storage and accessed through temporary signed URLs valid for 2 hours.

---

## Architecture Overview

```mermaid
flowchart LR
  Cam["Webcam / USB Digital Microscope\n(MediaDevices API)"]
  FE["Frontend SPA\nVue 3.5 + TypeScript + Vite\n(:5173)"]
  BE["Backend REST API\nLaravel 13 + Sanctum Auth\n(:8000)"]
  DB[("MySQL 8.0\nScan History & Users\n(:3308)")]
  ML["ML Inference Service\nFastAPI + PyTorch DenseNet-121\n(:5000)"]
  MAIL["Mailpit / SMTP\nPassword Reset Email\n(:8025)"]

  Cam --> FE
  FE -- "/api/* (Vite Proxy / Bearer Token)" --> BE
  BE --> DB
  BE -- "POST /predict (Internal Docker Net)" --> ML
  BE --> MAIL
```

---

## Team Ownership & Role Boundaries

HydraVision was built collaboratively by a 3-person engineering team:

| Role | Contributor | Verified Scope |
| :--- | :--- | :--- |
| **Frontend Developer & Docker Dev Integration** | **Made Naradeon (`deonaja`)** | Complete **Vue 3 + TypeScript** frontend (`FR-01` to `FR-26`), live webcam & external USB dermatoscopy capture flow, Laravel Sanctum Bearer auth & Vite `/api` proxy fixes, 404/error UX, and the shared **Docker Compose** development stack. |
| **Backend Developer** | **Arya Wijaya (`jayll0`)** | Laravel 13 REST API, MySQL migrations/seeders, Sanctum authentication, scan history & admin recommendation endpoints (`PR #1`). |
| **ML Engineer** | **Daffa Fairuz (`daffafairuzd`)** | Containerized FastAPI + PyTorch inference microservice (`Terhidrasi` vs. `Kering`), Laravel `/classify` integration (`PR #2`), **DenseNet-121** model upgrade, guest skin check flow, and privacy hardening (EXIF stripping & private signed scan storage). |

---

## Tech Stack & Engineering Choices

- **Frontend (`frontend/`):** Vue 3.5, TypeScript 5.7 (`vue-tsc`), Vite 6, Vue Router 4, Axios — strict compile-time typing for API contracts and clean Vite `/api` proxy routing to eliminate local CORS friction.
- **Backend (`backend/`):** Laravel 13 (PHP 8.4), Laravel Sanctum Bearer token auth — REST endpoints for auth, password reset, guest/authenticated classification, private signed scan serving, scan history, and admin recommendation management.
- **ML Microservice (`ml-service/`):** Python 3.11, FastAPI, PyTorch, `timm` (`DenseNet-121`, 224 × 224 input), Pillow — isolated HTTP inference container (`POST /predict`, `GET /health`) keeping heavy ML dependencies decoupled from PHP.
- **Database & Email:** MySQL 8.0 for persistence; Mailpit (development) or external SMTP for password-reset emails.
- **Infrastructure (`docker-compose.yml`):** 6-container local stack (`frontend`, `backend`, `ml-service`, `db`, `mailpit`, `phpmyadmin`) with MySQL healthcheck gating so services boot cleanly in dependency order.

---

## Quickstart (Docker Compose — Recommended)

### Prerequisites

- [Docker](https://www.docker.com/) with Docker Compose v2
- [Git](https://git-scm.com/)
- Internet connection for the initial build (no local PHP, Node.js, Python, MySQL, or GPU required)

### Run Full Stack

1. Clone the repository and enter the folder:

   ```bash
   git clone https://github.com/deonaja/HydraVision.git
   cd HydraVision
   ```

2. Build and start all services:

   ```bash
   docker compose up -d --build
   ```

   On the first start, `.env`, database tables, initial accounts, and default care recommendations are created automatically.

3. Check container status:

   ```bash
   docker compose ps
   ```

4. Once healthy, access the services locally:

| URL | Purpose |
| :--- | :--- |
| <http://localhost:5173> | HydraVision web application |
| <http://localhost:8000/api> | Backend REST API |
| <http://localhost:5000/health> | ML service health check |
| <http://localhost:8025> | Mailpit (development email inbox) |
| <http://localhost:8080> | phpMyAdmin (database manager) |

Initial admin and user accounts are seeded on first start; their credentials are defined in [`backend/database/seeders/DatabaseSeeder.php`](backend/database/seeders/DatabaseSeeder.php). Change both passwords immediately in non-local environments.

> **First build on a slow connection:** the ML image downloads CPU-only PyTorch (~185 MB). If the download is interrupted, run the same command again; finished downloads are reused from the BuildKit pip cache.

> **Note on Camera Permissions:** Live webcam and USB digital microscope capture via `navigator.mediaDevices.getUserMedia()` requires a secure context (`http://localhost:5173` or HTTPS in production).

### Common Docker Commands

| Command | Purpose |
| :--- | :--- |
| `docker compose up -d` | Start HydraVision |
| `docker compose down` | Stop HydraVision without removing data |
| `docker compose logs -f backend` | Follow backend logs |
| `docker compose restart ml-service` | Reload the ML service (e.g., after replacing model weights) |

> **Warning:** `docker compose down -v` deletes the entire database volume, including user accounts and scan history.

### Optional SMTP Configuration

Password-reset emails are captured by Mailpit by default. To send real emails, create a `.env` file next to `docker-compose.yml`:

```env
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
MAIL_FROM_ADDRESS=noreply@your-domain
FRONTEND_URL=https://your-domain
```

Then run `docker compose up -d`. Never commit `.env` to GitHub.

---

## Project Structure

```text
HydraVision/
├── docs/screenshots/    Application screenshots for documentation
├── frontend/            Web application (Vue 3 + TypeScript + Vite)
├── backend/             REST API, auth, history, private storage & recommendations (Laravel)
├── ml-service/          AI inference microservice (FastAPI + PyTorch)
│   ├── app.py           Loads the model and serves /health and /predict
│   └── models/          Model weight files (.pth)
└── docker-compose.yml   Multi-container local development stack
```

---

## ML Model & Limitations

The service loads **DenseNet-121** weights from `ml-service/models/hydravision_densenet121.pth` (using `weights_only=True`). The ML service intentionally fails to start if the weight file is missing.

Internal test accuracy is **94.25%** (82 out of 87 photos). Because the test images were captured within seconds of the training photos, real-world accuracy on new individuals may be lower.

**Limitations**

- Only two classes are supported: **Terhidrasi** and **Kering**.
- Non-skin images will still be forced into one of those two classes.
- A high confidence score does not guarantee a correct prediction.

---

## Key REST API Endpoints

| Group | Endpoints | Auth |
| :--- | :--- | :--- |
| **Auth** | `POST /api/auth/register`, `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me`, `PUT /api/auth/profile` | Public / Sanctum Bearer |
| **Password Reset** | `POST /api/auth/forgot-password`, `POST /api/auth/reset-password` | Public (throttled) |
| **Guest Classification** | `POST /api/classify/guest` | Public (throttled, not saved) |
| **Classification & History** | `POST /api/classify`, `GET /api/history`, `GET /api/history/{id}`, `DELETE /api/history/{id}` | Sanctum Bearer |
| **Scan Images** | `GET /api/scans/{id}` | Temporary signed URL (2h) |
| **Recommendations & Admin** | `GET/POST/PUT/DELETE /api/recommendations`, `GET /api/admin/dashboard`, `GET /api/admin/users`, `PUT /api/admin/users/{id}/status`, `DELETE /api/admin/users/{id}` | Sanctum Bearer / Admin |

Uploaded images must be JPG, JPEG, or PNG with a maximum size of 5 MB.

---

## Troubleshooting

| Issue | Solution |
| :--- | :--- |
| Download stops with `EOF` | Connection dropped. Re-run `docker compose up -d --build`. |
| Analysis service unavailable | Check `docker compose logs ml-service` and verify the `.pth` weight file exists. |
| Password-reset email not received | Open Mailpit at <http://localhost:8025>. |
| Camera fails to open | Allow camera permissions in the browser. Outside `localhost`, HTTPS is required. |
| Port already in use | Stop the conflicting app or change the mapped port in `docker-compose.yml`. |

---

## Before Public Deployment

The default Docker Compose stack is intended for local development and demonstration. Before exposing it publicly:

- Serve over HTTPS.
- Change all default passwords, including database credentials.
- Set `APP_DEBUG=false` and `APP_ENV=production`.
- Restrict external access to phpMyAdmin, Mailpit, MySQL, and the ML service.
- Use a production web server configuration.

---

Developed at Telkom University in collaboration with the Human Centric Engineering (HUMIC) Research Center.
