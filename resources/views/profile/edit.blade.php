@extends('layouts.app')

@section('title', 'Edit Profil')

@section('content')
<div class="max-w-3xl space-y-5" x-data="profileCropper()">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Edit Profil</h1>
        <p class="text-sm text-slate-500 mt-0.5">Perbarui informasi akun, kata sandi, dan foto profil Anda.</p>
    </div>

    <form method="POST" action="{{ route('profile.update') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="avatar_cropped" x-model="croppedBase64">

        {{-- Foto Profil --}}
        <div class="flex flex-col sm:flex-row sm:items-center gap-5 pb-5 border-b border-slate-100">
            <div class="shrink-0">
                <template x-if="previewUrl">
                    <img :src="previewUrl" alt="Preview" class="h-20 w-20 rounded-full object-cover border-2 border-blue-100 shadow-sm">
                </template>
                <template x-if="!previewUrl">
                    @if ($user->avatar)
                        <img src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}"
                             class="h-20 w-20 rounded-full object-cover border-2 border-slate-200 shadow-sm">
                    @else
                        <div class="h-20 w-20 rounded-full bg-gradient-to-br from-blue-600 to-cyan-400 text-white text-2xl font-bold flex items-center justify-center shadow-sm">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    @endif
                </template>
            </div>

            <div>
                <h2 class="text-sm font-bold text-slate-900">Foto Profil</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pilih gambar lalu sesuaikan potongan (crop) sebelum menyimpan.</p>
                <div class="mt-3 flex items-center gap-2">
                    <label class="cursor-pointer rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                        Pilih Foto
                        <input type="file" accept="image/*" class="hidden" @change="onFileSelect($event)">
                    </label>
                </div>
            </div>
        </div>

        {{-- Data Akun --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                       class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Username</label>
                <input type="text" name="username" value="{{ old('username', $user->username) }}"
                       class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                       class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
            </div>
        </div>

        {{-- Ubah Password Opsional --}}
        <div class="pt-4 border-t border-slate-100">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Ubah Kata Sandi <span class="text-xs font-normal text-slate-400">(Opsional)</span></h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Baru</label>
                    <input type="password" name="password" minlength="8" placeholder="Minimal 8 karakter (huruf & angka)"
                           class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                    <p class="mt-1 text-[11px] text-slate-400">Minimal 8 karakter, kombinasi huruf dan angka saja.</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Kata Sandi</label>
                    <input type="password" name="password_confirmation" placeholder="Ulangi kata sandi baru"
                           class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                Simpan Perubahan
            </button>
        </div>
    </form>

    {{-- Modal Crop Image --}}
    <div x-show="cropModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div class="w-full max-w-lg rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
                <h3 class="text-sm font-bold text-slate-900">Potong Foto Profil</h3>
                <button type="button" @click="closeCrop()" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>
            <div class="p-4">
                <div class="max-h-80 overflow-hidden bg-slate-100 rounded-xl flex items-center justify-center">
                    <img id="cropperImage" src="" alt="Crop" class="max-w-full block">
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5">
                <button type="button" @click="closeCrop()"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </button>
                <button type="button" @click="applyCrop()"
                        class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
                    Terapkan Potongan
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
function profileCropper() {
    return {
        cropModal: false,
        cropper: null,
        previewUrl: '',
        croppedBase64: '',

        onFileSelect(e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = (ev) => {
                const img = document.getElementById('cropperImage');
                img.src = ev.target.result;
                this.cropModal = true;

                this.$nextTick(() => {
                    if (this.cropper) {
                        this.cropper.destroy();
                    }
                    this.cropper = new Cropper(img, {
                        aspectRatio: 1,
                        viewMode: 1,
                        autoCropArea: 0.9,
                    });
                });
            };
            reader.readAsDataURL(file);
            e.target.value = '';
        },

        applyCrop() {
            if (!this.cropper) return;
            const canvas = this.cropper.getCroppedCanvas({ width: 300, height: 300 });
            const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
            this.previewUrl = dataUrl;
            this.croppedBase64 = dataUrl;
            this.closeCrop();
        },

        closeCrop() {
            this.cropModal = false;
            if (this.cropper) {
                this.cropper.destroy();
                this.cropper = null;
            }
        }
    };
}
</script>
@endpush
@endsection
