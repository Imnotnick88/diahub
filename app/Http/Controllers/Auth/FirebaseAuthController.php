<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use Throwable;

/** User Management: registration, sign-in and sign-out. */
class FirebaseAuthController extends Controller
{
    public function __construct(private readonly FirebaseAuth $firebase)
    {
    }

    /** Show the sign-in page. */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /** Show the registration page. */
    public function showRegister(): View
    {
        return view('auth.register', [
            'roles' => User::SELECTABLE_ROLES,
        ]);
    }

    /** Show the private administrator sign-in page (section 4.3.2). */
    public function showAdminLogin(): View
    {
        return view('auth.admin-login');
    }

    /** Exchange a verified Firebase ID token for a Laravel session. */
    public function session(Request $request): JsonResponse
    {
        $data = $request->validate([
            'idToken' => ['required', 'string'],
            'role' => ['nullable', 'in:'.implode(',', User::SELECTABLE_ROLES)],
            // Set by the admin login page, so non-admins are refused there.
            'adminOnly' => ['nullable', 'boolean'],
        ]);

        // Verify the Google-signed token to trust the user's identity.
        try {
            $verified = $this->firebase->verifyIdToken($data['idToken']);
            $uid = (string) $verified->claims()->get('sub');
            $firebaseUser = $this->firebase->getUser($uid);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Your sign-in could not be verified. Please try again.',
            ], 401);
        }

        $user = User::firstOrNew(['firebase_uid' => $uid]);
        $isNewAccount = ! $user->exists;

        // An account an administrator has suspended cannot sign in.
        if (! $isNewAccount && $user->isSuspended()) {
            return response()->json([
                'message' => $user->suspensionMessage(),
            ], 403);
        }

        // Two Firebase identities, one email address.
        if ($isNewAccount && filled($firebaseUser->email)) {
            // New account: an existing row with this email belongs to someone else.
            $taken = User::query()
                ->where('email', $firebaseUser->email)
                ->exists();

            if ($taken) {
                return response()->json([
                    'message' => 'An account already exists for that email address. '
                        .'Please sign in the way you first registered, with your email and password.',
                ], 409);
            }
        }

        $user->email = $firebaseUser->email ?? $user->email;

        // The name and picture are taken from Firebase once, when the account is created.
        if ($isNewAccount || blank($user->name)) {
            $user->name = $firebaseUser->displayName
                ?: Str::before((string) $firebaseUser->email, '@');
        }

        if ($isNewAccount) {
            $user->photo_url = $firebaseUser->photoUrl;
        }

        // Everyone starts as an ordinary user.
        $wantsTutor = ($data['role'] ?? 'user') === 'tutor';

        if ($isNewAccount) {
            $user->role = 'user';
        }

        $user->save();

        // The private administrator entrance accepts administrators only.
        if (($data['adminOnly'] ?? false) && ! $user->isAdmin()) {
            return response()->json([
                'message' => 'That account is not an administrator. Use the usual sign-in page.',
            ], 403);
        }

        Auth::login($user, remember: true);

        $request->session()->regenerate();

        return response()->json([
            // Would-be tutors go straight to the application form.
            'redirect' => match (true) {
                $wantsTutor && $isNewAccount => route('tutor-application.create'),
                $user->isAdmin() => route('admin.panel'),
                default => route('home'),
            },
        ]);
    }

    /** Sign the current user out. */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'You have been signed out.');
    }
}


