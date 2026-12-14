<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class KasirApiTest extends TestCase
{
    use RefreshDatabase;

    /** Menyiapkan database bersih dan pengguna admin untuk setiap skenario API. */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    /** Memastikan akun kasir tidak dapat memakai endpoint yang khusus admin. */
    public function test_kasir_tidak_bisa_mengubah_kategori_dan_produk(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);
        $this->actingAs($kasir);

        $this->postJson('/api/kategori', ['nama' => 'Minuman'])
            ->assertForbidden();

        $this->postJson('/api/produk', [
            'kategori_id' => 1,
            'nama' => 'Kopi',
            'harga' => 12000,
            'stok' => 5,
            'emoji' => '☕',
        ])->assertForbidden();

        $this->get('/api/produk/export')
            ->assertForbidden();
    }

    /** Memastikan navigasi admin membuka laporan tanpa menyediakan halaman kasir. */
    public function test_admin_hanya_mendapatkan_navigasi_laporan_dan_manajemen(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-page="reports"', false)
            ->assertDontSee('data-page="cashier"', false);
    }

    /** Menguji seluruh operasi dasar kategori melalui API. */
    public function test_kategori_bisa_dibuat_diperbarui_dilihat_dan_dihapus(): void
    {
        $kategori = $this->postJson('/api/kategori', [
            'nama' => 'Minuman',
        ])->assertCreated()
            ->assertJsonPath('name', 'Minuman')
            ->json();

        $this->putJson('/api/kategori/'.$kategori['id'], [
            'nama' => 'Kopi',
        ])->assertOk()
            ->assertJsonPath('name', 'Kopi');

        $this->getJson('/api/kategori')
            ->assertOk()
            ->assertJsonPath('0.name', 'Kopi');

        $this->deleteJson('/api/kategori/'.$kategori['id'])->assertOk();
        $this->assertDatabaseMissing('kategoris', ['id' => $kategori['id']]);
    }

    /** Memastikan detail kategori hanya menampilkan produk yang terkait dengannya. */
    public function test_detail_kategori_menampilkan_daftar_produk_kategori_tersebut(): void
    {
        $makanan = Kategori::create(['nama' => 'Makanan']);
        $minuman = Kategori::create(['nama' => 'Minuman']);
        Produk::create([
            'kategori_id' => $makanan->id,
            'nama' => 'Nasi Goreng',
            'harga' => 25000,
            'stok' => 4,
            'emoji' => '🍛',
        ]);
        Produk::create([
            'kategori_id' => $minuman->id,
            'nama' => 'Es Teh',
            'harga' => 8000,
            'stok' => 10,
            'emoji' => '🧋',
        ]);

        $this->getJson('/api/kategori/'.$makanan->id)
            ->assertOk()
            ->assertJsonPath('name', 'Makanan')
            ->assertJsonPath('product_count', 1)
            ->assertJsonPath('products.0.name', 'Nasi Goreng')
            ->assertJsonMissing(['name' => 'Es Teh']);
    }

    /** Memastikan kategori yang masih memiliki produk tidak dapat dihapus. */
    public function test_kategori_yang_digunakan_produk_tidak_bisa_dihapus(): void
    {
        $kategori = Kategori::create(['nama' => 'Minuman']);
        Produk::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi',
            'harga' => 12000,
            'stok' => 5,
            'emoji' => '☕',
        ]);

        $this->deleteJson('/api/kategori/'.$kategori->id)
            ->assertUnprocessable();
        $this->assertDatabaseHas('kategoris', ['id' => $kategori->id]);
    }

    /** Menguji pembuatan dan penghapusan produk melalui API. */
    public function test_produk_bisa_dibuat_dan_dihapus_melalui_api(): void
    {
        $kategori = Kategori::create(['nama' => 'Minuman']);

        $produk = $this->postJson('/api/produk', [
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi',
            'harga' => 12000,
            'stok' => 5,
            'emoji' => '☕',
        ])->assertCreated()
            ->assertJsonPath('name', 'Kopi')
            ->assertJsonPath('category', 'Minuman')
            ->json();

        $this->deleteJson('/api/produk/'.$produk['id'])->assertOk();
        $this->assertDatabaseMissing('produks', ['id' => $produk['id']]);
    }

    /** Memastikan total, kembalian, rincian, dan stok dihitung saat checkout. */
    public function test_transaksi_menghitung_total_dan_mengurangi_stok(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'name' => 'Siti Kasir']);
        $this->actingAs($kasir);
        $kategori = Kategori::create(['nama' => 'Minuman']);
        $produk = Produk::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi',
            'harga' => 12000,
            'stok' => 5,
            'emoji' => '☕',
        ]);

        $this->postJson('/api/transaksi', [
            'dibayar' => 30000,
            'items' => [
                ['produk_id' => $produk->id, 'jumlah' => 2],
            ],
        ])->assertCreated()
            ->assertJsonPath('total', 24000)
            ->assertJsonPath('paid', 30000)
            ->assertJsonPath('change', 6000)
            ->assertJsonPath('items.0.name', 'Kopi')
            ->assertJsonPath('cashierName', 'Siti Kasir');

        $this->assertDatabaseHas('transaksis', ['kasir_id' => $kasir->id]);
        $this->assertDatabaseHas('produks', [
            'id' => $produk->id,
            'stok' => 3,
        ]);
        $this->assertDatabaseHas('detail_transaksis', [
            'produk_id' => $produk->id,
            'nama_produk' => 'Kopi',
            'harga' => 12000,
            'jumlah' => 2,
        ]);
    }

    /** Memastikan checkout dibatalkan seluruhnya jika stok tidak mencukupi. */
    public function test_transaksi_ditolak_jika_stok_tidak_cukup(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $kategori = Kategori::create(['nama' => 'Minuman']);
        $produk = Produk::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi',
            'harga' => 12000,
            'stok' => 1,
            'emoji' => '☕',
        ]);

        $this->postJson('/api/transaksi', [
            'dibayar' => 30000,
            'items' => [
                ['produk_id' => $produk->id, 'jumlah' => 2],
            ],
        ])->assertUnprocessable();

        $this->assertDatabaseCount('transaksis', 0);
        $this->assertDatabaseHas('produks', [
            'id' => $produk->id,
            'stok' => 1,
        ]);
    }

    /** Memastikan pembayaran kurang tidak membuat transaksi atau mengubah stok. */
    public function test_transaksi_ditolak_jika_pembayaran_kurang(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $kategori = Kategori::create(['nama' => 'Minuman']);
        $produk = Produk::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi',
            'harga' => 12000,
            'stok' => 5,
            'emoji' => '☕',
        ]);

        $this->postJson('/api/transaksi', [
            'dibayar' => 10000,
            'items' => [
                ['produk_id' => $produk->id, 'jumlah' => 1],
            ],
        ])->assertUnprocessable();

        $this->assertDatabaseCount('transaksis', 0);
        $this->assertDatabaseHas('produks', [
            'id' => $produk->id,
            'stok' => 5,
        ]);
    }

    /** Memastikan trigger database menolak rincian yang akan membuat stok negatif. */
    public function test_trigger_mencegah_detail_transaksi_mengurangi_stok_di_bawah_nol(): void
    {
        $kategori = Kategori::create(['nama' => 'Minuman']);
        $produk = Produk::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi',
            'harga' => 12000,
            'stok' => 1,
            'emoji' => '☕',
        ]);
        $transaksi = Transaksi::create([
            'nomor' => 'TRX-TRIGGER1',
            'total' => 24000,
            'dibayar' => 24000,
            'kembalian' => 0,
        ]);

        try {
            $transaksi->detail()->create([
                'produk_id' => $produk->id,
                'nama_produk' => 'Kopi',
                'emoji' => '☕',
                'harga' => 12000,
                'jumlah' => 2,
            ]);
            $this->fail('Trigger seharusnya menolak transaksi dengan stok yang tidak cukup.');
        } catch (QueryException) {
            $this->assertDatabaseHas('produks', ['id' => $produk->id, 'stok' => 1]);
            $this->assertDatabaseCount('detail_transaksis', 0);
        }
    }

    /** Memeriksa file Excel stok, filter kategori, isi sheet, dan validitas XML-nya. */
    public function test_admin_bisa_export_stok_produk_ke_excel_dengan_filter_kategori(): void
    {
        $makanan = Kategori::create(['nama' => 'Makanan']);
        $minuman = Kategori::create(['nama' => 'Minuman']);

        Produk::create([
            'kategori_id' => $makanan->id,
            'nama' => 'Nasi Goreng Spesial',
            'harga' => 25000,
            'stok' => 12,
            'emoji' => '🍛',
        ]);
        Produk::create([
            'kategori_id' => $makanan->id,
            'nama' => 'Mie Ayam Bakso',
            'harga' => 20000,
            'stok' => 0,
            'emoji' => '🍜',
        ]);
        Produk::create([
            'kategori_id' => $minuman->id,
            'nama' => 'Es Teh Manis',
            'harga' => 8000,
            'stok' => 30,
            'emoji' => '🧋',
        ]);

        $response = $this->get('/api/produk/export?kategori=Makanan');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('stok-produk-makanan-', $disposition);
        $this->assertStringContainsString('.xlsx', $disposition);

        $tempPath = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        $this->assertNotFalse($tempPath);
        file_put_contents($tempPath, $response->getContent());

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tempPath) === true);

        try {
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
            $stylesXml = $zip->getFromName('xl/styles.xml');
            $workbookXml = $zip->getFromName('xl/workbook.xml');
            $contentTypesXml = $zip->getFromName('[Content_Types].xml');

            $this->assertIsString($sheetXml);
            $this->assertIsString($sharedStringsXml);
            $this->assertIsString($stylesXml);
            $this->assertIsString($workbookXml);
            $this->assertIsString($contentTypesXml);

            foreach ([$sheetXml, $sharedStringsXml, $stylesXml, $workbookXml, $contentTypesXml] as $xmlContent) {
                $dom = new \DOMDocument;
                $this->assertTrue($dom->loadXML($xmlContent));
            }

            $this->assertStringContainsString('Nasi Goreng Spesial', $sharedStringsXml);
            $this->assertStringContainsString('Mie Ayam Bakso', $sharedStringsXml);
            $this->assertStringContainsString('Habis', $sharedStringsXml);
            $this->assertStringContainsString('Aman', $sharedStringsXml);
            $this->assertStringContainsString('300000', $sheetXml);
            $this->assertStringNotContainsString('Es Teh Manis', $sharedStringsXml);
        } finally {
            $zip->close();
            @unlink($tempPath);
        }
    }

    /** Memastikan admin dapat mengekspor transaksi untuk tanggal lokal terpilih. */
    public function test_admin_bisa_export_penjualan_hari_ini_ke_excel(): void
    {
        $kategori = Kategori::create(['nama' => 'Makanan']);
        $nasi = Produk::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Nasi Goreng',
            'harga' => 25000,
            'stok' => 20,
            'emoji' => '🍛',
        ]);
        $teh = Produk::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Teh Hangat',
            'harga' => 5000,
            'stok' => 20,
            'emoji' => '🍵',
        ]);

        // Transaksi kemarin (2026-12-07 10:00 UTC = 17:00 WIB) -> harus dikecualikan
        $kemarin = Transaksi::create([
            'nomor' => 'TRX-KEMARIN1',
            'total' => 25000,
            'dibayar' => 25000,
            'kembalian' => 0,
        ]);
        $kemarin->forceFill([
            'created_at' => Carbon::create(2026, 12, 7, 10, 0, 0, 'UTC'),
            'updated_at' => Carbon::create(2026, 12, 7, 10, 0, 0, 'UTC'),
        ])->save();
        $kemarin->detail()->create([
            'produk_id' => $nasi->id,
            'nama_produk' => 'Nasi Goreng',
            'emoji' => '🍛',
            'harga' => 25000,
            'jumlah' => 1,
        ]);

        // Transaksi hari ini WIB (2026-12-07 20:00 UTC = 2026-12-08 03:00 WIB) -> harus masuk
        $hariIni1 = Transaksi::create([
            'nomor' => 'TRX-HARIINI1',
            'total' => 55000,
            'dibayar' => 60000,
            'kembalian' => 5000,
        ]);
        $hariIni1->forceFill([
            'created_at' => Carbon::create(2026, 12, 7, 20, 0, 0, 'UTC'),
            'updated_at' => Carbon::create(2026, 12, 7, 20, 0, 0, 'UTC'),
        ])->save();
        $hariIni1->detail()->create([
            'produk_id' => $nasi->id,
            'nama_produk' => 'Nasi Goreng',
            'emoji' => '🍛',
            'harga' => 25000,
            'jumlah' => 2,
        ]);
        $hariIni1->detail()->create([
            'produk_id' => $teh->id,
            'nama_produk' => 'Teh Hangat',
            'emoji' => '🍵',
            'harga' => 5000,
            'jumlah' => 1,
        ]);

        // Transaksi hari ini WIB (2026-12-08 01:00 UTC = 2026-12-08 08:00 WIB) -> harus masuk
        $hariIni2 = Transaksi::create([
            'nomor' => 'TRX-HARIINI2',
            'total' => 25000,
            'dibayar' => 30000,
            'kembalian' => 5000,
        ]);
        $hariIni2->forceFill([
            'created_at' => Carbon::create(2026, 12, 8, 1, 0, 0, 'UTC'),
            'updated_at' => Carbon::create(2026, 12, 8, 1, 0, 0, 'UTC'),
        ])->save();
        $hariIni2->detail()->create([
            'produk_id' => $nasi->id,
            'nama_produk' => 'Nasi Goreng',
            'emoji' => '🍛',
            'harga' => 25000,
            'jumlah' => 1,
        ]);

        $response = $this->get('/api/transaksi/export?tanggal=2026-12-08&tz=Asia/Jakarta');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('penjualan-harian-2026-12-08.xlsx', $disposition);

        $tempPath = tempnam(sys_get_temp_dir(), 'test_sales_xlsx_');
        $this->assertNotFalse($tempPath);
        file_put_contents($tempPath, $response->getContent());

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tempPath) === true);

        try {
            $sheet1Xml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $sheet2Xml = $zip->getFromName('xl/worksheets/sheet2.xml');
            $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
            $workbookXml = $zip->getFromName('xl/workbook.xml');
            $workbookRelsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
            $contentTypesXml = $zip->getFromName('[Content_Types].xml');

            $this->assertIsString($sheet1Xml);
            $this->assertIsString($sheet2Xml);
            $this->assertIsString($sharedStringsXml);
            $this->assertIsString($workbookXml);
            $this->assertIsString($workbookRelsXml);
            $this->assertIsString($contentTypesXml);

            foreach ([$sheet1Xml, $sheet2Xml, $sharedStringsXml, $workbookXml, $workbookRelsXml, $contentTypesXml] as $xmlContent) {
                $dom = new \DOMDocument;
                $this->assertTrue($dom->loadXML($xmlContent));
            }

            $this->assertStringContainsString('TRX-HARIINI1', $sharedStringsXml);
            $this->assertStringContainsString('TRX-HARIINI2', $sharedStringsXml);
            $this->assertStringContainsString('2 transaksi', $sharedStringsXml);
            $this->assertStringContainsString('80000', $sheet1Xml);
            $this->assertStringNotContainsString('TRX-KEMARIN1', $sharedStringsXml);

            // Rekap produk di sheet2: Nasi Goreng 3x (75000), Teh Hangat 1x (5000)
            $this->assertStringContainsString('Nasi Goreng', $sharedStringsXml);
            $this->assertStringContainsString('75000', $sheet2Xml);
            $this->assertStringContainsString('Teh Hangat', $sharedStringsXml);
            $this->assertStringContainsString('80000', $sheet2Xml);
        } finally {
            $zip->close();
            @unlink($tempPath);
        }
    }

    /** Memastikan endpoint ekspor Excel penjualan ditolak untuk akun kasir. */
    public function test_kasir_tidak_bisa_export_penjualan_ke_excel(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get('/api/transaksi/export?tanggal=2026-12-08&tz=Asia/Jakarta')
            ->assertForbidden();
    }

    /** Memastikan admin tidak dapat menggunakan endpoint untuk membuat transaksi. */
    public function test_admin_tidak_bisa_membuat_transaksi(): void
    {
        $this->postJson('/api/transaksi', [
            'dibayar' => 1000,
            'items' => [['produk_id' => 1, 'jumlah' => 1]],
        ])->assertForbidden();

        $this->assertDatabaseCount('transaksis', 0);
    }

    /** Memastikan kasir tidak dapat mengekspor laporan PDF admin. */
    public function test_kasir_tidak_bisa_export_laporan_penjualan_ke_pdf(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']));

        $this->get('/api/transaksi/export/pdf?tanggal=2026-12-08&tz=Asia/Jakarta')
            ->assertForbidden();
    }

    /** Memastikan admin dapat mengekspor laporan PDF dengan header unduhan benar. */
    public function test_admin_bisa_export_laporan_penjualan_ke_pdf(): void
    {
        $transaksi = Transaksi::create([
            'nomor' => 'TRX-PDFTEST1',
            'total' => 12000,
            'dibayar' => 15000,
            'kembalian' => 3000,
        ]);
        $transaksi->forceFill([
            'created_at' => Carbon::create(2026, 12, 7, 20, 0, 0, 'UTC'),
            'updated_at' => Carbon::create(2026, 12, 7, 20, 0, 0, 'UTC'),
        ])->save();
        $transaksi->detail()->create([
            'produk_id' => null,
            'nama_produk' => 'Kopi',
            'emoji' => '☕',
            'harga' => 12000,
            'jumlah' => 1,
        ]);

        $response = $this->get('/api/transaksi/export/pdf?tanggal=2026-12-08&tz=Asia/Jakarta');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="penjualan-harian-2026-12-08.pdf"');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }
}
