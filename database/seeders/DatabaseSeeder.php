<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\BundleItem;
use App\Models\Category;
use App\Models\Item;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        $ownerRole = Role::firstOrCreate(['name' => 'owner']);
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $customerRole = Role::firstOrCreate(['name' => 'pelanggan']);

        // 2. Users. Tidak ada password bawaan: akun owner dengan email publik +
        // password umum = panel diambil alih (OWASP A07).
        $password = (string) config('app.seed_password');
        if (strlen($password) < 12) {
            throw new RuntimeException('Isi SEED_DEFAULT_PASSWORD di .env (minimal 12 karakter) sebelum menjalankan seeder.');
        }

        $owner = User::firstOrCreate(
            ['email' => 'owner@adzracamping.com'],
            [
                'name' => 'Adzra Owner',
                'phone' => '081234567890',
                'address' => 'Jl. Merbabu No. 12, Malang',
                'password' => Hash::make($password),
                'is_active' => true,
            ]
        );
        $owner->assignRole($ownerRole);

        $admin = User::firstOrCreate(
            ['email' => 'admin@adzracamping.com'],
            [
                'name' => 'Admin Toko',
                'phone' => '089876543210',
                'address' => 'Jl. Bromo No. 45, Malang',
                'password' => Hash::make($password),
                'is_active' => true,
            ]
        );
        $admin->assignRole($adminRole);

        // Akun pelanggan demo hanya untuk lokal/test, tidak pernah di production.
        if (! app()->isProduction()) {
            User::firstOrCreate(
                ['email' => 'pelanggan@gmail.com'],
                [
                    'name' => 'Budi Santoso',
                    'phone' => '085712345678',
                    'address' => 'Jl. Semeru No. 88, Malang',
                    'password' => Hash::make($password),
                    'is_active' => true,
                ]
            )->assignRole($customerRole);
        }

        // 3. Settings Default
        $defaultSettings = [
            'store_name' => 'Adzra Camping Equipment',
            'store_address' => 'Jl. Merbabu No. 12, Malang, Jawa Timur',
            'store_phone' => '081234567890',
            'whatsapp_number' => '6281234567890',
            'bank_info' => "Bank BCA: 123-456-7890 a/n Adzra Camping\nBank Mandiri: 987-654-3210 a/n Adzra Camping",
            'qris_image_url' => 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?auto=format&fit=crop&w=400&q=80',
            'expire_hours' => '6',
            'terms_and_conditions' => "SYARAT DAN KETENTUAN PENYEWAAN ADZRA CAMPING EQUIPMENT\n\n1. Identitas Penyewa: Penyewa wajib menunjukkan dan mengunggah foto KTP asli yang masih berlaku saat pengambilan alat di toko. Data KTP disimpan secara terenkripsi dan dihapus otomatis setelah seluruh alat dikembalikan dalam kondisi baik dan transaksi selesai (UU PDP No. 27/2022).\n2. Pembayaran & Uang Muka: Booking dianggap sah setelah bukti pembayaran (DP minimal 50% atau Lunas) diverifikasi oleh admin. Sisa pembayaran wajib dilunasi saat serah terima barang di toko.\n3. Periode Sewa: Hitungan sewa per hari kalender. Pengambilan dapat dilakukan mulai pukul 09.00 WIB pada tanggal mulai sewa, dan pengembalian maksimal pukul 20.00 WIB pada tanggal selesai sewa.\n4. Keterlambatan: Denda overtime dihitung otomatis sebesar tarif sewa harian untuk setiap hari kalender keterlambatan.\n5. Kondisi Alat & Kerusakan: Penyewa wajib memeriksa kondisi alat bersama staf kami saat serah terima. Kerusakan alat akibat kelalaian pemakaian dikenakan biaya perbaikan/ganti rugi sesuai taksiran admin.\n6. Kehilangan Alat: Apabila alat hilang, penyewa wajib mengganti biaya senilai alat tersebut dan KTP ditahan sampai kewajiban diselesaikan.\n7. Pembatalan: Pembatalan sepihak setelah verifikasi booking tidak dapat mengembalikan uang muka (DP).\n8. Dengan menekan tombol 'Saya Setuju', penyewa menyatakan telah membaca, memahami, dan tunduk pada seluruh ketentuan ini.",
            'image_domains' => 'images.unsplash.com, drive.google.com, res.cloudinary.com, imgur.com',
        ];

        foreach ($defaultSettings as $key => $val) {
            Setting::firstOrCreate(['key' => $key], ['value' => $val]);
        }

        // 4. Categories
        $catTenda = Category::firstOrCreate(['name' => 'Tenda & Shelter', 'type' => 'rental'], ['slug' => 'tenda-shelter']);
        $catTidur = Category::firstOrCreate(['name' => 'Alat Tidur & Matras', 'type' => 'rental'], ['slug' => 'alat-tidur-matras']);
        $catMasak = Category::firstOrCreate(['name' => 'Alat Masak & Dapur', 'type' => 'rental'], ['slug' => 'alat-masak-dapur']);
        $catPenerangan = Category::firstOrCreate(['name' => 'Lampu & Penerangan', 'type' => 'rental'], ['slug' => 'lampu-penerangan']);
        $catJual = Category::firstOrCreate(['name' => 'Aksesoris & Consumables', 'type' => 'sale'], ['slug' => 'aksesoris-consumables']);

        // 5. Items Rental
        $tenda4 = Item::firstOrCreate(
            ['name' => 'Tenda Dome Kapasitas 4 Orang (Double Layer)'],
            [
                'category_id' => $catTenda->id,
                'slug' => 'tenda-dome-kapasitas-4-orang',
                'type' => 'rental',
                'price' => 45000,
                'stock_total' => 15,
                'image_url' => 'https://images.unsplash.com/photo-1510312305653-8ed496efae75?auto=format&fit=crop&w=600&q=80',
                'description' => 'Tenda waterproof double layer kapasitas 4 orang, frame fiber kuat, ventilasi udara optimal, cocok untuk gunung dan pantai.',
                'is_active' => true,
            ]
        );

        $tenda2 = Item::firstOrCreate(
            ['name' => 'Tenda Ultralight Kapasitas 2 Orang'],
            [
                'category_id' => $catTenda->id,
                'slug' => 'tenda-ultralight-2-orang',
                'type' => 'rental',
                'price' => 35000,
                'stock_total' => 10,
                'image_url' => 'https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?auto=format&fit=crop&w=600&q=80',
                'description' => 'Tenda ringan khusus pendakian cepat berdua, tahan angin dan hujan lebat.',
                'is_active' => true,
            ]
        );

        $sleepingBag = Item::firstOrCreate(
            ['name' => 'Sleeping Bag Polar Bulu Hangat'],
            [
                'category_id' => $catTidur->id,
                'slug' => 'sleeping-bag-polar-bulu',
                'type' => 'rental',
                'price' => 12000,
                'stock_total' => 25,
                'image_url' => 'https://images.unsplash.com/photo-1520095972714-909e91b038e5?auto=format&fit=crop&w=600&q=80',
                'description' => 'Sleeping bag tebal dengan lapisan polar halus, menjaga suhu tubuh tetap nyaman hingga 5 derajat celcius.',
                'is_active' => true,
            ]
        );

        $matras = Item::firstOrCreate(
            ['name' => 'Matras Foil Aluminium Isolasi'],
            [
                'category_id' => $catTidur->id,
                'slug' => 'matras-foil-aluminium',
                'type' => 'rental',
                'price' => 6000,
                'stock_total' => 30,
                'image_url' => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=600&q=80',
                'description' => 'Matras aluminium foil penahan dingin tanah, ukuran lebar dan nyaman untuk tidur.',
                'is_active' => true,
            ]
        );

        $kompor = Item::firstOrCreate(
            ['name' => 'Kompor Portable Camping Windproof'],
            [
                'category_id' => $catMasak->id,
                'slug' => 'kompor-portable-camping-windproof',
                'type' => 'rental',
                'price' => 15000,
                'stock_total' => 20,
                'image_url' => 'https://images.unsplash.com/photo-1547847244-67d4f9389279?auto=format&fit=crop&w=600&q=80',
                'description' => 'Kompor lipat anti angin kencang model bunga, api stabil dan hemat konsumsi gas.',
                'is_active' => true,
            ]
        );

        $nesting = Item::firstOrCreate(
            ['name' => 'Cooking Set / Nesting Outdoor 4-in-1'],
            [
                'category_id' => $catMasak->id,
                'slug' => 'cooking-set-nesting-outdoor-4in1',
                'type' => 'rental',
                'price' => 15000,
                'stock_total' => 18,
                'image_url' => 'https://images.unsplash.com/photo-1517824806704-9040b037703b?auto=format&fit=crop&w=600&q=80',
                'description' => 'Set alat masak lengkap: panci utama, teflon mini, wadah mangkok, dan spatula.',
                'is_active' => true,
            ]
        );

        $lentera = Item::firstOrCreate(
            ['name' => 'Lentera Tenda LED Rechargeable'],
            [
                'category_id' => $catPenerangan->id,
                'slug' => 'lentera-tenda-led-rechargeable',
                'type' => 'rental',
                'price' => 10000,
                'stock_total' => 25,
                'image_url' => 'https://images.unsplash.com/photo-1508873696983-2df5293cb395?auto=format&fit=crop&w=600&q=80',
                'description' => 'Lampu gantung tenda super terang dengan baterai tahan 15 jam dan fitur powerbank darurat.',
                'is_active' => true,
            ]
        );

        $headlamp = Item::firstOrCreate(
            ['name' => 'Headlamp LED Cree Sensor Gerak'],
            [
                'category_id' => $catPenerangan->id,
                'slug' => 'headlamp-led-cree',
                'type' => 'rental',
                'price' => 8000,
                'stock_total' => 20,
                'image_url' => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=600&q=80',
                'description' => 'Senter kepala untuk trekking malam hari dengan sensor lambaian tangan on/off otomatis.',
                'is_active' => true,
            ]
        );

        // 6. Items Sale (Barang Jual)
        Item::firstOrCreate(
            ['name' => 'Tabung Gas Kaleng Camping 230g'],
            [
                'category_id' => $catJual->id,
                'slug' => 'gas-kaleng-camping-230g',
                'type' => 'sale',
                'price' => 18000,
                'stock_total' => 50,
                'image_url' => 'https://images.unsplash.com/photo-1526778548025-fa2f459cd5c1?auto=format&fit=crop&w=600&q=80',
                'description' => 'Gas butana murni untuk kompor camping portable, isi penuh dan segel pabrik.',
                'is_active' => true,
            ]
        );

        Item::firstOrCreate(
            ['name' => 'Jas Hujan Ponco Parasut Anti Air'],
            [
                'category_id' => $catJual->id,
                'slug' => 'jas-hujan-ponco-parasut',
                'type' => 'sale',
                'price' => 35000,
                'stock_total' => 25,
                'image_url' => 'https://images.unsplash.com/photo-1515694346937-94d85e41e6f0?auto=format&fit=crop&w=600&q=80',
                'description' => 'Jas hujan model ponco serbaguna, dapat dijadikan flysheet darurat.',
                'is_active' => true,
            ]
        );

        Item::firstOrCreate(
            ['name' => 'Baterai AAA Alkaline (Isi 4 Pcs)'],
            [
                'category_id' => $catJual->id,
                'slug' => 'baterai-aaa-alkaline-4pcs',
                'type' => 'sale',
                'price' => 22000,
                'stock_total' => 40,
                'image_url' => 'https://images.unsplash.com/photo-1584679109597-c656b19974c9?auto=format&fit=crop&w=600&q=80',
                'description' => 'Baterai tahan lama untuk headlamp dan senter gunung Anda.',
                'is_active' => true,
            ]
        );

        // 7. Bundles
        $bundleKeluarga = Bundle::firstOrCreate(
            ['name' => 'Paket Camping Berempat Komplit'],
            [
                'slug' => 'paket-camping-berempat-komplit',
                'price' => 95000, // hemat dibanding sewa terpisah (normal 115rb)
                'image_url' => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=600&q=80',
                'description' => 'Paket paling favorit untuk liburan keluarga atau 4 sahabat! Sudah termasuk tenda 4P, 4 sleeping bag, 2 matras foil, 1 kompor windproof, 1 cooking set, dan 1 lentera tenda.',
                'is_active' => true,
            ]
        );

        BundleItem::firstOrCreate(['bundle_id' => $bundleKeluarga->id, 'item_id' => $tenda4->id], ['qty' => 1]);
        BundleItem::firstOrCreate(['bundle_id' => $bundleKeluarga->id, 'item_id' => $sleepingBag->id], ['qty' => 4]);
        BundleItem::firstOrCreate(['bundle_id' => $bundleKeluarga->id, 'item_id' => $matras->id], ['qty' => 2]);
        BundleItem::firstOrCreate(['bundle_id' => $bundleKeluarga->id, 'item_id' => $kompor->id], ['qty' => 1]);
        BundleItem::firstOrCreate(['bundle_id' => $bundleKeluarga->id, 'item_id' => $nesting->id], ['qty' => 1]);
        BundleItem::firstOrCreate(['bundle_id' => $bundleKeluarga->id, 'item_id' => $lentera->id], ['qty' => 1]);

        $bundleDuo = Bundle::firstOrCreate(
            ['name' => 'Paket Duo Summit (2 Orang)'],
            [
                'slug' => 'paket-duo-summit-2-orang',
                'price' => 60000,
                'image_url' => 'https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?auto=format&fit=crop&w=600&q=80',
                'description' => 'Paket pendakian ringkas dan efisien untuk 2 pendaki: 1 Tenda Ultralight 2P, 2 Sleeping Bag Polar, 1 Matras Foil, dan 1 Kompor Windproof.',
                'is_active' => true,
            ]
        );

        BundleItem::firstOrCreate(['bundle_id' => $bundleDuo->id, 'item_id' => $tenda2->id], ['qty' => 1]);
        BundleItem::firstOrCreate(['bundle_id' => $bundleDuo->id, 'item_id' => $sleepingBag->id], ['qty' => 2]);
        BundleItem::firstOrCreate(['bundle_id' => $bundleDuo->id, 'item_id' => $matras->id], ['qty' => 1]);
        BundleItem::firstOrCreate(['bundle_id' => $bundleDuo->id, 'item_id' => $kompor->id], ['qty' => 1]);

        $this->call(PromoCodeSeeder::class);
    }
}
