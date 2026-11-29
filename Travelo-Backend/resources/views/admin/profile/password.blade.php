@extends('layouts.admin')

@section('title', 'Ganti Password - Travelo Admin')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-ink">Ganti password</h1>
        <p class="text-sm text-slate-500 mt-1">
            Gunakan minimal 8 karakter. Setelah berhasil, sesi lain tetap aktif sampai kamu log out.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.profile.password.update') }}"
          class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label for="current_password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password saat ini</label>
            <input type="password" name="current_password" id="current_password" required
                   autocomplete="current-password"
                   class="w-full min-h-[48px] px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password baru</label>
            <input type="password" name="password" id="password" required minlength="8"
                   autocomplete="new-password"
                   class="w-full min-h-[48px] px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none">
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1.5">Ulangi password baru</label>
            <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8"
                   autocomplete="new-password"
                   class="w-full min-h-[48px] px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none">
        </div>

        <div class="flex items-center justify-between gap-3 pt-2">
            <a href="{{ url('/admin') }}" class="text-sm font-semibold text-slate-600 hover:text-primary">← Kembali ke dashboard</a>
            <button type="submit"
                    class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-primary hover:bg-primary-dark text-white text-sm font-bold transition-colors">
                Simpan password
            </button>
        </div>
    </form>
</div>
@endsection
