<?php
// /results.php
require_once __DIR__ . '/common/header.php';
?>

<div id="results_checker_container" class="pb-24">
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-[#0284C7] to-indigo-700 p-5 text-white">
        <h1 class="text-base font-black uppercase tracking-wider flex items-center">
            <i class="fas fa-poll mr-2 text-yellow-300"></i> BEU Results &amp; Academic Tools
        </h1>
        <p class="text-[10px] text-sky-100 uppercase tracking-widest mt-1">Official Bihar Engineering University Portal, SGPA &amp; 75% Attendance</p>
    </div>

    <div class="p-4 space-y-5">
        <!-- Official BEU Portals -->
        <div class="bg-white border border-slate-100 shadow-sm rounded-2xl p-4 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <div>
                    <span class="text-[9px] font-black uppercase tracking-widest text-indigo-600">Official University Links</span>
                    <h2 class="text-sm font-black text-slate-900">Check Official BEU Patna Result</h2>
                </div>
                <i class="fas fa-university text-indigo-500 text-lg"></i>
            </div>

            <p class="text-xs text-slate-500 leading-relaxed">
                Enter your 11-digit Registration Number directly on the official Bihar Engineering University examination portal:
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <a href="https://results.beup.ac.in/" target="_blank" rel="noopener" class="flex items-center justify-between p-3.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm transition">
                    <span><i class="fas fa-external-link-alt mr-1.5"></i> BEU Result Portal</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
                <a href="https://beu-bih.ac.in/" target="_blank" rel="noopener" class="flex items-center justify-between p-3.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm transition">
                    <span><i class="fas fa-globe mr-1.5"></i> BEU Official Website</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <!-- BEU SGPA / CGPA Calculator -->
        <div id="sgpa_calculator" class="bg-white border border-slate-100 shadow-sm rounded-2xl p-4 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <div>
                    <span class="text-[9px] font-black uppercase tracking-widest text-emerald-600">BEU 10-Point Grading</span>
                    <h2 class="text-sm font-black text-slate-900">SGPA &amp; Percentage Calculator</h2>
                </div>
                <button type="button" onclick="addSubjectRow()" class="px-3 py-1.5 bg-indigo-50 text-indigo-700 rounded-lg text-[10px] font-black uppercase hover:bg-indigo-100">
                    + Add Subject
                </button>
            </div>

            <div id="sgpa_rows" class="space-y-2.5"></div>

            <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl p-3.5">
                <div>
                    <span class="block text-[9px] font-black uppercase tracking-widest text-slate-400">Calculated SGPA</span>
                    <span id="sgpa_value" class="text-2xl font-black text-indigo-600">0.00</span>
                </div>
                <div class="text-right">
                    <span class="block text-[9px] font-black uppercase tracking-widest text-slate-400">BEU Eq. Percentage</span>
                    <span id="sgpa_percent" class="text-sm font-black text-slate-800">0.0%</span>
                </div>
            </div>
            <p class="text-[10px] text-slate-400">Formula: SGPA = &Sigma;(Credits &times; Grade Point) / &Sigma;Credits &bull; Approx % = (SGPA - 0.75) &times; 10</p>
        </div>

        <!-- BEU 75% Mandatory Attendance Calculator -->
        <div class="bg-white border border-slate-100 shadow-sm rounded-2xl p-4 space-y-3.5">
            <div class="border-b border-slate-100 pb-2.5">
                <span class="text-[9px] font-black uppercase tracking-widest text-amber-600">BEU Exam Eligibility</span>
                <h2 class="text-sm font-black text-slate-900">75% Attendance Tracker</h2>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Classes Attended</label>
                    <input type="number" id="att_present" value="30" min="0" oninput="calcAttendance()" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Total Classes Held</label>
                    <input type="number" id="att_total" value="45" min="1" oninput="calcAttendance()" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-bold">
                </div>
            </div>

            <div id="att_result" class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700"></div>
        </div>
    </div>
</div>

<script>
const gradeMap = [
    { label: 'O / A+ (10)', val: 10 },
    { label: 'A (9)', val: 9 },
    { label: 'B (8)', val: 8 },
    { label: 'C (7)', val: 7 },
    { label: 'D (6)', val: 6 },
    { label: 'P (5)', val: 5 },
    { label: 'F (0)', val: 0 }
];

function addSubjectRow(defaultCredit = 4, defaultGrade = 9) {
    const container = document.getElementById('sgpa_rows');
    const idx = container.children.length + 1;
    const row = document.createElement('div');
    row.className = 'grid grid-cols-12 gap-2 items-center';
    row.innerHTML = `
        <input type="text" value="Subject ${idx}" class="col-span-5 bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-xs font-bold" aria-label="Subject name">
        <select onchange="calcSGPA()" class="sgpa-credit col-span-3 bg-slate-50 border border-slate-200 rounded-xl px-2 py-2 text-xs font-bold">
            ${[1,2,3,4,5,6].map(c => `<option value="${c}" ${c===defaultCredit?'selected':''}>${c} Cr</option>`).join('')}
        </select>
        <select onchange="calcSGPA()" class="sgpa-grade col-span-3 bg-slate-50 border border-slate-200 rounded-xl px-2 py-2 text-xs font-bold">
            ${gradeMap.map(g => `<option value="${g.val}" ${g.val===defaultGrade?'selected':''}>${g.label}</option>`).join('')}
        </select>
        <button type="button" onclick="this.parentElement.remove(); calcSGPA();" class="col-span-1 text-red-500 hover:text-red-700 text-xs"><i class="fas fa-trash"></i></button>
    `;
    container.appendChild(row);
    calcSGPA();
}

function calcSGPA() {
    const credits = document.querySelectorAll('.sgpa-credit');
    const grades = document.querySelectorAll('.sgpa-grade');
    let totCr = 0, totPts = 0;
    for (let i = 0; i < credits.length; i++) {
        const cr = parseFloat(credits[i].value) || 0;
        const gr = parseFloat(grades[i].value) || 0;
        totCr += cr;
        totPts += cr * gr;
    }
    const sgpa = totCr > 0 ? (totPts / totCr) : 0;
    const pct = sgpa > 0.75 ? ((sgpa - 0.75) * 10) : (sgpa * 9.5);
    document.getElementById('sgpa_value').textContent = sgpa.toFixed(2);
    document.getElementById('sgpa_percent').textContent = Math.max(0, pct).toFixed(1) + '%';
}

function calcAttendance() {
    const p = parseInt(document.getElementById('att_present').value) || 0;
    const t = parseInt(document.getElementById('att_total').value) || 0;
    const box = document.getElementById('att_result');
    if (t <= 0 || p > t) {
        box.className = 'p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs font-bold text-red-700';
        box.textContent = 'Enter valid attendance numbers (Attended <= Total).';
        return;
    }
    const pct = (p / t) * 100;
    if (pct >= 75) {
        const bunkable = Math.floor((p - 0.75 * t) / 0.75);
        box.className = 'p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-800';
        box.textContent = `Current: ${pct.toFixed(1)}% (Eligible). You can miss up to ${bunkable} more class(es) and still stay at 75%.`;
    } else {
        const needed = Math.ceil((0.75 * t - p) / 0.25);
        box.className = 'p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs font-bold text-amber-900';
        box.textContent = `Current: ${pct.toFixed(1)}% (Short). Attend ${needed} consecutive class(es) to reach 75%.`;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    for (let i = 0; i < 5; i++) addSubjectRow(4, 9);
    calcAttendance();
});
</script>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
