<?php
/**
 * Pasang halaman ERD otomatis.
 * Jalankan dari folder project:  php install-erd.php
 * - menambah route /erd ke routes/web.php
 * - menambah menu ERD di sidebar (bagian ADMIN, di bawah menu Pengaturan)
 * File asli dicadangkan dengan akhiran .bak
 */
$root   = getcwd();
$web    = $root . '/routes/web.php';
$layout = $root . '/resources/views/layouts/app.blade.php';

foreach ([$web, $layout,
          $root . '/app/Http/Controllers/Web/ErdController.php',
          $root . '/resources/views/erd/index.blade.php'] as $f) {
    if (!file_exists($f)) {
        fwrite(STDERR, "File tidak ditemukan: $f\nJalankan skrip ini dari folder project dan pastikan isi zip sudah dicopy.\n");
        exit(1);
    }
}

/* 1. Route */
$w = file_get_contents($web);
if (strpos($w, 'erd.index') === false) {
    copy($web, $web . '.bak');
    $w = rtrim($w) . "\n\nRoute::middleware('auth')->get('/erd', [\\App\\Http\\Controllers\\Web\\ErdController::class, 'index'])->name('erd.index');\n";
    file_put_contents($web, $w);
    echo "[OK] Route /erd ditambahkan ke routes/web.php\n";
} else {
    echo "[SKIP] Route erd sudah ada\n";
}

/* 2. Menu sidebar */
$c = file_get_contents($layout);
if (strpos($c, 'erd.index') !== false) {
    echo "[SKIP] Menu ERD sudah ada di layout\n";
} else {
    $eol   = (strpos($c, "\r\n") !== false) ? "\r\n" : "\n";
    $lines = explode($eol, $c);

    $start = null;
    foreach ($lines as $i => $line) {
        if (strpos($line, "route('admin.settings.edit')") !== false) { $start = $i; break; }
    }
    if ($start === null) {
        echo "[GAGAL] Menu Pengaturan tidak ditemukan di layouts/app.blade.php.\n";
        echo "Tambahkan manual di bagian ADMIN:\n";
        echo "@include('partials.nav-link', ['href' => route('erd.index'), 'label' => 'ERD', 'icon' => 'M4 6h16M4 12h16M4 18h16'])\n";
    } else {
        $end = $start;
        while ($end < count($lines) && substr(rtrim($lines[$end]), -2) !== '])') { $end++; }
        if ($end - $start > 5 || $end >= count($lines)) {
            echo "[GAGAL] Bentuk menu Pengaturan tidak dikenali. Tambahkan menu ERD secara manual.\n";
        } else {
            $block = implode($eol, array_slice($lines, $start, $end - $start + 1));
            $block = str_replace("admin.settings.edit", "erd.index", $block);
            $block = str_replace("admin.settings", "erd", $block);
            $block = preg_replace('~\'label\'\s*=>\s*(__\((?:[^()]|\([^()]*\))*\)|\'[^\']*\'|"[^"]*")~', "'label' => 'ERD'", $block);
            $block = preg_replace('~\'icon\'\s*=>\s*\'[^\']*\'~', "'icon' => 'M4 6h16M4 12h16M4 18h16'", $block);

            copy($layout, $layout . '.bak');
            array_splice($lines, $end + 1, 0, explode($eol, $block));
            file_put_contents($layout, implode($eol, $lines));
            echo "[OK] Menu ERD ditambahkan di bawah menu Pengaturan\n";
        }
    }
}

/* 3. Bersihkan cache */
$php = escapeshellarg(PHP_BINARY);
passthru("$php artisan route:clear");
passthru("$php artisan view:clear");
echo "\nSelesai. Buka http://localhost:8000/erd (login sebagai admin).\n";
