<?php

namespace Tests\Feature;

use App\Models\Library;
use App\Models\User;
use App\Support\BneSru;
use App\Support\IsbnLookup;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BneTest extends TestCase
{
    use RefreshDatabase;

    private const XML = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<searchRetrieveResponse xmlns="http://www.loc.gov/zing/srw/"><numberOfRecords>1</numberOfRecords><records><record><recordData>
<record xmlns="http://www.loc.gov/MARC21/slim">
<datafield tag="020" ind1=" " ind2=" "><subfield code="a">9788437604947</subfield></datafield>
<datafield tag="041" ind1=" " ind2=" "><subfield code="a">spa</subfield></datafield>
<datafield tag="100" ind1="1" ind2=" "><subfield code="a">Cervantes Saavedra, Miguel de,</subfield></datafield>
<datafield tag="245" ind1="1" ind2="0"><subfield code="a">El ingenioso hidalgo Don Quijote de la Mancha /</subfield><subfield code="b">edición del IV centenario</subfield></datafield>
<datafield tag="264" ind1=" " ind2="1"><subfield code="a">Madrid :</subfield><subfield code="b">Alfaguara,</subfield><subfield code="c">[2004]</subfield></datafield>
<datafield tag="300" ind1=" " ind2=" "><subfield code="a">1376 páginas ;</subfield></datafield>
<datafield tag="700" ind1="1" ind2=" "><subfield code="a">Rico, Francisco,</subfield></datafield>
</record></recordData></record></records></searchRetrieveResponse>
XML;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markInstalled();
        Http::preventStrayRequests();
    }

    public function test_parses_marcxml(): void
    {
        $r = BneSru::parse(self::XML)[0];
        $this->assertSame('El ingenioso hidalgo Don Quijote de la Mancha', $r['title']);
        $this->assertSame('edición del IV centenario', $r['subtitle']);
        $this->assertSame(['Miguel de Cervantes Saavedra', 'Francisco Rico'], $r['authors']);
        $this->assertSame('Alfaguara', $r['publisher']);
        $this->assertSame('2004', $r['published']);
        $this->assertSame(1376, $r['pages']);
        $this->assertSame('9788437604947', $r['isbn']);
        $this->assertSame('BNE', $r['source']);
        $this->assertSame([], BneSru::parse('no es xml'));
    }

    public function test_isbn_lookup_uses_bne_first_and_escapes_query(): void
    {
        Http::fake(['catalogo.bne.es/*' => Http::response(self::XML)]);
        $r = (new IsbnLookup)->find('9788437604947');
        $this->assertSame('BNE', $r['source']);
        Http::assertSent(fn ($req) => str_contains(urldecode($req->url()), 'alma.isbn="9788437604947"') && str_contains($req->url(), 'marcxml'));
        Http::assertSentCount(1);
    }

    public function test_falls_back_when_bne_is_down(): void
    {
        Http::fake([
            'catalogo.bne.es/*' => Http::response('', 500),
            'www.googleapis.com/*' => Http::response(['items' => [['volumeInfo' => ['title' => 'Desde Google']]]]),
        ]);
        $lookup = new IsbnLookup;
        $this->assertSame('Desde Google', $lookup->find('9788437604947')['title']);
        $this->assertStringContainsString('no se pudo consultar', $lookup->notes['BNE']);
    }

    public function test_title_author_search_page_and_prefill(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $user = User::create(['name' => 'U', 'username' => 'bne1', 'email' => 'bne1@example.test', 'password' => 'correct-horse-9']);
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $lib->members()->attach($user->id, ['role' => 'editor']);
        $this->actingAs($user)->withSession(['totp_ok' => true]);
        Http::fake([
            'catalogo.bne.es/*' => Http::response(self::XML),
            'www.googleapis.com/*' => Http::response('x', 500),
        ]);

        $page = $this->get("/bibliotecas/{$lib->id}/catalogo/buscar?title=quijote&author=cervantes")->assertOk()->assertSee('Alfaguara')->assertSee('BNE');
        Http::assertSent(fn ($req) => str_contains(urldecode($req->url()), 'alma.title="quijote" and alma.creator="cervantes"'));

        $this->get("/bibliotecas/{$lib->id}/catalogo/nueva?prefill=1&title=Don+Quijote&authors=Miguel+de+Cervantes|Francisco+Rico&publisher=Alfaguara&published=2004&pages=1376")
            ->assertOk()->assertSee('Don Quijote')->assertSee('Miguel de Cervantes')->assertSee('Francisco Rico')->assertSee('Alfaguara')->assertSee('1376');
    }
}
