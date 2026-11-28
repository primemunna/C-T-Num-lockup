# Advanced Phone Information REST API

High-performance, secure, containerized PHP REST API for telephone number parsing, international formatting, validation, carrier identification, and timezone mapping using Google's `libphonenumber`.

Designed exclusively for API-first workloads and direct deployment on **Render**.

---

## 1. Features
- **Strict RFC Validation & E.164 Parsing**: Complete international number checks.
- **Carrier & Geo Resolution**: Identifies operator and geographic region when available.
- **Bulk Lookup Engine**: Process batches of numbers with individual statuses.
- **API Security**: Token/API key authorization, rate limiting, and CORS enforcement.
- **Strict Privacy**: Zero scraping or unauthorized PII leakage.
- **Docker Ready**: Tailored for Render Web Services with dynamic port binding.

---

## 2. API Endpoints

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/` | Service health check |
| `GET` | `/api/v1` | API metadata & capability spec |
| `GET` | `/api/v1/lookup?phone={number}` | Single phone number inspection |
| `POST` | `/api/v1/bulk` | Batch phone inspection |
| `GET` | `/api/v1/profile?phone={number}` | Consensual / Verified profile check |

---

## 3. Environment Variables (Render)

Configure these in **Render Dashboard -> Environment**:

| Variable | Description | Example / Default |
| :--- | :--- | :--- |
| `APP_ENV` | Application environment | `production` |
| `APP_KEY_REQUIRED` | Set `true` to require API authentication | `true` |
| `API_KEYS` | Comma-separated authorized API keys | `secret_key_1,secret_key_2` |
| `RATE_LIMIT_REQUESTS` | Allowed requests per IP within the window | `60` |
| `RATE_LIMIT_WINDOW` | Rate limit timeframe in seconds | `60` |
| `ALLOWED_CORS_ORIGIN`| Allowed domain for CORS header | `*` |

---

## 4. Local Development & Composer Setup

### Prerequisites
- PHP 8.2 or higher
- Composer 2.x
- Docker (optional)

### Setup Steps
```bash
git clone https://github.com/your-username/phone-info-api.git
cd phone-info-api
composer install
