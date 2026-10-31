<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ProfilePhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** My profile: the signed-in member's own account details. */
class ProfileController extends Controller
{
    /** The folder on the public disk that account pictures are kept in. */
    public const PHOTO_FOLDER = 'user-photos';

    public function __construct(private readonly ProfilePhotoStorage $photos)
    {
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'accept' => ProfilePhotoStorage::acceptAttribute(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'photo' => [
                'nullable',
                'image',
                ProfilePhotoStorage::mimesRule(),
                'max:'.ProfilePhotoStorage::MAX_KILOBYTES,
            ],
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Please enter the name you would like shown.',
            'name.min' => 'Your name must be at least 2 characters.',
            'name.max' => 'Please keep your name under 80 characters.',
            'photo.image' => 'The file chosen is not an image. Please choose a JPG, PNG or WebP.',
            'photo.mimes' => 'The picture must be a JPG, PNG or WebP file.',
            'photo.max' => 'The picture must be 2 MB or smaller.',
        ]);

        $user->name = trim($validated['name']);

        $previous = $user->photo_url;
        $file = $request->file('photo');

        if ($file !== null) {
            // A new picture replaces the old one, including a Google photo.
            $user->photo_url = $this->photos->url($this->photos->store($file, self::PHOTO_FOLDER));
        } elseif ($request->boolean('remove_photo')) {
            $user->photo_url = null;
        }

        $user->save();

        // Only a picture this application stored is deleted.
        if ($previous !== $user->photo_url) {
            $this->photos->delete(self::storedPathOf($previous));
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Your profile has been updated.');
    }

    /** Turn the booking bell and booking emails on or off. */
    public function updateNotifications(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->notify_bell = $request->boolean('notify_bell');
        $user->notify_email = $request->boolean('notify_email');
        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Your notification settings have been saved.');
    }

    /** Disk path of a picture stored by this app, or null. */
    public static function storedPathOf(?string $url): ?string
    {
        $prefix = '/storage/'.self::PHOTO_FOLDER.'/';

        if ($url === null || ! str_starts_with($url, $prefix)) {
            return null;
        }

        return substr($url, strlen('/storage/'));
    }
}
