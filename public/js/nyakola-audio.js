(function () {
    class NyakolaPhysicsAudio {
        constructor() {
            this.ctx = null;
            this.muted = true;
            this.isRunning = false;
            this.solarGain = null;
            this.solarFilter = null;
            this.solarOsc = null;
            this.elecGain = null;
            this.elecOscBase = null;
            this.elecOscPulse = null;
        }

        ensureContext() {
            if (!this.ctx) {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return false;
                this.ctx = new AudioCtx();
            }
            if (this.ctx.state === 'suspended') {
                this.ctx.resume();
            }
            return true;
        }

        startLoops() {
            if (this.muted || this.isRunning) return;
            if (!this.ensureContext()) return;

            const now = this.ctx.currentTime;
            const bufferSize = this.ctx.sampleRate * 2;
            const noiseBuffer = this.ctx.createBuffer(1, bufferSize, this.ctx.sampleRate);
            const output = noiseBuffer.getChannelData(0);
            let b0 = 0, b1 = 0, b2 = 0, b3 = 0, b4 = 0, b5 = 0, b6 = 0;

            for (let i = 0; i < bufferSize; i++) {
                const white = Math.random() * 2 - 1;
                b0 = 0.99886 * b0 + white * 0.0555179;
                b1 = 0.99332 * b1 + white * 0.0750759;
                b2 = 0.96900 * b2 + white * 0.1538520;
                b3 = 0.86650 * b3 + white * 0.3104856;
                b4 = 0.55000 * b4 + white * 0.5329522;
                b5 = -0.7616 * b5 - white * 0.0168980;
                output[i] = (b0 + b1 + b2 + b3 + b4 + b5 + b6 + white * 0.5362) * 0.035;
                b6 = white * 0.115926;
            }

            const noiseSrc = this.ctx.createBufferSource();
            noiseSrc.buffer = noiseBuffer;
            noiseSrc.loop = true;

            this.solarFilter = this.ctx.createBiquadFilter();
            this.solarFilter.type = 'bandpass';
            this.solarFilter.frequency.setValueAtTime(300, now);
            this.solarFilter.Q.setValueAtTime(2.4, now);

            this.solarOsc = this.ctx.createOscillator();
            this.solarOsc.type = 'sine';
            this.solarOsc.frequency.setValueAtTime(220, now);

            this.solarGain = this.ctx.createGain();
            this.solarGain.gain.setValueAtTime(0.0005, now);

            noiseSrc.connect(this.solarFilter);
            this.solarFilter.connect(this.solarGain);
            this.solarOsc.connect(this.solarGain);
            this.solarGain.connect(this.ctx.destination);

            this.elecOscBase = this.ctx.createOscillator();
            this.elecOscBase.type = 'triangle';
            this.elecOscBase.frequency.setValueAtTime(55, now);

            this.elecOscPulse = this.ctx.createOscillator();
            this.elecOscPulse.type = 'sine';
            this.elecOscPulse.frequency.setValueAtTime(110, now);

            const elecFilter = this.ctx.createBiquadFilter();
            elecFilter.type = 'lowpass';
            elecFilter.frequency.setValueAtTime(260, now);

            this.elecGain = this.ctx.createGain();
            this.elecGain.gain.setValueAtTime(0.0005, now);

            this.elecOscBase.connect(elecFilter);
            this.elecOscPulse.connect(elecFilter);
            elecFilter.connect(this.elecGain);
            this.elecGain.connect(this.ctx.destination);

            noiseSrc.start(now);
            this.solarOsc.start(now);
            this.elecOscBase.start(now);
            this.elecOscPulse.start(now);
            this.isRunning = true;
        }

        update(params) {
            if (this.muted) return;
            if (!this.isRunning) this.startLoops();
            if (!this.ctx || !this.solarGain || !this.elecGain) return;

            const now = this.ctx.currentTime;
            const normSolar = Math.max(0, Math.min(1, (params.irradiance || 0) / 1000));
            const normPower = Math.max(0, Math.min(1, (params.powerWatts || 0) / 340));

            this.solarGain.gain.setTargetAtTime(Math.max(0.0004, normSolar * 0.038), now, 0.08);
            this.solarFilter.frequency.setTargetAtTime(220 + normSolar * 640, now, 0.08);
            this.solarOsc.frequency.setTargetAtTime(190 + normSolar * 120, now, 0.1);

            this.elecGain.gain.setTargetAtTime(Math.max(0.0004, normPower * 0.048), now, 0.08);
            this.elecOscPulse.frequency.setTargetAtTime(105 + normPower * 165, now, 0.08);
        }

        setMuted(flag) {
            this.muted = flag;
            if (flag && this.ctx && this.isRunning) {
                const now = this.ctx.currentTime;
                if (this.solarGain) this.solarGain.gain.setTargetAtTime(0.0001, now, 0.05);
                if (this.elecGain) this.elecGain.gain.setTargetAtTime(0.0001, now, 0.05);
            }
        }

        playChime() {
            if (this.muted || !this.ensureContext()) return;
            const now = this.ctx.currentTime;
            [523.25, 659.25, 783.99].forEach((freq, idx) => {
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + idx * 0.07);
                gain.gain.setValueAtTime(0.05, now + idx * 0.07);
                gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.07 + 0.24);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start(now + idx * 0.07);
                osc.stop(now + idx * 0.07 + 0.25);
            });
        }
    }

    window.NyakolaAudio = new NyakolaPhysicsAudio();
})();
