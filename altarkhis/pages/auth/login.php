<?php
/**
 * Login Page - Altarkhis
 * Connects to Raportku users table safely
 */
session_start();
require_once __DIR__ . '/../../config/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $pdo = AltarkhisDB::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role']; // e.g. siswa, ortu, admin, musyrif, kesiswaan, security

            // Redirect berdasarkan role
            if ($user['role'] === 'siswa') {
                header('Location: ../orangtua/dashboard.php');
            } elseif ($user['role'] === 'musyrif') {
                header('Location: ../musyrif/approval.php');
            } elseif (in_array($user['role'], ['security', 'piket', 'guru', 'wali_kelas', 'mudaris', 'wali_asrama'])) {
                header('Location: ../officer/scanner.php');
            } elseif (in_array($user['role'], ['admin', 'super_admin', 'kesiswaan'])) {
                header('Location: ../kesiswaan/dashboard.php');
            } else {
                header('Location: ../orangtua/dashboard.php');
            }
            exit;
        } else {
            $error = 'Username atau password salah, atau akun tidak aktif.';
        }
    } else {
        $error = 'Mohon isi username dan password.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Altarkhis IHBS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="manifest" href="../../manifest.json">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-indigo-50 via-purple-50/60 to-pink-50/40 min-h-screen flex items-center justify-center p-5 text-slate-800">
    <div class="max-w-md w-full bg-white/90 backdrop-blur-xl p-8 rounded-3xl border border-white/80 shadow-xl space-y-6">
        <div class="text-center">
            <span class="text-xs font-bold text-purple-600 uppercase tracking-widest bg-purple-50 px-3 py-1 rounded-full">Altarkhis Login</span>
            <h1 class="text-2xl font-bold text-slate-900 mt-2">Selamat Datang 👋</h1>
            <p class="text-xs text-slate-500 mt-1">Sistem Perizinan Santri SMA IHBS</p>
        </div>

        <?php if ($error): ?>
            <div class="p-3 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-2xl">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Username / NISN</label>
                <input type="text" name="username" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Password</label>
                <input type="password" name="password" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <button type="submit" class="w-full py-3.5 bg-indigo-900 text-white font-bold rounded-2xl shadow-md hover:bg-indigo-800 transition-all text-sm">
                Masuk Sistem 🚀
            </button>
        </form>

        <div class="text-center text-xs text-slate-400 pt-2 border-t border-slate-100">
            Terhubung dengan database master Raportku
        </div>
    </div>
</body>
</html>
