<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ScrapedProductsSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = base_url_custom_or_file();
        if (!file_exists($jsonPath)) {
            $this->command->error("File scraped_products.json tidak ditemukan!");
            return;
        }

        $raw = json_decode(file_get_contents($jsonPath), true);
        $products = $raw['data'] ?? [];

        $this->command->info("Memproses " . count($products) . " item dari Adzra Camp...");

        $createdCount = 0;
        $updatedCount = 0;

        foreach ($products as $p) {
            $catName = trim($p['kategori'] ?? 'Outdoor & Camping');
            $isRental = (bool)($p['isForRent'] ?? false);
            $type = $isRental ? 'rental' : 'sale';

            // Kategori
            $category = Category::firstOrCreate(
                ['name' => $catName, 'type' => $type],
                ['slug' => Str::slug($catName) . '-' . $type]
            );

            // Bersihkan nama produk dari tag [SEWA] / [JUAL] agar tampil rapi dan elegan
            $rawName = trim($p['namaProduk'] ?? 'Alat Camping');
            $cleanName = preg_replace('/^\[(?:sewa|jual)\]\s*/i', '', $rawName);
            $cleanName = trim($cleanName);

            $price = (float)($p['harga'] ?? 0);
            $stock = max(1, (int)($p['stok'] ?? 5));
            $imageUrl = $p['gambar'] ?? $p['images'][0] ?? null;
            $deskripsi = $p['deskripsi'] ?? $cleanName;
            $slug = Str::slug($cleanName) . '-' . $type . '-' . substr(md5($p['_id'] ?? $p['id'] ?? rand()), 0, 6);

            $item = Item::updateOrCreate(
                [
                    'name' => $cleanName,
                    'type' => $type,
                ],
                [
                    'category_id' => $category->id,
                    'slug' => $slug,
                    'price' => $price,
                    'stock_total' => $stock,
                    'image_url' => $imageUrl,
                    'description' => $deskripsi,
                    'is_active' => true,
                ]
            );

            if ($item->wasRecentlyCreated) {
                $createdCount++;
            } else {
                $updatedCount++;
            }
        }

        $this->command->info("Selesai! {$createdCount} produk baru ditambahkan, {$updatedCount} produk diperbarui.");
    }
}

function base_url_custom_or_file() {
    return base_path('scraped_products.json');
}
