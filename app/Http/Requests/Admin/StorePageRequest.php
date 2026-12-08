<?php

namespace App\Http\Requests\Admin;

use App\Enums\PageMenuGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Mews\Purifier\Facades\Purifier;

class StorePageRequest extends FormRequest
{
    /**
     * Route middleware (role:admin|super_admin) already gates access to
     * this endpoint.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'menu_group' => ['nullable', Rule::enum(PageMenuGroup::class)],
            'order' => ['nullable', 'integer', 'min:0'],
            'title.fr' => ['required', 'string', 'max:255'],
            'title.en' => ['required', 'string', 'max:255'],
            'intro.fr' => ['nullable', 'string', 'max:500'],
            'intro.en' => ['nullable', 'string', 'max:500'],
            'body.fr' => ['nullable', 'string'],
            'body.en' => ['nullable', 'string'],
            'meta_title.fr' => ['nullable', 'string', 'max:255'],
            'meta_title.en' => ['nullable', 'string', 'max:255'],
            'meta_description.fr' => ['nullable', 'string', 'max:500'],
            'meta_description.en' => ['nullable', 'string', 'max:500'],
            'is_published' => ['boolean'],
            // Stored in the 'cover' media collection, not a column — the
            // controller pulls both keys out before mass-assigning.
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_cover' => ['boolean'],
        ];
    }

    /**
     * RichTextEditor.vue's output is trusted client-side but still crosses
     * a trust boundary at save time — sanitize with the 'cms' HTMLPurifier
     * profile (config/purifier.php) so a stored page can never carry a
     * script tag or an on* handler regardless of what produced the HTML.
     *
     * Must run in prepareForValidation(), not passedValidation(): the
     * FormRequest's Validator instance is built and memoized *before*
     * passedValidation() fires, so a merge() there never reaches
     * $request->validated() (what the controller actually persists) —
     * it only updates $request->input(), which nothing reads here.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'body' => [
                'fr' => Purifier::clean((string) $this->input('body.fr', ''), 'cms'),
                'en' => Purifier::clean((string) $this->input('body.en', ''), 'cms'),
            ],
        ]);
    }
}
