<?php

namespace App\Http\Requests\Public;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Propaganistas\LaravelDisposableEmail\Validation\Indisposable;

class StoreNewsletterSubscriberRequest extends FormRequest
{
    /**
     * Public form — anyone may submit it. Spam is filtered upstream by the
     * `Spatie\Honeypot\ProtectAgainstSpam` middleware on the route, not here.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * `email:rfc,dns` in its fluent Laravel 12+ form: RFC syntax plus a
     * real DNS lookup, so made-up domains are rejected before anything is
     * stored or emailed. Note: domains with a "null MX" record, such as
     * example.com, are rejected too. Indisposable then blocks throwaway
     * inbox services (yopmail, mailinator...) — with MX inspection, so a
     * freshly rotated front domain pointing at a known disposable backend
     * is caught too. `bail` skips both DNS lookups on an obviously invalid
     * value.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'max:255', Rule::email()->rfcCompliant()->validateMxRecord(), (new Indisposable)->inspectMxRecords()],
        ];
    }

    /**
     * Field-scoped so the email errors show in the visitor's language
     * (lang/{fr,en}.json) without adding a site-wide validation.php.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => __('Please enter your email address.'),
            'email.email' => __('Please enter a valid email address.'),
            'email.max' => __('The email address may not exceed 255 characters.'),
            'email.indisposable' => __('Disposable email addresses are not accepted.'),
        ];
    }
}
