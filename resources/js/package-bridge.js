/*
 * Jembatan paket modul NYAKOLA.
 * Disisipkan di awal paket HTML saat disajikan. Paket berjalan di iframe ber-sandbox
 * (origin terisolasi), jadi localStorage aslinya tidak tersedia. Jembatan ini:
 *  1. menyediakan localStorage pengganti yang berisi progres siswa dari akunnya;
 *  2. mengirim setiap perubahan progres ke halaman NYAKOLA lewat postMessage;
 *  3. merapikan label pengembang yang tidak relevan bagi siswa.
 * Parameter __CONFIG__ diisi server; __STATE__ diisi halaman pemutar.
 */
(function () {
    var CONFIG = /*__CONFIG__*/ {};
    var INITIAL = /*__STATE__*/ null;
    var KEY = CONFIG.storeKey;
    var mem = Object.create(null);
    if (INITIAL && KEY) {
        try { mem[KEY] = JSON.stringify(INITIAL); } catch (e) {}
    }

    var timer = null;
    // Paket selalu menyimpan sekali saat pertama dirender; itu bukan kegiatan belajar baru.
    var firstWrite = true;
    function post(msg) {
        try { window.parent.postMessage(Object.assign({ source: 'nyakola-package' }, msg), '*'); } catch (e) {}
    }
    function scheduleSync() {
        clearTimeout(timer);
        timer = setTimeout(function () {
            try { post({ type: 'state', state: JSON.parse(mem[KEY]) }); } catch (e) {}
        }, 700);
    }

    var shim = {
        getItem: function (k) { return Object.prototype.hasOwnProperty.call(mem, k) ? mem[k] : null; },
        setItem: function (k, v) {
            var value = String(v);
            if (k !== KEY && value.length > 200000) return; // gambar unggahan pengembang tidak disimpan
            var changed = mem[k] !== value;
            mem[k] = value;
            if (k !== KEY) return;
            if (firstWrite) { firstWrite = false; if (INITIAL) return; }
            if (changed) scheduleSync();
        },
        removeItem: function (k) { delete mem[k]; },
        clear: function () { mem = Object.create(null); },
        key: function (i) { return Object.keys(mem)[i] || null; },
        get length() { return Object.keys(mem).length; }
    };
    try { Object.defineProperty(window, 'localStorage', { value: shim, configurable: true }); } catch (e) {}

    var savedLabel = CONFIG.signedIn ? 'Progres tersimpan di akunmu' : 'Progres tersimpan di perangkat ini. Masuk agar tersimpan di akunmu.';
    window.addEventListener('message', function (ev) {
        if (ev.source !== window.parent || !ev.data || ev.data.source !== 'nyakola-shell') return;
        if (ev.data.type === 'saved') {
            var el = document.getElementById('storageInfo');
            if (el) el.textContent = savedLabel;
        }
    });

    function tidy() {
        var brand = document.querySelector('header .brand small, .brand small');
        if (brand && CONFIG.label) brand.textContent = CONFIG.label;
        var info = document.getElementById('storageInfo');
        if (info) info.textContent = savedLabel;
        post({ type: 'ready' });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', tidy);
    else tidy();
})();
