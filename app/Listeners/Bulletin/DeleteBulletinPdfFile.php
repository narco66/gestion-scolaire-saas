<?php

namespace App\Listeners\Bulletin;

use App\Events\Bulletin\BulletinDeleted;
use App\Services\BulletinPdfService;

class DeleteBulletinPdfFile
{
    public function __construct(
        private readonly BulletinPdfService $bulletinPdfService
    ) {
    }

    public function handle(BulletinDeleted $event): void
    {
        $this->bulletinPdfService->deleteStoredPdfFile(
            $event->pdfPath,
            $event->bulletinId,
            $event->tenantId,
        );
    }
}
