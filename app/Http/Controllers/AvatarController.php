<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Profile pictures for staff accounts. The picture is cropped to a square
 * and made small (256 px WebP) so it loads fast on weak signal, kept in
 * storage/app/avatars (not public), and shown only to signed-in staff.
 */
class AvatarController extends Controller
{
    private const SIZE = 256;

    public function show(User $user): Response
    {
        abort_unless($user->avatar_path && Storage::disk('local')->exists($user->avatar_path), 404);

        return response(Storage::disk('local')->get($user->avatar_path), 200, [
            'Content-Type' => str_ends_with($user->avatar_path, '.webp') ? 'image/webp' : 'image/jpeg',
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:min_width=64,min_height=64,max_width=6000,max_height=6000'],
        ], ['avatar.max' => 'The picture must be 4 MB or smaller.']);

        $user = $request->user();
        $data = self::squared((string) file_get_contents($request->file('avatar')->getRealPath()));
        if ($data === null) {
            return back()->withErrors(['avatar' => 'That picture could not be read. Try a JPG or PNG.']);
        }

        $old = $user->avatar_path;
        $path = 'avatars/'.$user->id.'-'.Str::random(8).($data[1] === 'webp' ? '.webp' : '.jpg');
        Storage::disk('local')->put($path, $data[0]);
        $user->forceFill(['avatar_path' => $path])->save();
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return back()->with('status', 'avatar-updated');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->avatar_path) {
            Storage::disk('local')->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        return back()->with('status', 'avatar-removed');
    }

    /**
     * The middle square of the picture, 256 × 256, as WebP (or JPEG when the
     * server's GD has no WebP). Re-encoding also drops hidden photo data such
     * as the GPS location. Null when the file is not a picture GD can read.
     *
     * @return array{0: string, 1: string}|null
     */
    private static function squared(string $bytes): ?array
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h);
        $dst = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // transparent PNGs get white
        imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), self::SIZE, self::SIZE, $side, $side);
        imagedestroy($src);

        ob_start();
        $webp = function_exists('imagewebp') && imagewebp($dst, null, 82);
        if (! $webp) {
            imagejpeg($dst, null, 85);
        }
        $out = (string) ob_get_clean();
        imagedestroy($dst);

        return [$out, $webp ? 'webp' : 'jpg'];
    }
}
