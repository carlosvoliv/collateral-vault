# collateral-vault — demo

A full-stack operation screen over the `collateral-vault` engine, modelled on a
real securitization back-office: **triage KPIs → toolbar → table → drawers**.
Vue 3 + [facet-ui](../../facet-ui) on top of a thin PHP backend that drives the
real `IntakeEngine`.

![flow](https://img.shields.io) <!-- screenshots live in the repo README -->

## What it shows

- **Two ingestion sources, one pipeline** — upload a ZIP (operator) or pull
  already-approved contracts from the back-office (no upload). Both run through
  the same MIME → naming → type → store gates.
- **Confirm-the-reading** before committing: a dry-run preview tallies accepted
  vs rejected and groups rejections by reason, so nothing is stored blindly.
- **Action-oriented triage**: KPI buckets (Total / Precisa de ação / Concluído /
  Sem documentos), a hierarchical table, and a lifecycle drawer with a pipeline
  stepper, grouped rejection reasons and masked tax ids.
- **Real object storage**: writes to MinIO over the S3 API (with a post-upload
  proof), falling back to a local folder when MinIO is not running. The active
  mode is shown in the top bar.

## Run it

```bash
# 1. (optional) object storage — else it falls back to a local folder
docker compose -f demo/docker-compose.yml up -d

# 2. backend (thin PHP server driving the engine)
cd demo/server && composer install
composer dump-autoload && php -S 127.0.0.1:8000 -t .   # or: npm --prefix .. run api

# 3. frontend
cd demo && npm install && npm run dev                  # http://localhost:5173
```

The frontend proxies `/api` to the PHP server on `:8000`.

### Storage configuration

The backend probes MinIO at `http://127.0.0.1:9000` (`minioadmin`/`minioadmin`,
bucket `collateral-vault`). Override via env, or force the local fallback:

| Variable | Default | Notes |
|----------|---------|-------|
| `CV_STORAGE` | _(auto)_ | set to `local` to skip S3 entirely |
| `CV_S3_ENDPOINT` | `http://127.0.0.1:9000` | MinIO/S3 endpoint |
| `CV_S3_BUCKET` | `collateral-vault` | created if missing |
| `CV_S3_KEY` / `CV_S3_SECRET` | `minioadmin` | credentials |

> The PHP backend and the synthetic fixtures are **not** part of the library —
> they only exist to exercise the engine. All sample data (CPFs, contracts,
> documents) is generated and fictional.
