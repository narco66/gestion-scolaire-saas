<?php

namespace App\Services;

use App\Models\Bulletin;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BulletinSecurityService
{
    /**
     * Generate a unique UUID for the bulletin.
     */
    public function generateUid(): string
    {
        return (string) Str::uuid();
    }

    /**
     * Compute the HMAC-SHA256 signature for a bulletin.
     * Canonical data: tenant_id|eleve_id|academic_period_id|moyenne|bulletin_uid
     */
    public function computeSignature(Bulletin $bulletin): string
    {
        $key = config('app.bulletin_signing_key', config('app.key', 'fallback'));

        $canonical = implode('|', [
            $bulletin->tenant_id,
            $bulletin->eleve_id,
            $bulletin->academic_period_id,
            number_format((float) $bulletin->moyenne, 2, '.', ''),
            $bulletin->bulletin_uid,
        ]);

        return hash_hmac('sha256', $canonical, $key);
    }

    /**
     * Sign the bulletin: assign uid + hmac_signature + generated_at/by.
     * Saves the bulletin quietly (no events).
     */
    public function sign(Bulletin $bulletin, ?int $generatedById = null): void
    {
        $uid = $bulletin->bulletin_uid ?: $this->generateUid();

        $bulletin->forceFill([
            'bulletin_uid'   => $uid,
            'generated_by_id' => $generatedById,
            'generated_at'   => now(),
        ]);

        // Compute signature after uid is set
        $bulletin->forceFill(['hmac_signature' => $this->computeSignature($bulletin)]);
        $bulletin->saveQuietly();
    }

    /**
     * Verify that the stored HMAC matches the re-computed one.
     */
    public function verify(Bulletin $bulletin): bool
    {
        if (! $bulletin->hmac_signature || ! $bulletin->bulletin_uid) {
            return false;
        }

        $expected = $this->computeSignature($bulletin);

        return hash_equals($expected, (string) $bulletin->hmac_signature);
    }

    /**
     * Get the public verification URL for a bulletin_uid.
     */
    public function verificationUrl(string $uid): string
    {
        return route('bulletins.verify', ['uid' => $uid]);
    }

    /**
     * Generate a base64-encoded PNG QR code for the given URL.
     * Returns null if the package is unavailable.
     */
    public function generateQrBase64(string $url): ?string
    {
        try {
            if (class_exists(\SimpleSoftwareIO\QrCode\Generator::class)) {
                $generator = new \SimpleSoftwareIO\QrCode\Generator();
                $png = $generator->format('png')->size(120)->margin(1)->generate($url);

                return base64_encode((string) $png);
            }
        } catch (\Throwable $e) {
            Log::warning('QR code generation failed', ['error' => $e->getMessage()]);
        }

        return null;
    }
}
