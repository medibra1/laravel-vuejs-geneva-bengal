<?php

namespace App\Enums;

/**
 * The building blocks a CMS page body is made of (pages.blocks).
 *
 * A closed catalog on purpose: each type has its own public component
 * (resources/js/Components/PageBlocks/) styled like the rest of the site,
 * so the admin composes pages freely but can never break the design. A new
 * block type is a code change, not an admin action — same reasoning as
 * PageMenuGroup.
 */
enum PageBlockType: string
{
    case RichText = 'rich_text';
    case ImageText = 'image_text';
    case Gallery = 'gallery';
    case CallToAction = 'cta';
    case Cats = 'cats';
    case Faq = 'faq';
    case Testimonials = 'testimonials';
    case ContactForm = 'contact_form';
    case Newsletter = 'newsletter';

    public function label(): string
    {
        return match ($this) {
            self::RichText => 'Texte',
            self::ImageText => 'Image + texte',
            self::Gallery => 'Galerie de photos',
            self::CallToAction => "Bandeau d'appel à l'action",
            self::Cats => 'Chatons disponibles',
            self::Faq => 'Questions fréquentes (FAQ)',
            self::Testimonials => 'Témoignages',
            self::ContactForm => 'Formulaire de contact',
            self::Newsletter => 'Inscription newsletter',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::RichText => 'Paragraphes, titres, listes, liens, images, vidéos.',
            self::ImageText => 'Une photo à côté d\'un texte, à gauche ou à droite.',
            self::Gallery => 'Une grille de photos qui s\'agrandissent au clic.',
            self::CallToAction => 'Un titre, une phrase et un bouton mis en avant.',
            self::Cats => 'Les chatons actuellement disponibles, filtrables par couleur.',
            self::Faq => 'Toutes les questions gérées dans le menu FAQ.',
            self::Testimonials => 'Les témoignages publiés.',
            self::ContactForm => 'Le formulaire de contact avec les coordonnées du site.',
            self::Newsletter => "Le formulaire d'inscription à la newsletter.",
        };
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type) => ['value' => $type->value, 'label' => $type->label(), 'description' => $type->description()],
            self::cases(),
        );
    }
}
