<?php

namespace App\Http\Requests\Admin;

use App\Enums\PageMenuGroup;
use App\Services\Pages\PageBlocks;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
     * Block rules are built per index from each block's declared type —
     * see PageBlocks::rules(). HTML inside text blocks is purified when the
     * controller normalizes the validated blocks (PageBlocks::normalize()),
     * not here: it has to happen per field, inside each block.
     *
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
            'meta_title.fr' => ['nullable', 'string', 'max:255'],
            'meta_title.en' => ['nullable', 'string', 'max:255'],
            'meta_description.fr' => ['nullable', 'string', 'max:500'],
            'meta_description.en' => ['nullable', 'string', 'max:500'],
            'is_published' => ['boolean'],
            // Stored in the 'cover' media collection, not a column — the
            // controller pulls both keys out before mass-assigning.
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_cover' => ['boolean'],
            ...PageBlocks::rules($this->input('blocks')),
        ];
    }

    /**
     * Everything to mass-assign on the Page: validated fields minus the
     * cover upload keys, with blocks normalized and sanitized.
     *
     * @return array<string, mixed>
     */
    public function pageAttributes(): array
    {
        return [
            ...$this->safe()->except(['cover', 'remove_cover', 'blocks']),
            'blocks' => PageBlocks::normalize($this->validated('blocks')),
        ];
    }
}
