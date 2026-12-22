# Car Insurance API (Laravel)

REST API for the insurance platform: customers buy compulsory motor and travel insurance in the app
(quote → pay → printable Arabic PDF with a QR code). Products that staff price manually go through
requests (all switched off today; see Products).

**Status: Phase 1 complete** — customer accounts (phone + password, SMS code at sign-up), roles, vehicles, quote engine, policy issuance,
office-payment confirmation, PDF download, public policy verification (QR code on every policy).

## Stack

| Concern | Choice |
|---|---|
| Framework | Laravel 12 (same structure as Laravel 11 — see note below) |
| Auth | Laravel Sanctum personal access tokens, phone + password; SMS codes confirm the phone and reset passwords |
| Roles | spatie/laravel-permission (`customer`, `surveyor`, `admin`, `workshop`) |
| PDF | mPDF via `carlos-meneses/laravel-mpdf`, Amiri font (OFL), RTL |
| DB | MySQL in production, SQLite in-memory for tests |
| Queue | `database` driver (PDF generation) |

> **Why Laravel 12 and not 11?** Every Laravel 11.x release is affected by CVE-2026-114509 (critical)
> and is out of security support, so no patched 11.x exists. Laravel 12 keeps the exact
> Laravel 11 application structure (`bootstrap/app.php`, no Kernel classes), so nothing in this
> codebase is version-specific.

## Setup

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Create the MySQL database, then set `DB_*` in `.env`:

```sql
CREATE DATABASE akobrah_insurance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan migrate --seed
php artisan serve
```

```bash
php artisan queue:work   # generates policy PDFs after activation
```

### Demo accounts (seeded outside production)

The customer signs in to the app with password `123456`; staff sign in to the dashboard with `password`.
SMS codes (sign-up, forgotten password): with `OTP_FIXED_CODE=123456` in a **local** `.env` the code is always
`123456`; otherwise it is written to `storage/logs/laravel.log` (the `log` SMS driver).

| Role | Phone |
|---|---|
| admin | 0910000001 |
| surveyor | 0910000002 |
| customer (has a demo vehicle) | 0910000003 |
| workshop | 0910000004 |

## Tests

```bash
php artisan test
```

72 tests: OTP auth, vehicles, **quote calculation**, policy issuance, **policy PDF access control**,
public verification, claim status transitions (enum rules), plate/digit normalization.

## API

Base URL: `/api/v1`. Send `Authorization: Bearer <token>` for protected routes and
`Accept-Language: ar|en` (Arabic is the default).

### Response envelope

```json
{ "success": true,  "message": "تمت إضافة المركبة بنجاح.", "data": { }, "meta": { "pagination": { } } }
{ "success": false, "message": "البيانات المدخلة غير صحيحة.", "errors": { "vin": ["رقم الشاسيه مسجل لمركبة أخرى."] } }
```

| Status | Meaning |
|---|---|
| 401 | missing/invalid token |
| 403 | not your resource / wrong role / policy not active / invalid signed URL |
| 404 | not found |
| 422 | validation error (`errors`) or business rule (e.g. overlapping policy) |
| 429 | rate limited |

### Endpoints

