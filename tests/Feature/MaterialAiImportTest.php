<?php

namespace Tests\Feature;

use App\Models\Unit;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MaterialAiImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'services.gemini.api_key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-2.5-flash',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'services.gemini.timeout' => 30,
            'services.gemini.chunk_size' => 25,
            'services.gemini.max_rows' => 500,
        ]);

        DB::purge('sqlite');

        Schema::dropIfExists('units');
        Schema::create('units', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function test_it_parses_uploaded_csv_queries_live_units_and_returns_php_seeder_array(): void
    {
        $kg = Unit::query()->create(['name' => ['en' => 'Kilogram', 'ar' => 'كيلوجرام']]);
        $bag = Unit::query()->create(['name' => ['en' => 'Bag', 'ar' => 'كيس']]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                [
                                    'resource_code' => 'MAT-001',
                                    'category_id' => 12,
                                    'name' => ['en' => 'Portland Cement', 'ar' => 'أسمنت بورتلاندي'],
                                    'description' => ['en' => 'Standard Portland cement bag.', 'ar' => 'كيس أسمنت بورتلاندي قياسي.'],
                                    'unit_id' => $bag->id,
                                    'is_active' => true,
                                    'price' => null,
                                    'needs_translation' => false,
                                ],
                                [
                                    'resource_code' => 'MAT-002',
                                    'category_id' => 12,
                                    'name' => ['en' => 'Rebar Steel', 'ar' => 'حديد تسليح'],
                                    'description' => ['en' => 'Deformed steel reinforcement bar.', 'ar' => 'قضبان حديد تسليح مجدولة.'],
                                    'unit_id' => $kg->id,
                                    'is_active' => true,
                                    'price' => 3.5,
                                    'needs_translation' => false,
                                ],
                            ], JSON_UNESCAPED_UNICODE),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $csv = UploadedFile::fake()->createWithContent(
            'materials.csv',
            "Name,Unit,Price\nPortland Cement,Bag,\nRebar Steel,Kilogram,3.5\n"
        );

        $response = $this->withHeaders(['Accept-Language' => 'ar'])
            ->post('/api/materials/ai-import', [
                'file' => $csv,
            ]);

        $response->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.meta.prefix', 'MAT')
            ->assertJsonPath('data.meta.category_id', 12)
            ->assertJsonPath('data.meta.units_count', 2)
            ->assertJsonPath('data.items.0.resource_code', 'MAT-001')
            ->assertJsonPath('data.items.0.unit_id', $bag->id)
            ->assertJsonPath('data.items.1.resource_code', 'MAT-002')
            ->assertJsonPath('data.items.1.price', 3.5);

        $seederArray = $response->json('data.seeder_array');
        $this->assertStringContainsString("'resource_code' => 'MAT-001',", $seederArray);
        $this->assertStringContainsString("'category_id' => 12,", $seederArray);
        $this->assertStringContainsString("'name' => ['en' => 'Portland Cement', 'ar' => 'أسمنت بورتلاندي'],", $seederArray);
        $this->assertStringContainsString("'unit_id' => {$bag->id},", $seederArray);
        $this->assertStringContainsString("'is_active' => true,", $seederArray);
        $this->assertStringContainsString("'price' => null,", $seederArray);
        $this->assertStringContainsString("'needs_translation' => false,", $seederArray);

        Http::assertSent(function (HttpRequest $request) use ($kg, $bag): bool {
            $prompt = (string) data_get($request->data(), 'contents.0.parts.0.text');

            return $request->hasHeader('x-goog-api-key', 'test-gemini-key')
                && str_contains($prompt, '"id": '.$kg->id)
                && str_contains($prompt, 'Kilogram')
                && str_contains($prompt, 'كيلوجرام')
                && str_contains($prompt, '"id": '.$bag->id)
                && str_contains($prompt, 'كيس')
                && str_contains($prompt, 'Portland Cement');
        });
    }

    public function test_it_parses_real_xlsx_uploads_and_picks_up_newly_added_units(): void
    {
        $unit = Unit::query()->create(['name' => ['en' => 'Cubic Meter', 'ar' => 'متر مكعب']]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                [
                                    'resource_code' => 'CONC-001',
                                    'category_id' => 15,
                                    'name' => ['en' => 'Ready Mix Concrete', 'ar' => 'خرسانة جاهزة'],
                                    'description' => ['en' => 'Ready mix concrete C30.', 'ar' => 'خرسانة جاهزة C30.'],
                                    'unit_id' => $unit->id,
                                    'is_active' => true,
                                    'price' => 240,
                                    'needs_translation' => false,
                                ],
                            ], JSON_UNESCAPED_UNICODE),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $tempPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'materials_test_'.uniqid('', true).'.xlsx';
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['Material', 'Unit', 'Price'],
            ['Ready Mix Concrete', 'Cubic Meter', 240],
        ]);
        (new Xlsx($spreadsheet))->save($tempPath);

        try {
            $uploaded = new UploadedFile(
                $tempPath,
                'materials.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $response = $this->post('/api/materials/ai-import', [
                'file' => $uploaded,
                'prefix' => 'CONC',
                'category_id' => 15,
            ]);

            $response->assertOk()
                ->assertJsonPath('data.meta.prefix', 'CONC')
                ->assertJsonPath('data.meta.category_id', 15)
                ->assertJsonPath('data.items.0.resource_code', 'CONC-001')
                ->assertJsonPath('data.items.0.category_id', 15)
                ->assertJsonPath('data.items.0.unit_id', $unit->id);
        } finally {
            @unlink($tempPath);
        }
    }

    public function test_it_chunks_large_files_and_slices_at_max_rows(): void
    {
        config([
            'services.gemini.chunk_size' => 2,
            'services.gemini.max_rows' => 4,
        ]);

        $unit = Unit::query()->create(['name' => ['en' => 'Piece', 'ar' => 'قطعة']]);

        Http::fakeSequence()
            ->push([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                [
                                    'resource_code' => 'MAT-001',
                                    'category_id' => 12,
                                    'name' => ['en' => 'Brick', 'ar' => 'طوب'],
                                    'description' => ['en' => 'Red brick.', 'ar' => 'طوب أحمر.'],
                                    'unit_id' => $unit->id,
                                    'is_active' => true,
                                    'price' => null,
                                    'needs_translation' => false,
                                ],
                            ], JSON_UNESCAPED_UNICODE),
                        ]],
                    ],
                ]],
            ], 200)
            ->push([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                [
                                    'resource_code' => 'MAT-002',
                                    'category_id' => 12,
                                    'name' => ['en' => 'Tile', 'ar' => 'بلاط'],
                                    'description' => ['en' => 'Ceramic tile.', 'ar' => 'بلاط سيراميك.'],
                                    'unit_id' => $unit->id,
                                    'is_active' => true,
                                    'price' => null,
                                    'needs_translation' => false,
                                ],
                                [
                                    'resource_code' => 'MAT-003',
                                    'category_id' => 12,
                                    'name' => ['en' => 'Pipe', 'ar' => 'أنبوب'],
                                    'description' => ['en' => 'PVC pipe.', 'ar' => 'أنبوب PVC.'],
                                    'unit_id' => $unit->id,
                                    'is_active' => true,
                                    'price' => null,
                                    'needs_translation' => false,
                                ],
                            ], JSON_UNESCAPED_UNICODE),
                        ]],
                    ],
                ]],
            ], 200);

        $csv = UploadedFile::fake()->createWithContent(
            'large.csv',
            "Name,Unit\nBrick,Piece\nTile,Piece\nPipe,Pipe\nExtra Row,Piece\n"
        );

        $response = $this->post('/api/materials/ai-import', ['file' => $csv]);

        $response->assertOk()
            ->assertJsonPath('data.meta.total_rows', 5)
            ->assertJsonPath('data.meta.processed_rows', 4)
            ->assertJsonPath('data.meta.chunks_processed', 2)
            ->assertJsonPath('data.meta.truncated', true)
            ->assertJsonPath('data.items.0.resource_code', 'MAT-001')
            ->assertJsonPath('data.items.1.resource_code', 'MAT-002')
            ->assertJsonPath('data.items.2.resource_code', 'MAT-003');

        Http::assertSentCount(2);
    }

    public function test_it_rejects_invented_unit_ids_returned_by_gemini(): void
    {
        $unit = Unit::query()->create(['name' => ['en' => 'Meter', 'ar' => 'متر']]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                [
                                    'resource_code' => 'MAT-001',
                                    'category_id' => 12,
                                    'name' => ['en' => 'Cable', 'ar' => 'كابل'],
                                    'description' => ['en' => 'Copper cable.', 'ar' => 'كابل نحاس.'],
                                    'unit_id' => $unit->id + 999,
                                    'is_active' => true,
                                    'price' => null,
                                    'needs_translation' => false,
                                ],
                            ], JSON_UNESCAPED_UNICODE),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $csv = UploadedFile::fake()->createWithContent('materials.csv', "Name,Unit\nCable,Meter\n");

        $this->post('/api/materials/ai-import', ['file' => $csv])
            ->assertStatus(502)
            ->assertJsonPath('status', 502);
    }

    public function test_it_returns_clear_error_for_empty_file_without_calling_gemini(): void
    {
        Unit::query()->create(['name' => ['en' => 'Meter', 'ar' => 'متر']]);
        Http::fake();

        $emptyCsv = UploadedFile::fake()->createWithContent('empty.csv', "\n   \n");

        $this->post('/api/materials/ai-import', ['file' => $emptyCsv])
            ->assertStatus(422)
            ->assertJsonPath('status', 422);

        Http::assertNothingSent();
    }

    public function test_it_validates_missing_file_and_handles_gemini_http_failure(): void
    {
        $this->postJson('/api/materials/ai-import', [])
            ->assertStatus(422);

        Unit::query()->create(['name' => ['en' => 'Meter', 'ar' => 'متر']]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'API quota exceeded'],
            ], 429),
        ]);

        $csv = UploadedFile::fake()->createWithContent('materials.csv', "Name,Unit\nCable,Meter\n");

        $this->post('/api/materials/ai-import', ['file' => $csv])
            ->assertStatus(502)
            ->assertJsonPath('status', 502);
    }
}
