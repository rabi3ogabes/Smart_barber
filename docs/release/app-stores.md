# App Store and Google Play release kit (Phase 15)

Two apps, one Apple developer team and one Google Play developer account (both owned by the company, not a person).

| | Customer app | Staff app |
|---|---|---|
| Store name (en) | Smart Barber — Book & Style | Smart Barber Staff |
| Store name (ar) | سمارت باربر — احجز وجرّب قصتك | سمارت باربر للفريق |
| Home-screen name | Smart Barber | SB Staff |
| iOS bundle id | `app.smartbarber.customer` | `app.smartbarber.staff` |
| Android application id | `app.smartbarber.customer` | `app.smartbarber.staff` |
| Version | `0.1.0+1` in `pubspec.yaml` (build number must rise on every upload) | same |
| Category | Lifestyle (secondary: Health & Fitness → Beauty on Play) | Business |
| Age rating | 4+ / Everyone | 4+ / Everyone |
| Distribution | Public | Public, but sign-in needs a salon invitation (say so in the review notes) |

## Signing

**Android.** Each app has its own upload key; Play App Signing holds the real app signing key.
1. `keytool -genkeypair -v -keystore ~/keys/sb-customer-upload.jks -alias upload -keyalg RSA -keysize 4096 -validity 10000` (same for staff).
2. Create `apps/customer/android/key.properties` (git-ignored):
   ```
   storeFile=/home/you/keys/sb-customer-upload.jks
   storePassword=…
   keyAlias=upload
   keyPassword=…
   ```
3. `flutter build appbundle --release --dart-define-from-file=env/prod.json`.
   A release build **fails on purpose** without `key.properties` (no debug-signed release can ship). `ALLOW_DEBUG_SIGNING=true` exists for local smoke tests only.
4. Keystores and passwords live in the company password manager, plus an offline copy. Losing the upload key is recoverable through Play support; losing it AND Play App Signing is not.

**iOS.** Automatic signing with the company team in Xcode (Runner → Signing & Capabilities), then `flutter build ipa --release --dart-define-from-file=env/prod.json` and upload with Transporter. Capabilities: Push Notifications (customer app only; the staff app has no push yet). No other entitlements.

**Firebase (customer app).** Push is configured at build time, not with config files: pass `FIREBASE_API_KEY`, `FIREBASE_APP_ID`, `FIREBASE_SENDER_ID` and `FIREBASE_PROJECT_ID` as `--dart-define`s from the Firebase project (one Firebase app per platform). Without them the build runs with push disabled. Upload the APNs auth key to Firebase for iOS delivery. These values are public identifiers, not secrets, but keep them out of git so staging and production builds can't be mixed up.

**Crash reporting.** Pass `SENTRY_DSN` and `APP_RELEASE` (for example `customer@0.1.0+1`) as extra `--dart-define`s on release builds. Without a DSN the apps only log locally.

## Privacy

### iOS privacy manifest
`ios/Runner/PrivacyInfo.xcprivacy` is in both apps and in the Xcode project:
- **No tracking**, no tracking domains.
- **Collected, linked to the user, for app functionality:**
  - Customer app: phone number, name, email, photos, customer support messages.
  - Staff app: phone number, name, email, photos.
- **Collected, not linked to the user:** crash data and performance data (Sentry, with PII off).
- **Required-reason APIs:** UserDefaults `CA92.1` and file timestamps `C617.1`, both used by Flutter plugins.

Usage strings (Info.plist):
- Camera (customer): scans the salon QR code and takes the AI Hair Studio photo.
- Photo library (customer): choose a profile or AI Hair Studio photo.
- Camera (staff): barcode stock checks and haircut photos taken with the customer's consent.

### App Store "App Privacy" answers
Data used to track you: **None**.

| Data type | Linked to you | Purpose |
|---|---|---|
| Contact info: phone number, name, email | Yes | App functionality (sign-in, bookings, receipts) |
| User content: photos | Yes | App functionality (AI Hair Studio, haircut history with consent) |
| User content: customer support | Yes | Customer app only |
| Identifiers: device ID (push token) | Yes | App functionality (booking notifications) — customer app only |
| Purchases: purchase history | Yes | App functionality (visit history, loyalty) |
| Diagnostics: crash data, performance | No | App functionality |
| Location: coarse/precise (Phase 16, nearby alerts — opt-in only) | Yes | App functionality: the salon's welcome when the customer enters its area. Only the entry event is sent; no location history is stored |

### Google Play "Data safety" answers
- **Data collected:**
  - Personal info: name, email, phone.
  - Photos.
  - App activity: in-app actions (bookings).
  - Purchase history.
  - App info and performance: crash logs, diagnostics.
  - Device or other IDs: push token.
  - Location (approximate and precise, **including background**), only after the customer turns on nearby alerts (Phase 16). Purpose: app functionality. Not stored as history.
