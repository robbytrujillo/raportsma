<?php
/**
 * Footer Include - Altarkhis PWA
 * Mobile Bottom Navigation Bar
 */
$current_role = $current_role ?? 'orangtua';
?>
    <!-- Mobile Bottom Navigation Bar -->
    <nav class="fixed bottom-0 left-0 right-0 bg-white/90 backdrop-blur-md border-t border-slate-200 py-3 px-6 flex justify-around items-center z-40 max-w-md mx-auto rounded-t-3xl shadow-lg">
        <?php if ($current_role === 'orangtua'): ?>
            <a href="../orangtua/dashboard.php" class="flex flex-col items-center text-indigo-900 text-xs font-bold"><span>🏠</span> Beranda</a>
            <a href="../orangtua/form-izin.php" class="flex flex-col items-center text-slate-400 hover:text-indigo-900 text-xs font-medium"><span>📝</span> Ajukan</a>
            <a href="../orangtua/riwayat.php" class="flex flex-col items-center text-slate-400 hover:text-indigo-900 text-xs font-medium"><span>📋</span> Riwayat</a>
            <a href="../auth/login.php" class="flex flex-col items-center text-slate-400 hover:text-indigo-900 text-xs font-medium"><span>🚪</span> Keluar</a>
        <?php elseif ($current_role === 'musyrif'): ?>
            <a href="../musyrif/approval.php" class="flex flex-col items-center text-indigo-900 text-xs font-bold"><span>⏳</span> Approval</a>
            <a href="../auth/login.php" class="flex flex-col items-center text-slate-400 hover:text-indigo-900 text-xs font-medium"><span>🚪</span> Keluar</a>
        <?php elseif (in_array($current_role, ['security', 'piket', 'guru', 'wali_kelas', 'mudaris', 'wali_asrama'])): ?>
            <a href="../officer/scanner.php" class="flex flex-col items-center text-indigo-900 text-xs font-bold"><span>📷</span> Scanner</a>
            <a href="../auth/login.php" class="flex flex-col items-center text-slate-400 hover:text-indigo-900 text-xs font-medium"><span>🚪</span> Keluar</a>
        <?php endif; ?>
    </nav>
</body>
</html>
