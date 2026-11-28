<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class MaterialAiImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:xlsx,xls,csv,ods', 'max:10240'],
            'prefix' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'category_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function prefix(): string
    {
        $prefix = $this->validated('prefix');

        return is_string($prefix) && trim($prefix) !== '' ? trim($prefix) : 'MAT';
    }

    public function categoryId(): int
    {
        $categoryId = $this->validated('category_id');

        return $categoryId !== null ? (int) $categoryId : 12;
    }
}
