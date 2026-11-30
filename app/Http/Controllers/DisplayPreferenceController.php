<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "Simpan" in Pengaturan Tampilan and the top bar theme toggle store the user's own display
 * preferences on the account (users.font_size, theme, notification_sound), never in the browser,
 * so a shared PC shows each user their own choice. The layout renders them before first paint
 * (public/js/prefs.js, sound.js). Only the fields sent are changed.
 */
class DisplayPreferenceController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'font_size' => ['sometimes', 'required', 'integer', 'between:10,26'],
            'theme' => ['sometimes', 'required', 'in:light,dark,system'],
            'notification_sound' => ['sometimes', 'required', 'boolean'],
        ]);
        abort_if($validated === [], 422, 'Tidak ada pengaturan yang dikirim.');

        /** @var User $user */
        $user = $request->user();
        $user->forceFill($validated)->save();

        return response()->json(['status' => 'success'] + $user->only(['font_size', 'theme', 'notification_sound']));
    }
}
