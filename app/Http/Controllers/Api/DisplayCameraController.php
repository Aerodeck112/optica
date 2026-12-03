<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Display\Models\DisplayScreen;
use App\Modules\Display\Services\CameraRelay;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

/**
 * Camerele ecranului Lounge prin site (vezi CameraRelay): programul de la recepție întreabă dacă se uită cineva și trimite
 * pozele; televizorul le citește cu credențiala lui de ecran.
 */
class DisplayCameraController extends Controller
{
    public function __construct(private readonly CameraRelay $relay) {}

    /** Programul de la recepție: se uită cineva acum? Ce camere și cât de des. */
    public function agentStatus(Request $request, string $slug): JsonResponse
    {
        $screen = $this->agent($request, $slug);
        $active = $screen->config()['cameras_source'] === 'site' && $this->relay->isViewed($screen);
        if (! $active) {
            $this->relay->purge($screen);
        }
        $this->relay->recordAgent($screen, array_merge((array) $this->relay->agentReport($screen), [
            'version' => mb_substr((string) $request->header('X-Agent-Version'), 0, 20),
        ]));

        return $this->json([
            'active' => $active,
            'interval_ms' => 1000,
            'cameras' => array_map(fn (array $cam) => $cam['stream'], $screen->cameras()),
        ]);
    }

    /** Programul de la recepție trimite câte o poză JPEG pentru fiecare cameră (câmpurile frames[nume_flux]). */
    public function agentFrames(Request $request, string $slug): JsonResponse
    {
        $screen = $this->agent($request, $slug);
        $streams = array_column($screen->cameras(), 'stream');
        $stored = 0;
        foreach ((array) $request->file('frames', []) as $stream => $file) {
            if (! $file instanceof UploadedFile || ! in_array($stream, $streams, true) || $file->getSize() > CameraRelay::MAX_BYTES) {
                continue;
            }
            $jpeg = (string) file_get_contents($file->getRealPath());
            if (! str_starts_with($jpeg, "\xFF\xD8")) {
                continue;
            }
            $this->relay->store($screen, $stream, $jpeg);
            $stored++;
        }
        $errors = array_slice(array_map(fn ($e) => mb_substr((string) $e, 0, 160), (array) json_decode((string) $request->input('errors', '[]'), true)), 0, 9, true);
        $this->relay->recordAgent($screen, [
            'ok' => $stored,
            'total' => count($streams),
            'errors' => $errors,
            'version' => mb_substr((string) $request->header('X-Agent-Version'), 0, 20),
        ]);

        return $this->json(['stored' => $stored, 'active' => $this->relay->isViewed($screen)]);
    }

    /** Televizorul: ultima poză a unei camere (204 dacă nu a sosit încă una recentă). */
    public function frame(Request $request, string $slug, string $stream): Response
    {
        /** @var DisplayScreen $screen */
        $screen = $request->attributes->get('display_screen');
        abort_unless($screen->type === 'lounge' && in_array($stream, array_column($screen->cameras(), 'stream'), true), 404);
        $this->relay->markViewed($screen);
        $frame = $this->relay->frame($screen, $stream);
        if (! $frame) {
            return response()->noContent()->header('Cache-Control', 'no-store');
        }

        return response($frame[0], 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'no-store',
            'X-Frame-At' => (string) $frame[1],
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function agent(Request $request, string $slug): DisplayScreen
    {
        $screen = $this->relay->authenticateAgent($slug, $request->bearerToken());
        abort_unless($screen !== null, 401);

        return $screen;
    }

    private function json(array $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'no-store');
    }
}
