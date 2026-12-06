<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{
            state: $wire.$entangle('{{ $getStatePath() }}'),
            isRecording: false,
            isUploading: false,
            seconds: 0,
            timer: null,
            mediaRecorder: null,
            chunks: [],
            previewUrl: null,
            errorMsg: null,

            get existingAudioUrl() {
                if (this.previewUrl) return this.previewUrl;
                if (!this.state) return null;
                if (typeof this.state === 'string') {
                    return this.state.startsWith('http') || this.state.startsWith('/')
                        ? this.state
                        : `/audio/${this.state.replace(/^audio\//, '')}`;
                }
                return null;
            },

            async startRecording() {
                this.errorMsg = null;
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    const mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus')
                        ? 'audio/webm;codecs=opus'
                        : (MediaRecorder.isTypeSupported('audio/mp4') ? 'audio/mp4' : '');

                    this.mediaRecorder = mimeType
                        ? new MediaRecorder(stream, { mimeType })
                        : new MediaRecorder(stream);

                    this.chunks = [];
                    this.seconds = 0;

                    this.mediaRecorder.ondataavailable = (e) => {
                        if (e.data.size > 0) this.chunks.push(e.data);
                    };

                    this.mediaRecorder.onstop = () => {
                        const type = this.mediaRecorder.mimeType || 'audio/webm';
                        const ext = type.includes('mp4') ? 'm4a' : (type.includes('ogg') ? 'ogg' : 'webm');
                        const blob = new Blob(this.chunks, { type });

                        if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                        this.previewUrl = URL.createObjectURL(blob);

                        const rawWord = ($wire.get('data.word') || $wire.get('data.term') || 'pronunciation')
                            .toString()
                            .trim()
                            .toLowerCase()
                            .replace(/[^a-z0-9]+/g, '-');
                        const file = new File([blob], `${rawWord}-${Date.now()}.${ext}`, { type });

                        this.uploadToLivewire(file);
                        stream.getTracks().forEach(track => track.stop());
                    };

                    this.mediaRecorder.start();
                    this.isRecording = true;
                    this.timer = setInterval(() => this.seconds++, 1000);
                } catch (err) {
                    this.errorMsg = 'Microphone access denied or unavailable. Check browser permissions.';
                }
            },

            stopRecording() {
                if (this.mediaRecorder && this.isRecording) {
                    this.mediaRecorder.stop();
                    this.isRecording = false;
                    clearInterval(this.timer);
                }
            },

            uploadToLivewire(file) {
                this.isUploading = true;
                $wire.upload(
                    '{{ $getStatePath() }}',
                    file,
                    () => { this.isUploading = false; },
                    () => {
                        this.isUploading = false;
                        this.errorMsg = 'Failed to upload recorded audio.';
                    }
                );
            },

            clearRecording() {
                if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                this.previewUrl = null;
                this.state = null;
                $wire.set('{{ $getStatePath() }}', null);
            },

            formatTime(sec) {
                const m = String(Math.floor(sec / 60)).padStart(2, '0');
                const s = String(sec % 60).padStart(2, '0');
                return `${m}:${s}`;
            }
        }"
        style="border: 2px solid #183153; box-shadow: 0 4px 0 #183153; background-color: #f3f4f6;"
        class="rounded-xl p-4 space-y-3"
    >
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 12px;">
            <template x-if="!isRecording">
                <button
                    type="button"
                    @click="startRecording()"
                    style="
                        display: inline-flex;
                        align-items: center;
                        gap: 8px;
                        background-color: #FFD43B;
                        color: #183153;
                        border: 2px solid #183153;
                        box-shadow: 0 3px 0 #183153;
                        border-radius: 10px;
                        padding: 8px 14px;
                        font-size: 13px;
                        font-weight: 800;
                        cursor: pointer;
                    "
                >
                    <span style="display: inline-block; width: 10px; height: 10px; border-radius: 9999px; background-color: #dc2626; border: 1.5px solid #183153;"></span>
                    <span x-text="existingAudioUrl ? 'Re-record Voice' : 'Record Pronunciation'"></span>
                </button>
            </template>

            <template x-if="isRecording">
                <button
                    type="button"
                    @click="stopRecording()"
                    style="
                        display: inline-flex;
                        align-items: center;
                        gap: 8px;
                        background-color: #dc2626;
                        color: #ffffff;
                        border: 2px solid #183153;
                        box-shadow: 0 3px 0 #183153;
                        border-radius: 10px;
                        padding: 8px 14px;
                        font-size: 13px;
                        font-weight: 800;
                        cursor: pointer;
                    "
                >
                    <span style="display: inline-block; width: 10px; height: 10px; border-radius: 2px; background-color: #ffffff;"></span>
                    <span>Stop (<span x-text="formatTime(seconds)"></span>)</span>
                </button>
            </template>

            <span
                x-show="isUploading"
                style="
                    display: inline-flex;
                    align-items: center;
                    background-color: #ffffff;
                    color: #183153;
                    border: 1.5px solid #183153;
                    border-radius: 8px;
                    padding: 4px 10px;
                    font-size: 12px;
                    font-weight: 700;
                "
            >
                Saving recording...
            </span>

            <button
                type="button"
                x-show="existingAudioUrl && !isRecording"
                @click="clearRecording()"
                style="
                    display: inline-flex;
                    align-items: center;
                    background-color: #fee2e2;
                    color: #991b1b;
                    border: 2px solid #183153;
                    box-shadow: 0 3px 0 #183153;
                    border-radius: 10px;
                    padding: 8px 12px;
                    font-size: 12px;
                    font-weight: 800;
                    cursor: pointer;
                "
            >
                Remove
            </button>
        </div>

        <div
            x-show="existingAudioUrl"
            style="
                margin-top: 12px;
                background-color: #ffffff;
                border: 2px solid #183153;
                box-shadow: 0 3px 0 #183153;
                border-radius: 10px;
                padding: 8px;
            "
        >
            <audio :src="existingAudioUrl" controls style="height: 36px; width: 100%;"></audio>
        </div>

        <p
            x-show="errorMsg"
            x-text="errorMsg"
            style="color: #dc2626; font-size: 12px; font-weight: 700; margin-top: 6px;"
        ></p>
    </div>
</x-dynamic-component>