<?php

namespace App\Listeners\Bulletin;

use App\Events\Bulletin\BulletinSaved;
use App\Services\BulletinPdfService;

class GenerateBulletinPdf
{
    public function __construct(
        private readonly BulletinPdfService $bulletinPdfService
    ) {
    }

    public function handle(BulletinSaved $event): void
    {
        $this->bulletinPdfService->generateAndAttachPdf($event->bulletin);
    }
}
