<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Tutorial;
use App\Support\PagePermissions;
use Illuminate\Http\Request;

/** "Help & Tutorials": the extension install guide and every active video. */
class HelpController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('agency.help.index', [
            'tutorials' => Tutorial::shown()->get(),
            // The extension serves HR / Manpower / MOFA work; its download needs the same access.
            'usesExtension' => PagePermissions::userCanAccess($user, 'hr') || PagePermissions::userCanAccess($user, 'erp'),
        ]);
    }
}
