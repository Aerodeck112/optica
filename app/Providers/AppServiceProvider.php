<?php

namespace App\Providers;

use App\Http\View\SiteComposer;
use App\Models\User;
use App\Modules\Arena\Contracts\ResultsProvider;
use App\Modules\Arena\Models\GameSession;
use App\Modules\Arena\Models\Player;
use App\Modules\Arena\Services\NullResultsProvider;
use App\Modules\Audit\AuditLogger;
use App\Modules\Audit\Listeners\AuthenticationAuditSubscriber;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Models\PlayerWaiver;
use App\Modules\Booking\Models\WaiverCode;
use App\Modules\Catalog\Models\Game;
use App\Modules\Catalog\Models\Package;
use App\Modules\Cms\Models\Banner;
use App\Modules\Cms\Models\Faq;
use App\Modules\Cms\Models\GalleryItem;
use App\Modules\Cms\Models\LegalDocument;
use App\Modules\Cms\Models\Media;
use App\Modules\Cms\Models\Menu;
use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Models\Post;
use App\Modules\Core\Models\AppUpdate;
use App\Modules\Core\Models\DataRequest;
use App\Modules\Core\Models\Integration;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Settings\SettingsRepository;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\Task;
use App\Modules\Display\Models\DisplayAsset;
use App\Modules\Display\Models\DisplayPlaylist;
use App\Modules\Display\Models\DisplayScreen;
use App\Modules\Finance\Models\EfacturaSubmission;
use App\Modules\Finance\Models\FiscalDevice;
use App\Modules\Finance\Models\FiscalReceipt;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Models\Refund;
use App\Modules\Inventory\Models\CounterSale;
use App\Modules\Inventory\Models\GoodsReceipt;
use App\Modules\Inventory\Models\InventoryCount;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\PurchaseInvoice;
use App\Modules\Inventory\Models\Supplier;
use App\Modules\Loyalty\Listeners\AwardPointsOnCompletion;
use App\Modules\Loyalty\Models\LoyaltyLedgerEntry;
use App\Modules\Loyalty\Models\LoyaltyTier;
use App\Modules\Loyalty\Models\Referral;
use App\Modules\Loyalty\Models\Reward;
use App\Modules\Loyalty\Models\Voucher;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\ContactImport;
use App\Modules\Marketing\Models\PromoCode;
use App\Modules\Marketing\Models\Segment;
use App\Modules\Notifications\Listeners\NotificationSubscriber;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsRepository::class);
        $this->app->singleton(AuditLogger::class);
        // nu există încă o sursă reală de scoruri: rezultatele se introduc manual din CRM
        $this->app->bind(ResultsProvider::class, NullResultsProvider::class);
    }

    public function boot(): void
    {
        $this->configureRateLimits();

        // Parole personal (inclusiv resetare și profil în panou): minim 12 caractere, litere mari/mici, cifre,
        // verificate față de listele de parole compromise (fără a trimite parola: k-anonymity).
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(12)->mixedCase()->numbers()->uncompromised()
            : Password::min(12)->mixedCase()->numbers());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Event::subscribe(NotificationSubscriber::class);
        Event::subscribe(AuthenticationAuditSubscriber::class);
        Event::listen(BookingStatusChanged::class, AwardPointsOnCompletion::class);

        View::composer(['site.*'], SiteComposer::class);
        Blade::componentNamespace('App\\View\\Components', 'aw');

        // În dezvoltare semnalăm atributele ignorate la mass-assignment (greșeli de nume de coloană).
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // Nume stabile pentru relațiile polimorfice (nu depind de namespace-ul clasei).
        Relation::enforceMorphMap([
            'user' => User::class,
            'customer' => Customer::class,
            'booking' => Booking::class,
            'lead' => Lead::class,
            'page' => Page::class,
            'post' => Post::class,
            'game' => Game::class,
            'package' => Package::class,
            'media' => Media::class,
            'gallery_item' => GalleryItem::class,
            'invoice' => Invoice::class,
            'payment' => Payment::class,
            'voucher' => Voucher::class,
            'referral' => Referral::class,
            'goods_receipt' => GoodsReceipt::class,
            'inventory_count' => InventoryCount::class,
            'purchase_invoice' => PurchaseInvoice::class,
            'setting' => Setting::class,
            'integration' => Integration::class,
            'legal_document' => LegalDocument::class,
            'campaign' => Campaign::class,
            'segment' => Segment::class,
            'contact_import' => ContactImport::class,
            'menu' => Menu::class,
            'faq' => Faq::class,
            'loyalty_tier' => LoyaltyTier::class,
            'reward' => Reward::class,
            'loyalty_entry' => LoyaltyLedgerEntry::class,
            'data_request' => DataRequest::class,
            'fiscal_device' => FiscalDevice::class,
            'supplier' => Supplier::class,
            'item' => Item::class,
            'refund' => Refund::class,
            'efactura_submission' => EfacturaSubmission::class,
            'task' => Task::class,
            'fiscal_receipt' => FiscalReceipt::class,
            'resource' => \App\Modules\Booking\Models\Resource::class,
            'banner' => Banner::class,
            'promo_code' => PromoCode::class,
            'player' => Player::class,
            'game_session' => GameSession::class,
            'display_screen' => DisplayScreen::class,
            'display_playlist' => DisplayPlaylist::class,
            'display_asset' => DisplayAsset::class,
            'app_update' => AppUpdate::class,
            'player_waiver' => PlayerWaiver::class,
            'counter_sale' => CounterSale::class,
            'waiver_code' => WaiverCode::class,
        ]);
    }

    private function configureRateLimits(): void
    {
        RateLimiter::for('booking-api', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('public-forms', fn (Request $request) => [
            Limit::perMinute(6)->by('form:'.$request->ip()),
            Limit::perHour(40)->by('form-h:'.$request->ip()),
        ]);
        RateLimiter::for('ai-chat', fn (Request $request) => [
            Limit::perMinute((int) config('aw.ai.requests_per_minute_per_ip', 8))->by('ai:'.$request->ip()),
            Limit::perDay(300)->by('ai-d:'.$request->ip()),
        ]);
        // tableta de la recepție: toți jucătorii semnează de pe aceeași adresă, deci limitele sunt mai largi decât la formulare
        RateLimiter::for('waiver-code', fn (Request $request) => [Limit::perMinute(20)->by('wcode:'.$request->ip()), Limit::perDay(400)->by('wcode-d:'.$request->ip())]);
        RateLimiter::for('waiver-tablet', fn (Request $request) => Limit::perMinute(30)->by('wtab:'.$request->ip()));
        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(300)->by($request->ip()));
        RateLimiter::for('display', fn (Request $request) => Limit::perMinute(240)->by('display:'.$request->ip()));
        RateLimiter::for('display-activate', fn (Request $request) => [Limit::perMinute(10)->by('display-act:'.$request->ip()), Limit::perHour(40)->by('display-act-h:'.$request->ip())]);
        RateLimiter::for('display-cameras', fn (Request $request) => Limit::perMinute(1200)->by('display-cams:'.$request->ip()));
        RateLimiter::for('camera-agent', fn (Request $request) => Limit::perMinute(600)->by('camera-agent:'.$request->ip()));
        RateLimiter::for('fiscal-agent', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
    }
}
