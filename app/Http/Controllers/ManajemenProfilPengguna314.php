<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanManajemenProfilPengguna314;
use App\Models\User314;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ManajemenProfilPengguna314 extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        Gate::authorize('view', $user);

        return view('akun-dan-administrasi-pengguna.manajemen-profil-pengguna-314.index', [
            'user' => $user,
        ]);
    }

    public function update(SimpanManajemenProfilPengguna314 $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('update', $user);
        $validated = $request->validated();
        $validated = $this->kelolaFotoProfil($request, $user, $validated);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()->route('profil.index')->with('sukses', 'Profil tersimpan.');
    }

    /**
     * Menangani penghapusan atau penyimpanan berkas foto profil.
     */
    private function kelolaFotoProfil(SimpanManajemenProfilPengguna314 $request, User314 $user, array $validated): array
    {
        if ($request->boolean('hapus_foto')) {
            $this->hapusFotoLama($user->photo);
            $user->photo = null;
        } elseif ($request->hasFile('photo')) {
            $this->hapusFotoLama($user->photo);
            $validated['photo'] = $request->file('photo')->store('photos', 'public');
        }

        return $validated;
    }

    private function hapusFotoLama(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public function sandi(Request $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.string' => 'Kata sandi baru harus berupa teks.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => null,
        ])->save();

        // Putus seluruh sesi pengguna di perangkat lain (kecuali sesi yang sedang aktif)
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return redirect()->route('profil.index')->with('sukses', 'Kata sandi berhasil diperbarui.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('delete', $user);

        // Administrator terakhir yang aktif tidak boleh dinonaktifkan.
        if ($user->adalahAdministrator()) {
            $activeAdminCount = User314::query()
                ->where('is_active', true)
                ->where(function ($query) {
                    $query->whereHas('roles', fn ($q) => $q->whereIn('name', User314::PERAN_ADMIN))
                        ->orWhereHas('role', fn ($q) => $q->whereIn('name', User314::PERAN_ADMIN));
                })
                ->count();

            if ($activeAdminCount <= 1) {
                return redirect()->route('profil.index')->withErrors([
                    'nonaktifkan' => 'Administrator terakhir yang aktif tidak dapat dinonaktifkan.',
                ]);
            }
        }

        // Validasi kata sandi hanya jika diisi (opsional untuk konfirmasi ekstra)
        if ($request->filled('password')) {
            $request->validate([
                'password' => ['current_password'],
            ], [
                'password.current_password' => 'Kata sandi tidak cocok.',
            ]);
        }

        // Soft delete: is_active menjadi 0 dan hapus remember_token
        $user->forceFill([
            'is_active' => false,
            'remember_token' => null,
        ])->save();

        // Putus seluruh sesi aktif pengguna di semua perangkat (tabel sessions)
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('sukses', 'Akun kamu berhasil dinonaktifkan.');
    }
}
