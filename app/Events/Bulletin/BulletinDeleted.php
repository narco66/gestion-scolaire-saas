<?php

namespace App\Events\Bulletin;

class BulletinDeleted
{
    public function __construct(
        public readonly ?string $pdfPath,
        public readonly ?int $bulletinId = null,
        public readonly ?int $tenantId = null,
    ) {
    }
}
