@extends('layouts.app')

@section('title', 'Manajemen Level Pengguna — Inventa')
@section('page_title', 'Manajemen Level Pengguna')

@section('content')
    <div class="space-y-6">
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-display text-base font-semibold text-slate-900">Daftar Akun &amp; Level Akses</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Ubah level akses (Admin, Operator, Viewer), nonaktifkan sementara, atau hapus akun pengguna.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                        <th class="px-5 py-3">Nama Pengguna</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Level Akses</th>
                        <th class="px-5 py-3 text-right">Aksi Akun</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $account)
                        <tr class="{{ $account->isActive() ? 'hover:bg-slate-50/80' : 'bg-slate-50/60 opacity-85 hover:bg-slate-100/70' }}">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">
                                {{ $account->name }}
                                @if ($account->id === auth()->id())
                                    <span class="ml-1.5 text-xs font-normal text-slate-400">(Anda)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-slate-600">{{ $account->email }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs font-medium">
                                <span class="inline-flex items-center gap-2 {{ $account->isActive() ? 'text-emerald-700' : 'text-red-700' }}">
                                    <span class="h-2 w-2 rounded-xs {{ $account->isActive() ? 'bg-emerald-600' : 'bg-red-600' }}"></span>
                                    {{ $account->isActive() ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($account->id === auth()->id())
                                    <span class="text-xs font-medium text-slate-700">{{ $account->roleLabel() }}</span>
                                @else
                                    <form method="POST" action="{{ route('users.updateRole', $account) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" onchange="this.form.submit()"
                                                class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-800 focus:border-blue-600 focus:outline-none">
                                            @foreach ($roles as $r)
                                                <option value="{{ $r }}" @selected($account->role === $r)>
                                                    {{ $roleLabels[$r] ?? ucfirst($r) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if ($account->id === auth()->id())
                                    <span class="text-xs text-slate-400">Akun Aktif</span>
                                @else
                                    <div class="inline-flex items-center divide-x divide-slate-200 overflow-hidden rounded-lg border border-slate-200 bg-white">
                                        <form method="POST" action="{{ route('users.toggleStatus', $account) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="px-2.5 py-1.5 text-xs font-medium {{ $account->isActive() ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $account->isActive() ? 'Nonaktif' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('users.destroy', $account) }}"
                                              onsubmit="return confirm('Hapus akun {{ $account->name }} dari daftar?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 bg-slate-50/70 px-4 py-3">
                {{ $users->links() }}
            </div>
        </section>
    </div>
@endsection
