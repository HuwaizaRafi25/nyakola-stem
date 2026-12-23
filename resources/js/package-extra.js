/*
 * Bacaan tambahan NYAKOLA untuk paket modul.
 * Data diambil dari resources/nyakola-sains-10/extra/{slug}.json dan disuntikkan server sebagai
 * window.NYAKOLA_EXTRA. Skrip ini menambahkan, di halaman materi setiap topik:
 *  - "Baca lebih dalam": penjelasan bertahap untuk yang ingin benar-benar paham;
 *  - "Contoh soal lain": soal berlangkah dengan jawaban yang bisa dibuka setelah mencoba;
 *  - "Di sekitar kita": hubungan materi dengan kehidupan nyata.
 * Isi paket asli tidak diubah: fungsi viewTopic() dibungkus.
 */
(function () {
    var X = window.NYAKOLA_EXTRA;
    if (!X || !X.topics || typeof viewTopic !== 'function') return; // eslint-disable-line no-undef

    var original = viewTopic; // eslint-disable-line no-undef
    var MARK = '<div class="row"><button class="plain" onclick="goMain(0)">';

    function words(t) {
        var n = 0;
        (t.sections || []).forEach(function (sec) { (sec.p || []).forEach(function (p) { n += p.replace(/<[^>]+>/g, '').split(/\s+/).length; }); });
        return Math.max(2, Math.round(n / 160));
    }

    function block(t, k) {
        var open = window.NYAKOLA_SLOW ? ' open' : '';
        var html = '';
        if (t.sections && t.sections.length) {
            html += '<details class="nk-deep"' + open + '><summary><span>Baca lebih dalam<small>' + t.sections.length + ' bagian · sekitar ' + words(t) + ' menit. Untuk yang ingin benar-benar paham, bukan sekadar bisa menjawab.</small></span></summary><div class="nk-body">'
                + t.sections.map(function (sec) {
                    return '<h4>' + sec.h + '</h4>' + (sec.p || []).map(function (p) { return '<p>' + p + '</p>'; }).join('');
                }).join('')
                + '</div></details>';
        }
        if (t.examples && t.examples.length) {
            html += '<details class="nk-deep"' + open + '><summary><span>Contoh soal lain (' + t.examples.length + ')<small>Coba kerjakan sendiri dulu di kertas, lalu buka langkahnya.</small></span></summary><div class="nk-body">'
                + t.examples.map(function (ex, i) {
                    return '<div class="nk-ex"><b>Contoh ' + (i + 1) + '.</b> ' + ex.q
                        + '<details style="margin-top:6px"><summary style="cursor:pointer;font-weight:700;color:var(--brand)">Lihat langkah dan jawaban</summary>'
                        + '<ol>' + ex.steps.map(function (s) { return '<li>' + s + '</li>'; }).join('') + '</ol>'
                        + '<div class="nk-ans">Jawaban: ' + ex.ans + '</div></details></div>';
                }).join('')
                + '</div></details>';
        }
        if (t.life) {
            html += '<div class="nk-life"><b>Di sekitar kita.</b> ' + t.life + '</div>';
        }
        return html;
    }

    window.viewTopic = function () {
        var html = original.apply(this, arguments);
        try {
            /* global s */
            if (s.mainStage === 2 && s.topicMode === 'learn' && X.topics[s.k]) {
                var i = html.lastIndexOf(MARK);
                if (i > 0) html = html.slice(0, i) + block(X.topics[s.k], s.k) + html.slice(i);
            }
        } catch (e) {}
        return html;
    };

    try { if (s.mainStage === 2 && s.topicMode === 'learn') render(false); } catch (e) {} // eslint-disable-line no-undef
})();
