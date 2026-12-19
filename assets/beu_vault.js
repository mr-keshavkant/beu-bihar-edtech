/**
 * /assets/beu_vault.js — BEU Secure Encrypted Offline Vault Engine (AES-256-GCM + IndexedDB)
 * Keeps downloaded courses, MP4 lectures, and PDFs strictly encrypted inside the app sandbox.
 * Files never touch public phone storage / Downloads and cannot be extracted as usable media.
 */
(function (global) {
    'use strict';

    const DB_NAME = 'BEU_SECURE_VAULT_DB_V1';
    const DB_VERSION = 1;
    const STORE_ITEMS = 'items';
    const STORE_KEYS = 'keys';

    function isSupported() {
        return !!(global.indexedDB && global.crypto && global.crypto.subtle && global.URL && global.URL.createObjectURL);
    }

    function openDb() {
        return new Promise((resolve, reject) => {
            if (!global.indexedDB) {
                reject(new Error('IndexedDB unavailable on this device.'));
                return;
            }
            const req = global.indexedDB.open(DB_NAME, DB_VERSION);
            req.onupgradeneeded = function (e) {
                const db = e.target.result;
                if (!db.objectStoreNames.contains(STORE_ITEMS)) {
                    const st = db.createObjectStore(STORE_ITEMS, { keyPath: 'id' });
                    st.createIndex('owner_id', 'owner_id', { unique: false });
                    st.createIndex('kind', 'kind', { unique: false });
                }
                if (!db.objectStoreNames.contains(STORE_KEYS)) {
                    db.createObjectStore(STORE_KEYS, { keyPath: 'id' });
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error || new Error('Failed to open secure vault.'));
        });
    }

    function txReq(req) {
        return new Promise((resolve, reject) => {
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error || new Error('Vault transaction error.'));
        });
    }

    async function getOrCreateAccountKey(ownerId) {
        if (!global.crypto || !global.crypto.subtle) {
            throw new Error('Secure WebCrypto requires HTTPS or localhost.');
        }
        const keyId = 'vault_aes256_u' + String(ownerId || 0);
        const db = await openDb();
        try {
            const tx = db.transaction(STORE_KEYS, 'readonly');
            const existing = await txReq(tx.objectStore(STORE_KEYS).get(keyId));
            if (existing && existing.key) {
                return existing.key;
            }
        } catch (e) {}

        // Generate non-extractable AES-256-GCM key bound to browser sandbox
        const cryptoKey = await global.crypto.subtle.generateKey(
            { name: 'AES-GCM', length: 256 },
            false,
            ['encrypt', 'decrypt']
        );
        const txW = db.transaction(STORE_KEYS, 'readwrite');
        await txReq(txW.objectStore(STORE_KEYS).put({
            id: keyId,
            key: cryptoKey,
            created_at: Date.now()
        }));
        return cryptoKey;
    }

    async function fetchBufferWithProgress(url, onProgress) {
        // Use chunked range streaming when endpoint supports &meta=1 or for large Vercel streams
        if (url.indexOf('pdf_stream.php') !== -1) {
            try {
                const sep = url.indexOf('?') !== -1 ? '&' : '?';
                const metaRes = await fetch(url + sep + 'meta=1', { credentials: 'same-origin' });
                if (metaRes.ok) {
                    const meta = await metaRes.json();
                    if (meta && meta.ok && Number(meta.length) > 2500000) {
                        const total = Number(meta.length);
                        const CHUNK = 1500000; // 1.5MB safely under Vercel 4.5MB limit
                        const merged = new Uint8Array(total);
                        let offset = 0;
                        while (offset < total) {
                            const end = Math.min(total - 1, offset + CHUNK - 1);
                            const cr = await fetch(url + sep + 'r=' + offset + '-' + end, { credentials: 'same-origin' });
                            if (!cr.ok) throw new Error('Chunk fetch HTTP ' + cr.status);
                            const part = new Uint8Array(await cr.arrayBuffer());
                            merged.set(part, offset);
                            offset += part.byteLength;
                            if (part.byteLength === 0) break;
                            if (onProgress) onProgress(Math.min(99, Math.round((offset / total) * 100)), offset, total);
                        }
                        if (onProgress) onProgress(100, merged.byteLength, total);
                        return { buffer: merged.buffer, contentType: 'application/pdf' };
                    }
                }
            } catch (e) {}
        }

        const res = await fetch(url, { credentials: 'same-origin' });
        if (!res.ok) {
            throw new Error('Server returned HTTP ' + res.status);
        }
        const ctype = (res.headers.get('content-type') || '').toLowerCase();
        if (ctype.includes('text/html')) {
            throw new Error('Source returned an HTML page instead of direct media.');
        }
        const total = parseInt(res.headers.get('content-length') || '0', 10) || 0;
        if (!res.body || !res.body.getReader) {
            const buf = await res.arrayBuffer();
            if (onProgress) onProgress(100, buf.byteLength, buf.byteLength);
            return { buffer: buf, contentType: ctype };
        }
        const reader = res.body.getReader();
        const chunks = [];
        let loaded = 0;
        while (true) {
            const step = await reader.read();
            if (step.done) break;
            if (step.value) {
                chunks.push(step.value);
                loaded += step.value.byteLength;
                if (onProgress) {
                    const pct = total > 0 ? Math.min(99, Math.round((loaded / total) * 100)) : 50;
                    onProgress(pct, loaded, total);
                }
            }
        }
        const merged = new Uint8Array(loaded);
        let offset = 0;
        for (const c of chunks) {
            merged.set(c, offset);
            offset += c.byteLength;
        }
        if (merged.byteLength < 64) {
            throw new Error('Media payload too small or empty.');
        }
        if (onProgress) onProgress(100, merged.byteLength, merged.byteLength);
        return { buffer: merged.buffer, contentType: ctype };
    }

    async function saveEncryptedItem(opts, onProgress) {
        if (!isSupported()) {
            throw new Error('Encrypted Vault requires a modern HTTPS browser/webview.');
        }
        const ownerId = Number(opts.ownerId || 0);
        const id = String(opts.id || '');
        if (!id) throw new Error('Missing item identifier.');

        const { buffer, contentType } = await fetchBufferWithProgress(opts.url, onProgress);
        const mimeType = opts.mimeType || (opts.kind === 'video' ? 'video/mp4' : (contentType || 'application/pdf'));

        const key = await getOrCreateAccountKey(ownerId);
        const iv = global.crypto.getRandomValues(new Uint8Array(12));
        const ciphertext = await global.crypto.subtle.encrypt(
            { name: 'AES-GCM', iv: iv },
            key,
            buffer
        );

        const record = {
            id: id,
            owner_id: ownerId,
            kind: opts.kind === 'video' ? 'video' : 'pdf',
            course_id: Number(opts.courseId || 0),
            video_id: Number(opts.videoId || 0),
            note_id: Number(opts.noteId || 0),
            title: String(opts.title || 'Saved Resource'),
            subtitle: String(opts.subtitle || 'BEU Bihar Encrypted Offline'),
            mime_type: mimeType,
            size_bytes: buffer.byteLength,
            iv: iv,
            ciphertext: ciphertext,
            saved_at: Date.now()
        };

        const db = await openDb();
        const tx = db.transaction(STORE_ITEMS, 'readwrite');
        await txReq(tx.objectStore(STORE_ITEMS).put(record));
        return record;
    }

    async function hasItem(id, ownerId) {
        try {
            const db = await openDb();
            const tx = db.transaction(STORE_ITEMS, 'readonly');
            const rec = await txReq(tx.objectStore(STORE_ITEMS).get(String(id)));
            return !!(rec && (ownerId === undefined || Number(rec.owner_id) === Number(ownerId)));
        } catch (e) {
            return false;
        }
    }

    async function openDecryptedBlobUrl(id, ownerId) {
        if (!isSupported()) throw new Error('Encrypted Vault unsupported.');
        const db = await openDb();
        const tx = db.transaction(STORE_ITEMS, 'readonly');
        const rec = await txReq(tx.objectStore(STORE_ITEMS).get(String(id)));
        if (!rec) throw new Error('Offline item not found.');
        if (ownerId !== undefined && Number(rec.owner_id) !== Number(ownerId)) {
            throw new Error('This encrypted file belongs to a different account.');
        }

        const key = await getOrCreateAccountKey(rec.owner_id);
        const plainBuf = await global.crypto.subtle.decrypt(
            { name: 'AES-GCM', iv: rec.iv },
            key,
            rec.ciphertext
        );
        const blob = new Blob([plainBuf], { type: rec.mime_type || 'application/octet-stream' });
        const blobUrl = global.URL.createObjectURL(blob);
        return {
            url: blobUrl,
            meta: {
                id: rec.id,
                kind: rec.kind,
                title: rec.title,
                subtitle: rec.subtitle,
                size_bytes: rec.size_bytes,
                saved_at: rec.saved_at,
                mime_type: rec.mime_type
            },
            revoke: function () {
                try { global.URL.revokeObjectURL(blobUrl); } catch (e) {}
            }
        };
    }

    async function listItems(ownerId) {
        try {
            const db = await openDb();
            const tx = db.transaction(STORE_ITEMS, 'readonly');
            const all = await txReq(tx.objectStore(STORE_ITEMS).getAll());
            return (all || [])
                .filter(r => ownerId === undefined || Number(r.owner_id) === Number(ownerId))
                .map(r => ({
                    id: r.id,
                    owner_id: r.owner_id,
                    kind: r.kind,
                    course_id: r.course_id,
                    video_id: r.video_id,
                    note_id: r.note_id,
                    title: r.title,
                    subtitle: r.subtitle,
                    size_bytes: r.size_bytes || 0,
                    saved_at: r.saved_at || 0
                }))
                .sort((a, b) => b.saved_at - a.saved_at);
        } catch (e) {
            return [];
        }
    }

    async function removeItem(id) {
        const db = await openDb();
        const tx = db.transaction(STORE_ITEMS, 'readwrite');
        await txReq(tx.objectStore(STORE_ITEMS).delete(String(id)));
        return true;
    }

    async function clearOwnerVault(ownerId) {
        const db = await openDb();
        const list = await listItems(ownerId);
        const tx = db.transaction(STORE_ITEMS, 'readwrite');
        const st = tx.objectStore(STORE_ITEMS);
        for (const it of list) {
            st.delete(it.id);
        }
        if (ownerId !== undefined) {
            const txK = db.transaction(STORE_KEYS, 'readwrite');
            txK.objectStore(STORE_KEYS).delete('vault_aes256_u' + String(ownerId));
        }
        return true;
    }

    async function getVaultStats(ownerId) {
        const items = await listItems(ownerId);
        let bytes = 0, videos = 0, pdfs = 0;
        items.forEach(it => {
            bytes += Number(it.size_bytes || 0);
            if (it.kind === 'video') videos++; else pdfs++;
        });
        let quotaMb = 0, usedDeviceMb = 0;
        try {
            if (navigator.storage && navigator.storage.estimate) {
                const est = await navigator.storage.estimate();
                quotaMb = Math.round((est.quota || 0) / (1024 * 1024));
                usedDeviceMb = Math.round(((est.usage || 0) / (1024 * 1024)) * 10) / 10;
            }
        } catch (e) {}
        return {
            count: items.length,
            videos: videos,
            pdfs: pdfs,
            vault_mb: Math.round((bytes / (1024 * 1024)) * 10) / 10,
            quota_mb: quotaMb,
            used_device_mb: usedDeviceMb
        };
    }

    global.BeuVault = {
        isSupported: isSupported,
        saveEncryptedItem: saveEncryptedItem,
        hasItem: hasItem,
        openDecryptedBlobUrl: openDecryptedBlobUrl,
        listItems: listItems,
        removeItem: removeItem,
        clearOwnerVault: clearOwnerVault,
        getVaultStats: getVaultStats
    };
})(window);
