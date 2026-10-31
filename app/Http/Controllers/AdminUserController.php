<?php

namespace App\Http\Controllers;

use App\Models\DiaboloProfile;
use App\Models\TutorProfile;
use App\Models\User;
use App\Support\ProfilePhotoStorage;
use App\Support\SuspicionScanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use Throwable;

/** Manage users, part of the Admin Panel (FR29). */
class AdminUserController extends Controller
{
    /** How many accounts are listed per page. */
    public const PER_PAGE = 20;

    public function __construct(
        private readonly FirebaseAuth $firebase,
        private readonly ProfilePhotoStorage $photos,
        private readonly SuspicionScanner $scanner,
    ) {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = $request->query('role', 'all');
        $status = $request->query('status', 'all');

        $users = User::query()
            ->with('suspender')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when(in_array($role, User::ROLES, true), fn ($query) => $query->where('role', $role))
            ->when($status === 'active', fn ($query) => $query->whereNull('suspended_at'))
            ->when($status === 'suspended', fn ($query) => $query->whereNotNull('suspended_at'))
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.users', [
            // Accounts worth a look, found afresh on every visit.
            'review' => $this->scanner->scan(),
            'users' => $users,
            'search' => $search,
            'activeRole' => $role,
            'activeStatus' => $status,
            'counts' => [
                'all' => User::count(),
                'user' => User::where('role', 'user')->count(),
                'tutor' => User::where('role', 'tutor')->count(),
                'admin' => User::where('role', 'admin')->count(),
                'suspended' => User::whereNotNull('suspended_at')->count(),
            ],
        ]);
    }

    /** Change an account's role. */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);

        $validated = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
        ], [
            'role.in' => 'Please choose a role from the list.',
        ]);

        $newRole = $validated['role'];

        if ($user->role === $newRole) {
            return back()->with('status', $user->name.' is already '.User::labelFor($newRole).'.');
        }

        if ($user->isAdmin() && $this->isLastActiveAdmin($user)) {
            return back()->withErrors(['role' => 'The last active administrator cannot be given another role.']);
        }

        DB::transaction(function () use ($user, $newRole) {
            if ($user->isTutor() && $newRole !== 'tutor') {
                TutorProfile::where('user_id', $user->id)->update(['is_listed' => false]);
            }

            $user->role = $newRole;
            $user->save();
        });

        return back()->with('status', $user->name.' is now '.User::labelFor($newRole).'.');
    }

    /** Suspend an account: it is signed out and cannot sign back in. */
    public function suspend(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Please give a reason for suspending '.$user->name.'.',
            'reason.min' => 'Please give a little more detail in the reason.',
            'reason.max' => 'Please keep the reason under 500 characters.',
        ]);

        if ($user->isAdmin() && $this->isLastActiveAdmin($user)) {
            return back()->withErrors(['user' => 'The last active administrator cannot be suspended.']);
        }

        $user->suspended_at = now();
        $user->suspension_reason = trim($validated['reason']);
        $user->suspended_by = $request->user()->id;
        $user->save();

        return back()->with('status', $user->name.' has been suspended and signed out.');
    }

    /** Mark a listed account as fine. */
    public function clearSuspicion(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);

        $user->suspicion_cleared_at = now();
        $user->save();

        return back()->with('status', $user->name.' has been marked as fine and taken off Accounts to review.');
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);

        $user->suspended_at = null;
        $user->suspension_reason = null;
        $user->suspended_by = null;
        $user->save();

        return back()->with('status', $user->name.' has been reactivated and can sign in again.');
    }

    /** Delete an account for good. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);

        if ($user->isAdmin() && $this->isLastActiveAdmin($user)) {
            return back()->withErrors(['user' => 'The last active administrator cannot be deleted.']);
        }

        $name = $user->name;
        $uid = $user->firebase_uid;
        $files = array_filter([
            ProfileController::storedPathOf($user->photo_url),
            DiaboloProfile::where('user_id', $user->id)->value('photo_path'),
        ]);

        $user->delete();

        foreach ($files as $path) {
            $this->photos->delete($path);
        }

        $firebaseNote = '';

        if ($uid) {
            try {
                $this->firebase->deleteUser($uid);
            } catch (Throwable $e) {
                report($e);
                $firebaseNote = ' Their Firebase sign-in could not be removed, so please delete it in the Firebase console.';
            }
        }

        return redirect()
            ->route('admin.users.index')
            ->with('status', $name.'\'s account has been deleted.'.$firebaseNote);
    }

    // Guards

    /** An administrator never acts on their own account from here. */
    private function guard(Request $request, User $user): void
    {
        abort_if($request->user()->is($user), 403, 'You cannot change your own account from Manage users.');
    }

    /** Whether this is the only administrator who is not suspended. */
    private function isLastActiveAdmin(User $user): bool
    {
        return $user->isAdmin()
            && $user->suspended_at === null
            && User::where('role', 'admin')->whereNull('suspended_at')->count() <= 1;
    }
}
