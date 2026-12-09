@props([
    'action',
    'buttonLabel' => 'Kirim foto KTP',
])

<div x-data="ktpDropzone()" class="space-y-3">
    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-3">
        @csrf

        <label class="block text-xs sm:text-sm font-bold text-[var(--text)]">
            Foto KTP Asli (JPG / PNG, maks. 3 MB)
        </label>

        <div @dragover.prevent="dragging = true"
             @dragleave.prevent="dragging = false"
             @drop.prevent="handleDrop($event)"
             @click="$refs.fileInput.click()"
             :class="dragging ? 'border-[var(--primary)] bg-[var(--surface-muted)] scale-[1.01]' : 'border-[var(--border)] bg-[var(--bg)] hover:border-[var(--primary)]'"
             class="relative cursor-pointer rounded-2xl border-2 border-dashed p-5 text-center transition">
            <input x-ref="fileInput"
                   type="file"
                   name="ktp"
                   accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                   @change="handleFile($event.target.files?.[0])"
                   required
                   class="sr-only">

            <template x-if="!previewUrl">
                <div class="space-y-2">
                    <div class="mx-auto w-10 h-10 rounded-xl bg-[var(--surface-muted)] text-[var(--primary)] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    </div>
                    <p class="text-xs sm:text-sm font-bold text-[var(--text)]">
                        Drag &amp; drop foto KTP di sini, atau klik untuk memilih file
                    </p>
                    <p class="text-[11px] text-[var(--text-muted)]">
                        Mendukung file JPG / PNG maksimal 3 MB
                    </p>
                </div>
            </template>

            <template x-if="previewUrl">
                <div class="space-y-2">
                    <img :src="previewUrl" alt="Preview Foto KTP" class="max-h-52 mx-auto rounded-xl object-contain border border-[var(--border)]">
                    <div class="flex items-center justify-center gap-3 text-xs">
                        <span class="text-[var(--text-muted)] font-medium truncate max-w-[200px]" x-text="fileName"></span>
                        <button type="button" @click.stop="clearFile()" class="text-red-600 dark:text-red-400 font-bold hover:underline">
                            Ganti Foto
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <p x-show="errorMsg" x-text="errorMsg" x-cloak class="text-xs font-semibold text-red-700 dark:text-red-300"></p>

        @error('ktp')
            <p class="text-xs sm:text-sm font-semibold text-red-700 dark:text-red-300">{{ $message }}</p>
        @enderror

        <button type="submit" class="btn-primary w-full py-3 rounded-xl text-xs sm:text-sm font-bold shadow-sm">
            {{ $buttonLabel }}
        </button>
    </form>
</div>

@once
<script>
    function ktpDropzone() {
        return {
            dragging: false,
            previewUrl: '',
            fileName: '',
            errorMsg: '',

            handleDrop(event) {
                this.dragging = false;
                const file = event.dataTransfer?.files?.[0];
                if (!file) return;

                const dt = new DataTransfer();
                dt.items.add(file);
                this.$refs.fileInput.files = dt.files;
                this.handleFile(file);
            },

            handleFile(file) {
                this.errorMsg = '';
                if (!file) {
                    this.clearFile();
                    return;
                }
                if (!['image/jpeg', 'image/png'].includes(file.type)) {
                    this.errorMsg = 'Format file harus JPG atau PNG.';
                    this.clearFile(false);
                    return;
                }
                if (file.size > 3 * 1024 * 1024) {
                    this.errorMsg = 'Ukuran file maksimal 3 MB.';
                    this.clearFile(false);
                    return;
                }
                if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                this.previewUrl = URL.createObjectURL(file);
                this.fileName = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
            },

            clearFile(clearError = true) {
                if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                this.previewUrl = '';
                this.fileName = '';
                if (clearError) this.errorMsg = '';
                if (this.$refs.fileInput) this.$refs.fileInput.value = '';
            }
        };
    }
</script>
@endonce
