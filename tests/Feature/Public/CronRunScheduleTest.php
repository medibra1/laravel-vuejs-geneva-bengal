<?php

use App\Models\PaymentIntentTracking;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentWebhookResult;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Activity;
use Tests\Doubles\FakePaymentGateway;

beforeEach(function () {
    // /cron/run also refreshes the disposable email list — point it at a
    // local file so no test ever reaches the real CDN.
    $this->disposableSource = tempnam(sys_get_temp_dir(), 'disposable-src');
    $this->disposableStorage = tempnam(sys_get_temp_dir(), 'disposable-store');
    unlink($this->disposableStorage);
    file_put_contents($this->disposableSource, json_encode(['throwaway-test.dev']));
    config([
        'disposable-email.sources' => [$this->disposableSource],
        'disposable-email.storage' => $this->disposableStorage,
        'disposable-email.cache.enabled' => false,
    ]);
});

afterEach(function () {
    @unlink($this->disposableSource);
    @unlink($this->disposableStorage);
});

it('rejects a request without a token', function () {
    config(['app.cron_secret' => 'the-real-secret']);

    $this->get('/cron/run')->assertForbidden();
});

it('rejects a request with the wrong token', function () {
    config(['app.cron_secret' => 'the-real-secret']);

    $this->get('/cron/run?token=wrong')->assertForbidden();
});

it('rejects every request when no secret is configured', function () {
    config(['app.cron_secret' => null]);

    $this->get('/cron/run?token=anything')->assertForbidden();
});

it('runs the scheduler and the queue worker and responds OK given the correct token', function () {
    config(['app.cron_secret' => 'the-real-secret']);

    $this->get('/cron/run?token=the-real-secret')
        ->assertOk()
        ->assertSee('OK');
});

it('reconciles a stale PaymentIntentTracking row regardless of whether schedule:run\'s own 15-minute slot is due', function () {
    // Schedule::job(new ReconcileCheckouts)->everyFifteenMinutes() (see
    // routes/console.php) only actually runs on fixed :00/:15/:30/:45
    // clock slots — schedule:run is a silent no-op every other minute,
    // even though this endpoint still answers "OK" either way (see
    // CLAUDE.md). Dispatching the job directly here, in addition to
    // schedule:run, is what makes every call to this endpoint actually
    // reconcile rather than only the ones that happen to land on a slot.
    config(['app.cron_secret' => 'the-real-secret']);
    $tracking = PaymentIntentTracking::query()->create(['payment_intent_id' => 'pi_stale']);
    $tracking->forceFill(['created_at' => now()->subHour()])->save();
    $gateway = new FakePaymentGateway;
    $gateway->checkoutDataResults['pi_stale'] = new PaymentWebhookResult(handled: false);
    $this->app->instance(PaymentGateway::class, $gateway);

    $this->get('/cron/run?token=the-real-secret')->assertOk();

    // Never paid (handled: false) — resolved as an abandoned checkout,
    // proving the job actually ran rather than schedule:run silently
    // no-op'ing outside its own slot.
    expect(PaymentIntentTracking::query()->whereKey($tracking->id)->exists())->toBeFalse();
});

it('prunes old activity log entries the first time /cron/run fires, same schedule:run reliability gap as ReconcileCheckouts', function () {
    config(['app.cron_secret' => 'the-real-secret']);
    Activity::query()->create(['log_name' => 'cats', 'description' => 'old entry']);
    Activity::query()->whereKey(1)->update(['created_at' => now()->subDays(400)]);

    $this->get('/cron/run?token=the-real-secret')->assertOk();

    expect(Activity::query()->count())->toBe(0);
});

it('does not re-run activitylog:clean on every /cron/run call within the same 30-day window', function () {
    config(['app.cron_secret' => 'the-real-secret']);
    Cache::put('activitylog-clean-last-run', now(), now()->addDays(30));
    Activity::query()->create(['log_name' => 'cats', 'description' => 'old entry']);
    Activity::query()->whereKey(1)->update(['created_at' => now()->subDays(400)]);

    $this->get('/cron/run?token=the-real-secret')->assertOk();

    // The claim was already held — the second call must not have deleted
    // this row, proving Cache::add() actually gated the run rather than
    // pruning unconditionally on every request.
    expect(Activity::query()->count())->toBe(1);
});

it('refreshes the disposable email domain list once per week', function () {
    config(['app.cron_secret' => 'the-real-secret']);

    $this->get('/cron/run?token=the-real-secret')->assertOk();

    expect(json_decode((string) file_get_contents($this->disposableStorage)))->toBe(['throwaway-test.dev']);
});

it('does not refresh the disposable list again within the same week', function () {
    config(['app.cron_secret' => 'the-real-secret']);
    Cache::put('disposable-update-last-run', now(), now()->addDays(7));

    $this->get('/cron/run?token=the-real-secret')->assertOk();

    expect(file_exists($this->disposableStorage))->toBeFalse();
});

it('still answers OK when the disposable list source is unreachable', function () {
    config([
        'app.cron_secret' => 'the-real-secret',
        'disposable-email.sources' => [sys_get_temp_dir().'/does-not-exist-'.uniqid().'.json'],
    ]);

    $this->get('/cron/run?token=the-real-secret')->assertOk();
});
