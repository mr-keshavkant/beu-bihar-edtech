# BEU Bihar — Play Store & Production Deployment Guide

## 1. Two-Part Architecture
- **Admin Studio (`/admin/`)**: Upload courses, chapters, MP4/Drive videos, bulk multi-PDF notes, bulk MCQ quizzes, assignments, banners, notices, approve UPI orders, and enroll students manually.
- **Student & Guest App (`/index.php`)**: Guests can freely browse courses, syllabus, verified notes, results, notices, and **Free Demo** lectures/PDFs before creating an account.

## 2. Hosting Your PHP Backend (Required Before Play Store Build)
An Android app on the Play Store cannot use `localhost`—your PHP backend must run on a live **HTTPS** server:
- **Shared PHP Hosting (Hostinger / Bluehost / cPanel)** or **VPS / Railway / Render**:
  - Upload all files (except `beubihar.db.malformed.bak`, `beubihar.db.corrupt`, `bin/`, `android-wrapper/`).
  - For higher scale on MySQL, set `DB_TYPE=mysql`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, then visit `https://yourdomain.com/install.php` and `https://yourdomain.com/db_update.php` once.
  - **Important**: Delete or password-protect `install.php` after initial setup in production, and change the default admin password in **Admin Studio -> App & Payment Settings**!

## 3. Payments & Google Play Billing Policy (Crucial!)
1. **On Web / Direct APK**:
   - In **Admin Studio -> Settings**, select **Live / Test Razorpay Gateway** (enter your `rzp_live_...` Key ID & Secret) OR **Direct UPI QR + UTR Approval** (enter your UPI ID like `yourname@okaxis`).
2. **On Google Play Store**:
   - Google Play's **Payments Policy** requires **Google Play Billing Library v8+** for digital courses sold inside an app distributed via Play Store (unless enrolled in Google Play's Alternative Billing program).
   - Server verification endpoint is ready at `/api/verify_play_purchase.php` (`play_purchases` table). When building with Capacitor, add `@capgo/native-purchases` or `cordova-plugin-purchase` and POST the Play purchase token to `/api/verify_play_purchase.php`, OR keep the Play Store app as a free companion/reader app if enrollments happen externally per Google Play Reader/External rules.

## 4. Build the Android `.aab` for Google Play Store
1. Install **Android Studio** & **JDK 17+** on Windows.
2. Run our automated script inside `android-wrapper/`:
   ```powershell
   cd android-wrapper
   .\setup-android.ps1 -LiveUrl "https://yourdomain.com"
   ```
3. In Android Studio (`npx cap open android`):
   - Verify `compileSdkVersion = 36` and `targetSdkVersion = 36` in `android/variables.gradle`.
   - Use **Build -> Generate Signed Bundle / APK -> Android App Bundle (.aab)** and save your `.jks` keystore safely!

## 5. Google Play Console Checklist (Mandatory)
- **Privacy Policy URL**: `https://yourdomain.com/privacy.php`
- **Account Deletion URL (Data Safety)**: `https://yourdomain.com/delete_account.php`
- **App Icon**: `assets/icon-512.png` (512x512) + adaptive icon in Android Studio
- **Screenshots**: Phone screenshots (`assets/screenshot_mobile.png`) & Feature Graphic (1024x500)
- **Test Credentials for Play Review**: Provide a demo student account in Play Console -> App Access so Google reviewers can test logged-in courses without paying.
