<?php

namespace Tests\Feature;

use App\Enums\ProgramState;
use App\Models\Department;
use App\Models\Program;
use App\Services\CourseImporter;
use App\Services\CourseImportReader;
use Illuminate\Support\Facades\File;
use Tests\TeachingCase;
use ZipArchive;

class CourseImportTest extends TeachingCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = storage_path('framework/testing/import-'.uniqid());
        File::ensureDirectoryExists($this->folder);
    }

    protected function tearDown(): void
    {
        $this->assertStringStartsWith(strtolower(realpath(storage_path('framework/testing')).DIRECTORY_SEPARATOR), strtolower(realpath($this->folder)));
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_csv_mapping_dry_run_and_atomic_draft_only_import(): void
    {
        $admin = $this->account('admin');
        $path = $this->folder.'/courses.csv';
        file_put_contents($path, "ref,department,title_ar\nNEW1,".Department::first()->slug.",عنوان\n");
        $importer = app(CourseImporter::class);
        $report = $importer->run($admin, $path, mapping: ['code' => 'ref']);
        $this->assertTrue($report['valid']);
        $this->assertDatabaseMissing('programs', ['code' => 'NEW1']);
        $report = $importer->run($admin, $path, mapping: ['code' => 'ref'], dryRun: false);
        $this->assertCount(1, $report['created']);
        $this->assertSame(ProgramState::Draft, Program::find($report['created'][0])->state);
        $this->assertFalse($importer->run($admin, $path, mapping: ['code' => 'ref'])['valid']);
        file_put_contents($path, "code,department,title_ar\nNEW2,".Department::first()->slug.",عنوان\nBAD,missing,عنوان\n");
        $this->assertFalse($importer->run($admin, $path, dryRun: false)['valid']);
        $this->assertDatabaseMissing('programs', ['code' => 'NEW2']);
    }

    public function test_json_tree_and_zipped_cover_import_preserve_arabic_without_publishing(): void
    {
        $path = $this->folder.'/courses.json';
        file_put_contents($path, json_encode([['code' => 'JSON1', 'department' => Department::first()->slug, 'title_ar' => "عنوان\nأصلي", 'cover' => 'cover.png', 'units' => [['titles' => ['ar' => 'وحدة'], 'lessons' => [['titles' => ['ar' => 'درس'], 'body' => '<p>Content<script>bad</script></p>']]]]]], JSON_UNESCAPED_UNICODE));
        $zip = new ZipArchive;
        $zip->open($this->folder.'/images.zip', ZipArchive::CREATE);
        $zip->addFromString('cover.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        $zip->close();
        file_put_contents($this->folder.'/cover.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        $this->assertTrue(app(CourseImporter::class)->run($this->account('admin'), $path, $this->folder)['valid']);
        $report = app(CourseImporter::class)->run($this->account('admin'), $path, $this->folder.'/images.zip', dryRun: false);
        $this->assertTrue($report['valid'], json_encode($report));
        $p = Program::findOrFail($report['created'][0]);
        $this->assertSame("عنوان\nأصلي", $p->getTranslations('title')['ar']);
        $this->assertSame('draft', $p->lessons()->first()->status);
        $this->assertSame('<p>Content</p>', $p->lessons()->first()->body);
        $this->assertNotNull($p->cover_path);
        $this->assertSame(0, $p->plans()->count());
    }

    public function test_xlsx_reads_shared_and_inline_strings_and_rejects_formulas_and_traversal(): void
    {
        $path = $this->folder.'/courses.xlsx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Courses" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships><Relationship Id="rId1" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', '<sst><si><t>code</t></si><si><t>XLSX1</t></si></sst>');
        $sheet = '<worksheet><sheetData><row><c r="A1" t="s"><v>0</v></c><c r="B1" t="inlineStr"><is><t>department</t></is></c><c r="C1" t="inlineStr"><is><t>title_ar</t></is></c></row><row><c r="A2" t="s"><v>1</v></c><c r="B2" t="inlineStr"><is><t>'.Department::first()->slug.'</t></is></c><c r="C2" t="inlineStr"><is><t>عنوان</t></is></c></row></sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();
        $this->assertTrue(app(CourseImporter::class)->run($this->account('admin'), $path)['valid']);
        $zip->open($path);
        $zip->addFromString('xl/worksheets/sheet1.xml', str_replace('<v>1</v>', '<f>1+1</f><v>2</v>', $sheet));
        $zip->close();
        try {
            app(CourseImportReader::class)->rows($path);
            $this->fail('Formula accepted');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('Formula', $e->getMessage());
        }
        $zip->open($path);
        $zip->addFromString('../escape.png', 'bad');
        $zip->close();
        $this->expectException(\InvalidArgumentException::class);
        app(CourseImportReader::class)->rows($path);
    }

    public function test_cli_is_attributed_and_rejects_nonstaff_or_unmapped_sensitive_fields(): void
    {
        $path = $this->folder.'/courses.json';
        file_put_contents($path, json_encode([['code' => 'BAD', 'department' => Department::first()->slug, 'title_ar' => 'عنوان', 'state' => 'registration_open']]));
        $this->artisan('courses:import', ['file' => $path, '--as' => $this->account('admin')->id, '--dry-run' => true])->assertFailed();
        $this->artisan('courses:import', ['file' => $path, '--as' => $this->student->id, '--dry-run' => true])->assertFailed();
        $this->assertDatabaseMissing('programs', ['code' => 'BAD']);
    }
}