| Method | Path | Auth | Description |
|---|---|---|---|
| POST | `/auth/register` | public | `first_name`, `last_name`, `phone`, `address`, `password` (+ `_confirmation`), `device_name`; 202 + SMS code first, then again with `code` → 201 + `token` |
| POST | `/auth/login` | public, 5/min/phone | Customer `phone` + `password` → `token` |
| POST | `/auth/password/forgot` | public | `phone` → SMS code (same answer whether or not the number is registered) |
| POST | `/auth/password/reset` | public | `phone`, `code`, new `password` → `token`; other devices signed out |
| POST | `/auth/password/change` | any role | `current_password`, new `password`; other devices signed out |
| PATCH | `/me` | customer | `national_id`, `address` (national number + both documents are needed before a policy) |
| GET | `/auth/me` | any role | Current user (document URLs are temporary signed links) |
| POST | `/auth/logout` | any role | Revoke current token |
| GET | `/coverage-types` | public | Active coverage types |
| GET | `/products` | public | Product catalog (localized): `issuance` = `instant` / `request`, covers, documents, request form fields |
| GET | `/company` | public | Company info, branches, about and privacy texts |
| GET | `/policies/verify?policy_no=&plate_no=` | public, 10/min/IP | `VALID` / `EXPIRED` / `NOT_FOUND`, no personal data |
| GET | `/verify` (web) | public | Verification page (form): policy number + plate number |
| GET | `/verify/{policy_no}/{token}` (web) | public, 60/min/IP | Page opened by the **QR code** printed on the policy |
| POST | `/me/documents` | customer | Upload `id_image` and/or `license_image` (multipart) |
| GET | `/vehicles/options` | customer | Form lists: brands (Arabic names), colours, countries of manufacture, licence purposes, licensing authorities, year and seat limits |
| GET/POST | `/vehicles` | customer | List (paginated) / create: owner name and address, plate, VIN, make, model, year, engine, colour, country, licence purpose, seats, licensing authority |
| GET/PATCH/DELETE | `/vehicles/{id}` | owner | Show / update / delete |
| POST | `/quotes` | owner | `vehicle_id`, `coverage_type_id` → premium + factor breakdown (not saved) |
| POST | `/quotes/estimate` | customer | "Know the price": `manufacture_year`, `engine_cc` (compulsory coverage by default) |
| GET/POST | `/persons` | customer | People the customer insures (travellers, family) |
| GET/PUT/DELETE | `/persons/{id}` | owner | Show / replace / delete |
| GET | `/travel/options` | customer | Zones, trip lengths and price per traveller |
| POST | `/quotes/travel` | customer | `zone`, `days`, `travellers` → premium (not saved) |
| POST | `/policies/travel` | customer | `zone`, `days`, `start_date`, `person_ids[]` → `PENDING_PAYMENT` travel policy |
| GET/POST | `/requests` | customer | Requests for staff-handled products (multipart: `product`, `kind`, `answers[...]`, `documents[...]`) |
| GET | `/requests/{id}` | owner/admin | Show |
| POST | `/requests/{id}/cancel` | owner | Withdraw while open |
| GET | `/policies` | customer | Own policies, motor and travel (`?status=ACTIVE&vehicle_id=&product=travel`) |
| POST | `/policies` | owner | Create `PENDING_PAYMENT` policy (`start_date` optional, ≤ 60 days ahead) |
| GET | `/policies/{id}` | owner/admin | Show |
| POST | `/policies/{id}/cancel` | owner | Cancel while `PENDING_PAYMENT` |
| GET | `/policies/{id}/pdf` | owner, `ACTIVE` only | The authority's two-page policy form (PDF) |
| POST | `/policies/{id}/pay-online` | owner | Start online payment → `checkout_url` |
| GET | `/payments/{id}` | owner/admin | Payment status (re-checked with the provider while pending) |
| POST | `/payments/webhook/{gateway}` | provider | Server-to-server notification (status is always re-fetched) |
| POST | `/auth/staff/login` | public | Dashboard login (phone + password, staff roles only) |
| GET | `/admin/stats` | admin | Dashboard numbers + 6-month series |
| GET | `/admin/policies` | admin | `?status=&search=` (policy no, plate, name, phone, national number) |
| GET | `/admin/policies/{id}` | admin | Details with customer, payments, pricing snapshot |
| POST | `/admin/policies/{id}/confirm-office-payment` | admin | "Pay at office": records payment, activates policy, queues PDF |
| POST | `/admin/policies/{id}/cancel` | admin | Cancel a pending policy |
| GET | `/admin/policies/{id}/pdf` | admin | Print an active policy at the office |
| GET | `/admin/payments` | admin | `?method=&status=&requires_refund=1` |
| GET/PATCH | `/admin/customers[/{id}]` | admin | Search, details (documents), block/unblock (`is_active`) |
| GET | `/admin/pricing` | admin | Coverage types, factor bands, gap report |
| PATCH | `/admin/coverage-types/{id}` | admin | Base price, active flag, names |
| POST/PUT/DELETE | `/admin/pricing-factors[/{id}]` | admin | Factor bands (overlaps rejected) |
| POST/PATCH | `/admin/travel-rates[/{id}]` | admin | Travel price per traveller by zone and trip length |
| GET | `/admin/requests[/{id}]` | admin | `?status=&product=&search=`; details include signed links to attachments |
| POST | `/admin/requests/{id}/respond` | admin | `status` (IN_REVIEW / QUOTED / COMPLETED / REJECTED), `reply`, `quoted_amount` |

### Sign-up / sign-in flow

```
POST /auth/register  {first_name, last_name, phone, address, password, password_confirmation, device_name}
   → 202 { verification_required: true, expires_in, resend_after }   (SMS code sent)
POST /auth/register  {... same fields ..., code}
   → 201 { token, user }
POST /auth/login     {phone, password, device_name}  → { token, user }
```

