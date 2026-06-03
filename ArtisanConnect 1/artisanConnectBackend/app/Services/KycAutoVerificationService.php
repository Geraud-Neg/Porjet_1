<?php

namespace App\Services;

use App\Models\KycDocument;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Support\Str;

class KycAutoVerificationService
{
    public function evaluate(KycDocument $document): void
    {
        $document->loadMissing('artisan.user');

        if (!$document->artisan || !$document->artisan->user) {
            return;
        }

        $user = $document->artisan->user;
        $ocr = is_array($document->donnees_ocr) ? $document->donnees_ocr : [];

        $expectedName = $this->normalizeString($user->name ?? '');
        $expectedPhone = $this->normalizeDigits($user->phone ?? '');

        $ocrName = $this->normalizeString($this->extractFullName($ocr));
        $ocrBirthDate = $this->normalizeDate($this->extractByHints($ocr, ['date_of_birth', 'birth_date', 'dob', 'date_naissance']));
        $ocrIdNumber = $this->normalizeAlphaNum($this->extractByHints($ocr, ['id_number', 'document_number', 'cin', 'cip', 'numero']));
        $ocrPhone = $this->normalizeDigits($this->extractByHints($ocr, ['phone', 'telephone', 'mobile', 'contact']));
        $confidenceScore = (float) ($this->extractByHints($ocr, ['confidence_score']) ?: 0);
        $isBlurry = filter_var($this->extractByHints($ocr, ['is_blurry']), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $isCropped = filter_var($this->extractByHints($ocr, ['is_cropped']), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        $nameScore = $this->partialContains($expectedName, $ocrName) ? 1.0 : 0.0;
        $phoneScore = ($expectedPhone !== '' && $ocrPhone !== '' && Str::endsWith($expectedPhone, $ocrPhone)) ? 1.0 : 0.0;
        $idPresenceScore = $ocrIdNumber !== '' ? 1.0 : 0.0;
        $dobPresenceScore = $ocrBirthDate !== '' ? 1.0 : 0.0;

        // Weighted score: prioritize identity coherence (name) + minimum document completeness.
        $score = ($nameScore * 0.55) + ($phoneScore * 0.15) + ($idPresenceScore * 0.20) + ($dobPresenceScore * 0.10);
        if ($confidenceScore > 0 && $confidenceScore < 0.8) {
            $score -= 0.1;
        }
        if ($isBlurry === true || $isCropped === true) {
            $score -= 0.15;
        }
        $score = max(0.0, min(1.0, $score));

        $reason = null;
        $newStatus = 'en_cours';
        $kycStatus = 'under_review';

        $isMismatch = $nameScore < 1.0;
        $isLowConfidence = $confidenceScore > 0 && $confidenceScore < 0.70;

        if ($isMismatch || $isLowConfidence) {
            $newStatus = 'rejete';
            $kycStatus = 'rejected';
            $motifs = [];
            if ($isMismatch) $motifs[] = 'nom non concordant avec le profil';
            if ($isLowConfidence) $motifs[] = 'score OCR faible (< 70%)';
            $reason = 'Rejet automatique : ' . implode(' et ', $motifs);
        } elseif ($score >= 0.85) {
            $newStatus = 'valide';
            $kycStatus = 'verified';
        } elseif ($score < 0.55) {
            $newStatus = 'rejete';
            $kycStatus = 'rejected';
            $reason = $this->buildReason($nameScore, $idPresenceScore, $dobPresenceScore, $phoneScore, $confidenceScore, $isBlurry, $isCropped);
        } else {
            $newStatus = 'complement_requis';
            $kycStatus = 'pending_verification';
            $reason = 'Verification automatique incomplete, revue admin requise.';
        }

        $document->statut = $newStatus;
        if ($reason) {
            $document->commentaire_admin = $reason;
        }
        $document->save();

        $document->artisan->update(['kyc_status' => $kycStatus]);

        if ($newStatus === 'valide') {
            app(\App\Services\BadgeCalculationService::class)->recalculateBadge($document->artisan);
            
            $user->notify(new GeneralNotification(
                'KYC valide',
                'Votre document a ete valide automatiquement. Votre dossier est conforme.',
                $user->id,
                '/dashboard-artisan.html'
            ));
            \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\KycStatusMail($user, 'valide'));

            $this->notifyAdmins(
                'KYC valide automatiquement',
                "Le document #{$document->id} de {$user->name} a ete valide automatiquement (score: " . number_format($score, 2) . ').'
            );
            return;
        }

        if ($newStatus === 'rejete') {
            $user->notify(new GeneralNotification(
                'KYC rejete automatiquement',
                'Votre document ne correspond pas aux informations du profil. Motif: ' . ($reason ?? 'incoherence'),
                $user->id,
                '/dashboard-edit-profile.html'
            ));
            \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\KycStatusMail($user, 'rejete', $reason ?? 'incoherence'));

            $this->notifyAdmins(
                'Rejet automatique KYC (2e vérification requise)',
                "Le document #{$document->id} de {$user->name} a ete rejete automatiquement. Motif: " . ($reason ?? 'incoherence') . '. Une verification manuelle est requise.'
            );
            return;
        }

        $user->notify(new GeneralNotification(
            'KYC en revue',
            'Votre document a ete recu. Une verification manuelle par l\'admin est en cours.',
            $user->id,
            '/dashboard-artisan.html'
        ));
        $this->notifyAdmins(
            'Revue KYC requise',
            "Le document #{$document->id} de {$user->name} requiert une revue manuelle."
        );
    }

