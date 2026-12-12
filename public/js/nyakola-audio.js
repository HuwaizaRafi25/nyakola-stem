(function () {
    'use strict';

    class NyakolaAudioEngine {
        constructor() {
            this.ctx = null;
            this.muted = true;
            this.ducked = false;
            this.initialized = false;
            this.masterGain = null;
            this.sfxGain = null;
            this.photonGain = null;
            this.photonFilter = null;
            this.currentGain = null;
            this.currentOscA = null;
            this.currentOscB = null;
            this.suspendTimer = null;
            this.lastTickAt = 0;
            this.lastAlertAt = 0;
            this.state = {
                irradiance: 0,
                powerWatts: 0,
                currentAmps: 0,
                temperature: 25,
                timeMode: 'siang',
                warning: false,
            };

            document.addEventListener('visibilitychange', () => {
                if (!this.ctx) return;
                if (document.hidden) {
                    this.ctx.suspend().catch(() => {});
                } else if (!this.muted) {
                    this.ctx.resume().catch(() => {});
                }
            });
        }

        ensureContext() {
            if (!this.ctx) {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) {
                    return false;
                }
                this.ctx = new AudioCtx();
            }

            if (this.suspendTimer) {
                clearTimeout(this.suspendTimer);
                this.suspendTimer = null;
            }

            if (this.ctx.state === 'suspended') {
                this.ctx.resume().catch(() => {});
            }

            if (!this.initialized) {
                this.setupGraph();
            }

            return true;
        }

        setupGraph() {
            const now = this.ctx.currentTime;

            this.masterGain = this.ctx.createGain();
            this.masterGain.gain.setValueAtTime(0.0001, now);
            this.masterGain.connect(this.ctx.destination);

            // Dedicated SFX bus isolated from ambient masterGain so muted ambient never leaks
            this.sfxGain = this.ctx.createGain();
            this.sfxGain.gain.setValueAtTime(0.45, now);
            this.sfxGain.connect(this.ctx.destination);

            const bufferSize = this.ctx.sampleRate * 2;
            const noiseBuffer = this.ctx.createBuffer(1, bufferSize, this.ctx.sampleRate);
            const data = noiseBuffer.getChannelData(0);
            let b0 = 0;
            let b1 = 0;
            let b2 = 0;
            for (let i = 0; i < bufferSize; i++) {
                const white = Math.random() * 2 - 1;
                b0 = 0.99765 * b0 + white * 0.099046;
                b1 = 0.96300 * b1 + white * 0.2965164;
                b2 = 0.57000 * b2 + white * 1.0526913;
                data[i] = (b0 + b1 + b2 + white * 0.1848) * 0.08;
            }

            const noiseSource = this.ctx.createBufferSource();
            noiseSource.buffer = noiseBuffer;
            noiseSource.loop = true;

            this.photonFilter = this.ctx.createBiquadFilter();
            this.photonFilter.type = 'bandpass';
            this.photonFilter.frequency.setValueAtTime(1400, now);
            this.photonFilter.Q.setValueAtTime(1.4, now);

            this.photonGain = this.ctx.createGain();
            this.photonGain.gain.setValueAtTime(0.0001, now);

            noiseSource.connect(this.photonFilter);
            this.photonFilter.connect(this.photonGain);
            this.photonGain.connect(this.masterGain);
            noiseSource.start(now);

            this.currentOscA = this.ctx.createOscillator();
            this.currentOscA.type = 'sine';
            this.currentOscA.frequency.setValueAtTime(220, now);

            this.currentOscB = this.ctx.createOscillator();
            this.currentOscB.type = 'sine';
            this.currentOscB.frequency.setValueAtTime(330, now);

            this.currentGain = this.ctx.createGain();
            this.currentGain.gain.setValueAtTime(0.0001, now);

            this.currentOscA.connect(this.currentGain);
            this.currentOscB.connect(this.currentGain);
            this.currentGain.connect(this.masterGain);

            this.currentOscA.start(now);
            this.currentOscB.start(now);

            this.initialized = true;
        }

        targetMasterLevel() {
            if (this.muted) return 0.0001;
            return this.ducked ? 0.08 : 0.72;
        }

        setDucked(flag) {
            this.ducked = Boolean(flag);
            if (!this.ctx || !this.initialized || this.muted) return;
            const now = this.ctx.currentTime;
            this.masterGain.gain.cancelScheduledValues(now);
            this.masterGain.gain.setTargetAtTime(this.targetMasterLevel(), now, 0.12);
        }

        setMuted(flag) {
            this.muted = Boolean(flag);
            if (!this.muted && this.ensureContext()) {
                const now = this.ctx.currentTime;
                this.masterGain.gain.cancelScheduledValues(now);
                this.masterGain.gain.setTargetAtTime(this.targetMasterLevel(), now, 0.12);
                this.applyAudioParameters();
            } else if (this.ctx && this.initialized) {
                const now = this.ctx.currentTime;
                this.masterGain.gain.cancelScheduledValues(now);
                this.masterGain.gain.setTargetAtTime(0.0001, now, 0.06);
                if (this.suspendTimer) clearTimeout(this.suspendTimer);
                this.suspendTimer = setTimeout(() => {
                    if (this.muted && this.ctx && this.ctx.state === 'running') {
                        this.ctx.suspend().catch(() => {});
                    }
                }, 260);
            }
        }

        update(params = {}) {
            this.state = { ...this.state, ...params };
            if (this.muted || !this.ensureContext()) {
                return;
            }
            this.applyAudioParameters();
        }

        applyAudioParameters() {
            if (!this.ctx || !this.initialized || this.muted) {
                return;
            }

            const now = this.ctx.currentTime;
            const irrRatio = Math.max(0, Math.min(1, (this.state.irradiance || 0) / 1100));
            const powerRatio = Math.max(0, Math.min(1, (this.state.powerWatts || 0) / 260));
            const currentMag = Math.abs(this.state.currentAmps || 0);
            const currentRatio = Math.max(0, Math.min(1, currentMag / 15));
            const isNight = this.state.timeMode === 'malam';

            const shimmerTarget = isNight ? 0.0001 : Math.max(0.0001, irrRatio * 0.065);
            const filterFreq = 900 + irrRatio * 2200;
            this.photonGain.gain.setTargetAtTime(shimmerTarget, now, 0.18);
            this.photonFilter.frequency.setTargetAtTime(filterFreq, now, 0.18);

            const energyLevel = Math.max(powerRatio, currentRatio);
            const electricTarget = energyLevel > 0.02 ? 0.004 + energyLevel * 0.024 : 0.0001;
            const baseHz = isNight ? 146.83 : (196 + energyLevel * 98);
            this.currentOscA.frequency.setTargetAtTime(baseHz, now, 0.2);
            this.currentOscB.frequency.setTargetAtTime(baseHz * 1.5, now, 0.2);
            this.currentGain.gain.setTargetAtTime(electricTarget, now, 0.18);

            const perfNow = performance.now();
            const tickInterval = Math.max(420, 1750 - energyLevel * 1250);
            if (!this.ducked && energyLevel > 0.22 && perfNow - this.lastTickAt > tickInterval) {
                this.lastTickAt = perfNow;
                this.spawnSparkleGrain(irrRatio, isNight);
            }

            if (!this.ducked && this.state.warning && perfNow - this.lastAlertAt > 2600) {
                this.lastAlertAt = perfNow;
                this.playWarningCue();
            }
        }

        spawnSparkleGrain(irrRatio, isNight) {
            if (!this.ctx || this.muted) return;
            const notes = isNight ? [293.66, 392.0, 440.0] : [523.25, 659.25, 783.99, 987.77, 1046.5];
            const freq = notes[Math.floor(Math.random() * notes.length)];
            const now = this.ctx.currentTime;

            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, now);

            const peak = isNight ? 0.012 : (0.01 + irrRatio * 0.018);
            gain.gain.setValueAtTime(0.0001, now);
            gain.gain.exponentialRampToValueAtTime(peak, now + 0.015);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.22);

            osc.connect(gain);
            gain.connect(this.masterGain);
            osc.start(now);
            osc.stop(now + 0.24);
        }

        playWarningCue() {
            if (!this.ctx || this.muted) return;
            const now = this.ctx.currentTime;
            [523.25, 440.0].forEach((freq, idx) => {
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + idx * 0.14);
                gain.gain.setValueAtTime(0.0001, now + idx * 0.14);
                gain.gain.exponentialRampToValueAtTime(0.025, now + idx * 0.14 + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.14 + 0.18);
                osc.connect(gain);
                gain.connect(this.masterGain);
                osc.start(now + idx * 0.14);
                osc.stop(now + idx * 0.14 + 0.2);
            });
        }

        playClick() {
            if (this.muted || !this.ensureContext()) return;
            const now = this.ctx.currentTime;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(760, now);
            osc.frequency.exponentialRampToValueAtTime(420, now + 0.045);

            gain.gain.setValueAtTime(0.0001, now);
            gain.gain.exponentialRampToValueAtTime(0.04, now + 0.006);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.055);

            osc.connect(gain);
            gain.connect(this.sfxGain);
            osc.start(now);
            osc.stop(now + 0.06);
        }

        playEscape() {
            if (this.muted || !this.ensureContext()) return;
            const now = this.ctx.currentTime;
            [659.25, 493.88].forEach((freq, idx) => {
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + idx * 0.09);
                gain.gain.setValueAtTime(0.0001, now + idx * 0.09);
                gain.gain.exponentialRampToValueAtTime(0.045, now + idx * 0.09 + 0.015);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.09 + 0.16);
                osc.connect(gain);
                gain.connect(this.sfxGain);
                osc.start(now + idx * 0.09);
                osc.stop(now + idx * 0.09 + 0.18);
            });
        }

        playChime() {
            if (!this.ensureContext()) return;
            const now = this.ctx.currentTime;
            const notes = [523.25, 659.25, 783.99, 987.77, 1046.5];
            notes.forEach((freq, idx) => {
                const start = now + idx * 0.075;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, start);

                gain.gain.setValueAtTime(0.0001, start);
                gain.gain.exponentialRampToValueAtTime(0.09, start + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.45);

                osc.connect(gain);
                gain.connect(this.sfxGain);
                osc.start(start);
                osc.stop(start + 0.48);
            });

            if (this.muted) {
                if (this.suspendTimer) clearTimeout(this.suspendTimer);
                this.suspendTimer = setTimeout(() => {
                    if (this.muted && this.ctx && this.ctx.state === 'running') {
                        this.ctx.suspend().catch(() => {});
                    }
                }, 900);
            }
        }
    }

    window.NyakolaAudio = new NyakolaAudioEngine();
})();