Set `AUTH_VERIFY_PHONE=false` to create accounts without the SMS step (only until an SMS provider is
connected: without it anyone could sign up with someone else's number). Accounts created before passwords
existed have none; they use "forgot password" once.

SMS codes are stored as HMAC hashes, expire after 5 minutes, lock after 5 wrong attempts, and are limited
to one a minute and five an hour per phone (20 an hour per IP). Logins are limited to 5 a minute per phone.
Localized for **Libya** (all values in `config/insurance.php` / `.env`):

| Input | Rule |
|---|---|
| Phone | `09[1-4]XXXXXXX` (10 digits, Libyana / Almadar); `+218…`, `00218…`, `9XXXXXXXX` (typed after the app's +218 box), spaces and dashes are converted to the local format |
| National number | 12 digits, starts with 1 or 2 |
| Plate | free format, e.g. `5-123456`; spaces/dashes ignored when comparing |
| Currency | LYD (دينار ليبي) |

Arabic-Indic digits (`٠١٢٣`) are accepted in phone, national number, OTP, plate and year inputs.

### Coverage types

The company currently sells **compulsory third-party insurance only** (`THIRD_PARTY`).
`COMPREHENSIVE` exists in `coverage_types` but is seeded with `is_active = false`; switching it on needs no code change.
Seeded base prices are placeholders until the official tariff is provided.

### Quote engine

```
premium = base_price × vehicle_age_factor × engine_factor × claims_history_factor
```

- Factors live in `pricing_factors` (`factor_type`, inclusive `min_value`..`max_value`, `NULL` max = open-ended).
- `claims_history` = the owner's non-rejected claims across all their vehicles in the last
  `QUOTE_CLAIMS_HISTORY_YEARS` (default 3).
- A value with no matching band returns 422 instead of silently using 1.0.
- The premium is recalculated on `POST /policies` (client values are ignored), and the full
  breakdown is stored in `policies.pricing_snapshot` for audit.

### Policy lifecycle (phase 1)

```
POST /policies → PENDING_PAYMENT ──(admin confirms office payment)──► ACTIVE ──(PDF queued)
                        └──(customer cancels)──► CANCELLED
```

- Policy numbers: `POL-YYYY-000001`, yearly sequence with a row lock (`document_sequences`).
- One pending/active policy per vehicle per period (overlap check).
- KYC (ID + license images) is required before creating a policy.
- If payment is confirmed after the requested start date, coverage starts on the payment day (full term kept).
- Compulsory motor cover starts tomorrow at the earliest (general conditions of the unified policy), noon to noon.
- **Cover begins two hours after issuance at the earliest** (company rule, every product;
  `POLICY_ACTIVATION_DELAY_HOURS`, 0 turns it off), and never before the period starts (motor: noon of the
  start date; travel: the start of the day). Stored at issuance as `policies.effective_at`
  (`Policy::issuanceTimes()`); policies issued before the rule keep covering from their start date.
  Until then the verification page shows "الوثيقة صادرة ولم تبدأ تغطيتها بعد" with the time (the typed
  verification answers NOT_FOUND), the app shows `starts_message`, the travel PDF prints "تبدأ التغطية" and the
  motor form prints it instead of "من ظهر يوم" when it is later than that noon.

### Insurance Supervisory Authority (هيئة الإشراف على التأمين) — LISA API

`REGULATOR_MODE` decides how far the link goes (`php artisan regulator:check` tests the key, read-only):

| Mode | Vehicle classes and prices | Policy number and PDF |
|------|----------------------------|-----------------------|
| `off` | our pricing table | ours (`POL-…`, mPDF) |
| `inquiry` | the authority's (`/get-*-vehicles`, `POST /inquiry`) | ours — nothing is reserved at the authority, safe for testing |
| `live` | the authority's | the authority's (`POST /create` → `LISA-…` and its PDF) |

```
paid ──► ISSUING (regulator_status pending) ──POST /create──► ACTIVE (official number + PDF)
              │  no answer → unknown: looked up (GET /policies by plate + start) before sending again
              └─ refused → failed: admin fixes and retries, or refunds (POST /admin/policies/{id}/regulator/refund)
```

- `App\Services\Regulator\Lisa\LisaClient`: one typed method per endpoint; API key → JWT cached until shortly
  before it expires, renewed once on a 401; never logged. `POST /create` is never retried blindly (a retry after a
  timeout could allocate a second code): the attempt is saved as `unknown` before sending.
- Vehicles keep the authority's class in `vehicles.regulator_class` (main type, specific and detail model; names
  from the catalog, which is cached). Goods vehicles (type 7) and trailers (type 9) declare their tonnage.
- Premiums: `POST /inquiry` with the customer's data for the exact period; the breakdown (net, tax, supervision,
  stamp, issuing fee) is kept in the policy's pricing snapshot. Amounts have 3 decimals (e.g. 98.685 LYD).