    private function buildReason(float $nameScore, float $idPresenceScore, float $dobPresenceScore, float $phoneScore, float $confidenceScore, ?bool $isBlurry, ?bool $isCropped): string
    {
        $issues = [];
        if ($nameScore < 1.0) {
            $issues[] = 'nom non concordant';
        }
        if ($idPresenceScore < 1.0) {
            $issues[] = 'numero de piece introuvable';
        }
        if ($dobPresenceScore < 1.0) {
            $issues[] = 'date de naissance introuvable';
        }
        if ($phoneScore < 1.0) {
            $issues[] = 'telephone non concordant';
        }
        if ($confidenceScore > 0 && $confidenceScore < 0.8) {
            $issues[] = 'confiance OCR faible';
        }
        if ($isBlurry === true) {
            $issues[] = 'image floue';
        }
        if ($isCropped === true) {
            $issues[] = 'image recadree';
        }

        return 'Rejet automatique: ' . implode(', ', $issues) . '.';
    }

    private function extractByHints(array $payload, array $hints): string
    {
        $flat = $this->flattenArray($payload);
        foreach ($flat as $key => $value) {
            $k = strtolower((string) $key);
            foreach ($hints as $hint) {
                if (str_contains($k, strtolower($hint)) && is_scalar($value)) {
                    return (string) $value;
                }
            }
        }

        return '';
    }

    private function extractFullName(array $payload): string
    {
        $lastName = $this->extractByHints($payload, ['last_name', 'surname', 'nom']);
        $firstNames = $this->extractByHints($payload, ['first_names', 'first_name', 'given_name', 'prenom']);
        $fullName = $this->extractByHints($payload, ['full_name', 'fullname', 'name']);

        $composed = trim($lastName . ' ' . $firstNames);
        if ($composed !== '') {
            return $composed;
        }

        return $fullName;
    }

    private function flattenArray(array $array, string $prefix = ''): array
    {
        $flat = [];
        foreach ($array as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            if (is_array($value)) {
                $flat = array_merge($flat, $this->flattenArray($value, $fullKey));
            } else {
                $flat[$fullKey] = $value;
            }
        }

        return $flat;
    }

    private function normalizeString(string $value): string
    {
        $value = Str::of($value)->ascii()->lower()->replaceMatches('/\s+/', ' ')->trim()->value();
        return $value;
    }

    private function normalizeDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }

    private function normalizeAlphaNum(string $value): string
    {
        return preg_replace('/[^a-zA-Z0-9]+/', '', strtoupper($value)) ?? '';
    }

    private function normalizeDate(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $value = str_replace(['.', '/'], '-', trim($value));
        $ts = strtotime($value);
        if ($ts === false) {
            return '';
        }

        return date('Y-m-d', $ts);
    }

    private function partialContains(string $expected, string $actual): bool
    {
        if ($expected === '' || $actual === '') {
            return false;
        }

        return str_contains($expected, $actual) || str_contains($actual, $expected);
    }

    private function notifyAdmins(string $title, string $message): void
    {
        $admins = User::whereHas('admin')->get();
        foreach ($admins as $admin) {
            $admin->notify(new GeneralNotification(
                $title,
                $message,
                $admin->id,
                '/admin-kyc.html'
            ));
        }
    }
}
