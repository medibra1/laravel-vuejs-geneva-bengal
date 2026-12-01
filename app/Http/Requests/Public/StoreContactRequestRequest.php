<?php

namespace App\Http\Requests\Public;

use App\Enums\ContactReason;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactRequestRequest extends FormRequest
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
     * example.com, are rejected too.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', Rule::email()->rfcCompliant()->validateMxRecord(), 'max:255'],
            'reason' => ['required', Rule::enum(ContactReason::class)],
            'cat_id' => ['nullable', 'exists:cats,id'],
            'city' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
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
        ];
    }
}
