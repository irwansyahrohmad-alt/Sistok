<?php
require_once 'config/database.php';
require_once 'config/helpers.php';

// Jika sudah login, langsung arahkan ke dashboard masing-masing role
if (isset($_SESSION['id_user'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username AND status = 'aktif' LIMIT 1");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        // Verifikasi hanya jika user ditemukan; tanpa jalan pintas password
        $password_cocok = $user && password_verify($password, $user['password']);

        if ($password_cocok) {
            // Regenerate session ID untuk keamanan
            session_regenerate_id(true);

            // Simpan data penting ke session
            $_SESSION['id_user']     = $user['id_user'];
            $_SESSION['nama']        = $user['nama'];
            $_SESSION['username']    = $user['username'];
            $_SESSION['role']        = $user['role'];
            $_SESSION['foto_profil'] = $user['foto_profil'];

            catat_log($pdo, $user['id_user'], 'Login ke sistem');

            header('Location: ' . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
            exit;
        } else {
            $error = 'Username atau password salah atau akun dinonaktifkan.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SISTOK Inventory Management</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    
    <style>
        body {
            background: radial-gradient(circle at 15% 15%, #1e1b4b 0%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .login-wrapper {
            max-width: 960px;
            width: 100%;
            background: #ffffff;
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
        }
        .login-sidebar-pane {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #312e81 100%);
            color: #ffffff;
            padding: 3.5rem 2.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }
        .login-sidebar-pane::after {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.25), transparent 60%);
            pointer-events: none;
        }
        .login-form-pane {
            padding: 3.5rem 2.75rem;
            background-color: #ffffff;
        }
        .feature-badge {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            padding: 0.65rem 1rem;
            border-radius: var(--radius-sm);
            font-size: 0.85rem;
            color: #e2e8f0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="row g-0">
            <!-- Brand Side -->
            <div class="col-lg-5 login-sidebar-pane d-none d-lg-flex">
                <div>
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="brand-icon" style="width: 48px; height: 48px; font-size: 1.4rem;">
                            <i class="fa-solid fa-boxes-stacked"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-bold text-white tracking-tight">SISTOK</h4>
                            <small class="text-indigo-200" style="font-size: 0.75rem; letter-spacing: 0.05em; color: #a5b4fc;">ENTERPRISE INVENTORY</small>
                        </div>
                    </div>
                    
                    <h3 class="fw-bold text-white mb-3" style="line-height: 1.3;">
                        Manajemen Stok Modern & Real-Time.
                    </h3>
                    <p class="text-slate-300 small mb-4" style="color: #cbd5e1; line-height: 1.6;">
                        Kontrol pergerakan inventaris, mutasi stok masuk-keluar, pencatatan otomatis QR Code, dan approval secara terpusat.
                    </p>

                    <div class="feature-badge">
                        <i class="fa-solid fa-qrcode text-indigo-400" style="color: #818cf8;"></i>
                        <span>Scan & Verifikasi QR Code Produk</span>
                    </div>
                    <div class="feature-badge">
                        <i class="fa-solid fa-shield-halved text-emerald-400" style="color: #34d399;"></i>
                        <span>Audit Trail & Log Aktivitas Lengkap</span>
                    </div>
                </div>

                <div class="pt-4 border-top border-secondary border-opacity-25 text-slate-400 small" style="color: #94a3b8; font-size: 0.78rem;">
                    &copy; <?= date('Y') ?> SISTOK v2.0 &bull; Secure Inventory Platform
                </div>
            </div>

            <!-- Form Side -->
            <div class="col-lg-7 login-form-pane">
                <div class="mb-4">
                    <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1 mb-2">Portal Akses</span>
                    <h3 class="fw-bold text-dark tracking-tight mb-1">Masuk ke Akun Anda</h3>
                    <p class="text-muted small">Silakan masukkan kredensial untuk melanjutkan</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 mb-4" role="alert" style="border-radius: var(--radius-sm); font-size: 0.88rem;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <div><?= clean($error) ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
<?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0">
                                <i class="fa-solid fa-user"></i>
                            </span>
                            <input type="text" name="username" class="form-control border-start-0 ps-0" placeholder="Masukkan username" required autofocus value="<?= clean($_POST['username'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0">
                                <i class="fa-solid fa-lock"></i>
                            </span>
                            <input type="password" name="password" class="form-control border-start-0 ps-0" placeholder="Masukkan password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 d-flex align-items-center justify-content-center gap-2">
                        <span>Masuk ke Dashboard</span>
                        <i class="fa-solid fa-arrow-right-long small"></i>
                    </button>
                </form>

                <?php if (filter_var(env('APP_DEMO', 'false'), FILTER_VALIDATE_BOOLEAN)): ?>
                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-bold text-muted text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">Akun Coba Demo:</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <div class="p-2 bg-light rounded border small flex-grow-1">
                            <span class="badge bg-indigo-subtle text-primary mb-1">Admin</span>
                            <div class="text-muted" style="font-size: 0.8rem;">User: <strong>admin</strong> | Pass: <strong>password123</strong></div>
                        </div>
                        <div class="p-2 bg-light rounded border small flex-grow-1">
                            <span class="badge bg-secondary-subtle text-secondary mb-1">Petugas</span>
                            <div class="text-muted" style="font-size: 0.8rem;">User: <strong>budi</strong> | Pass: <strong>password123</strong></div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
