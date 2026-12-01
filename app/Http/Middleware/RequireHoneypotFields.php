<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Honeypot\Events\SpamDetectedEvent;
use Spatie\Honeypot\SpamResponder\SpamResponder;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects a POST that doesn't carry the honeypot fields at all.
 *
 * Spatie's ProtectAgainstSpam only inspects requests that include at least
 * one of its two fields (see SpamProtection::shouldCheckHoneypot()) — a bot
 * POSTing straight to the endpoint without ever loading the form skips the
 * check entirely, which is how spam was still getting through on contact
 * and newsletter. The package's own fix, `honeypot_fields_required_for_all_forms`,
 * is global: it would also reject `deposits.confirm-intent`, a JSON fetch
 * from DepositPay.vue that never sends these fields. Hence this route-level
 * guard, registered before ProtectAgainstSpam on the routes that need it.
 *
 * Responds exactly like a caught bot (same responder, same event) so the
 * response never hints at which check failed.
 */
class RequireHoneypotFields
{
    public function __construct(
        private readonly SpamResponder $spamResponder,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST') || ! config('honeypot.enabled')) {
            return $next($request);
        }

        $required = [config('honeypot.name_field_name')];

        if (config('honeypot.valid_from_timestamp')) {
            $required[] = config('honeypot.valid_from_field_name');
        }

        foreach ($required as $field) {
            if (! $request->exists($field)) {
                event(new SpamDetectedEvent($request));

                return $this->spamResponder->respond($request, $next);
            }
        }

        return $next($request);
    }
}