- Live issuing runs right after payment; `IssueRegulatorPolicy` (queue) and `regulator:issue-pending` (every 5
  minutes, needs `schedule:run`) retry what got no answer. The official PDF is downloaded and kept; it is fetched
  again (reprint) if missing. Sales stop before payment when the pool of codes is empty.
- Admin: `GET /admin/regulator` (mode, pool, policies waiting), and per policy `regulator/retry`, `regulator/refund`,
  `regulator/cancel` (within 24 hours of issuing; the code stays used, the payment is marked for refund).

### Euro Assist — travel policies

`EUROASSIST_MODE` links travel insurance to Euro Assist's travel policy system (the company's existing system;
`php artisan euroassist:check` tests the account, lists the plans and zones and shows how our nationalities and
relationships match theirs; `--raw` prints their lists as sent; `--quote` also creates one draft for a test traveller
and prints Euro Assist's whole answer, without publishing it):

| Mode | Price | Policy number and PDF |
|------|-------|-----------------------|
| `off` | our table (zone × trip length, dashboard) | ours (`POL-…`, mPDF) |
| `live` | Euro Assist's premium for the travellers' ages | Euro Assist's (published policy and its certificate) |

```
review step → POST /travel/price → draft at Euro Assist (POST /Policy/Create Policy), kept 2 h for this customer + trip
POST /policies/travel → takes the draft over (premium = Euro Assist's) → PENDING_PAYMENT
paid → ISSUING (euroassist_status pending) → PUT /Policy/Publish Policy/{id}/true → ACTIVE + GET /Policy/pdf/generate/{id}
         ├─ no answer → retried (PublishEuroAssistPolicy, euroassist:publish-pending every 5 min)
         └─ refused → failed: admin retries or refunds (POST /admin/policies/{id}/euroassist/retry|refund)
```

- `App\Services\Travel\EuroAssist\EuroAssistClient`: username + password → JWT cached until shortly before
  `expiresOn`, renewed once on a 401; never logged. Paths with spaces are encoded (`Create%20Policy`). A connection
  that could not be opened is tried again (`EUROASSIST_CONNECT_RETRIES`, default 2 more; nothing reached them, so
  even Create Policy is safe); a timeout while waiting for their answer is not.
