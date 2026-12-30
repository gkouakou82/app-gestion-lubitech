<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Stock\StockSupplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class AdminImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_import_and_update_clients_from_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $csv = "Nom;Entreprise;Pays;Telephone;Email;Adresse\n"
            ."Kouassi Jean;IVOIRE TECH;Côte d'Ivoire;0707010203;jean@ivoiretech.ci;Abidjan\n"
            ."Awa Traore;SOLAR CI;Côte d'Ivoire;0505040302;awa@solar.ci;Yopougon\n";

        $file = UploadedFile::fake()->createWithContent('clients.csv', $csv);

        $this->actingAs($admin)
            ->post(route('admin.imports.preview'), [
                'target' => 'clients',
                'update_existing' => '1',
                'file' => $file,
            ])
            ->assertRedirect(route('admin.imports.index'));

        $this->actingAs($admin)
            ->post(route('admin.imports.confirm'))
            ->assertRedirect(route('admin.imports.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clients', ['name' => 'Kouassi Jean', 'company' => 'IVOIRE TECH', 'email' => 'jean@ivoiretech.ci']);
        $this->assertDatabaseHas('clients', ['name' => 'Awa Traore', 'company' => 'SOLAR CI']);
        $this->assertSame(2, Client::count());
    }

    public function test_admin_can_import_suppliers_from_xlsx_with_merged_cells(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $tmpPath = tempnam(sys_get_temp_dir(), 'sup_').'.xlsx';
        $zip = new ZipArchive;
        $zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheets><sheet name="Feuil1" sheetId="1" r:id="rId1" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"/></sheets></workbook>');
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0" encoding="UTF-8"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="9" uniqueCount="9">'
            .'<si><t>DOMAINE D\'ACTIVITE</t></si>'
            .'<si><t>FOURNISSEURS</t></si>'
            .'<si><t>NUM DE TEL</t></si>'
            .'<si><t>ADRESSE EMAIL</t></si>'
            .'<si><t>QUINCAILLERIE</t></si>'
            .'<si><t>BERNABE TEST</t></si>'
            .'<si><t>21-21-20-30</t></si>'
            .'<si><t>proforma@bernabe.ci</t></si>'
            .'<si><t>DMD TEST</t></si>'
            .'</sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c><c r="D1" t="s"><v>3</v></c></row>'
            .'<row r="2"><c r="A2" t="s"><v>4</v></c><c r="B2" t="s"><v>5</v></c><c r="C2" t="s"><v>6</v></c><c r="D2" t="s"><v>7</v></c></row>'
            .'<row r="3"><c r="B3" t="s"><v>8</v></c></row>'
            .'</sheetData><mergeCells count="1"><mergeCell ref="A2:A3"/></mergeCells></worksheet>');
        $zip->close();

        $file = new UploadedFile($tmpPath, 'fournisseurs.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($admin)
            ->post(route('admin.imports.preview'), [
                'target' => 'suppliers',
                'update_existing' => '1',
                'file' => $file,
            ])
            ->assertRedirect(route('admin.imports.index'));

        $this->actingAs($admin)
            ->post(route('admin.imports.confirm'))
            ->assertRedirect(route('admin.imports.index'))
            ->assertSessionHas('success');

        @unlink($tmpPath);

        $this->assertDatabaseHas('stock_suppliers', [
            'name' => 'BERNABE TEST',
            'activity_domain' => 'QUINCAILLERIE',
            'phone' => '21-21-20-30',
            'email' => 'proforma@bernabe.ci',
        ]);
        // Merged cell A2:A3 propagated QUINCAILLERIE to DMD TEST!
        $this->assertDatabaseHas('stock_suppliers', [
            'name' => 'DMD TEST',
            'activity_domain' => 'QUINCAILLERIE',
        ]);
        $this->assertSame(2, StockSupplier::count());
    }

    public function test_admin_can_download_templates_and_non_admin_is_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);
        $seller = User::factory()->create(['role' => 'devis', 'is_admin' => false]);

        $this->actingAs($admin)->get(route('admin.imports.template', 'clients'))->assertOk();
        $this->actingAs($admin)->get(route('admin.imports.template', 'suppliers'))->assertOk();
        $this->actingAs($seller)->get(route('admin.imports.index'))->assertRedirect('/connexion');
    }

    public function test_entity_client_import_handles_title_rows_referent_and_flexible_headers(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $csv = "LISTE DES CLIENTS LUBITECH 2026\n"
            ."Export interne\n"
            ."Raison sociale;Référent;Ville;N° Tel;Adresse Mail\n"
            ."KAJY-TECHNOLOGIE;M. Gregoire;Abidjan Yopougon;0707010203;contact@kajy.ci\n";

        $file = UploadedFile::fake()->createWithContent('clients_flexible.csv', $csv);

        $this->actingAs($admin)
            ->post(route('excel-import.preview', 'clients'), ['file' => $file, 'update_existing' => '1'])
            ->assertRedirect(route('excel-import.form', 'clients'));

        $this->actingAs($admin)
            ->post(route('excel-import.confirm', 'clients'))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clients', [
            'company' => 'KAJY-TECHNOLOGIE',
            'referent' => 'M. Gregoire',
            'address' => 'Abidjan Yopougon',
            'phone' => '0707010203',
            'email' => 'contact@kajy.ci',
        ]);
    }
}
