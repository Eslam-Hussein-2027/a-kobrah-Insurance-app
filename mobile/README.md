# Customer app (Flutter)

Customer mobile app for **العربية الكبرى للتأمين المساهمة**. Arabic (RTL) is the primary language and English is secondary.
It talks to the Laravel API in [`../backend`](../backend/README.md).

![App preview](../docs/mobile-app-preview.png)

## Screens

Four tabs (right to left): **My insurance · Vehicles · Home · My account**.

Products come from the API catalog: today **compulsory motor**, the **unified motor policy** (`unified_motor`: the motor steps with `?coverage=UNIFIED`, priced as the compulsory premium plus its addition) and **travel** (instant), and the **التأمين الصحي** card (`GET /product-groups`) holding **Vitality** and **المسؤولية الطبية**, itself a card with **فردي** (specialty from a list) and **جماعي** (facility, doctors, surgeons, foreign doctors, cover of 1/2/3 years), all sent as requests. The "الطلبات" filter in My insurance shows only while a request product is offered. The travel price calculator ("اعرف سعر تأمين السفر") takes the zone, the length of stay and the number of travellers (our table, computed live); when the travel partner prices by age (`GET /travel/options` → `price_by_age`) it asks each traveller's date of birth instead and shows the server's price per traveller and total (`POST /travel/estimate`, "احسب السعر"). Travel step 1 is a request form: the insured (one saved person per policy, with a + to add one), the zone, the length of stay and the start date; "معرفة السعر" opens the review, which asks the server for the price (`POST /travel/price`: our table, or Euro Assist's premium by age when the travel partner is linked) before the issue button is enabled.
With the partner linked (`latin_names` in `GET /persons/options`), the person form asks for the names in English letters as in the passport, and the travel form points to "تعديل البيانات" for a person saved with an Arabic name.
Travel insurance and the People screens stay in the code but are reached only when the API offers travel.

| Screen | What it does |
|---|---|
| Sign in | First screen when signed out: phone (after a fixed +218 box; Arabic digits accepted) + password, "forgot password", "new here? sign up" |
| Sign up | First name, last name, phone, address, password + confirmation → SMS code to confirm the phone → signed in |
| Forgot password | Phone → SMS code + new password → signed in |
| Home | Current policy card (expiry, days left, QR), reminder for uninsured vehicles, all products as small cards, three to a row (`ProductGrid`: navy line icon from `productLineIcon()`, drawn in `tool/icons/products/`, or the product icon, and the name), quick tools |
| Product card | A card holding several products (`/groups/:code`, `GroupScreen`): its products and inner cards, each opening its page |
| Product | What it covers, required documents, and two actions: **issue a policy / know the price** (request products: **request a policy / request a price offer**) |
| Compulsory (motor) | Step 1 vehicle + start date → step 2 policy data + server price breakdown → policy created, step 3 payment on the policy page. Price calculator by manufacture year and engine size |
| Travel (switched off) | Destination zone, trip length, travel date and travellers → review → policy created → payment. Calculator by zone, trip length and number of travellers |
| Request form | Built from the product's fields sent by the API (text, number, date, vehicle, a choice from a list), notes and photo attachments |
| My insurance | Policies (all / active) and requests with their status; request details show the company's reply and price offer. A policy whose cover has not begun yet (two hours after issuance at the earliest) shows when it begins |
| Policy details | **Pay online** (provider page, status re-checked when the customer returns) or at the office; cancel; PDF download; **verification QR code** |
| Vehicles | Vehicles with their insurance status, "Insure it now", edit / delete. Vehicles added before the registration details were asked show "complete details" instead |
| Add / edit vehicle | Notice, then **insured details** (owner name prefilled, address) and **vehicle details**: make (list with search, or type another brand), model, colour, engine, country of manufacture, year, licence purpose, seats, plate, VIN, licensing authority. Lists come from `GET /vehicles/options` |
| My account | Profile card, change password, shortcuts (privacy, contact, about us), branches and agents, personal information and documents, version, about the app, language, policy verification, logout |
| Verify a policy | Public check by policy number and plate number. No login needed |

## Run

```bash
flutter pub get
```

Android emulator, with the API on the same machine (`php artisan serve`):

```bash
flutter run
```

Android phone on a USB cable, against the local server (Windows): start the server (`php artisan serve` in `backend`), then run `run-phone.cmd` from this folder. It checks the server is up, runs `adb reverse tcp:8000 tcp:8000` so the phone's `localhost:8000` reaches this computer, and starts `flutter run` with `API_BASE_URL=http://localhost:8000/api/v1`. Run it again after unplugging the cable: the reverse rule is lost on disconnect.

Chrome on the same computer: `run-chrome.cmd` (server check, then `flutter run -d chrome` with the same API URL).

Another device on the same Wi-Fi (phone or computer, in its browser): start the server with `php artisan serve --host=0.0.0.0 --port=8000`, then run `run-network.cmd`. It finds this computer's network address, checks the server answers there, and serves the app with `flutter run -d web-server` on port 8080 (`API_BASE_URL=http://<address>:8000/api/v1`); open `http://<address>:8080` on the other device. Windows asks once to allow PHP and Dart through the firewall (private networks).

An Android phone that is not connected to this computer: start the server with `--host=0.0.0.0` as above, then run `build-apk.cmd`. It builds a debug APK (the only build allowed plain `http://` to a LAN server) with `API_BASE_URL=http://<address>:8000/api/v1` and saves it as `alarabia-insurance.apk` in this folder, to send to the phone and install. The phone must be on the same Wi-Fi; rebuild if the computer's address changes.

Real device or production server:

```bash
flutter run --dart-define=API_BASE_URL=https://api.example.ly/api/v1
```

Release builds:

```bash
flutter build apk --release --dart-define=API_BASE_URL=https://api.example.ly/api/v1
```

```bash
flutter build ipa --release --dart-define=API_BASE_URL=https://api.example.ly/api/v1
```

Plain `http://` is allowed only in Android **debug** builds (`src/debug/AndroidManifest.xml`) and for local networking on iOS. Release builds need an HTTPS API.

## Passport scanning (travellers)

The person form's «مسح صورة الجواز» box photographs the passport's data page (camera or gallery) and reads
its machine-readable zone on the phone with Google ML Kit text recognition (`google_mlkit_text_recognition`;
nothing is uploaded). `lib/features/persons/mrz.dart` parses the two TD3 lines (names, gender, nationality,
birth date, passport number), checks the ICAO check digits, and maps the 3-letter nationality to the API's
2-letter codes (`mrz_countries.dart`). The place of birth is not in the MRZ and is typed by the customer.
Android: works as is (ML Kit's Latin model is bundled, ~4 MB). Web: the box is hidden (`passport_reader_stub.dart`).
iOS, before the first iPhone build (the plugin uses Swift Package Manager): in Xcode add `-ObjC` and `-all_load`
to Runner → Build Settings → Other Linker Flags, and add `LatinOCRResources.bundle` from the
`d-date/google-mlkit-swiftpm` 9.0.3 release to Runner → Build Phases → Copy Bundle Resources.

## Tests

```bash
flutter analyze
```

```bash
flutter test
```

The tests cover phone normalization, API error mapping, the router auth redirects, JSON models (policies, products, requests, people), date and money formatting, and widget tests with fake repositories (sign in, sign up with SMS code, forgotten password, vehicle form, travel form totals and the passport rule).

## Structure

```
lib/
  main.dart / app.dart        ProviderScope, MaterialApp.router, theme, locale
  core/
    api/                      ApiClient (dio): auth + Accept-Language headers, ApiException mapping
    config.dart               API_BASE_URL (--dart-define), customer service number, app version
    router.dart               go_router + auth redirect (authRedirect is unit-tested)
    storage.dart              token in flutter_secure_storage (SessionStore)
    locale_controller.dart    ar/en, persisted
    theme.dart                palette (navy on warm off-white), IBM Plex Sans Arabic
  shared/
    ui.dart                   design-system widgets: StatusPill, OptionTile, CheckRow, ChoiceChips,
                              StepHeader, BottomActionBar, ListGroup/NavRow, NoticeBanner, PriceCard...
    widgets.dart              AsyncView, Error/Empty views, InfoRow, SectionCard, dialogs
    formatters.dart           dates ("14 نوفمبر 2027"), money ("1,452.00 د.ل"), masking
  features/
    auth/                     sign in, sign up + SMS code, forgotten password, AuthController (AsyncNotifier)
    home/                     tab shell + bottom navigation, dashboard
    catalog/                  products and company info from the API, product page
    motor/                    compulsory insurance: issue (vehicle), review, price calculator
    travel/                   travel insurance: trip + travellers, review, price calculator
    requests/                 dynamic request form, details, list tile
    policies/                 My insurance tab, policy tile, details (payment, QR, PDF)
    vehicles/                 list with insurance status, form, repository
    persons/                  traveller form (used by travel only)
    account/                  My account tab, personal info (national number, address, documents), change password, branches, contact, about, privacy
    verify/                   public policy verification
  l10n/                       app_ar.arb (template), app_en.arb, generated/
```

- **State:** Riverpod 3 (`AsyncNotifier`, `FutureProvider`). Per-user data refetches when the signed-in user changes; catalog texts refetch when the language changes.
- **Server-driven catalog:** product names, descriptions, covers, documents and request form fields come from `GET /products`, so new questions don't need an app update.
- **Errors:** server messages are already localized (`Accept-Language`). Field errors are shown under the matching input.
- **Bidi:** plate numbers, policy numbers and phone numbers are rendered LTR inside the RTL layout. Dates are written with Arabic month names and Western digits.
- **Fonts:** IBM Plex Sans Arabic (SIL OFL 1.1), bundled in `assets/fonts`.

## App icon

Launcher icons (Android legacy + adaptive with a themed-icon layer, iOS, web/PWA) and the dashboard
favicon are generated from the company mark in `tool/icons/mark.png`:

```bash
python3 mobile/tool/icons/make_icons.py mobile/tool/icons/mark.png mobile admin
```
