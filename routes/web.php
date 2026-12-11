<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PostingController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

// Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/dokumentasi', [HomeController::class, 'dokumentasi'])->name('dokumentasi.index');
Route::get('/api/penerima-kecamatan/{id_kec}', [HomeController::class, 'getPenerimaByKecamatan'])
    ->middleware('throttle:public-api')
    ->name('api.penerima.kecamatan');

// Authentication Routes
Route::get('/login', function () {
    if (Auth::check()) {
        return redirect()->route('admin.dashboard');
    }

    return view('admin.login');
})->name('login');

Route::get('/admin/login', function () {
    return redirect()->route('login');
});

Route::post('/login', function (Request $request) {
    $request->validate([
        'email' => ['required', 'string', 'max:255'],
        'password' => ['required', 'string', 'max:255'],
    ], [
        'email.required' => 'Email atau username wajib diisi.',
        'password.required' => 'Kata sandi wajib diisi.',
    ]);

    $rawInput = trim($request->string('email')->toString());
    $cleanLogin = strtolower(str_replace('@bogorkab.go.id', '', $rawInput));
    $password = $request->string('password')->toString();
    $remember = $request->boolean('remember');

    // 1. Cek otentikasi standar Laravel via tabel users
    try {
        $email = str_contains($rawInput, '@') ? strtolower($rawInput) : $cleanLogin.'@bogorkab.go.id';
        if (Auth::attempt(['email' => $email, 'password' => $password], $remember)) {
            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }
    } catch (Throwable $e) {
        // Lanjutkan ke pengecekan berikutnya tanpa membocorkan detail error
    }

    // 2. Cek ke tabel bawaan legacy app_md_user di database
    try {
        if (Schema::hasTable('app_md_user')) {
            $legacyUser = DB::table('app_md_user')
                ->where('login_user', $cleanLogin)
                ->where('flag_del', 0)
                ->first();

            if ($legacyUser && is_string($legacyUser->pswd) && $legacyUser->pswd !== '') {
                $matchesPassword = hash_equals($legacyUser->pswd, $password)
                    || hash_equals($legacyUser->pswd, md5($password));

                if ($matchesPassword) {
                    $user = User::updateOrCreate(
                        ['email' => $legacyUser->login_user.'@bogorkab.go.id'],
                        [
                            'name' => $legacyUser->name_user,
                            'password' => Hash::make($password),
                        ]
                    );

                    Auth::login($user, $remember);
                    $request->session()->regenerate();

                    return redirect()->route('admin.dashboard');
                }
            }
        }
    } catch (Throwable $e) {
        // Abaikan tanpa membocorkan detail error
    }

    // 3. Cek dari daftar akun resmi USER_DESK_RTLH_SHARE (tanpa password hardcoded)
    $deskUsersPath = database_path('data/desk_users.json');
    if (file_exists($deskUsersPath)) {
        $deskUsers = json_decode((string) file_get_contents($deskUsersPath), true);
        if (is_array($deskUsers)) {
            foreach ($deskUsers as $du) {
                $userLogin = strtolower(trim((string) ($du['login_user'] ?? '')));
                $storedPassword = (string) ($du['pswd'] ?? '');

                if ($userLogin !== '' && $storedPassword !== '' && ($userLogin === $cleanLogin || $userLogin.'@bogorkab.go.id' === strtolower($rawInput))) {
                    if (hash_equals($storedPassword, $password)) {
                        try {
                            $user = User::updateOrCreate(
                                ['email' => $userLogin.'@bogorkab.go.id'],
                                [
                                    'name' => (string) ($du['name_user'] ?? $userLogin),
                                    'password' => Hash::make($password),
                                ]
                            );

                            Auth::login($user, $remember);
                            $request->session()->regenerate();

                            return redirect()->route('admin.dashboard');
                        } catch (Throwable $e) {
                            break;
                        }
                    }
                }
            }
        }
    }

    return back()->withErrors([
        'email' => 'Username/email atau kata sandi tidak valid.',
    ])->onlyInput('email');
})->middleware('throttle:login')->name('login.post');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->name('logout');

// Protected Admin Panel Routes
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    });

    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/bnba', [AdminController::class, 'bnba'])->name('bnba');
    Route::post('/bnba', [AdminController::class, 'bnbaStore'])->name('bnba.store');
    Route::get('/bnba/{id}', [AdminController::class, 'bnbaDetail'])->name('bnba.detail');
    Route::post('/bnba/{id}/status', [AdminController::class, 'bnbaUpdateStatus'])->name('bnba.status');
    Route::get('/wilayah', [AdminController::class, 'wilayah'])->name('wilayah');
    Route::get('/api/kelurahan/{id_kec}', [AdminController::class, 'getKelurahanByKecamatan'])->name('api.kelurahan');

    // Manajemen Dokumentasi / Posting Publik
    Route::get('/posting', [PostingController::class, 'index'])->name('posting.index');
    Route::get('/posting/create', [PostingController::class, 'create'])->name('posting.create');
    Route::post('/posting', [PostingController::class, 'store'])->name('posting.store');
    Route::get('/posting/{id}/edit', [PostingController::class, 'edit'])->name('posting.edit');
    Route::put('/posting/{id}', [PostingController::class, 'update'])->name('posting.update');
    Route::delete('/posting/{id}', [PostingController::class, 'destroy'])->name('posting.destroy');
    Route::get('/api/bnba-by-desa/{id_kel}', [PostingController::class, 'getBnbaByDesa'])->name('api.bnba.desa');
});
