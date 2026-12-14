# BEU Bihar (`www.beubihar.org.in`) — Mobile/Tablet Responsive + Full Layout Blogger Theme

## 1. Upload Theme to Blogger
1. Open [Blogger Dashboard](https://www.blogger.com/) → select **BEU BIHAR** (`www.beubihar.org.in`).
2. Go to **Theme** → click **⌄** next to **CUSTOMIZE** → **Restore** → **Upload** → select `blogger-theme/beu-bihar-blogger-theme.xml` (or **Edit HTML** → `Ctrl+A` → paste XML → **Save**).
3. Under **Mobile Settings** (`⌄`), choose **Desktop** so mobile phones and tablets render the responsive Glassmorphism layout cleanly.

## 2. Full Site Customization in Blogger Dashboard → Layout (15 Sections / 21 Gadgets!)
* **`Site App Redirect, Community & Popup Settings` (`HTML10`):** Configure `appUrl`, `downloadUrl`, `telegramUrl`, `whatsappUrl`, `upiId`, `popupEnabled`, `popupDelayMs`, `popupCooldownDays` (7 days default — shows once, never annoying!), `popupTitle`, `popupDesc`, and `popupCtaText`.
* **`Top Announcement Strip` (`HTML1`):** Edit top promo notice bar & link.
* **`Header1` & `LinkList1` (`Main Top Navigation`):** Edit Logo image, Site Title, Subtitle, and Top/Mobile Drawer navigation links.
* **`Mobile Drawer CTA & Links` (`HTML2`):** Edit mobile menu call-to-action card.
* **`Homepage Hero Banner` (`HTML3`) & `BEU 6 Branches Hub` (`HTML4`):** Edit headline, buttons, and branch tiles (`CSE`, `CE`, `ME`, `EE`, `ECE`, `AI/ML`).
* **`Top Banner / AdSense Slot` (`HTML5`), `Below Posts / AdSense / App Banner` (`HTML7`), `Sidebar AdSense` (`HTML9`), `Bottom Leaderboard` (`HTML11`):** Paste AdSense or promo banners anywhere without coding.
* **`Category Chips Bar` (`HTML6`):** Customize quick horizontal category links (`/search/label/...`).
* **`Sidebar` (`BlogSearch1`, `HTML8` App Card, `PopularPosts1`, `Label1`, `HTML9`):** Manage Search, App Promo card, Trending PYQs, and Category directory.
* **`Footer` (`LinkList2`, `LinkList3`, `LinkList4`, `HTML12`):** Customize all 3 footer columns & copyright text.
* **Theme → Customize:** Customize Brand Colors (`bgDark`, `accentCyan`, `accentIndigo`, `accentViolet`), Fonts, Container Width, and Card Radius visually.

## 3. Built-In EdTech & SEO Features
* **Mobile & Tablet Responsive:** Clean hamburger slide-out drawer on `<768px`, single-column card layout on phones, 2-column grid on tablets/desktops, overflowing tables/images/iframes inside old posts clamped cleanly (`max-width: 100%`).
* **One-Time First-Visit App Popup + Smart Redirects (`?app=courses|login|signup|buy|watch|syllabus`):** Invites new visitors once (cooldown stored in `localStorage`) and redirects cleanly to your configured `appUrl` in `HTML10` (e.g., your ClawCloud Run URL or `https://app.beubihar.org.in`).
* **EdTech Study Toolbar & Live BEU Tools Hub:**
  * **34-Branch Official Syllabus PDFs (2018-2030):** Inline Google Drive PDF viewer + 6-branch unit-wise syllabus.
  * **6 BEU/Beuzone Calculators:** CGPA→% `(CGPA - 0.75) × 10`, Sem 1-8 weighted CGPA, Subject SGPA, Target CGPA planner, 75% Attendance tracker, and Google Drive Direct Link tool.
  * **Auto-Refreshing BEU Live Hub:** Fetches live BEU Patna notices, 2026 Holidays calendar, published results, featured courses & community links from `<appUrl>/api/public_beu_hub.php`.
  * **Reading Progress Bar, Auto Table of Contents, WhatsApp & Telegram Share/Join buttons, Font Resizer (`A-`/`A+`), `Save PDF`, and Saved PYQs Bookmark Drawer.**
* **Technical SEO:** Dynamic canonical & robots directives (`noindex,follow` only on search `?q=`), OpenGraph + Twitter Large Image cards, and JSON-LD Schema (`EducationalOrganization`, `WebSite`, `BlogPosting`).
