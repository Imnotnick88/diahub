<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\RolePreview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Starts and ends the administrator's interface preview. */
class PreviewController extends Controller
{
    /** Begin previewing the interface as the given role. */
    public function start(Request $request, string $role): RedirectResponse
    {
        abort_unless(
            RolePreview::start($request->user(), $role),
            404,
            'That interface cannot be previewed.'
        );

        // Previews start on the dashboard, where roles differ most.
        return redirect()
            ->route('home')
            ->with('status', 'Now previewing DiaHub as a '
                .lcfirst(User::labelFor($role))
                .'. Your administrator access is unchanged.');
    }

    /** Return to the administrator interface. */
    public function stop(): RedirectResponse
    {
        RolePreview::stop();

        return back(fallback: route('home'))
            ->with('status', 'Preview ended. The administrator interface has been restored.');
    }
}
