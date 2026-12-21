<?php
// /portals.php — Official BEU Colleges Directory (38+ Bihar Engineering Colleges) & Important Student Portals
require_once __DIR__ . '/common/config.php';

$page_title = 'BEU Colleges & Important Portals';
require_once __DIR__ . '/common/header.php';

if (($app_vis['show_university_section'] ?? '0') !== '1' && ($app_vis['show_gov_portals'] ?? '0') !== '1') {
    echo '<div class="w-full max-w-3xl mx-auto px-4 py-12 text-center space-y-4"><div class="glass-panel-strong rounded-3xl p-8 space-y-3"><i class="fas fa-shield-alt text-3xl text-cyan-400"></i><h1 class="text-lg font-black text-white">External Portals Disabled</h1><p class="text-xs text-slate-400">External college and government portal links are currently hidden by Administrator settings (Play Store Basic Mode).</p><a href="index.php" class="inline-block btn-glow px-5 py-2.5 rounded-xl text-xs font-extrabold uppercase">Back to Study Hub</a></div></div>';
    require_once __DIR__ . '/common/bottom.php';
    exit;
}

$tab = trim($_GET['tab'] ?? 'portals');
if (!in_array($tab, ['portals', 'colleges'], true)) $tab = 'portals';

$portals = [
    ['name' => 'BEU Official Website', 'tag' => 'University', 'desc' => 'Official circulars, academic calendar, affiliation & university updates.', 'url' => 'https://beu-bih.ac.in/', 'icon' => 'fa-university', 'color' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300'],
    ['name' => 'BEU Official Results', 'tag' => 'Exam Cell', 'desc' => 'Semester marksheets, SGPA/CGPA cards & backlog scrutiny results.', 'url' => 'https://beu-bih.ac.in/result-one', 'icon' => 'fa-award', 'color' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300'],
    ['name' => 'NPTEL SWAYAM', 'tag' => 'Free MOOC', 'desc' => 'IIT/IISc video lectures, assignments & B.Tech Honours credit courses.', 'url' => 'https://nptel.ac.in/', 'icon' => 'fa-chalkboard-teacher', 'color' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300'],
    ['name' => 'Spoken Tutorial IITB', 'tag' => 'Skill Lab', 'desc' => 'Free C, C++, Python, Java, Linux & AutoCAD certification labs.', 'url' => 'https://spoken-tutorial.org/', 'icon' => 'fa-laptop-code', 'color' => 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300'],
    ['name' => 'AICTE Internship Portal', 'tag' => 'Internships', 'desc' => 'Mandatory B.Tech 4-week / 6-week Govt & industry internships.', 'url' => 'https://internship.aicte-india.org/', 'icon' => 'fa-briefcase', 'color' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300'],
    ['name' => 'NSP Scholarship', 'tag' => 'Central Govt', 'desc' => 'National Scholarship Portal for Pragati, Saksham & Minority schemes.', 'url' => 'https://scholarships.gov.in/', 'icon' => 'fa-graduation-cap', 'color' => 'bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300'],
    ['name' => 'National Digital Library (NDLI)', 'tag' => 'E-Books', 'desc' => 'IIT Kharagpur free textbooks, IEEE papers & lecture archives.', 'url' => 'https://ndl.iitkgp.ac.in/', 'icon' => 'fa-book-reader', 'color' => 'bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-300'],
    ['name' => 'Bihar Post Matric (PMS)', 'tag' => 'State Govt', 'desc' => 'Bihar State BC/EBC/SC/ST Post Matric Scholarship & Student Credit Card.', 'url' => 'https://pmsonline.bihar.gov.in/', 'icon' => 'fa-landmark', 'color' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300'],
    ['name' => 'Bihar Student Credit Card', 'tag' => '7 Nischay', 'desc' => 'MNSSBY Bihar Govt ₹4 Lakh educational loan portal for B.Tech students.', 'url' => 'https://www.7nishchay-yuvaupmission.bihar.gov.in/', 'icon' => 'fa-credit-card', 'color' => 'bg-cyan-100 text-cyan-700 dark:bg-cyan-500/20 dark:text-cyan-300'],
];

$colleges = [
    ['code' => '101', 'name' => 'Muzaffarpur Institute of Technology (MIT)', 'city' => 'Muzaffarpur', 'url' => 'https://mitmuzaffarpur.org/'],
    ['code' => '102', 'name' => 'Bhagalpur College of Engineering (BCE)', 'city' => 'Bhagalpur', 'url' => 'https://bcebhagalpur.ac.in/'],
    ['code' => '103', 'name' => 'Gaya College of Engineering (GCE)', 'city' => 'Gaya', 'url' => 'https://www.gcegaya.ac.in/'],
    ['code' => '104', 'name' => 'Darbhanga College of Engineering (DCE)', 'city' => 'Darbhanga', 'url' => 'https://www.dce-darbhanga.org/'],
    ['code' => '105', 'name' => 'Nalanda College of Engineering (NCE)', 'city' => 'Chandi, Nalanda', 'url' => 'https://ncechandi.ac.in/'],
    ['code' => '106', 'name' => 'Motihari College of Engineering (MCE)', 'city' => 'Motihari', 'url' => 'https://www.mcemotihari.ac.in/'],
    ['code' => '107', 'name' => 'Loknayak Jai Prakash Institute of Technology (LNJPIT)', 'city' => 'Chapra', 'url' => 'https://lnjpitchapra.in/'],
    ['code' => '108', 'name' => 'Bakhtiyarpur College of Engineering (BCE)', 'city' => 'Bakhtiyarpur, Patna', 'url' => 'https://bcebakhtiyarpur.ac.in/'],
    ['code' => '109', 'name' => 'Sitamarhi Institute of Technology (SIT)', 'city' => 'Sitamarhi', 'url' => 'https://sitsitamarhi.ac.in/'],
    ['code' => '110', 'name' => 'B.P. Mandal College of Engineering (BPMCE)', 'city' => 'Madhepura', 'url' => 'https://www.bpmcemadhepura.org/'],
    ['code' => '111', 'name' => 'Katihar Engineering College (KEC)', 'city' => 'Katihar', 'url' => 'https://keck.ac.in/'],
    ['code' => '112', 'name' => 'Saharsa College of Engineering (SCE)', 'city' => 'Saharsa', 'url' => 'https://scesaharsa.ac.in/'],
    ['code' => '113', 'name' => 'Supaul College of Engineering (SCE)', 'city' => 'Supaul', 'url' => 'https://scesupaul.org/'],
    ['code' => '114', 'name' => 'Purnea College of Engineering (PCE)', 'city' => 'Purnea', 'url' => 'https://pcepurnia.org/'],
    ['code' => '115', 'name' => 'Shershah Engineering College (SEC)', 'city' => 'Sasaram, Rohtas', 'url' => 'https://shershahengg.ac.in/'],
    ['code' => '116', 'name' => 'Rashtrakavi Ramdhari Singh Dinkar College of Engg (RRSDCE)', 'city' => 'Begusarai', 'url' => 'https://rrsdcebegusarai.ac.in/'],
    ['code' => '117', 'name' => 'Govt Engineering College (GEC) Vaishali', 'city' => 'Vaishali', 'url' => 'https://gecvaishali.ac.in/'],
    ['code' => '118', 'name' => 'Govt Engineering College (GEC) Jamui', 'city' => 'Jamui', 'url' => 'https://gecjamui.org/'],
    ['code' => '119', 'name' => 'Govt Engineering College (GEC) Banka', 'city' => 'Banka', 'url' => 'https://gecbanka.org/'],
    ['code' => '120', 'name' => 'Govt Engineering College (GEC) Nawada', 'city' => 'Nawada', 'url' => 'https://gecnawada.org/'],
    ['code' => '121', 'name' => 'Govt Engineering College (GEC) Kishanganj', 'city' => 'Kishanganj', 'url' => 'https://geckishanganj.org/'],
    ['code' => '122', 'name' => 'Govt Engineering College (GEC) Araria', 'city' => 'Araria', 'url' => 'https://gecararia.org/'],
    ['code' => '123', 'name' => 'Govt Engineering College (GEC) Munger', 'city' => 'Munger', 'url' => 'https://gecmunger.org/'],
    ['code' => '124', 'name' => 'Govt Engineering College (GEC) Sheohar', 'city' => 'Sheohar', 'url' => 'https://gecsheohar.ac.in/'],
    ['code' => '125', 'name' => 'Govt Engineering College (GEC) West Champaran', 'city' => 'Bettiah', 'url' => 'https://gecwc.ac.in/'],
    ['code' => '126', 'name' => 'Govt Engineering College (GEC) Aurangabad', 'city' => 'Aurangabad', 'url' => 'https://gecaurangabad.ac.in/'],
    ['code' => '127', 'name' => 'Govt Engineering College (GEC) Kaimur', 'city' => 'Bhabua, Kaimur', 'url' => 'https://geckaimur.org/'],
    ['code' => '128', 'name' => 'Govt Engineering College (GEC) Gopalganj', 'city' => 'Gopalganj', 'url' => 'https://gecgopalganj.org/'],
    ['code' => '129', 'name' => 'Govt Engineering College (GEC) Siwan', 'city' => 'Siwan', 'url' => 'https://gecsiwan.org/'],
    ['code' => '130', 'name' => 'Govt Engineering College (GEC) Madhubani', 'city' => 'Madhubani', 'url' => 'https://gecmadhubani.ac.in/'],
    ['code' => '131', 'name' => 'Govt Engineering College (GEC) Arwal', 'city' => 'Arwal', 'url' => 'https://gecarwal.ac.in/'],
    ['code' => '132', 'name' => 'Govt Engineering College (GEC) Jehanabad', 'city' => 'Jehanabad', 'url' => 'https://gecjehanabad.ac.in/'],
    ['code' => '133', 'name' => 'Govt Engineering College (GEC) Khagaria', 'city' => 'Khagaria', 'url' => 'https://geckhagaria.org.in/'],
    ['code' => '134', 'name' => 'Govt Engineering College (GEC) Buxar', 'city' => 'Buxar', 'url' => 'https://gecbuxar.ac.in/'],
    ['code' => '135', 'name' => 'Govt Engineering College (GEC) Bhojpur', 'city' => 'Ara, Bhojpur', 'url' => 'https://gecbhojpur.ac.in/'],
    ['code' => '136', 'name' => 'Govt Engineering College (GEC) Sheikhpura', 'city' => 'Sheikhpura', 'url' => 'https://gecsheikhpura.org.in/'],
    ['code' => '137', 'name' => 'Govt Engineering College (GEC) Lakhisarai', 'city' => 'Lakhisarai', 'url' => 'https://geclakhisarai.ac.in/'],
    ['code' => '138', 'name' => 'Govt Engineering College (GEC) Samastipur', 'city' => 'Samastipur', 'url' => 'https://gecsamastipur.ac.in/'],
];
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-28 space-y-5 min-w-0">

    <div class="glass-panel-strong rounded-3xl p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="px-3 py-1 rounded-full glass-pill text-[10px] font-extrabold uppercase tracking-wider text-indigo-600 dark:text-cyan-300 inline-block mb-1.5">
                    Bihar Engineering University &bull; Official Ecosystem
                </span>
                <h1 class="text-xl sm:text-2xl font-black text-white">BEU 38+ Colleges &amp; Student Portals</h1>
                <p class="text-xs text-slate-400 mt-1">Direct verified portals for Scholarships, NPTEL, Internships, NDLI &amp; all Bihar Govt Engineering Colleges.</p>
            </div>
            <div class="flex gap-2 shrink-0">
                <a href="?tab=portals" class="px-4 py-2.5 rounded-2xl text-xs font-extrabold <?php echo $tab === 'portals' ? 'btn-glow' : 'glass-pill text-slate-300'; ?>">Important Portals</a>
                <a href="?tab=colleges" class="px-4 py-2.5 rounded-2xl text-xs font-extrabold <?php echo $tab === 'colleges' ? 'btn-glow' : 'glass-pill text-slate-300'; ?>">38+ Colleges</a>
            </div>
        </div>
    </div>

    <?php if ($tab === 'portals'): ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($portals as $p): ?>
            <a href="<?php echo htmlspecialchars($p['url']); ?>" target="_blank" rel="noopener noreferrer"
               class="glass-panel rounded-3xl p-5 flex flex-col justify-between gap-4 hover:border-indigo-400/50 transition">
                <div class="flex items-start gap-3.5">
                    <div class="w-12 h-12 rounded-2xl <?php echo $p['color']; ?> flex items-center justify-center text-xl shrink-0">
                        <i class="fas <?php echo $p['icon']; ?>"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="text-[10px] font-black uppercase tracking-wider text-cyan-400"><?php echo htmlspecialchars($p['tag']); ?></span>
                        <h2 class="text-sm sm:text-base font-extrabold text-white mt-0.5"><?php echo htmlspecialchars($p['name']); ?></h2>
                        <p class="text-xs text-slate-400 mt-1 leading-relaxed"><?php echo htmlspecialchars($p['desc']); ?></p>
                    </div>
                </div>
                <div class="flex items-center justify-between pt-3 border-t border-white/10 text-xs font-extrabold text-indigo-600 dark:text-cyan-300">
                    <span>Open Official Portal</span>
                    <i class="fas fa-external-link-alt"></i>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-300">Affiliated Govt Engineering Colleges (<?php echo count($colleges); ?>)</h2>
            <input type="search" id="col_search" oninput="filterBeuColleges()" placeholder="Search college or district (MIT, Gaya, Patna, Chapra)..." class="w-full sm:w-80 glass-input rounded-xl px-3.5 py-2.5 text-xs font-bold">
        </div>
        <div id="col_grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <?php foreach ($colleges as $col): ?>
                <a href="<?php echo htmlspecialchars($col['url']); ?>" target="_blank" rel="noopener noreferrer"
                   data-q="<?php echo htmlspecialchars(strtolower($col['name'] . ' ' . $col['city'] . ' ' . $col['code'])); ?>"
                   class="col-card glass-panel rounded-2xl p-4 flex items-center justify-between gap-3 hover:border-indigo-400/50 transition">
                    <div class="min-w-0">
                        <span class="text-[10px] font-black uppercase text-indigo-600 dark:text-cyan-300">Code <?php echo htmlspecialchars($col['code']); ?> &bull; <?php echo htmlspecialchars($col['city']); ?></span>
                        <h3 class="text-xs sm:text-sm font-extrabold text-white mt-0.5 line-clamp-2"><?php echo htmlspecialchars($col['name']); ?></h3>
                    </div>
                    <i class="fas fa-external-link-alt text-slate-400 text-xs shrink-0"></i>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <script>
    function filterBeuColleges() {
        const q = (document.getElementById('col_search')?.value || '').trim().toLowerCase();
        document.querySelectorAll('.col-card').forEach(el => {
            el.style.display = (!q || (el.dataset.q || '').includes(q)) ? '' : 'none';
        });
    }
    </script>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
