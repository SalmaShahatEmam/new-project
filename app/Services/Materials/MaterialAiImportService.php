<?php

namespace App\Services\Materials;

use App\Exceptions\MaterialAiImportException;
use App\Imports\MaterialsExcelImport;
use App\Models\Unit;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use JsonException;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class MaterialAiImportService
{
    private const DEFAULT_CHUNK_SIZE = 25;

    private const DEFAULT_MAX_ROWS = 500;

    /**
     * Parse an uploaded Excel/CSV file, map rows via Gemini against live DB units,
     * and return both structured items and PHP Seeder array code.
     *
     * @return array{
     *     items: list<array<string, mixed>>,
     *     seeder_array: string,
     *     meta: array<string, mixed>
     * }
     */
    public function generateFromUpload(UploadedFile $file, string $prefix = 'MAT', int $categoryId = 12): array
    {
        $rows = $this->parseSpreadsheetRows($file);
        $units = $this->fetchLiveUnits();

        $apiKey = trim((string) config('services.gemini.api_key'));
        if ($apiKey === '') {
            throw new MaterialAiImportException('Gemini API key is not configured.', 503);
        }

        $maxRows = max(1, (int) config('services.gemini.max_rows', self::DEFAULT_MAX_ROWS));
        $chunkSize = max(1, (int) config('services.gemini.chunk_size', self::DEFAULT_CHUNK_SIZE));

        $totalRows = count($rows);
        $truncated = $totalRows > $maxRows;
        $rowsToProcess = $truncated ? array_slice($rows, 0, $maxRows) : $rows;

        $headerReference = count($rowsToProcess) > 1 ? $rowsToProcess[0] : null;
        $chunks = array_chunk($rowsToProcess, $chunkSize);
        $allowedUnitIds = array_column($units, 'id');

        $items = [];
        $nextSequence = 1;

        foreach ($chunks as $chunkIndex => $chunkRows) {
            $prompt = $this->buildPrompt(
                rows: $chunkRows,
                units: $units,
                prefix: $prefix,
                categoryId: $categoryId,
                startSequence: $nextSequence,
                headerReference: $chunkIndex > 0 ? $headerReference : null
            );

            $rawItems = $this->callGemini($apiKey, $prompt);
            $validatedChunk = $this->validateAndNormalizeChunk(
                rawItems: $rawItems,
                allowedUnitIds: $allowedUnitIds,
                prefix: $prefix,
                categoryId: $categoryId,
                sequence: $nextSequence
            );

            foreach ($validatedChunk as $item) {
                $items[] = $item;
            }
        }

        if ($items === []) {
            throw new MaterialAiImportException(
                'No material records could be generated from the uploaded file.',
                422
            );
        }

        return [
            'items' => $items,
            'seeder_array' => $this->formatAsPhpSeederArray($items),
            'meta' => [
                'prefix' => $prefix,
                'category_id' => $categoryId,
                'units_count' => count($units),
                'total_rows' => $totalRows,
                'processed_rows' => count($rowsToProcess),
                'generated_items' => count($items),
                'chunks_processed' => count($chunks),
                'truncated' => $truncated,
            ],
        ];
    }

    /**
     * Read the uploaded file dynamically via maatwebsite/excel and return normalized non-empty rows.
     *
     * @return list<array<int|string, mixed>>
     */
    private function parseSpreadsheetRows(UploadedFile $file): array
    {
        try {
            $sheets = Excel::toArray(new MaterialsExcelImport, $file);
        } catch (Throwable $exception) {
            throw new MaterialAiImportException(
                'Unable to read the uploaded Excel/CSV file. Please ensure it is a valid spreadsheet.',
                422,
                ['file' => [$exception->getMessage()]],
                $exception
            );
        }

        $rows = [];
        foreach ($sheets as $sheetRows) {
            if (! is_array($sheetRows)) {
                continue;
            }

            $normalized = $this->normalizeSheetRows($sheetRows);
            if ($normalized !== []) {
                $rows = $normalized;
                break;
            }
        }

        if ($rows === []) {
            throw new MaterialAiImportException(
                'The uploaded file is empty or contains no valid data rows.',
                422
            );
        }

        return $rows;
    }

    /**
     * @param  array<int, mixed>  $sheetRows
     * @return list<array<int|string, mixed>>
     */
    private function normalizeSheetRows(array $sheetRows): array
    {
        $normalized = [];

        foreach ($sheetRows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $cleanedRow = [];
            $hasContent = false;

            foreach ($row as $key => $cell) {
                if (is_string($cell)) {
                    $cell = trim($cell);
                    $cell = $cell === '' ? null : $cell;
                }

                if ($cell !== null) {
                    $hasContent = true;
                }

                $cleanedRow[$key] = $cell;
            }

            if ($hasContent) {
                $normalized[] = $cleanedRow;
            }
        }

        return $normalized;
    }

    /**
     * Always query live units from the database on every request.
     *
     * @return list<array{id: int, name: array<string, mixed>}>
     */
    private function fetchLiveUnits(): array
    {
        $units = Unit::query()
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Unit $unit): array => [
                'id' => (int) $unit->id,
                'name' => $unit->getTranslations('name'),
            ])
            ->values()
            ->all();

        if ($units === []) {
            throw new MaterialAiImportException(
                'No units exist in the database. Create at least one unit before importing materials.',
                422
            );
        }

        return $units;
    }

    /**
     * @param  list<array<int|string, mixed>>  $rows
     * @param  list<array{id: int, name: array<string, mixed>}>  $units
     * @param  array<int|string, mixed>|null  $headerReference
     */
    private function buildPrompt(
        array $rows,
        array $units,
        string $prefix,
        int $categoryId,
        int $startSequence,
        ?array $headerReference
    ): string {
        $unitsJson = json_encode($units, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $rowsJson = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $exampleCode = $this->formatResourceCode($prefix, $startSequence);

        $headerBlock = $headerReference !== null
            ? "\nColumn Header Reference (from row 1 of the file; do not output a record for this header reference itself):\n"
                .json_encode($headerReference, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n"
            : "\nNote: If the first row in the rows list below is a column header row, skip it and convert only the material data rows.\n";

        return <<<PROMPT
You are a senior construction materials data engineer. Convert the provided spreadsheet rows into Laravel PHP Seeder array items (serialized as JSON).

ALLOWED UNITS REFERENCE (SOLE SOURCE OF TRUTH FOR unit_id):
{$unitsJson}

STRICT RULES:
1. ZERO INVENTED unit_id VALUES: For every item, "unit_id" MUST be an exact integer "id" from the ALLOWED UNITS REFERENCE JSON list above. Never invent, guess, or output a unit_id outside that list. Match English, Arabic, or unit abbreviations (e.g., kg, ton, m3, pcs, bag) to the closest unit in the list.
2. "resource_code": Sequential code using prefix "{$prefix}", starting at "{$exampleCode}" (zero-padded to at least 3 digits: {$prefix}-001, {$prefix}-002, ...).
3. "category_id": Always integer {$categoryId}.
4. "name": Object with both "en" and "ar" non-empty strings. Translate accurately between English and Arabic if only one language is present.
5. "description": Object with both "en" and "ar" non-empty strings providing a clear, concise construction-material description in both languages.
6. "is_active": Boolean true.
7. "price": Numeric float/int if a clear unit price exists in the row, otherwise null.
8. "needs_translation": Boolean false when both English and Arabic translations are accurate; true only if a translation is uncertain or placeholder.
9. Target PHP Seeder array element structure (every generated element must strictly map to these exact keys and types):
[
    'resource_code' => '{$exampleCode}',
    'category_id' => {$categoryId},
    'name' => ['en' => 'English Name', 'ar' => 'الاسم بالعربية'],
    'description' => ['en' => 'English description.', 'ar' => 'الوصف بالعربية.'],
    'unit_id' => 11,
    'is_active' => true,
    'price' => null,
    'needs_translation' => false,
],
10. Return ONLY a valid JSON array of objects with those exact 8 keys: resource_code, category_id, name, description, unit_id, is_active, price, needs_translation. Do not include markdown fences or extra text.
{$headerBlock}
SPREADSHEET ROWS TO CONVERT:
{$rowsJson}
PROMPT;
    }

    /**
     * @return list<mixed>
     */
    private function callGemini(string $apiKey, string $prompt): array
    {
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $model = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $timeout = max(5, (int) config('services.gemini.timeout', 60));
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ])
                ->acceptJson()
                ->timeout($timeout)
                ->post($endpoint, [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'responseMimeType' => 'application/json',
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new MaterialAiImportException(
                'Failed to connect to the Gemini API.',
                504,
                ['provider' => [$exception->getMessage()]],
                $exception
            );
        }

        if ($response->failed()) {
            $providerMessage = data_get($response->json(), 'error.message')
                ?? 'Gemini API returned HTTP '.$response->status().'.';

            throw new MaterialAiImportException(
                'Gemini API request failed: '.$providerMessage,
                502,
                ['status' => $response->status()]
            );
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            throw new MaterialAiImportException(
                'Gemini API returned an empty response.',
                502
            );
        }

        return $this->decodeJsonArray($text);
    }

    /**
     * @return list<mixed>
     */
    private function decodeJsonArray(string $rawText): array
    {
        $cleaned = trim($rawText);
        $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $cleaned) ?? $cleaned;
        $cleaned = trim($cleaned);

        try {
            $decoded = json_decode($cleaned, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new MaterialAiImportException(
                'Gemini API returned invalid JSON.',
                502,
                ['parse_error' => [$exception->getMessage()]],
                $exception
            );
        }

        if (! is_array($decoded) || ! array_is_list($decoded)) {
            throw new MaterialAiImportException(
                'Gemini API response must be a JSON array of material objects.',
                502
            );
        }

        return $decoded;
    }

    /**
     * @param  list<mixed>  $rawItems
     * @param  list<int>  $allowedUnitIds
     * @return list<array<string, mixed>>
     */
    private function validateAndNormalizeChunk(
        array $rawItems,
        array $allowedUnitIds,
        string $prefix,
        int $categoryId,
        int &$sequence
    ): array {
        $normalized = [];

        foreach ($rawItems as $index => $item) {
            if (! is_array($item)) {
                throw new MaterialAiImportException(
                    "Invalid item structure at index {$index} returned by Gemini.",
                    502
                );
            }

            $unitId = $item['unit_id'] ?? null;
            if (! is_int($unitId) && ! (is_string($unitId) && ctype_digit($unitId))) {
                throw new MaterialAiImportException(
                    "Gemini returned a non-integer unit_id at index {$index}.",
                    502,
                    ['invalid_unit_id' => $unitId]
                );
            }

            $unitId = (int) $unitId;
            if (! in_array($unitId, $allowedUnitIds, true)) {
                throw new MaterialAiImportException(
                    "Gemini returned unit_id {$unitId}, which does not exist in the live units table.",
                    502,
                    ['invalid_unit_id' => $unitId, 'allowed_unit_ids' => $allowedUnitIds]
                );
            }

            $resourceCode = $this->formatResourceCode($prefix, $sequence);
            $sequence++;

            $nameEn = trim((string) data_get($item, 'name.en', ''));
            $nameAr = trim((string) data_get($item, 'name.ar', ''));
            $descEn = trim((string) data_get($item, 'description.en', ''));
            $descAr = trim((string) data_get($item, 'description.ar', ''));

            if ($nameEn === '' || $nameAr === '') {
                throw new MaterialAiImportException(
                    "Gemini returned missing bilingual name fields for {$resourceCode}.",
                    502
                );
            }

            $price = $item['price'] ?? null;
            if ($price !== null && ! is_numeric($price)) {
                $price = null;
            } elseif ($price !== null) {
                $price = (float) $price;
            }

            $normalized[] = [
                'resource_code' => $resourceCode,
                'category_id' => $categoryId,
                'name' => [
                    'en' => $nameEn,
                    'ar' => $nameAr,
                ],
                'description' => [
                    'en' => $descEn !== '' ? $descEn : "{$nameEn} — Material resource, code {$resourceCode}.",
                    'ar' => $descAr !== '' ? $descAr : "{$nameAr} — مورد مادة، الكود {$resourceCode}.",
                ],
                'unit_id' => $unitId,
                'is_active' => array_key_exists('is_active', $item) ? (bool) $item['is_active'] : true,
                'price' => $price,
                'needs_translation' => (bool) ($item['needs_translation'] ?? false),
            ];
        }

        return $normalized;
    }

    /**
     * Format validated items strictly as PHP Seeder array elements.
     *
     * @param  list<array<string, mixed>>  $items
     */
    public function formatAsPhpSeederArray(array $items): string
    {
        $blocks = [];

        foreach ($items as $item) {
            $resourceCode = var_export($item['resource_code'], true);
            $categoryId = (int) $item['category_id'];
            $nameEn = var_export($item['name']['en'], true);
            $nameAr = var_export($item['name']['ar'], true);
            $descEn = var_export($item['description']['en'], true);
            $descAr = var_export($item['description']['ar'], true);
            $unitId = (int) $item['unit_id'];
            $isActive = $item['is_active'] ? 'true' : 'false';
            $price = $item['price'] === null ? 'null' : $this->formatNumeric($item['price']);
            $needsTranslation = $item['needs_translation'] ? 'true' : 'false';

            $blocks[] = <<<PHP
[
    'resource_code' => {$resourceCode},
    'category_id' => {$categoryId},
    'name' => ['en' => {$nameEn}, 'ar' => {$nameAr}],
    'description' => ['en' => {$descEn}, 'ar' => {$descAr}],
    'unit_id' => {$unitId},
    'is_active' => {$isActive},
    'price' => {$price},
    'needs_translation' => {$needsTranslation},
],
PHP;
        }

        return implode("\n", $blocks);
    }

    private function formatResourceCode(string $prefix, int $sequence): string
    {
        return $prefix.'-'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    private function formatNumeric(float|int $value): string
    {
        $formatted = (string) $value;

        return str_contains($formatted, '.') ? rtrim(rtrim($formatted, '0'), '.') : $formatted;
    }
}
