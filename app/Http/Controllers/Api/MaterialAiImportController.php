<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\MaterialAiImportException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MaterialAiImportRequest;
use App\Services\Materials\MaterialAiImportService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class MaterialAiImportController extends Controller
{
    use ApiResponseTrait;

    public function import(MaterialAiImportRequest $request, MaterialAiImportService $service): JsonResponse
    {
        try {
            $result = $service->generateFromUpload(
                file: $request->file('file'),
                prefix: $request->prefix(),
                categoryId: $request->categoryId()
            );

            return $this->respondWithSuccess(
                __('Materials seeder array generated successfully.'),
                $result
            );
        } catch (MaterialAiImportException $exception) {
            return $this->respondWithErrors(
                errors: $exception->getMessage(),
                statusCode: $exception->statusCode(),
                data: $exception->details(),
                message: $exception->getMessage()
            );
        } catch (Throwable $exception) {
            Log::error('Material AI import failed unexpectedly.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return $this->respondWithErrors(
                errors: 'An unexpected error occurred while generating materials.',
                statusCode: 500,
                message: 'An unexpected error occurred while generating materials.'
            );
        }
    }
}
