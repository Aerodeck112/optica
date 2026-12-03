<?php

namespace App\Modules\Display\Services;

use App\Modules\Display\Models\DisplayScreen;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Camerele ecranului Lounge prin site: programul de pe calculatorul de la recepție ia câte o poză de la fiecare cameră
 * și o trimite aici; televizorul o citește cu credențiala lui de ecran.
 *
 * Se păstrează doar ultima poză a fiecărei camere (suprascrisă), în spațiul privat al aplicației; nu există arhivă.
 * Programul trimite doar cât timp un televizor chiar se uită, iar pozele se șterg când nu mai e nimeni.
 */
class CameraRelay
{
    /** Cât timp după ultima poză cerută de televizor considerăm că ecranul încă „se uită”. */
    public const VIEWER_SECONDS = 30;

    /** O poză mai veche de atât nu se mai arată (programul s-a oprit sau calculatorul e închis). */
    public const STALE_SECONDS = 20;

    public const MAX_BYTES = 1_500_000;

    public function issueAgentToken(DisplayScreen $screen): string
    {
        $token = 'awc_'.Str::random(48);
        $screen->forceFill(['camera_agent_hash' => hash('sha256', $token)])->save();

        return $token;
    }

    public function authenticateAgent(string $slug, ?string $token): ?DisplayScreen
    {
        if (! $token || ! str_starts_with($token, 'awc_')) {
            return null;
        }
        $screen = DisplayScreen::query()->where('slug', $slug)->where('type', 'lounge')->where('is_active', true)->first();
        $hash = (string) $screen?->camera_agent_hash;

        return $screen && $hash !== '' && hash_equals($hash, hash('sha256', $token)) ? $screen : null;
    }

    public function hasAgent(DisplayScreen $screen): bool
    {
        return filled($screen->camera_agent_hash);
    }

    public function store(DisplayScreen $screen, string $stream, string $jpeg): void
    {
        Storage::disk('local')->put($this->path($screen, $stream), $jpeg);
        Cache::put($this->key($screen, 'frame:'.$stream), now()->getTimestamp(), now()->addMinutes(10));
    }

    /** @return array{0: string, 1: int}|null conținutul și momentul la care a sosit */
    public function frame(DisplayScreen $screen, string $stream): ?array
    {
        $at = (int) Cache::get($this->key($screen, 'frame:'.$stream), 0);
        $path = $this->path($screen, $stream);
        if ($at < now()->getTimestamp() - self::STALE_SECONDS || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return [(string) Storage::disk('local')->get($path), $at];
    }

    public function markViewed(DisplayScreen $screen): void
    {
        Cache::put($this->key($screen, 'viewer'), now()->getTimestamp(), now()->addSeconds(self::VIEWER_SECONDS * 2));
    }

    public function isViewed(DisplayScreen $screen): bool
    {
        return (int) Cache::get($this->key($screen, 'viewer'), 0) >= now()->getTimestamp() - self::VIEWER_SECONDS;
    }

    /** Șterge pozele când nu se mai uită nimeni: pe server rămân doar cât e nevoie de ele. */
    public function purge(DisplayScreen $screen): void
    {
        Storage::disk('local')->deleteDirectory('display-cameras/'.$screen->id);
    }

    public function recordAgent(DisplayScreen $screen, array $report): void
    {
        Cache::put($this->key($screen, 'agent'), ['at' => now()->getTimestamp()] + $report, now()->addDay());
    }

    /** @return array{at: int, ok?: int, total?: int, errors?: array<string, string>, version?: string}|null */
    public function agentReport(DisplayScreen $screen): ?array
    {
        return Cache::get($this->key($screen, 'agent'));
    }

    private function path(DisplayScreen $screen, string $stream): string
    {
        return 'display-cameras/'.$screen->id.'/'.$stream.'.jpg';
    }

    private function key(DisplayScreen $screen, string $suffix): string
    {
        return 'aw.display-cameras.'.$screen->id.'.'.$suffix;
    }
}
