<?php

namespace App\Services;

use App\Models\KycDocument;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NanonetsOcrService
{
    public function submitIdentityDocument(KycDocument $document): array
    {
        $apiKey = (string) config('services.nanonets.api_key');
        $modelId = (string) config('services.nanonets.model_id_identity');
        $modelType = (string) config('services.nanonets.model_type', 'nanonets-ocr-3');
        $baseEndpoint = rtrim((string) config('services.nanonets.ocr_endpoint'), '/');
        $docstrangeAsyncEndpoint = (string) config('services.nanonets.docstrange_async_endpoint');

        if ($apiKey === '') {
            return [
                'success' => false,
                'message' => 'Configuration Nanonets incomplete (api key manquante).',
            ];
        }

        $absolutePath = \Illuminate\Support\Facades\Storage::disk('local')->path($document->chemin_fichier);
        if (!is_file($absolutePath)) {
            return [
                'success' => false,
                'message' => 'Fichier KYC introuvable pour soumission OCR.',
            ];
        }

        // Path A: legacy OCR model endpoint when model_id is available.
        if ($modelId !== '') {
            $endpoint = $baseEndpoint . '/' . $modelId . '/LabelFile/';

            // Build the webhook callback URL so Nanonets can send results back
            $webhookUrl = rtrim((string) config('app.url'), '/') . '/api/webhooks/nanonets'
                . '?secret=' . urlencode((string) config('services.nanonets.webhook_secret', ''));

            try {
                $response = Http::withBasicAuth($apiKey, '')
                    ->timeout(60)
                    ->attach('file', file_get_contents($absolutePath), basename($absolutePath))
                    ->post($endpoint, [
                        'webhook_metadata' => 'kyc_document_id=' . $document->id,
                        'webhook_url'      => $webhookUrl,
                    ]);

                if (!$response->successful()) {
                    Log::warning('Nanonets submit failed', [
                        'status'          => $response->status(),
                        'body'            => $response->body(),
                        'kyc_document_id' => $document->id,
                    ]);

                    return [
                        'success'     => false,
                        'message'     => 'Nanonets a refuse la soumission OCR.',
                        'http_status' => $response->status(),
                    ];
                }

                $payload       = $response->json() ?? [];
                $externalFileId = $this->extractCandidate($payload, ['result.0.file_id', 'file_id', 'id']);
                $externalJobId  = $this->extractCandidate($payload, ['result.0.request_id', 'request_id', 'job_id']);

                // Extract OCR prediction data immediately from the sync response
                // Nanonets returns predictions in result[0].prediction as an array of label objects
                $ocrData = data_get($payload, 'result.0.prediction')
                    ?? data_get($payload, 'result.0')
                    ?? data_get($payload, 'predictions')
                    ?? data_get($payload, 'result')
                    ?? null;

                Log::info('Nanonets OCR submit success', [
                    'kyc_document_id' => $document->id,
                    'external_file_id' => $externalFileId,
                    'has_ocr_data' => !empty($ocrData),
                    'payload_keys' => array_keys($payload),
                ]);

                return [
                    'success'          => true,
                    'payload'          => $payload,
                    'external_file_id' => $externalFileId,
                    'external_job_id'  => $externalJobId,
                    'ocr_data'         => $ocrData,
                ];
            } catch (\Throwable $e) {
                Log::error('Nanonets submit exception', [
                    'message'         => $e->getMessage(),
                    'kyc_document_id' => $document->id,
                ]);

                return [
                    'success' => false,
                    'message' => 'Erreur technique lors de l\'envoi OCR.',
                ];
            }
        }

        // Path B: DocStrange extraction API (no model_id required).
        if ($docstrangeAsyncEndpoint === '') {
            return [
                'success' => false,
                'message' => 'Aucun endpoint OCR configure.',
            ];
        }

        $webhookUrl = rtrim((string) config('app.url'), '/') . '/api/webhooks/nanonets'
            . '?secret=' . urlencode((string) config('services.nanonets.webhook_secret', ''));

        try {
            $response = Http::withToken($apiKey)
                ->timeout(60)
                ->attach('file', file_get_contents($absolutePath), basename($absolutePath))
                ->post($docstrangeAsyncEndpoint, [
                    'model_type'       => $modelType,
                    'output_formats[]' => 'json',
                    'output_formats[]' => 'markdown',
                    'webhook_url'      => $webhookUrl,
                    'webhook_metadata' => 'kyc_document_id=' . $document->id,
                ]);

            if (!$response->successful()) {
                Log::warning('DocStrange submit failed', [
                    'status'          => $response->status(),
                    'body'            => $response->body(),
                    'kyc_document_id' => $document->id,
                ]);
                return [
                    'success'     => false,
                    'message'     => 'DocStrange a refuse la soumission OCR.',
                    'http_status' => $response->status(),
                ];
            }

            $payload        = $response->json() ?? [];
            $externalFileId = $this->extractCandidate($payload, ['file_id', 'record_id', 'id']);
            $externalJobId  = $this->extractCandidate($payload, ['record_id', 'request_id', 'job_id', 'id']);

            // DocStrange async endpoint may return extracted data immediately in some configurations
            $ocrData = data_get($payload, 'result')
                ?? data_get($payload, 'output')
                ?? data_get($payload, 'extracted_data')
                ?? null;

            Log::info('DocStrange OCR submit success', [
                'kyc_document_id' => $document->id,
                'external_file_id' => $externalFileId,
                'has_ocr_data' => !empty($ocrData),
            ]);

            return [
                'success'          => true,
                'payload'          => $payload,
                'external_file_id' => $externalFileId,
                'external_job_id'  => $externalJobId,
                'ocr_data'         => $ocrData,
            ];
        } catch (\Throwable $e) {
            Log::error('DocStrange submit exception', [
                'message'         => $e->getMessage(),
                'kyc_document_id' => $document->id,
            ]);

            return [
                'success' => false,
                'message' => 'Erreur technique lors de l\'envoi OCR.',
            ];
        }
    }

    private function extractCandidate(array $payload, array $paths): ?string
    {
        foreach ($paths as $path) {
            $value = data_get($payload, $path);
            if (is_scalar($value) && (string) $value !== '') {
                return (string) $value;
            }
        }

        return null;
    }

    public function submitGenericDocument(KycDocument $document): array
    {
        $apiKey = (string) config('services.nanonets.api_key');
        $modelType = (string) config('services.nanonets.model_type', 'nanonets-ocr-3');
        $docstrangeAsyncEndpoint = (string) config('services.nanonets.docstrange_async_endpoint'); // Or sync endpoint if configured

        if ($apiKey === '' || $docstrangeAsyncEndpoint === '') {
            return [
                'success' => false,
                'message' => 'Configuration Nanonets incomplete (api key ou endpoint manquant).',
            ];
        }

        $absolutePath = \Illuminate\Support\Facades\Storage::disk('local')->path($document->chemin_fichier);
        if (!is_file($absolutePath)) {
            return ['success' => false, 'message' => 'Fichier introuvable.'];
        }

        try {
            $response = Http::withToken($apiKey)
                ->timeout(30)
                ->attach('file', file_get_contents($absolutePath), basename($absolutePath))
                ->post($docstrangeAsyncEndpoint, [
                    'model_type' => $modelType,
                    'output_formats[]' => 'json',
                ]);

            if (!$response->successful()) {
                Log::warning('DocStrange submit failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'kyc_document_id' => $document->id,
                ]);
                return [
                    'success' => false,
                    'message' => 'DocStrange a refuse la soumission OCR.',
                ];
            }
            $payload = $response->json() ?? [];
            $externalFileId = $this->extractCandidate($payload, ['file_id', 'record_id', 'id']);
            $externalJobId = $this->extractCandidate($payload, ['record_id', 'request_id', 'job_id', 'id']);

            return [
                'success' => true,
                'payload' => $payload,
                'external_file_id' => $externalFileId,
                'external_job_id' => $externalJobId,
            ];
        } catch (\Throwable $e) {
            Log::error('DocStrange submit exception', [
                'message' => $e->getMessage(),
                'kyc_document_id' => $document->id,
            ]);

            return ['success' => false, 'message' => 'Erreur technique.'];
        }
    }
}
