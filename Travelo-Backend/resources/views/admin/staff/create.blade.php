@extends('layouts.admin')

@section('title', 'Tambah Staf Gate | Travelo Admin')

@section('content')
<header class="bg-white sticky top-0 z-20 border-b border-slate-200 px-8 py-4">
    <div class="max-w-4xl mx-auto">
        <h2 class="text-2xl font-bold tracking-tight">Tambah Staf Gate</h2>
        <p class="text-sm text-slate-500">Buat akun gate staff, isi password-nya sendiri, lalu tetapkan daerah cakupan.</p>
    </div>
</header>

<div class="p-8 max-w-4xl mx-auto">
    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-6 py-4 text-sm text-red-800">
            <p class="font-semibold">Staf belum dibuat. Periksa isian berikut:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.staff.store') }}" class="space-y-6">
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
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-2">Password</label>
                    <input type="password" name="password" required minlength="8" autocomplete="new-password"
                        value=""
                        class="w-full rounded-xl border px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary focus:border-transparent @error('password') border-red-300 @else border-slate-200 @enderror" />
                    <p class="mt-1 text-xs text-slate-500">Minimal 8 karakter. Berikan password ini ke staf setelah akun dibuat.</p>
                    @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-2">Ulangi Password</label>
                    <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                        value=""
                        class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary focus:border-transparent" />
                    @error('password_confirmation')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-600 mb-2">Daerah Cakupan</label>
                    <p class="text-xs text-slate-500 mb-3">Pilih minimal satu daerah. Staf gate hanya bisa memindai tiket untuk destinasi di daerah ini.</p>
                    <div class="space-y-2">
                        @foreach($regions as $region)
                            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 hover:border-primary hover:bg-primary/5 transition-colors cursor-pointer">
                                <input type="checkbox" name="regions[]" value="{{ $region }}" class="rounded text-primary focus:ring-primary" />
                                <span class="text-sm font-medium text-ink">{{ $region }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.staff.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50">Batal</a>
            <button type="submit" class="bg-primary hover:bg-primary/90 text-white px-5 py-2.5 rounded-lg font-semibold flex items-center gap-2 transition-all shadow-sm">
                <span class="material-symbols-outlined text-[20px]">person_add</span>
                Buat Staf
            </button>
        </div>
    </form>
</div>
@endsection
