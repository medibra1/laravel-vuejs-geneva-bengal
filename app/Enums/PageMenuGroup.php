<?php

namespace App\Enums;

/**
 * The public menus a CMS page can be listed under.
 *
 * Deliberately a closed list rather than free text: PublicLayout.vue only
 * renders these groups (two nav dropdowns + the footer's legal links), so
 * any other value would silently hide the page from every menu. Adding a
 * group is a code change (new menu in the layout), not an admin action —
 * top-level nav is not CMS-driven.
 */
enum PageMenuGroup: string
{
    case RaceInfo = 'race_info';
    case Adoption = 'adoption';
    case Legal = 'legal';

    public function label(): string
    {
        return match ($this) {
            self::RaceInfo => 'Informations sur le Bengal',
            self::Adoption => 'Adoption',
            self::Legal => 'Pied de page (légal)',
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
