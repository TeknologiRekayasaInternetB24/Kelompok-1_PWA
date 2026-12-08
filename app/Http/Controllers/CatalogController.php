<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Category;
use App\Models\Item;
use App\Models\Promotion;
use App\Services\StockService;
use App\Support\RentalPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/** Halaman publik: beranda, katalog, detail barang & paket (PRD FR-02, FR-03). */
class CatalogController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function home(): View
    {
        $promotions = Promotion::where('is_active', true)->orderBy('order_position')->get();

        $popularItems = Item::where('is_active', true)
            ->with('category:id,name')
            ->orderBy('type')
            ->take(8)
            ->get();

        $googleReviews = Cache::remember('google_reviews', now()->addDay(), function () {
            $path = base_path('google_maps_reviews_scraped.json');

            return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?? []) : [];
        });

        return view('frontend.home', compact('promotions', 'popularItems', 'googleReviews'));
    }

    public function katalog(Request $request): View
    {
        $period = RentalPeriod::fromInput($request->query('start_date'), $request->query('end_date'));
        $startDate = $period->start;
        $endDate = $period->end;

        $query = Item::query()->where('is_active', true)->with('category:id,name');

        $term = $request->filled('q') ? mb_substr(trim(strip_tags((string) $request->query('q'))), 0, 100) : '';
        if ($term !== '') {
            $words = array_slice(array_filter(explode(' ', $term), fn ($w) => mb_strlen($w) >= 2), 0, 5);

            $query->where(function ($q) use ($term, $words) {
                $q->where('name', 'like', $this->like($term))
                    ->orWhere('description', 'like', $this->like($term))
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $this->like($term)));

                foreach ($words as $word) {
                    $q->orWhere('name', 'like', $this->like($word))
                        ->orWhere('description', 'like', $this->like($word));
                }
            });
        }

        $selectedTypes = array_values(array_intersect((array) $request->query('types', []), ['rental', 'sale']));
        if ($selectedTypes === [] && in_array($request->query('type'), ['rental', 'sale'], true)) {
            $selectedTypes = [$request->query('type')];
        }
        if (count($selectedTypes) === 1) {
            $query->where('type', $selectedTypes[0]);
        }

        $categoryIds = array_filter(array_map('intval', (array) $request->query('categories', [])));
        if ($categoryIds === [] && (int) $request->query('category') > 0) {
            $categoryIds = [(int) $request->query('category')];
        }
        if ($categoryIds !== []) {
            $query->whereIn('category_id', $categoryIds);
        }

        $hideOut = $request->boolean('tersedia');
        if ($hideOut) {
            // shortcut: stok dihitung untuk semua barang yang cocok (~100 baris), ganti ke subquery SQL kalau katalog ribuan barang
            $candidates = (clone $query)->get(['id', 'type', 'stock_total']);
            $stock = $this->stock->availableForItems($candidates, $startDate, $endDate);
            $query->whereIn('id', array_keys(array_filter($stock)));
        }

        $sort = in_array($request->query('urut'), ['termurah', 'termahal', 'nama'], true) ? $request->query('urut') : 'relevan';
        match ($sort) {
            'termurah' => $query->orderBy('price'),
            'termahal' => $query->orderByDesc('price'),
            'nama' => $query->orderBy('name'),
            default => $term !== ''
                // Barang yang namanya cocok tampil sebelum yang cocok di deskripsi saja
                ? $query->orderByRaw('CASE WHEN name LIKE ? THEN 0 ELSE 1 END', [$this->like($term)])->orderBy('name')
                : $query->orderBy('type')->orderBy('name'),
        };
        $query->orderBy('id'); // urutan stabil antar halaman

        $items = $query->paginate(12)->withQueryString();

        // Stok per tanggal dihitung massal (2 query), bukan per item di view
        $available = $this->stock->availableForItems($items->getCollection(), $startDate, $endDate);
        $items->getCollection()->each(fn (Item $item) => $item->setAttribute('available', $available[$item->id] ?? 0));

        $categories = Category::orderBy('name')->get(['id', 'name', 'type']);
        $categoryCounts = Item::where('is_active', true)
            ->when(count($selectedTypes) === 1, fn ($q) => $q->where('type', $selectedTypes[0]))
            ->groupBy('category_id')->selectRaw('category_id, count(*) as total')->pluck('total', 'category_id');

        return view('frontend.katalog', compact('items', 'categories', 'categoryCounts', 'categoryIds', 'selectedTypes', 'startDate', 'endDate', 'sort', 'hideOut'));
    }

    public function itemDetail(string $slug): View
    {
        $item = Item::where('slug', $slug)->where('is_active', true)->with('category:id,name')->firstOrFail();

        return view('frontend.detail_item', compact('item'));
    }

    public function paket(): View
    {
        $bundles = Bundle::where('is_active', true)->with('bundleItems.item')->get();

        return view('frontend.paket', compact('bundles'));
    }

    public function paketDetail(string $slug): View
    {
        $bundle = Bundle::where('slug', $slug)->where('is_active', true)->with('bundleItems.item')->firstOrFail();

        return view('frontend.detail_paket', compact('bundle'));
    }

    /** Escape wildcard LIKE agar input % dan _ diperlakukan sebagai teks biasa. */
    private function like(string $value): string
    {
        return '%'.addcslashes($value, '\\%_').'%';
    }
}
