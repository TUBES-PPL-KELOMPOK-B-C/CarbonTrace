<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

if (! class_exists('App\Models\User', false)) {
    class_alias(\App\Models\User314::class, 'App\Models\User');
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Middleware administrator menggunakan sistem role tim
        $middleware->alias([
            'admin' => \App\Http\Middleware\PastikanAdministrator314::class,
        ]);

        // Pengaturan redirect autentikasi
        $middleware->redirectGuestsTo(fn () => route('auth.masuk'));
        $middleware->redirectUsersTo(fn () => route('dashboard.index'));

        // Pemeriksaan akun aktif dan pencatatan notifikasi
        $middleware->web(append: [
            \App\Http\Middleware\PastikanAkunAktif314::class,
            \App\Http\Middleware\CatatNotifikasiPengisian111::class,
        ]);

        // Pengecualian CSRF untuk endpoint API
        $middleware->preventRequestForgery(except: [
            'api/masuk',
            'api/daftar',
            'api/keluar',
            'api/lupa-sandi',
            'api/atur-ulang-sandi',
            'api/kalkulator',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Melewati batas laju: pesan ramah, bukan halaman 429 mentah.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            $pesan = 'Terlalu banyak percobaan. Tunggu satu menit.';

            if ($request->is('api/*')) {
                return response()->json(['pesan' => $pesan], 429, $e->getHeaders());
            }

            if ($request->routeIs('kalkulator.hitung')) {
                return back()->withInput()->with('galat_kalkulator', $pesan);
            }

            if ($request->routeIs('auth.proses', 'login')) {
                return back()->withInput($request->only('email', 'remember', 'ingat'))->with('galat_masuk', $pesan);
            }

            if ($request->routeIs('auth.kirim', 'auth.atur', 'password.email', 'password.store')) {
                return back()->withInput($request->only('email'))->withErrors(['email' => $pesan]);
            }

            if ($request->routeIs('auth.simpan', 'register')) {
                return back()->withInput($request->except('password', 'password_confirmation'))->withErrors(['email' => $pesan]);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['pesan' => 'Kamu belum masuk. Masuk dulu lewat /api/masuk.'], 401);
            }
        });
    })->create();
