/*
 * Alur NYAKOLA untuk paket modul. Disisipkan server di akhir setiap paket, setelah skrip paket,
 * sehingga berlaku sama untuk semua modul tanpa mengubah berkas paketnya. Tugasnya:
 *  1. mengunci tahap: Belajar dan Evaluasi terbuka setelah Cek awal selesai, Hasil setelah Evaluasi dikirim.
 *     Setelah Cek awal selesai, semua topik bebas dibuka. Tahap yang sudah terbuka selalu bisa dikunjungi lagi;
 *  2. menampilkan ucapan Raka, Aru, dan Bara sebagai balon bicara dengan gambar tokohnya;
 *  3. merapikan kartu topik di Peta Perjalananmu.
 * Aturan yang sama untuk modul bab ada di App\Support\DiagnosticGate.
 */
(function () {
    /* global s */
    if (typeof render !== 'function' || typeof s === 'undefined') return; // eslint-disable-line no-undef
    var C = window.NYAKOLA_FLOW || {};
    var LOCK = '<svg class="nk-lock" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2.5"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>';
    var AFTER_DIAG = 'Terbuka setelah cek awal selesai';
    var AFTER_POST = 'Terbuka setelah evaluasi dikirim';

    /* ---------- Kunci tahap ---------- */
    // Mengulang cek awal tidak mengunci lagi materi yang sudah terbuka.
    function rememberOpened() {
        if (s.diag && s.diag.done && !(s.opened && s.opened.diag)) s.opened = { diag: true };
    }
    function allowed(stage) {
        if (C.staff || stage <= 1) return true;
        if (!(s.opened && s.opened.diag)) return false;
        return stage < 4 || !!(s.post && s.post.done);
    }

    var original = render; // eslint-disable-line no-undef
    // Semua perpindahan di dalam paket berakhir di render(), jadi satu penjaga di sini menutup semua jalan pintas.
    window.render = function () {
        rememberOpened();
        while (!allowed(s.mainStage)) s.mainStage--;
        var out = original.apply(this, arguments);
        try { lockSteps(); topicCards(); evaluationLink(); mascots(); } catch (e) {}
        return out;
    };

    function lockSteps() {
        document.querySelectorAll('#path button').forEach(function (btn, i) {
            if (allowed(i)) return;
            var why = i === 4 ? AFTER_POST : AFTER_DIAG;
            btn.disabled = true;
            btn.classList.add('nk-locked');
            btn.title = why;
            btn.setAttribute('aria-label', btn.textContent.replace(/^\d/, '').trim() + ', terkunci. ' + why);
            btn.insertAdjacentHTML('beforeend', LOCK);
        });
    }

    /* ---------- Peta Perjalananmu ---------- */
    function topicCards() {
        if (s.mainStage !== 0) return;
        var open = allowed(2);
        document.querySelectorAll('#content button.tile').forEach(function (tile) {
            var pill = tile.querySelector('.pill');
            if (pill && /^Topik\s/i.test(pill.textContent.trim())) pill.remove(); // nomor topik sudah ada di label
            if (open) return;
            var info = document.createElement('div');
            info.className = tile.className + ' nk-info';
            info.innerHTML = tile.innerHTML;
            var foot = info.querySelector(':scope > small');
            if (foot) foot.remove();
            info.insertAdjacentHTML('beforeend', '<small class="nk-hint">' + LOCK + AFTER_DIAG + '</small>');
            tile.replaceWith(info);
        });
    }

    // Evaluasi bebas dimasuki dari materi, tidak harus menunggu ketiga topik selesai.
    function evaluationLink() {
        if (s.mainStage !== 2 || s.topicMode !== 'learn') return;
        var done = document.querySelector('#content button[onclick="markLearnDone()"]');
        if (!done) return;
        var link = document.createElement('button');
        link.className = 'plain';
        link.textContent = 'Langsung ke Evaluasi';
        link.onclick = function () { goMain(3); }; // eslint-disable-line no-undef
        done.before(link);
    }

    /* ---------- Balon bicara tokoh ---------- */
    var SPEAKER = /^\s*(?:<b>)?(Raka|Aru|Bara):(?:<\/b>)?\s*/;
    function pose(name, el) {
        if (name === 'Raka') return 'raka_ready';
        if (name === 'Aru') return 'aru_teaching';
        return el.classList.contains('note') ? 'bara_thinking' : 'bara_happy';
    }
    function mascots() {
        document.querySelectorAll('#content .note, #content .feedback, #content .worked').forEach(function (el) {
            var m = SPEAKER.exec(el.innerHTML);
            if (!m) return;
            var line = el.innerHTML.slice(m[0].length).trim().replace(/^["“]([\s\S]*)["”]$/, '$1');
            var say = document.createElement('div');
            say.className = 'nk-say';
            say.innerHTML = '<img src="' + C.art + pose(m[1], el) + '.webp" alt="" width="56" height="56">'
                + '<div class="nk-bubble"><b class="nk-name">' + m[1] + '</b><div>' + line + '</div></div>';
            el.replaceWith(say);
        });
    }

    window.render(false);
})();
