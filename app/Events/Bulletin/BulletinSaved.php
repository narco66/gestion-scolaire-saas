<?php

namespace App\Events\Bulletin;

use App\Models\Bulletin;

class BulletinSaved
{
    public function __construct(
        public readonly Bulletin $bulletin
    ) {
    }
}
