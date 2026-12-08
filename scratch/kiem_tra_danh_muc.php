<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DanhMuc;
use App\Models\SanPham;

echo "=== Current Categories ===\n";
foreach (DanhMuc::all() as $cat) {
    echo "ID: {$cat->id} | Name: {$cat->name} | Slug: {$cat->slug} | Products: {$cat->products()->count()}\n";
}

echo "\n=== Current Products ===\n";
foreach (SanPham::all() as $p) {
    echo "ID: {$p->id} | Name: {$p->name} | DanhMuc ID: {$p->category_id} | Slug: {$p->slug}\n";
}
