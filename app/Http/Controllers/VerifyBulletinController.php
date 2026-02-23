<?php

namespace App\Http\Controllers;

use App\Models\Bulletin;
use App\Services\BulletinSecurityService;
use Illuminate\Http\Request;

class VerifyBulletinController extends Controller
{
    public function __invoke(string $uid, BulletinSecurityService $securityService)
    {
        $bulletin = Bulletin::query()
            ->where('bulletin_uid', $uid)
            ->with(['eleve.classe', 'period', 'generatedBy'])
            ->first();

        if (! $bulletin) {
            return view('bulletins.verify', [
                'found'    => false,
                'valid'    => false,
                'bulletin' => null,
                'uid'      => $uid,
            ]);
        }

        $valid = $securityService->verify($bulletin);

        return view('bulletins.verify', [
            'found'    => true,
            'valid'    => $valid,
            'bulletin' => $bulletin,
            'uid'      => $uid,
        ]);
    }
}
