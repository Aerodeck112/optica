<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Cms\Models\Media;
use App\Modules\Core\Concerns\PublishedInLocales;
use App\Modules\Core\Settings\SettingsRepository;
use App\Support\LocalTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * Pachet rezervabil (sesiune, aniversare, eveniment). Dacă prețul, durata sau capacitatea lipsesc,
 * pachetul acceptă doar cereri de disponibilitate — nu confirmări automate.
 */
class Package extends Model
{
    use HasTranslations, PublishedInLocales;

    public const TYPES = [
        'session' => 'Sesiune de joc',
        'birthday' => 'Aniversare',
        'event' => 'Team building / eveniment',
        'private' => 'Eveniment privat',
    ];

    protected $table = 'packages';

    protected $guarded = ['id'];

    /** Valorile implicite din baza de date, disponibile și pe modelele abia create. */
    protected $attributes = ['type' => 'session', 'session_mode' => 'private', 'buffer_before_minutes' => 0, 'buffer_after_minutes' => 0, 'pricing_model' => 'per_person', 'currency' => 'RON', 'vat_group' => 'standard', 'deposit_type' => 'none', 'booking_mode' => 'request', 'requires_adult_contact' => true, 'is_active' => false, 'is_featured' => false, 'use_in_ai' => true, 'sort' => 0];

    public array $translatable = ['slug', 'name', 'summary', 'description', 'included', 'conditions', 'seo_title', 'seo_description'];

    protected function casts(): array
    {
        return [
            'resource_ids' => 'array',
            'published_locales' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'use_in_ai' => 'boolean',
            'requires_adult_contact' => 'boolean',
        ];
    }

    public function games(): BelongsToMany
    {
        return $this->belongsToMany(Game::class, 'package_game');
    }

    public function addons(): BelongsToMany
    {
        return $this->belongsToMany(Addon::class, 'addon_package');
    }

    public function priceRules(): HasMany
    {
        return $this->hasMany(PriceRule::class)->orderBy('priority');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort');
    }

    /** Are tot ce trebuie pentru a calcula disponibilitatea: durată, capacitate și resurse. */
    public function hasScheduling(): bool
    {
        return $this->slot_minutes > 0 && $this->max_participants > 0 && ! empty($this->resource_ids);
    }

    public function hasPrice(): bool
    {
        return $this->price_minor !== null;
    }

    /**
     * Prețul special valabil azi pentru orice oră (de ex. o campanie pe o lună), mai mic decât prețul de bază.
     * Regulile limitate la anumite zile sau ore nu se afișează ca ofertă — se aplică doar la calculul rezervării.
     */
    public function currentOffer(): ?PriceRule
    {
        if (! $this->hasPrice()) {
            return null;
        }
        $today = LocalTime::now()->toDateString();
        $rules = $this->relationLoaded('priceRules') ? $this->priceRules : $this->priceRules()->get();

        return $rules->first(fn (PriceRule $rule) => $rule->is_active
            && $rule->price_minor !== null
            && $rule->price_minor < $this->price_minor
            && empty($rule->weekdays) && ! $rule->time_from && ! $rule->time_until
            && $rule->valid_until !== null
            && (! $rule->valid_from || $rule->valid_from->toDateString() <= $today)
            && $rule->valid_until->toDateString() >= $today);
    }

    /** Poate fi rezervat instant (cu slot blocat), nu doar ca cerere. */
    public function supportsInstantBooking(): bool
    {
        return $this->booking_mode === 'instant' && $this->hasScheduling() && $this->hasPrice();
    }

    public function occupiedMinutes(int $extraMinutes = 0): int
    {
        return (int) $this->buffer_before_minutes + (int) $this->slot_minutes + $extraMinutes + $this->bufferAfterMinutes();
    }

    /** Pauza blocată după fiecare rezervare: cea a pachetului sau pauza de pregătire a arenei din setări, dacă e mai mare. */
    public function bufferAfterMinutes(): int
    {
        return max((int) $this->buffer_after_minutes, max(0, app(SettingsRepository::class)->int('booking.prep_minutes', 20)));
    }
}