- Our zones map to theirs in `config/insurance.php` (`EUROASSIST_ZONE_*`); one plan for all (`EUROASSIST_PLAN`,
  one of the account's plans). The destination is left empty, so the certificate shows the zone.
- Their ids are their own, read from `GET /Policy/getPloiciesLookUps` (cached 12 h, `EUROASSIST_LOOKUPS_MINUTES`):
  countries are numbered 1, 2, 3… (not ISO; Libya is 136) and carry their ISO code (`"code": "LY"`), which is
  matched first; otherwise the English name or other names in `config/countries.php` → `other_names`
  (`EuroAssistLookups::countryId`). A nationality they do not list (Kosovo) cannot be bought online (422, the
  customer is sent to the branch).
- Price calculator (`POST /travel/estimate`: zone, days, `birth_dates[]`; `GET /travel/options` → `price_by_age`):
  our table per traveller, or with the link on Euro Assist's price for each age, asked with a single-policy draft
  for a stand-in traveller (PRICE ESTIMATE, never published). The price for a zone, trip length and age is cached
  12 h (`EUROASSIST_ESTIMATE_MINUTES`) and shared by all customers, so drafts are rare.
- Their price list decides which trips have a price: "Price Not Found …" (zone, plan, trip length, age) tells the
  customer to contact the branch. `euroassist:check --quote` then tries other zones, lengths and ages until one is
  priced (refused tries create nothing). Relationships are matched by name (Son / Daughter /
  Spouse in the live account; Spouse / Child / Parent in the guide).
- One traveller → single policy (1). The account holder with their spouse and children → family (3), each member
  with their relationship; anyone else (parents, friends, a trip without the holder) → group (2).
- Names go as on the passport, in Latin capitals: with the link on, the person form only accepts English letters
  (`GET /persons/options` → `latin_names`), and older Arabic names are refused at the price step with a message.
- Publishing is idempotent, so an unanswered attempt is simply retried. A policy paid after its start date gets a new
  draft from today (same length) before publishing. Never published while payments are a test.
- The answer to Create Policy is not documented beyond `total`/`premium`: the id, number and amount are read under
  their usual names (`policyId`/`id`, `policyNo`, `total`/`premium`), at the top or inside `data`/`result`.

## Online payments

![Online payment flow](../docs/online-payment-flow.png)

Providers implement `App\Services\Payments\PaymentGateway`. Hosted-checkout flow (simulator):

```
app  → POST /policies/{id}/pay-online → checkout_url (provider page)
customer pays on the provider page
provider → POST /payments/webhook/{gateway}   (and/or the app polls GET /payments/{id})
server   → fetchStatus() from the provider → PAID → policy ACTIVE → PDF queued
```

- Callback parameters are **never trusted**: the result is always re-fetched from the provider.
- Idempotent: concurrent webhooks and polls are serialized with row locks, so a policy is activated once.
- The amount must match the policy premium, otherwise the payment fails with `amount_mismatch` and is flagged for refund.
- Starting a new attempt closes the previous one (`superseded`). An office payment closes open online attempts (`paid_at_office`).
  If the customer still pays on the provider page, the money is recorded and flagged `requires_refund` instead of being lost.
- **`simulator`** is a built-in fake provider: a signed Arabic page with "دفع ناجح" / "رفض الدفع" buttons, used for development and demos.
  It is disabled when `APP_ENV=production` (`PAYMENT_SIMULATOR_ENABLED`).

### Compulsory motor policy document

`resources/views/pdf/policy.blade.php` reproduces the Insurance Supervisory Authority's form (هيئة الإشراف
على التأمين), two A4 pages:

1. Authority logo, title and QR code; company box (legal name, address, founding date, subscribed capital,
   phone: `config/insurance.php` → `company.policy_form`, `COMPANY_*` env) and the legal basis (Law 28/1971); insured, policy and vehicle sections; the
   premium table (net premium, tax, supervision fee, stamp duty, issuance fee, total); legal references,
   company stamp box.
2. The general terms (`lang/ar/pdf.php` → `motor.terms`).

Cover runs from noon of the start date to noon of the same date a year later; a renewal may start the
day the previous policy ends. Fees come from `config/insurance.php` → `policy.fees` (fixed LYD or a
percentage of the net premium) and are stored in each policy's price snapshot.

Still to replace with official material: the authority logo (`resources/pdf/authority-logo.png` is cut
from a scan) and the general terms (transcribed from a printed copy whose lines ran off the page; four
words completed by context, listed in `lang/ar/pdf.php`).

### SMS codes — Resala (resala.ly)

Sign-up and forgotten-password codes go through an `OtpSender` chosen by `SMS_DRIVER`:

| Driver | What happens |
|---|---|
| `log` (default) | The code is generated here and written to `storage/logs/laravel.log` (`OTP_FIXED_CODE` works locally) |
| `resala` | `POST /pins` on Resala: Resala generates the code, texts it ("رمز التحقق: 482913 - العربية الكبرى للتأمين") and returns it; only its hash is stored |

```
SMS_DRIVER=resala
RESALA_API_KEY=rsl_...            # dashboard → الربط البرمجي API; never commit it
RESALA_SENDER=Alarabia            # a name approved under أسماء المرسل (exact case); empty = account default
RESALA_TEST=false                 # true: nothing sent or charged, the code is written to the log
```

`App\Services\Sms\Resala\ResalaClient` has one typed method per call: `sendPin()` (`/pins`),
`sendTemplate()` (`/messages/send-template`) and `sentMessages()` (`/sent-view`). Errors are a
`ResalaException` whose `type` mirrors Resala's `type` field (`AccountExpired`, `InsufficientCredit`,
`BadRequest`, `Unauthorized`, `TokenExpired`, `Forbidden`, `NotFound`, `InputValidation` with per-field
`errors`, plus `Unknown` and `ConnectionFailed`). Sends are never retried, since the message may already
have gone out.

For customers: a number Resala cannot text is a form error on the phone; any other failure answers 503
"try again later", and account problems (no credit, expired, bad key) are logged as **critical** so the
company tops up or renews. Phone numbers are limited to 091–094 (Libyana, Almadar): the numbers Resala texts.