- **Data shared with third parties:** none for advertising. Processors acting for us are not "sharing" under Play's definition:
  - WhatsApp/Meta for messages the customer opted into.
  - The payment gateway.
  - The AI image provider, for AI Hair Studio photos.
- **Encrypted in transit:** yes (TLS only; HSTS).
- **Users can request deletion:** yes. In the app: Profile → Delete account. On the web: the account-deletion page linked from the store listing.
  - Deletion erases photos, AI sessions, notes and message contents.
  - The salon keeps anonymised business records (`docs/audit/pii-map.md`).
- **Collection is required:** phone (sign-in). Optional: photos, email.
- Ads: **no**. Target audience: 18+ (adults booking their own appointments). Not designed for children.

## Store listing text

### Customer app — English
**Subtitle / short description (≤ 80):** Book your barber, try a new style on your own photo, earn rewards.

**Description:**
> Your barbershop, in your pocket.
>
> • Book in seconds — pick the service, the barber and a time that suits you. Change or cancel without calling.
> • "Same as last time" — your past cuts, clipper guards and notes are saved, so every barber knows exactly what you like.
> • AI Hair Studio — take a photo and preview styles on yourself before you sit in the chair. Suggestions are just that: suggestions you can talk through with your barber.
> • Walk in smarter — join the queue from the salon's QR code and see your place live.
> • Rewards and memberships — collect visits, unlock free services and see your balance anytime.
> • Reminders that help — a gentle nudge when it's time for your next cut, and booking updates on WhatsApp or push.
>
> Available in Arabic and English. Your photos stay private: delete them, or your whole account, anytime from your profile.

**Keywords (iOS, ≤ 100):** barber,haircut,salon,booking,men,grooming,beard,appointment,style,rewards

### Customer app — العربية
**العنوان الفرعي / الوصف القصير:** احجز حلاقك، جرّب قصة جديدة على صورتك، واكسب المكافآت.

**الوصف:**
> صالونك المفضّل في جيبك.
>
> • احجز في ثوانٍ — اختر الخدمة والحلاق والوقت المناسب لك، وعدّل أو ألغِ موعدك دون اتصال.
> • «مثل المرة السابقة» — نحفظ قصّاتك السابقة ودرجات الماكينة والملاحظات، ليعرف كل حلاق ما تفضّله تمامًا.
> • استوديو الشعر بالذكاء الاصطناعي — التقط صورة وشاهد القصّات عليك قبل أن تجلس على الكرسي. الاقتراحات مجرد اقتراحات تناقشها مع حلاقك.
> • انضم للطابور بذكاء — امسح رمز QR في الصالون وتابع دورك مباشرة.
> • مكافآت وعضويات — اجمع زياراتك، واحصل على خدمات مجانية، وتابع رصيدك في أي وقت.
> • تذكيرات مفيدة — تنبيه لطيف عند موعد قصّتك القادمة، وتحديثات الحجز عبر واتساب أو الإشعارات.
>
> متوفر بالعربية والإنجليزية. صورك خاصة بك: احذفها أو احذف حسابك بالكامل في أي وقت من ملفك الشخصي.

**الكلمات المفتاحية:** حلاق,حلاقة,صالون,حجز,رجال,لحية,موعد,قصة شعر,مكافآت,عناية

### Staff app — English
**Short description:** Your chair, your queue and your commission — for Smart Barber salon teams.

