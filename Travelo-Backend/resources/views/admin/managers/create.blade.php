@extends('layouts.admin')

@section('title', 'Tambah Manager | Travelo Admin')

@section('content')
<header class="bg-white sticky top-0 z-20 border-b border-slate-200 px-8 py-4">
    <div class="max-w-4xl mx-auto">
        <h2 class="text-2xl font-bold tracking-tight">Tambah Manager</h2>
        <p class="text-sm text-slate-500">Buat akun manager. Manager dapat mengakses semua destinasi. Password sementara dibuat otomatis.</p>
    </div>
</header>

<div class="p-8 max-w-4xl mx-auto">
    <form method="POST" action="{{ route('admin.managers.store') }}" class="space-y-6">
        @csrf

        <div class="bg-white border border-slate-200 rounded-xl p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-2">Nama Lengkap</label>
                    <input type="text" name="name" required value="{{ old('name') }}" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary focus:border-transparent" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-2">Email</label>
                    <input type="email" name="email" required value="{{ old('email') }}" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary focus:border-transparent" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-2">Telepon (opsional)</label>
                    <input type="tel" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary focus:border-transparent" />
                </div>
                <div class="md:col-span-2 rounded-xl bg-slate-50 border border-slate-200 px-4 py-3">
                    <p class="text-xs leading-5 text-slate-600">
                        <span class="font-semibold text-ink">Akses destinasi:</span>
                        Manager dapat mengakses <span class="font-semibold text-ink">semua destinasi</span>. Tidak ada penugasan destinasi per manager.
                    </p>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.managers.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50">Batal</a>
            <button type="submit" class="bg-primary hover:bg-primary/90 text-white px-5 py-2.5 rounded-lg font-semibold flex items-center gap-2 transition-all shadow-sm">
                <span class="material-symbols-outlined text-[20px]">person_add</span>
                Buat Manager
            </button>
        </div>
    </form>
</div>
@endsection