### DPAY (dpay.ly) — OTP flow

DPAY gives one API for Libyan wallets and bank apps (Edfali, Sadad, MobiCash, Moamalat, YousrPay,
MasrefyPay, SaharaPay, MPGS cards). There is no hosted page: the customer types their phone number and
the code they receive **inside our app** (`App\Services\Payments\DpayGateway`, `OtpPaymentGateway`).

```
app    → GET  /payments/options                    flow=otp, methods (edfali, ...)
app    → POST /policies/{id}/pay-online             phone, pay_method
server → POST {dpay}/payment/sessions/open          → session_id (stored in gateway_ref); the customer gets a code
app    → POST /payments/{id}/confirm                otp (5 tries/min per payment)
server → POST {dpay}/payment/sessions/verify        then GET {dpay}/payment/sessions/{id} (source of truth)
dpay   → POST /payments/webhook/dpay                 X-Dpay-Signature = hex HMAC-SHA256(raw body); unsigned → ignored
```

| `.env` | |
|---|---|
| `PAYMENT_GATEWAY=dpay` | use DPAY instead of the simulator |
| `DPAY_SANDBOX=true` | test token (`sb_tk_...`) on `/api/sandbox/...`; set `false` with a live token |
| `DPAY_API_TOKEN` | from the DPAY dashboard → API tokens (**never commit it**) |
| `DPAY_WEBHOOK_SECRET` | from the DPAY dashboard → server notifications |
| `DPAY_PAY_METHODS=edfali` | methods connected in the DPAY dashboard, comma separated |

Sandbox codes: `111111` settles, `000000` declines. Method limits (LYD) are in `config/payments.php` → `methods`.
Live paths are assumed to be the sandbox paths without `/sandbox` (`DPAY_API_PREFIX` overrides); session status
names are matched case-insensitively (`paid`, `settled`, `completed`... / `failed`, `declined`, `expired`...) and the
raw session is kept in `payments.gateway_payload`.

**Adding another provider:** implement `PaymentGateway` (or `OtpPaymentGateway`), register it in
`PaymentGatewayManager::GATEWAYS` and `config/payments.php`, then set `PAYMENT_GATEWAY` and its webhook URL
`https://<api-host>/api/v1/payments/webhook/<name>`.

## Security

Run `php artisan security:check` on the server before going live and after every `.env` change: it fails on
anything unsafe (debug on, test payments, fixed SMS code, missing keys, open CORS, insecure cookies, weak DB user…).

| Protection | Where |
|------------|-------|
| Passwords | bcrypt, 12 rounds (`BCRYPT_ROUNDS`); old hashes upgraded at sign-in; unknown phones cost a hash check too (no timing leak) |
| Sign-in tokens | Sanctum, expire: staff 12 h (`AUTH_STAFF_TOKEN_HOURS`), customers 90 days (`AUTH_CUSTOMER_TOKEN_DAYS`); revoked on password change/reset and when an account is blocked; expired ones pruned daily |
| Guessing | `login` limiter for customers and staff: 5/min and 20/hour per phone, 20/min per IP; SMS codes limited in `OtpService` (5 min, 5 tries, single use, stored as HMAC) |
| Other limits | `public` 120/min per IP (catalog, signed files), `api` 60/min per user, payment codes 5/min, verification 10/min, webhooks 120/min |
| Admin | dashboard sign-in in two steps: password, then a code texted to the staff member's phone (`POST /auth/staff/login` → 202 + challenge, `POST /auth/staff/login/verify`; `AUTH_STAFF_TWO_FACTOR`); every `/admin/*` route needs `auth:sanctum` + `role:admin` (tested); every change is written to the audit log (`LogAdminActions`). Create or update staff accounts with `php artisan staff:account` (hidden password, real phone for the codes) |
| Monitoring | `storage/logs/security-*.log` (90 days): failed and blocked sign-ins, rate-limited requests, wrong-role access, bad signatures, staff sign-ins, password changes, admin actions. Phones masked; no passwords, codes or tokens |
| Headers | `SecurityHeaders` on every response: nosniff, `X-Frame-Options: DENY`, referrer and permissions policies, HSTS over HTTPS, CSP (JSON loads nothing; web pages run no scripts), `no-store` on signed-in answers; `X-Powered-By` removed |
| CORS | `config/cors.php`: only `CORS_ALLOWED_ORIGINS` in production (localhost / LAN only during local development); no credentials |
| CSRF / cookies | the API uses Bearer tokens, not cookies; the web forms use Laravel's CSRF tokens; cookies HttpOnly, SameSite=Lax, encrypted, HTTPS-only in production |
| Uploads | images: type read from the content, decoded (dimensions), 5 MB max, SVG refused; request documents: jpg/png/webp/pdf; private disk, random names, temporary signed links |
| Errors | no internal details in API errors unless `APP_DEBUG=true` |
| Dashboard | production build has a Content-Security-Policy (scripts from the site only, API as the only other origin) and no source maps. Host it with `X-Frame-Options: DENY` and HSTS |

