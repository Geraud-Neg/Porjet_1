<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KycDocument;
use App\Services\KycAutoVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NanonetsWebhookController extends Controller
{
    public function __construct(private KycAutoVerificationService $kycAutoVerificationService)
    {
    }

    public function handle(Request $request)
    {
        $configuredSecret = (string) config('services.nanonets.webhook_secret', '');
        if ($configuredSecret !== '') {
            $provided = (string) ($request->header('X-Webhook-Secret') ?? $request->query('secret', ''));
            if (!hash_equals($configuredSecret, $provided)) {
                Log::warning('Nanonets webhook rejected: invalid secret', ['ip' => $request->ip()]);
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
        }

        $payload = $request->all();
        if (empty($payload)) {
            return response()->json(['success' => false, 'message' => 'Empty payload'], 400);
        }

        $externalFileId = $this->extractExternalFileId($payload);
        $externalJobId = $this->extractExternalJobId($payload);
        $payloadHash = hash('sha256', json_encode($payload));

        $doc = $this->resolveKycDocument($payload, $externalFileId);
        if (!$doc) {
            Log::warning('Nanonets webhook: no matching kyc_document', [
                'external_file_id' => $externalFileId,
                'external_job_id' => $externalJobId,
            ]);
            return response()->json(['success' => true, 'message' => 'No matching document']);
        }

        if ($doc->webhook_last_hash && hash_equals($doc->webhook_last_hash, $payloadHash)) {
            return response()->json(['success' => true, 'message' => 'Duplicate ignored']);
        }

        $doc->external_file_id = $externalFileId ?: $doc->external_file_id;
        $doc->external_job_id = $externalJobId ?: $doc->external_job_id;
        $doc->donnees_ocr = $payload;
        $doc->statut = $this->mapNanonetsStatusToLocal($payload, $doc->statut);
        $doc->webhook_last_hash = $payloadHash;
        $doc->save();

        $this->kycAutoVerificationService->evaluate($doc);

        Log::info('Nanonets webhook processed', [
            'kyc_document_id' => $doc->id,
            'external_file_id' => $doc->external_file_id,
            'statut' => $doc->statut,
        ]);

        return response()->json(['success' => true]);
    }

    private function resolveKycDocument(array $payload, ?string $externalFileId): ?KycDocument
    {
        // 1. Tenter de résoudre par kyc_document_id dans les métadonnées (le plus robuste)
        $metadata = data_get($payload, 'webhook_metadata') ?? data_get($payload, 'result.0.webhook_metadata') ?? data_get($payload, 'metadata') ?? data_get($payload, 'result.0.metadata');
        if ($metadata) {
            if (is_string($metadata) && preg_match('/kyc_document_id=(\d+)/', $metadata, $matches)) {
                $doc = KycDocument::find($matches[1]);
                if ($doc) return $doc;
            }
            if (is_array($metadata) && isset($metadata['kyc_document_id'])) {
                $doc = KycDocument::find($metadata['kyc_document_id']);
                if ($doc) return $doc;
            }
            if (is_string($metadata) && is_numeric($metadata)) {
                // Parfois le metadata est directement l'ID envoyé
                $doc = KycDocument::find($metadata);
                if ($doc) return $doc;
            }
        }

        // 2. Tenter de résoudre par external_file_id
        if ($externalFileId) {
            $existing = KycDocument::where('external_file_id', $externalFileId)->first();
            if ($existing) {
                return $existing;
            }
        }

        // 3. Repli par nom de fichier (en dernier recours)
        $filename = $this->extractFilename($payload);
        if ($filename) {
            return KycDocument::where('chemin_fichier', 'like', '%' . $filename . '%')
                ->latest('id')
                ->first();
        }

        return null;
    }

    private function extractExternalFileId(array $payload): ?string
    {
        $candidates = [
            data_get($payload, 'file_id'),
            data_get($payload, 'result.0.file_id'),
            data_get($payload, 'data.file_id'),
            data_get($payload, 'id'),
        ];

        foreach ($candidates as $candidate) {
            if (is_scalar($candidate) && (string) $candidate !== '') {
                return (string) $candidate;
            }
        }

        return null;
    }

    private function extractExternalJobId(array $payload): ?string
    {
        $candidates = [
            data_get($payload, 'job_id'),
            data_get($payload, 'request_id'),
            data_get($payload, 'transaction_id'),
        ];

        foreach ($candidates as $candidate) {
            if (is_scalar($candidate) && (string) $candidate !== '') {
                return (string) $candidate;
            }
        }

        return null;
    }

    private function extractFilename(array $payload): ?string
    {
        $path = data_get($payload, 'filename')
            ?? data_get($payload, 'file_name')
            ?? data_get($payload, 'file')
            ?? data_get($payload, 'url')
            ?? data_get($payload, 'file_url');

        if (!is_string($path) || $path === '') {
            return null;
        }

        $onlyPath = parse_url($path, PHP_URL_PATH) ?: $path;
        $filename = basename($onlyPath);

        return $filename !== '' ? $filename : null;
    }

    private function mapNanonetsStatusToLocal(array $payload, string $fallback): string
    {
        $status = strtolower((string) (data_get($payload, 'status') ?? data_get($payload, 'state') ?? ''));

        if (in_array($status, ['completed', 'processed', 'success', 'succeeded'], true)) {
            return 'en_cours';
        }

        if (in_array($status, ['failed', 'error', 'rejected'], true)) {
            return 'complement_requis';
        }

        return $fallback ?: 'en_attente';
    }
}
