@extends('layouts.admin')

@section('title', 'Edit Staf Gate | Travelo Admin')

@section('content')
<header class="bg-white sticky top-0 z-20 border-b border-slate-200 px-8 py-4">
    <div class="max-w-4xl mx-auto flex items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight">Edit Staf Gate</h2>
            <p class="text-sm text-slate-500">Perbarui data dan daerah cakupan staf gate.</p>
        </div>
        <a href="{{ route('admin.staff.index') }}" class="text-amber-700 hover:underline text-sm font-medium">Kembali ke daftar</a>
    </div>
</header>

<div class="p-8 max-w-4xl mx-auto">
    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-6 py-4 text-sm text-red-800">
            <p class="font-semibold">Perubahan tidak disimpan. Periksa isian berikut:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.staff.update', $staff) }}" class="space-y-6">
        @csrf
        @method('PATCH')

        <div class="bg-white border border-slate-200 rounded-xl p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-2">Nama Lengkap</label>
                    <input type="text" name="name" required value="{{ old('name', $staff->name) }}" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary focus:border-transparent" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-2">Email</label>
                    <input type="email" name="email" required value="{{ old('email', $staff->email) }}" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary focus:border-transparent" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-2">Telepon (opsional)</label>
                    <input type="tel" name="phone" value="{{ old('phone', $staff->phone) }}" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary focus:border-transparent" />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-600 mb-2">Daerah Cakupan</label>
                    <p class="text-xs text-slate-500 mb-3">Pilih minimal satu daerah. Staf gate hanya bisa memindai tiket untuk destinasi di daerah ini.</p>
                    <div class="space-y-2">
                        @foreach($regions as $region)
                            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 hover:border-primary hover:bg-primary/5 transition-colors cursor-pointer">
                                <input type="checkbox" name="regions[]" value="{{ $region }}" {{ in_array($region, $assigned ?? []) ? 'checked' : '' }} class="rounded text-primary focus:ring-primary" />
                                <span class="text-sm font-medium text-ink">{{ $region }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-2">Password Baru (opsional)</label>
                    <input type="password" name="password" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary focus:border-transparent" />
                    <p class="text-xs text-slate-400 mt-1">Wajib diisi minimal 8 karakter. Kosongkan jika tidak ingin mengubah password.</p>
                    @error('password')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-2">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary focus:border-transparent" />
                    <p class="text-xs text-slate-400 mt-1">Harus sama persis dengan password baru.</p>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.staff.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50">Batal</a>
            <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white px-5 py-2.5 rounded-lg font-semibold flex items-center gap-2 transition-all shadow-sm">
                <span class="material-symbols-outlined text-[20px]">save</span>
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