`tests/Feature/SecurityTest.php` checks each of these.

## Admin dashboard

Staff sign in at `POST /auth/staff/login` with phone + password (the demo admin is `0910000001` / `password`, seeded outside production).
The React dashboard lives in [`../admin`](../admin/README.md).

## Public verification (QR code)

![QR verification](../docs/qr-verification.png)

Every issued policy carries a QR code, on the printed PDF and on the policy screen in the app. Traffic police, government
bodies and companies scan it with any phone camera, with no app or account, and land on the company's official page:

- The status is shown in large type: **سارية** (valid), **منتهية** (expired), **ملغاة** (cancelled) or **غير مفعّلة** (not active).
  It also shows the policy number, coverage, dates, plate and vehicle, the last 6 characters of the VIN and a masked
  name (`محمد أ. ع.`), so the inspector can compare them with the car in front of them.
- **Forgery-resistant:** the QR link is `/verify/{policy_no}/{token}`, where the token is an HMAC-SHA256 of the policy
  number with a server secret. A made-up or altered link gets "لا توجد وثيقة بهذه البيانات" (no policy matches these details).
  A QR copied from another policy shows *that* policy's vehicle, which won't match the car.
- The page is always live (`Cache-Control: no-store`) and shows the check time, so screenshots carry no weight.
- Without a QR, the `/verify` form accepts a policy number and plate number. It shows validity but not the holder's name.

Configuration (`.env`):

| Key | Purpose |
|---|---|
| `POLICY_VERIFICATION_URL` | Public HTTPS address of this app's `/verify` page, e.g. `https://app.akobrah.ly/verify`. It is printed in the QR, so set it before issuing real policies |
| `POLICY_VERIFICATION_SECRET` | Signs the QR tokens. Generate once (`openssl rand -hex 32`) and **never change it**, or printed QR codes stop verifying. Falls back to `APP_KEY` |

The QR code is drawn by mPDF (`mpdf/qrcode`, error correction M). It is tested to decode from the rendered PDF down to 50 dpi.

## Policy PDF

![Policy PDF sample](../docs/policy-pdf-sample.png)

- Template: `resources/views/pdf/policy.blade.php` (single A4 page, RTL, Amiri, colour logo, signed verification QR code).
- Logo: `resources/pdf/logo.png` (colour, by company choice; the rest of the page is black & white).
  The stamp is still a placeholder (`resources/pdf/stamp.svg`); override paths with `COMPANY_LOGO_PATH` / `COMPANY_STAMP_PATH`.
- Stored on the private disk at `storage/app/private/policies/{year}/{policy_no}.pdf`; generated by a
  queued job, or on first download if the worker hasn't run yet.
- mPDF notes: don't use CSS `size:` in `@page` (it breaks pagination). Wrap Latin text or dates that sit
  next to Arabic text in `<bdo dir="ltr">`. Amiri **0.113** is bundled because newer Amiri builds use
  GPOS lookups that mPDF cannot parse.

## Products

Defined in `config/products.php` (structure) and `lang/{ar,en}/products.php` (text).
Only the products listed in `offered` are shown and accepted; currently **motor**, **unified motor**, **travel**,
**Vitality**, **medical liability (individual)** and **medical liability (group)**.
The others stay in the code but are switched off: hidden from `/products`, request submissions for
them fail validation, and their routes (`/persons`, `/travel/*`, `/admin/travel-rates`) answer 404.
Adding a code back to `offered` switches it on again (the app and dashboard follow the catalog).

| Product | Offered | Issuance | Flow |
|---|---|---|---|
| `motor` | yes | instant | vehicle → quote → policy → payment → PDF + QR |
| `unified_motor` | yes | instant | same steps as motor with coverage type `UNIFIED` (see below) |
| `travel` | yes | instant | zone + trip length + saved persons → policy → payment → PDF + QR |
| `vitality` | yes | request | card التأمين الصحي; number of people to insure + proof of identity → staff reply |
| `medical_liability` | yes | request | card التأمين الصحي → المسؤولية الطبية → فردي: specialty (list), workplace, cover limit |
| `medical_liability_group` | yes | request | … → جماعي: facility name, doctors, surgeons, foreign doctors, cover of 1/2/3 years |
| `orange_card`, `foreign_workers` | no | request | form + attachments → staff reply (price offer / completed / rejected) |

