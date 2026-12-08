<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use Tests\TestCase;

class CatalogFilterTest extends TestCase
{
    public function test_sort_by_price_and_stable_pagination(): void
    {
        $cheap = $this->get('/katalog?urut=termurah')->assertOk()->viewData('items');
        $prices = $cheap->getCollection()->pluck('price')->map(fn ($p) => (float) $p)->all();
        $sorted = $prices;
        sort($sorted);
        $this->assertSame($sorted, $prices);

        $expensive = $this->get('/katalog?urut=termahal')->viewData('items')->first();
        $this->assertEquals(Item::where('is_active', true)->max('price'), $expensive->price);

        // Halaman 1 dan 2 tidak boleh berisi barang yang sama
        $p1 = $this->get('/katalog')->viewData('items')->pluck('id');
        $p2 = $this->get('/katalog?page=2')->viewData('items')->pluck('id');
        $this->assertEmpty($p1->intersect($p2));

        // Nilai urut asing jatuh ke "relevan", bukan error
        $this->get('/katalog?urut=DROP')->assertOk()->assertViewHas('sort', 'relevan');
    }

    public function test_search_puts_name_matches_before_description_matches(): void
    {
        $items = $this->get('/katalog?q=tenda')->viewData('items')->getCollection();
        $firstDescOnly = $items->search(fn ($i) => stripos($i->name, 'tenda') === false);

        if ($firstDescOnly !== false) {
            $this->assertTrue($items->slice($firstDescOnly)->every(fn ($i) => stripos($i->name, 'tenda') === false));
        }
        $this->assertStringContainsStringIgnoringCase('tenda', $items->first()->name);
    }

    public function test_hide_out_of_stock_filters_in_query_and_count(): void
    {
        $item = Item::create([
            'category_id' => Category::firstOrFail()->id,
            'name' => 'Zz Tenda Habis Uji',
            'type' => 'rental',
            'price' => 1000,
            'stock_total' => 0,
            'description' => 'uji',
            'is_active' => true,
        ]);

        $this->get('/katalog?q=Habis+Uji')->assertSee($item->name);

        $res = $this->get('/katalog?q=Habis+Uji&tersedia=1')->assertOk()->assertDontSee($item->name);
        $this->assertSame(0, $res->viewData('items')->total());
        $res->assertSee('Hanya yang tersedia');
    }

    public function test_every_filter_control_belongs_to_the_single_search_form(): void
    {
        $cat = Category::firstOrFail();
        $html = $this->get('/katalog?categories[]='.$cat->id.'&q=gas')->assertOk()->getContent();

        // Kategori yang dicentang ikut terkirim saat pengguna mencari kata lain
        $this->assertMatchesRegularExpression('/name="categories\[\]" value="'.$cat->id.'" form="katalogForm"\s+checked/', $html);
        foreach (['name="urut"', 'name="tersedia"', 'name="types[]"', 'name="start_date"'] as $field) {
            $this->assertMatchesRegularExpression('/'.preg_quote($field, '/').'[^>]*form="katalogForm"|form="katalogForm"[^>]*'.preg_quote($field, '/').'/', $html, $field);
        }
        $this->assertStringNotContainsString('Traveloka', $html);
    }

    public function test_active_filter_chip_removes_only_its_own_filter(): void
    {
        [$a, $b] = Category::orderBy('id')->take(2)->pluck('id')->all();
        $html = $this->get("/katalog?categories[]={$a}&categories[]={$b}&urut=termurah")->getContent();

        preg_match('/aria-label="Filter aktif">(.*?)<\/ul>/s', $html, $list);
        preg_match_all('/href="([^"]+)"/', $list[1] ?? '', $hrefs);
        $this->assertCount(2, $hrefs[1]);

        // Chip kategori A: membuang A, mempertahankan B dan urutan
        parse_str(parse_url(html_entity_decode($hrefs[1][0]), PHP_URL_QUERY), $query);
        $this->assertSame([(string) $b], array_values($query['categories']));
        $this->assertSame('termurah', $query['urut']);
    }

    public function test_category_counts_follow_type_filter(): void
    {
        $cat = Category::firstOrFail();
        $rental = Item::where('is_active', true)->where('category_id', $cat->id)->where('type', 'rental')->count();

        $counts = $this->get('/katalog?types[]=rental')->viewData('categoryCounts');
        $this->assertSame($rental, (int) ($counts[$cat->id] ?? 0));
    }
}