**Description:**
> Built for barbers at salons that use Smart Barber.
>
> • Today's chair — your appointments and walk-ins in one timeline, updated live.
> • Know every client — past cuts, guards, notes and photos (with the client's consent) before they sit down.
> • Run the queue — call the next client, start and finish services in a tap.
> • Stock at hand — scan a product barcode to check stock or record what you used.
> • Your earnings — clear commission statements for every period.
>
> Sign-in requires an invitation from your salon. Available in Arabic and English.

### Staff app — العربية
**الوصف القصير:** كرسيك وطابورك وعمولتك — لفرق صالونات سمارت باربر.

**الوصف:**
> مصمَّم للحلاقين في الصالونات التي تستخدم سمارت باربر.
>
> • كرسي اليوم — مواعيدك والزبائن الحاضرون في جدول واحد يتحدّث مباشرة.
> • اعرف كل زبون — القصّات السابقة والدرجات والملاحظات والصور (بموافقة الزبون) قبل أن يجلس.
> • أدر الطابور — نادِ الزبون التالي، وابدأ الخدمة وأنهِها بلمسة.
> • المخزون بين يديك — امسح باركود المنتج لمعرفة الكمية أو تسجيل ما استخدمته.
> • أرباحك — كشوف عمولة واضحة لكل فترة.
>
> يتطلب تسجيل الدخول دعوة من صالونك. متوفر بالعربية والإنجليزية.

**Support URL:** https://smartbarber.app/support · **Privacy policy:** https://smartbarber.app/privacy · **Account deletion:** https://smartbarber.app/delete-account (all three pages must be live before submission).

## Screenshots

The golden tests render every key screen in both languages and light/dark at phone size:
- `apps/customer/test/goldens/*.png` (32 images)
- `apps/staff/test/goldens/*.png` (15 images)

Use them to plan the shot list, then capture store-size images from a staging build on a simulator. Goldens use a test font, so they are not store quality.

| # | Customer (ar and en sets) | Staff |
|---|---|---|
| 1 | Home with smart rebooking card (`home_smart_*`) | Today's chair (`today_*`) |
| 2 | Choose services (`booking_services_*`) | Customer card with history (`customer_card_*`) |
| 3 | Pick a time (`booking_time_*`) | Queue board (`queue_board_*`) |
| 4 | AI Hair Studio result (`ai_studio_result_*`) | Stock check (`stock_check_*`) |
| 5 | Haircut record "same as last time" (`hair_record_*`) | Commission statement (`commission_statement_*`) |
| 6 | Rewards (`rewards_*`) | — |
| 7 | Live queue place (`queue_place_*`) | — |

Required sizes:
- iOS: 6.9" (1320×2868) and 6.5" (1284×2778). iPad is not needed (iPhone-only target).
- Play: phone 1080×1920 or larger; feature graphic 1024×500.

Upload the Arabic set to the Arabic localisation (RTL frames) and the English set to English.

## Review notes and demo accounts

Create the review salon on **production** a week before submission and keep it until approval. It must be a real salon, not staging, because reviewers use the store build.

```bash
sudo -u deploy php artisan smartbarber:demo-salon review-demo --en="Review Demo Barbers" --ar="صالون المراجعة"
```

The command prints one-time passwords for owner, manager, reception and barber.

For the customer app, set a review phone and code in the production `.env`, then run `php artisan config:cache`:
```
OTP_REVIEW_PHONE=+97450000000
OTP_REVIEW_CODE=<six random digits>
```
That phone gets that code with no SMS sent. Use a number nobody owns. Clear both values after approval; the next review gets a new code.

**Customer app — notes for the reviewer (en):**
> Sign in with phone +974 5000 0000 and code ______ (no SMS is sent to this test number).
> Choose "Review Demo Barbers" (or scan the QR in the attached image). You can book any service, cancel it, and try AI Hair Studio with any photo; generated images are previews only.
> The app has no in-app purchases; customers pay at the salon. Account deletion: Profile → Delete account.

**Customer app — background location (Phase 16, ADR-021), add to the notes (en):**
> Location is used only by the optional "Welcome me when I pass by" feature (Rewards → My digital card). The app explains it before the system prompt. With the customer's consent, the salon's branches are registered as geofences. When the customer enters one, the app tells our server, and the salon may send one short welcome within limits the salon and the platform set. The route is never tracked or stored. Turning the switch off removes the geofences at once. The demo salon has the feature turned on; set a simulated location near the demo branch to see it.

Google Play also needs the **background location declaration form**: core feature "nearby welcome from the user's own salon", with a short video of the opt-in screen → system prompt → "Allow all the time" → the alert. Apple: `NSLocationAlwaysAndWhenInUseUsageDescription` is in Info.plist; no background mode is needed because region monitoring wakes the app.

**Staff app — notes for the reviewer (en):**
> Staff accounts are created by a salon owner. Use the barber demo account: ______@review-demo.demo / password ______.
> "Today" shows the demo appointments. Barcode scanning works with any EAN-13 barcode (it shows "not found" for unknown products).

Ar versions of the notes are not required; reviewers read English.

## Store policy checklist
- [ ] Account deletion works in-app and on the web page (Apple 5.1.1(v), Google Play).
- [ ] Privacy policy URL covers photos, AI processing, WhatsApp and retention, matching `docs/audit/pii-map.md`.
- [ ] Every permission prompt fires only when its feature is used (camera on QR, Studio or capture; location only on the nearby-alerts switch), never at launch.
- [ ] AI Hair Studio wording says "preview" and "suggestion"; there is no claim of guaranteed results.
- [ ] No payments for digital goods in the app. Salon services are paid at the salon, so Apple IAP does not apply.
- [ ] Push permission is asked right after sign-in (the user has chosen to create an account), never on the first launch screen.
