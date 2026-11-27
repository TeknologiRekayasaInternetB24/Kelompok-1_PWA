<?php

namespace Tests\Feature;

use Tests\TestCase;

class SearchCatalogFuzzyTest extends TestCase
{
    public function test_can_search_by_partial_or_multiple_words(): void
    {
        // 1. Cari kata tunggal sebagian: "tenda"
        $resTenda = $this->get(route('katalog', ['q' => 'tenda']));
        $resTenda->assertStatus(200);
        $resTenda->assertSee('Tenda', false);

        // 2. Cari multi-kata yang mendekati: "kompor windproof"
        $resKompor = $this->get(route('katalog', ['q' => 'kompor windproof']));
        $resKompor->assertStatus(200);

        // 3. Cari tanpa terhalang filter tersembunyi
        $resGas = $this->get(route('katalog', ['q' => 'gas']));
        $resGas->assertStatus(200);
    }
}
