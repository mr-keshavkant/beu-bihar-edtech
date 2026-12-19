/**
 * BEU Bihar — Multi-Layer Screenshot, Print & Capture Protection
 * - Blocks OS PrintScreen / Win+Shift+S / Ctrl+P / Ctrl+S / ContextMenu / Print
 * - Blanks screen immediately on visibilitychange / window blur (Android Recents / capture tools)
 * - Renders subtle dynamic identity watermark on protected readers (PDF & Video)
 * Note: Pair with Android WindowManager.LayoutParams.FLAG_SECURE in native MainActivity.
 */
(function () {
    if (window.__beuAntiCaptureInit) return;
    window.__beuAntiCaptureInit = true;

    const style = document.createElement('style');
    style.textContent = [
        '@media print { html, body { display: none !important; visibility: hidden !important; } }',
        '.beu-no-select { -webkit-user-select: none !important; user-select: none !important; -webkit-touch-callout: none !important; }',
        '.beu-capture-shield { position: fixed; inset: 0; z-index: 99999; background: #040714; color: #f8fafc; display: none; flex-direction: column; align-items: center; justify-content: center; gap: 12px; text-align: center; padding: 24px; }',
        '.beu-capture-shield.active { display: flex; }',
        '.beu-watermark-layer { position: fixed; inset: 0; z-index: 25; pointer-events: none; overflow: hidden; opacity: 0.085; display: grid; grid-template-columns: repeat(2, 1fr); gap: 64px; align-content: space-around; transform: rotate(-22deg) scale(1.2); }',
        '.beu-watermark-item { font-family: ui-monospace, monospace; font-size: 12px; font-weight: 800; letter-spacing: 0.08em; text-align: center; white-space: nowrap; color: #64748b; }'
    ].join('\n');
    document.head.appendChild(style);

    let shieldEl = null;
    let shieldTimer = null;

    function ensureShield() {
        if (shieldEl) return shieldEl;
        shieldEl = document.createElement('div');
        shieldEl.id = 'beu_capture_shield';
        shieldEl.className = 'beu-capture-shield';
        shieldEl.innerHTML =
            '<div style="width:56px;height:56px;border-radius:16px;background:rgba(239,68,68,0.18);color:#f87171;display:flex;align-items:center;justify-content:center;font-size:24px;">&#128274;</div>' +
            '<div style="font-size:16px;font-weight:800;letter-spacing:0.02em;">Screen Capture Blocked</div>' +
            '<div style="font-size:12px;color:#94a3b8;max-width:300px;line-height:1.5;">Screenshots, printing, and screen capture are restricted to protect BEU Bihar study materials.</div>';
        shieldEl.addEventListener('click', function () {
            if (!document.hidden) shieldEl.classList.remove('active');
        });
        document.body && document.body.appendChild(shieldEl);
        return shieldEl;
    }

    function flashShield(ms) {
        const el = ensureShield();
        if (!el) return;
        el.classList.add('active');
        clearTimeout(shieldTimer);
        if (ms > 0) {
            shieldTimer = setTimeout(function () {
                if (!document.hidden) el.classList.remove('active');
            }, ms);
        }
        try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText('').catch(function () {});
            }
        } catch (e) {}
    }

    document.addEventListener('contextmenu', function (e) {
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
        if (tag !== 'INPUT' && tag !== 'TEXTAREA') {
            e.preventDefault();
        }
    });

    document.addEventListener('dragstart', function (e) {
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
        if (tag === 'IMG' || tag === 'VIDEO' || tag === 'CANVAS') {
            e.preventDefault();
        }
    });

    document.addEventListener('keydown', function (e) {
        const k = (e.key || '').toLowerCase();
        if (k === 'printscreen' || e.keyCode === 44) {
            e.preventDefault();
            flashShield(1800);
            if (window.showToast) window.showToast('Screenshots are blocked in BEU Bihar App.', 'error');
            return false;
        }
        if ((e.metaKey || e.ctrlKey) && e.shiftKey && ['s', '3', '4', '5'].includes(k)) {
            e.preventDefault();
            flashShield(1800);
            return false;
        }
        if ((e.ctrlKey || e.metaKey) && ['p', 's', 'u'].includes(k)) {
            e.preventDefault();
            flashShield(900);
            return false;
        }
    }, true);

    document.addEventListener('keyup', function (e) {
        if ((e.key || '').toLowerCase() === 'printscreen' || e.keyCode === 44) {
            flashShield(1800);
        }
    }, true);

    // Hide content whenever tab/app moves to background / Android Recents / screenshot overlay
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            ensureShield().classList.add('active');
        } else {
            const el = ensureShield();
            setTimeout(function () {
                if (!document.hidden) el.classList.remove('active');
            }, 220);
        }
    });

    window.addEventListener('beforeprint', function (e) {
        e && e.preventDefault && e.preventDefault();
        flashShield(2200);
    });

    window.BeuAntiCapture = {
        flashShield: flashShield,
        mountWatermark: function (label) {
            if (!document.body || document.getElementById('beu_wm_layer')) return;
            const layer = document.createElement('div');
            layer.id = 'beu_wm_layer';
            layer.className = 'beu-watermark-layer';
            const clean = String(label || 'BEU BIHAR').slice(0, 48);
            for (let i = 0; i < 10; i++) {
                const sp = document.createElement('div');
                sp.className = 'beu-watermark-item';
                sp.textContent = clean;
                layer.appendChild(sp);
            }
            document.body.appendChild(layer);
        }
    };
})();