**Product cards** (`groups` in `config/products.php`, names in `products.groups.*`, `GET /product-groups`):
a product with `group` sits in that card instead of having its own on the home screen; a card can sit in
another (`parent`). Today: **التأمين الصحي** (`health`) holds Vitality and **المسؤولية الطبية** (`medical`),
which holds فردي and جماعي. A card shows only while one of its products is offered; `/products` gives each
product its `group`.

**Choice fields** (`type: select` with `options`): the app shows a list (specialty: every medical specialty,
dentist, pharmacist and "other"; cover: one, two or three years). Answers are stored as the option code
(e.g. `general_surgery`) and shown with their label (`products.options.<field>.<option>`); older free-text
answers show as typed.

**Unified motor policy** (وثيقة تأمين المركبات الآلية الموحدة): the compulsory cover plus part of the
supplementary cover (third-party property up to 10,000 LYD, deductible 1,000 LYD), one year. Coverage type
`UNIFIED` (added by migration `2026_12_21_000100_add_unified_motor_coverage`): price = the compulsory premium
(the authority's in inquiry/live mode, otherwise our tariff) + its `base_price` (100 LYD, editable in the
dashboard's pricing page), shown as the fee line `unified`. Policies have `product = unified_motor`, keep the
company's number and are **not** issued at the authority. The PDF is the compulsory form with its own title,
the company's logo, a cover-limits row and its special terms (`lang/ar/pdf.php` → `unified`; the special terms
are a draft until the company's page arrives). Switch it off by removing `unified_motor` from `offered`.

Marine cargo insurance was removed (December 2026): its product, texts and icon are gone, and the
migration `2026_12_07_000100_remove_marine_cargo_requests` deletes its requests and their files.

Policies belong to the customer (`policies.user_id`); `vehicle_id` / `coverage_type_id` are set for motor,
`travel_zone` / `travel_days` and `policy_travellers` (snapshot of names and passports) for travel.
Travel prices (`travel_rates`) are placeholders until the company's tariff is entered from the dashboard.

## Project layout

```
app/
  Enums/                 PolicyStatus, ClaimStatus (with transition rules), UserRole, ...
  Exceptions/            BusinessRuleException, ApiExceptionRenderer (JSON + Arabic messages)
  Http/
    Controllers/Api/V1/  Auth, Vehicle, Quote, Policy, PolicyVerification, Admin/PolicyPayment, File
    Middleware/          ForceJsonResponse, SetLocale
    Requests/            Form requests (digit normalization in ApiRequest)
    Resources/           JSON resources
    Responses/ApiResponse.php
  Jobs/GeneratePolicyPdf.php
  Models/                User, Vehicle, CoverageType, PricingFactor, Policy, PolicyTraveller, TravelRate,
                         InsuredPerson, InsuranceRequest(+Document), Payment, Claim, ClaimMedia,
                         Inspection, ClaimStatusLog, Workshop, NotificationLog, OtpCode
  Policies/              VehiclePolicy, PolicyPolicy (authorization)
  Services/              Auth/OtpService, Auth/AuthService, Pricing/QuoteService, Pricing/TravelQuoteService,
                         Catalog/ProductCatalog, Requests/InsuranceRequestService,
                         Policy/PolicyService, Policy/PolicyPdfService, Policy/PolicyVerificationService,
                         DocumentNumberGenerator, UserDocumentService, Sms/*
config/insurance.php     All business settings (currency, OTP, regexes, upload limits, company info, branches)
config/products.php      Product catalog structure (issuance mode, request form fields, documents)
lang/{ar,en}/            messages, enums, products, company (about/privacy drafts), travel, validation (ar)
```

## Next phases

- **Phase 2**: ✅ online payments (simulator, real provider pending) and admin dashboard. Still to do: renewal
  (`previous_policy_id`), expiry job, reminders 30/7/1 days before expiry (scheduler + FCM), `notifications_log`.
- **Phase 3**: claims API (media upload with `image_hash`, other-party linking, status workflow and
  `claim_status_logs`), surveyor flow, admin dashboard endpoints and stats.
