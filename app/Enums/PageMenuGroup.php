<?php

namespace App\Enums;

/**
 * The public nav dropdowns a CMS page can be listed under.
 *
 * Deliberately a closed list rather than free text: PublicLayout.vue only
 * renders these two dropdowns, so any other value would silently hide the
 * page from every menu. Adding a group is a code change (new dropdown in
 * the layout), not an admin action — top-level nav is not CMS-driven.
 */
enum PageMenuGroup: string
{
    case RaceInfo = 'race_info';
    case Adoption = 'adoption';

    public function label(): string
    {
        return match ($this) {
            self::RaceInfo => 'Informations sur le Bengal',
            self::Adoption => 'Adoption',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $group) => ['value' => $group->value, 'label' => $group->label()],
            self::cases(),
        );
    }
}
