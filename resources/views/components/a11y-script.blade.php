{{-- Preferensi aksesibilitas bersama (localStorage nyakola_a11y) untuk <x-a11y-dock />. --}}
<script>
        function nyakolaA11y() {
            return {
                isSpeaking: false,
                prefs: {
                    fontScale: 1,
                    highContrast: false,
                    dyslexia: false,
                    reducedMotion: false
                },
                loadPrefs() {
                    const saved = localStorage.getItem('nyakola_a11y');
                    if (saved) {
                        try {
                            this.prefs = Object.assign(this.prefs, JSON.parse(saved));
                            document.documentElement.style.setProperty('--font-scale', this.prefs.fontScale);
                        } catch (e) {}
                    }
                },
                setFontScale(scale) {
                    this.prefs.fontScale = scale;
                    document.documentElement.style.setProperty('--font-scale', scale);
                    this.savePrefs();
                },
                savePrefs() {
                    localStorage.setItem('nyakola_a11y', JSON.stringify(this.prefs));
                },
                syncMotionRuntime() {
                    if (typeof window.nyakolaSyncMotion === 'function') {
                        window.nyakolaSyncMotion(this.prefs.reducedMotion);
                    }
                },
                resetA11y() {
                    this.prefs = { fontScale: 1, highContrast: false, dyslexia: false, reducedMotion: false };
                    document.documentElement.style.setProperty('--font-scale', 1);
                    this.savePrefs();
                    this.syncMotionRuntime();
                },
                speakPage() {
                    if (!('speechSynthesis' in window)) return;
                    if (this.isSpeaking) {
                        window.speechSynthesis.cancel();
                        this.isSpeaking = false;
                        return;
                    }
                    const mainEl = document.getElementById('main-content');
                    this.speakText(mainEl ? mainEl.innerText : 'Selamat datang di Nyakola.');
                },
                speakText(text) {
                    const rawText = text.replace(/\s+/g, ' ').trim();
                    const chunks = rawText.match(/[^.!?]{1,220}(?:[.!?]+|$)/g) || [rawText];
                    this.isSpeaking = true;
                    let idx = 0;

                    const speakNext = () => {
                        if (!this.isSpeaking || idx >= chunks.length) {
                            this.isSpeaking = false;
                            return;
                        }
                        const utter = new SpeechSynthesisUtterance(chunks[idx++]);
                        utter.lang = 'id-ID';
                        utter.rate = 0.96;
                        utter.onend = speakNext;
                        utter.onerror = () => { this.isSpeaking = false; };
                        window.speechSynthesis.speak(utter);
                    };

                    window.speechSynthesis.cancel();
                    speakNext();
                }
            };
        }
</script>
