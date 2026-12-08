# syntax=docker/dockerfile:1
FROM python:3.11-slim

WORKDIR /app

# Slow or flaky networks: wait longer for each read and retry instead of failing the whole build
ENV PIP_DEFAULT_TIMEOUT=300 \
    PIP_RETRIES=10 \
    PIP_DISABLE_PIP_VERSION_CHECK=1

RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    && rm -rf /var/lib/apt/lists/*

# The CPU-only PyTorch wheels are the largest download, so they get their own layer:
# a later failure does not throw them away, and the pip cache mount keeps every
# finished download across retried builds.
RUN --mount=type=cache,target=/root/.cache/pip \
    pip install --index-url https://download.pytorch.org/whl/cpu \
    torch==2.15.0 torchvision==0.29.2

COPY requirements.txt .
RUN --mount=type=cache,target=/root/.cache/pip \
    pip install -r requirements.txt

COPY . .

EXPOSE 5000

HEALTHCHECK --interval=5s --timeout=5s --retries=10 \
    CMD curl -f http://127.0.0.1:5000/health || exit 1

CMD ["uvicorn", "app:app", "--host", "0.0.0.0", "--port", "5000"]
