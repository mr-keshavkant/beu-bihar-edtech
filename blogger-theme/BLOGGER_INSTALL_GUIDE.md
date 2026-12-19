# BEU Bihar (`www.beubihar.org.in`) — Mobile/Tablet Responsive + Full Layout Blogger Theme

## 1. Upload Theme to Blogger
1. Open [Blogger Dashboard](https://www.blogger.com/) → select **BEU BIHAR** (`www.beubihar.org.in`).
2. Go to **Theme** → click **⌄** next to **CUSTOMIZE** → **Restore** → **Upload** → select `blogger-theme/beu-bihar-blogger-theme.xml` (or **Edit HTML** → `Ctrl+A` → paste XML → **Save**).
3. Under **Mobile Settings** (`⌄`), choose **Desktop** so mobile phones and tablets render the responsive Glassmorphism layout cleanly.

## 2. Full Site Customization in Blogger Dashboard → Layout (17 Sections / 24 Gadgets!)
* **`Site App Redirect, Community & Popup Settings` (`HTML10`):** Configure `appUrl` (`https://beu-bihar-app.vercel.app`), `downloadUrl`, `playStoreUrl`, `testingOptInUrl`, `testerGroupUrl`, `chatUrl`, `libraryUrl`, `telegramUrl`, `whatsappUrl`, `upiId`, `popupEnabled`, `popupDelayMs`, `popupCooldownDays`, `popupTitle`, `popupDesc`, `popupCtaText` (`Open in App`), and `popupBrowserText` (`Continue in Browser`).
* **`Top Announcement Strip` (`HTML1`):** Edit top promo notice bar & link.
* **`Header1`, `LinkList1` & `HTML13` (`Main Top Navigation`):** Edit Logo image, Site Title, Subtitle, Top Menu links & chips (`Default Top Menu Chips`).
* **`Mobile Drawer CTA & Links` (`HTML2`):** Edit mobile menu call-to-action card.
* **`Homepage Hero Banner` (`HTML3`), `BEU Branches & Live Hub` (`HTML4`), & `Live BEU App Courses Strip` (`HTML14`):** Edit headline, buttons, branch tiles, live university cards, and auto-synced Vercel App course cards.
* **`Top Banner / AdSense Slot` (`HTML5`), `Below Posts / AdSense / App Banner` (`HTML7`), `Sidebar AdSense` (`HTML9`), `Bottom Leaderboard` (`HTML11`), & `BEU SEO Directory` (`HTML15`):** Paste AdSense, promo banners, or edit quick branch/semester links anywhere without coding.
* **`Category Chips Bar` (`HTML6`):** Customize quick horizontal category links (`/search/label/...`).
* **`Sidebar` (`BlogSearch1`, `HTML8` App Card, `PopularPosts1`, `Label1`, `HTML9`):** Manage Search, App Promo card, Trending PYQs, and Category directory.
* **`Footer` (`LinkList2`, `LinkList3`, `LinkList4`, `HTML12`):** Customize all 3 footer columns & copyright text.
* **Theme → Customize:** Customize Brand Colors (`bgDark`, `accentCyan`, `accentIndigo`, `accentViolet`), Fonts, Container Width, and Card Radius visually.

## 3. Built-In EdTech & SEO Features
* **Mobile & Tablet Responsive:** Clean hamburger slide-out drawer on `<768px`, single-column card layout on phones, 2-column grid on tablets/desktops, overflowing tables/images/iframes inside old posts clamped cleanly (`max-width: 100%`).
* **Seamless Context Deep-Link Funnel + Smooth Transition Splash:** Clicking any topic CTA, course card, or **"Open in App"** launches the matching BEU App destination (`/watch.php`, `/organizers.php`, `/notes.php`, `/syllabus.php`, `/course.php?search=...`) with a matching frosted-glass transition splash — after Google/OTP/Password login, the student lands directly on that exact resource.
* **"Open in App" vs "Continue in Browser" Prompt (`HTML10`):** Appears smoothly once per configurable cooldown (`popupCooldownDays`) with deep-linked app launch or clean browser continuation.
* **EdTech Study Toolbar & Live BEU Tools Hub:**
  * **34-Branch Official Syllabus PDFs (2018-2030):** Inline Google Drive PDF viewer + 6-branch unit-wise syllabus.
  * **6 BEU/Beuzone Calculators:** CGPA→% `(CGPA - 0.75) × 10`, Sem 1-8 weighted CGPA, Subject SGPA, Target CGPA planner, 75% Attendance tracker, and Google Drive Direct Link tool.
  * **Auto-Refreshing BEU Live Hub + Library Sync:** Fetches live BEU Patna notices, 2026 Holidays calendar, published results, featured courses, live Admin announcements, Play Store URL, and latest PYQ/Organizer PDFs from `<appUrl>/api/public_beu_hub.php` plus a dedicated **PYQ & Library Hub** modal (`openToolsModal('library')`) and **BEU Connect Chat** deep links (`/chat.php`).
  * **Reading Progress Bar, Auto Table of Contents, WhatsApp & Telegram Share/Join buttons, Font Resizer (`A-`/`A+`), `Save PDF`, and Saved PYQs Bookmark Drawer.**
* **Technical SEO:** Dynamic canonical & robots directives (`noindex,follow` only on search `?q=`), OpenGraph + Twitter Large Image cards, and JSON-LD Schema (`EducationalOrganization`, `WebSite`, `BlogPosting`, `BreadcrumbList`).
