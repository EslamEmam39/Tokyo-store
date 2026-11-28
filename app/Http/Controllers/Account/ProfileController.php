<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Models\User;
use App\Services\Wishlist\WishlistService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function show(Request $request, WishlistService $wishlist): Response
    {
        $user = $request->user();
        $user->load('profile');

        return Inertia::render('account/Overview', [
            'section' => $request->routeIs('account.settings') ? 'settings' : 'overview',
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->profile?->phone,
                'avatar_url' => $user->profile?->avatar ? '/storage/'.ltrim($user->profile->avatar, '/') : null,
                'email_verified' => $user->email_verified_at !== null,
                'joined_at' => $user->created_at?->toDateString(),
                'wishlist_count' => count($wishlist->ids($request)),
            ],
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $disk = Storage::disk('public');
        $newAvatar = null;

        if ($request->hasFile('avatar')) {
            $newAvatar = $request->file('avatar')->store('avatars', 'public');
            if (! is_string($newAvatar)) {
                throw new RuntimeException('Unable to store the profile image.');
            }
        }

        try {
            $oldAvatar = DB::transaction(function () use ($request, $newAvatar): ?string {
                $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $profile = $user->profile()->firstOrNew();
                $oldAvatar = $profile->avatar;
                $user->update(['name' => $request->validated('name')]);
                $profile->phone = $request->validated('phone');
                if ($newAvatar !== null) {
                    $profile->avatar = $newAvatar;
                } elseif ($request->boolean('remove_avatar')) {
                    $profile->avatar = null;
                }
                $profile->save();

                return $oldAvatar !== $profile->avatar ? $oldAvatar : null;
            });
        } catch (Throwable $exception) {
            if ($newAvatar !== null) {
                $disk->delete($newAvatar);
            }
            throw $exception;
        }

        if ($oldAvatar) {
            $disk->delete($oldAvatar);
        }

        return redirect()->route('account.show');
    }
}
