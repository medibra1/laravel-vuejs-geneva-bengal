<?php

namespace Database\Seeders\Content;

/**
 * Layout and wording of the site's editorial CMS pages (about, contact,
 * the "Informations sur le Bengal" and "Adoption" menus, FAQ), as typed
 * blocks — see App\Services\Pages\PageBlocks.
 *
 * Plain data, no database access: ContentPagesSeeder turns each image path
 * into a real medialibrary upload when it writes a page. Image paths are
 * relative to resources/images, the same photos the homepage already uses.
 *
 * Facts stated here (health tests, what a kitten leaves with, departure
 * age, deposit) are the cattery's own commitments, repeated on several
 * pages — keep them consistent if one of them changes.
 *
 * @phpstan-type Localized array{fr: string, en: string}
 * @phpstan-type BlockSpec array{type: string, data: array<string, mixed>, image?: string}
 * @phpstan-type PageSpec array{title: Localized, intro: Localized, meta: Localized, cover: string, menu_group: string|null, order: int, blocks: list<BlockSpec>}
 */
final class EditorialPages
{
    private const CATS_URL = ['fr' => '/fr/chatons-disponibles', 'en' => '/en/chatons-disponibles'];

    private const CONTACT_URL = ['fr' => '/fr/contact', 'en' => '/en/contact'];

    /**
     * @return list<PageSpec>
     */
    public static function all(): array
    {
        return [
            self::about(),
            self::contact(),
            ...self::raceInfo(),
            ...self::adoption(),
        ];
    }

    /** @return PageSpec */
    private static function about(): array
    {
        return self::page(
            title: ['fr' => 'À propos', 'en' => 'About'],
            intro: [
                'fr' => 'Geneva Bengal est un élevage familial de chats Bengal basé à Genève, en Suisse. Depuis 2020, nous élevons des chatons en parfaite santé, avec une apparence et un comportement à vous faire rêver.',
                'en' => 'Geneva Bengal is a family-run Bengal cattery based in Geneva, Switzerland. Since 2020, we have been breeding kittens in perfect health, with a look and temperament to dream of.',
            ],
            meta: [
                'fr' => 'Découvrez notre élevage de chats Bengal à Genève : notre histoire, notre passion, et les témoignages de familles qui nous ont fait confiance.',
                'en' => 'Discover our Bengal cattery in Geneva: our story, our passion, and testimonials from families who trusted us.',
            ],
            cover: 'home/slider-1.jpg',
            blocks: [
                self::imageText(
                    ['fr' => 'Un élevage familial', 'en' => 'A family-run cattery'],
                    [
                        'fr' => "<p>Chez Geneva Bengal, chaque portée est préparée avec soin et chaque chaton est élevé avec attention. Nous les habituons très tôt à la présence humaine, aux manipulations et aux bruits du quotidien, pour qu'ils s'adaptent sereinement à leur nouveau foyer.</p><p>Nous prenons aussi le temps de connaître chaque famille adoptante, afin de lui confier le chaton qui lui correspond vraiment.</p>",
                        'en' => '<p>At Geneva Bengal, every litter is carefully planned and every kitten is raised with attention. We get them used to people, handling and everyday noises from a very young age, so they settle calmly into their new home.</p><p>We also take the time to get to know every adopting family, so we can entrust them with the kitten that truly suits them.</p>',
                    ],
                    'home/social/social-1.jpg',
                    'right',
                ),
                self::imageText(
                    ['fr' => 'Nos engagements', 'en' => 'Our commitments'],
                    [
                        'fr' => "<ul><li>Des reproducteurs testés pour les maladies génétiques connues chez le Bengal (HCM, PK-Def, PRA-b).</li><li>Des chatons qui partent entre 12 et 16 semaines, jamais avant.</li><li>Vaccinés, vermifugés, identifiés par puce électronique et examinés par notre vétérinaire.</li><li>Un carnet de santé, un contrat d'élevage et un kit de départ remis à l'adoption.</li></ul>",
                        'en' => '<ul><li>Breeding cats tested for the genetic diseases known in the Bengal breed (HCM, PK-Def, PRA-b).</li><li>Kittens that go home between 12 and 16 weeks old, never earlier.</li><li>Vaccinated, dewormed, microchipped and examined by our veterinarian.</li><li>A health record, a breeding contract and a starter kit handed over at adoption.</li></ul>',
                    ],
                    'home/social/social-5.jpg',
                    'left',
                ),
                self::section('testimonials'),
                self::cta(
                    ['fr' => 'Envie de rencontrer nos chatons ?', 'en' => 'Would you like to meet our kittens?'],
                    [
                        'fr' => "Découvrez les chatons actuellement disponibles, ou inscrivez-vous sur notre liste d'attente pour une prochaine portée.",
                        'en' => 'Discover the kittens currently available, or join our waiting list for an upcoming litter.',
                    ],
                    ['fr' => 'Voir les chatons disponibles', 'en' => 'See available kittens'],
                    self::CATS_URL,
                ),
                self::section('newsletter'),
            ],
        );
    }

    /** @return PageSpec */
    private static function contact(): array
    {
        return self::page(
            title: ['fr' => 'Contact', 'en' => 'Contact'],
            intro: [
                'fr' => "Une question sur nos chatons disponibles, une envie d'adopter ou de vous inscrire sur notre liste d'attente ? Écrivez-nous, nous vous répondrons rapidement.",
                'en' => 'A question about our available kittens, or would you like to adopt or join our waiting list? Write to us, we will get back to you quickly.',
            ],
            meta: [
                'fr' => "Contactez notre élevage Geneva Bengal pour toute question sur l'adoption d'un chaton Bengal à Genève.",
                'en' => 'Contact our Geneva Bengal cattery for any question about adopting a Bengal kitten in Geneva.',
            ],
            cover: 'home/slider-3.jpg',
            blocks: [
                self::text([
                    'fr' => "<blockquote><p><strong>Vous cherchez un chaton en particulier ?</strong> Précisez dans votre message la couleur, le motif ou le sexe souhaité. Si aucun chaton disponible ne correspond, nous vous inscrivons sur notre liste d'attente pour une prochaine portée.</p></blockquote>",
                    'en' => "<blockquote><p><strong>Looking for a particular kitten?</strong> Mention the color, pattern or sex you'd like in your message. If no available kitten matches, we'll add you to our waiting list for an upcoming litter.</p></blockquote>",
                ]),
                self::section('contact_form'),
            ],
        );
    }

    /** @return list<PageSpec> */
    private static function raceInfo(): array
    {
        return [
            self::page(
                title: ['fr' => 'Caractéristiques de la race', 'en' => 'Breed characteristics'],
                intro: [
                    'fr' => "Le Bengal allie le physique spectaculaire d'un petit félin sauvage à un tempérament entièrement domestique. Origines, gabarit, pelage : voici ce qui rend cette race si particulière.",
                    'en' => 'The Bengal combines the spectacular look of a small wild feline with an entirely domestic temperament. Origins, build, coat: here is what makes this breed so special.',
                ],
                meta: [
                    'fr' => "Découvrez les caractéristiques physiques et l'origine de la race Bengal : silhouette, poids, poil et morphologie.",
                    'en' => "Discover the Bengal breed's physical traits and origins: build, weight, coat, and morphology.",
                ],
                cover: 'home/slider-2.jpg',
                menuGroup: 'race_info',
                order: 0,
                blocks: [
                    self::imageText(
                        ['fr' => 'Une race récente', 'en' => 'A recent breed'],
                        [
                            'fr' => "<p>Le Bengal est une race de chat domestique récente, née dans les années 1980 du croisement entre un chat domestique et un chat-léopard asiatique (<em>Prionailurus bengalensis</em>).</p><p>Le résultat est un chat au physique spectaculaire — silhouette athlétique, musculature puissante, robe couverte de taches ou de marbrures rappelant celle d'un félin sauvage — mais au tempérament entièrement domestique.</p>",
                            'en' => '<p>The Bengal is a recent domestic cat breed, developed in the 1980s by crossing a domestic cat with an Asian leopard cat (<em>Prionailurus bengalensis</em>).</p><p>The result is a cat with a spectacular look — an athletic build, powerful muscles, and a coat covered in spots or marbling reminiscent of a wild feline — combined with an entirely domestic temperament.</p>',
                        ],
                        'home/social/social-2.jpg',
                        'right',
                    ),
                    self::imageText(
                        ['fr' => 'Gabarit et pelage', 'en' => 'Build and coat'],
                        [
                            'fr' => "<p>Nos chats Bengal pèsent généralement entre 3,5 et 7 kg à l'âge adulte, les mâles étant plus imposants que les femelles.</p><p>Leur poil est court, dense et d'une texture particulièrement douce, presque satinée — une caractéristique propre à la race, parfois appelée « glitter » lorsque chaque poil réfléchit la lumière.</p>",
                            'en' => '<p>Our Bengal cats typically weigh between 3.5 and 7 kg as adults, with males generally larger than females.</p><p>Their coat is short, dense, and remarkably soft — almost satin-like — a trait unique to the breed sometimes called "glitter," where each hair reflects light.</p>',
                        ],
                        'home/social/social-1.jpg',
                        'left',
                    ),
                    self::text([
                        'fr' => "<h2>Morphologie</h2><p>Reconnu par les principales fédérations félines internationales (TICA, LOOF, FIFe), le Bengal se distingue aussi par sa morphologie : tête légèrement plus petite que le corps, oreilles courtes et arrondies, yeux grands et expressifs, allant du vert à l'or en passant par le noisette selon la robe.</p><blockquote><p><strong>Le Bengal en bref</strong></p><ul><li><strong>Origine</strong> : années 1980, chat domestique × chat-léopard asiatique</li><li><strong>Poids adulte</strong> : 3,5 à 7 kg</li><li><strong>Poil</strong> : court, dense, très doux</li><li><strong>Yeux</strong> : du vert à l'or, en passant par le noisette</li><li><strong>Reconnu par</strong> : TICA, LOOF, FIFe</li></ul></blockquote>",
                        'en' => '<h2>Morphology</h2><p>Recognised by the major international cat associations (TICA, LOOF, FIFe), the Bengal is also known for its distinctive build: a head slightly smaller than the body, short rounded ears, and large expressive eyes ranging from green to gold to hazel depending on the coat.</p><blockquote><p><strong>The Bengal at a glance</strong></p><ul><li><strong>Origin</strong>: 1980s, domestic cat × Asian leopard cat</li><li><strong>Adult weight</strong>: 3.5 to 7 kg</li><li><strong>Coat</strong>: short, dense, very soft</li><li><strong>Eyes</strong>: green to gold to hazel</li><li><strong>Recognised by</strong>: TICA, LOOF, FIFe</li></ul></blockquote>',
                    ]),
                    self::meetKittensCta(),
                ],
            ),
            self::page(
                title: ['fr' => 'Motifs et couleurs', 'en' => 'Patterns and colors'],
                intro: [
                    'fr' => 'Tachetée ou marbrée, dorée, argentée ou neigeuse : la robe du Bengal est sa signature. Petit tour d’horizon des motifs et des couleurs que l’on rencontre dans la race.',
                    'en' => 'Spotted or marbled, golden, silver or snow: the coat is the Bengal’s signature. A quick tour of the patterns and colors found in the breed.',
                ],
                meta: [
                    'fr' => 'Motifs tacheté et marbré, couleurs brown, silver, snow, charcoal : tout savoir sur la robe du chat Bengal.',
                    'en' => "Spotted and marbled patterns, brown, silver, snow, and charcoal colors: everything about the Bengal's coat.",
                ],
                cover: 'home/slider-1.jpg',
                menuGroup: 'race_info',
                order: 1,
                blocks: [
                    self::imageText(
                        ['fr' => 'Deux grands motifs', 'en' => 'Two main patterns'],
                        [
                            'fr' => "<p><strong>Le tacheté (« spotted »)</strong> : des taches rondes, en rosette ou en forme de flèche, réparties sur tout le corps.</p><p><strong>Le marbré (« marbled »)</strong> : des volutes fluides et asymétriques, évoquant le pelage d'un chat marbré sauvage.</p><p>Les rosettes, considérées comme la marque de fabrique de la race, peuvent être simples, doubles ou en forme de patte d'ours selon les lignées.</p>",
                            'en' => "<p><strong>Spotted</strong>: round, rosetted, or arrowhead-shaped markings spread across the whole body.</p><p><strong>Marbled</strong>: flowing, asymmetrical swirls reminiscent of a wild marbled cat's coat.</p><p>Rosettes, considered the breed's signature feature, can be single, double, or paw-print shaped depending on the bloodline.</p>",
                        ],
                        'home/social/social-1.jpg',
                        'right',
                    ),
                    self::imageText(
                        ['fr' => 'Les couleurs', 'en' => 'The colors'],
                        [
                            'fr' => '<ul><li><strong>Brown</strong> : fond doré à roux, taches noires ou brunes.</li><li><strong>Silver</strong> : fond blanc argenté, contraste marqué.</li><li><strong>Snow</strong> : fond crème à ivoire, hérité des lignées siamoises ou burmese (seal lynx, seal mink, seal sepia).</li><li><strong>Charcoal</strong>, plus rare : masque facial sombre très marqué.</li><li><strong>Bleu</strong>, plus rare également.</li></ul>',
                            'en' => '<ul><li><strong>Brown</strong>: golden to rust background with black or brown markings.</li><li><strong>Silver</strong>: silvery-white background with strong contrast.</li><li><strong>Snow</strong>: cream to ivory background inherited from Siamese or Burmese bloodlines (seal lynx, seal mink, seal sepia).</li><li><strong>Charcoal</strong>, rarer: a strikingly dark facial mask.</li><li><strong>Blue</strong>, also rarer.</li></ul>',
                        ],
                        'home/slider-3.jpg',
                        'left',
                    ),
                    self::cats(),
                    self::cta(
                        ['fr' => 'Une couleur en tête ?', 'en' => 'Have a color in mind?'],
                        [
                            'fr' => 'Chaque chaton présenté sur notre site indique sa couleur et son motif dominant. Vous recherchez une combinaison particulière pour une prochaine portée ? Parlons-en.',
                            'en' => "Every kitten listed on our site shows its dominant color and pattern. Looking for a specific combination for an upcoming litter? Let's talk.",
                        ],
                        ['fr' => 'Nous contacter', 'en' => 'Contact us'],
                        self::CONTACT_URL,
                    ),
                ],
            ),
            self::page(
                title: ['fr' => 'Personnalité du chat Bengal', 'en' => 'Bengal cat personality'],
                intro: [
                    'fr' => 'Sous ses airs de petit félin sauvage, le Bengal est un chat extrêmement sociable, joueur et attaché à sa famille.',
                    'en' => 'Behind its wild-looking appearance, the Bengal is an extremely sociable, playful cat deeply attached to its family.',
                ],
                meta: [
                    'fr' => 'Curieux, joueur, athlétique et attachant : découvrez le tempérament unique du chat Bengal au quotidien.',
                    'en' => "Curious, playful, athletic, and affectionate: discover the Bengal cat's unique everyday temperament.",
                ],
                cover: 'home/slider-2.jpg',
                menuGroup: 'race_info',
                order: 2,
                blocks: [
                    self::imageText(
                        ['fr' => 'Curieux et intelligent', 'en' => 'Curious and intelligent'],
                        [
                            'fr' => "<p>Curieux et intelligent, le Bengal s'ennuie vite d'une routine sans stimulation.</p><p>Jouets interactifs, arbres à chat en hauteur et séances de jeu quotidiennes font partie de son quotidien idéal.</p>",
                            'en' => '<p>Curious and intelligent, the Bengal quickly gets bored without stimulation.</p><p>Interactive toys, tall cat trees, and daily play sessions are part of its ideal routine.</p>',
                        ],
                        'home/social/social-4.jpg',
                        'right',
                    ),
                    self::imageText(
                        ['fr' => 'Un vrai athlète', 'en' => 'A true athlete'],
                        [
                            'fr' => "<p>C'est une race particulièrement active et athlétique : sauts impressionnants, escalade, et pour certains, une véritable passion pour l'eau. Beaucoup de Bengals aiment jouer avec un robinet qui coule, voire barboter.</p><p>Mieux vaut prévoir un environnement riche en occasions de dépense physique.</p>",
                            'en' => "<p>It's a particularly active and athletic breed: impressive jumps, climbing, and for some, a genuine fascination with water. Many Bengals love playing with a running tap or even splashing about.</p><p>Plan for an environment with plenty of opportunities for physical activity.</p>",
                        ],
                        'home/social/social-2.jpg',
                        'left',
                    ),
                    self::text([
                        'fr' => "<h2>Affectueux et communicatif</h2><p>Malgré son énergie, le Bengal est un chat très communicatif et affectueux envers ses proches, qui suit volontiers son propriétaire de pièce en pièce.</p><p>Bien socialisé dès le plus jeune âge — ce à quoi nous veillons particulièrement chez chacun de nos chatons — il s'adapte très bien à la vie de famille, y compris avec des enfants ou d'autres animaux.</p><blockquote><p><strong>Notre conseil</strong> : prévoyez des espaces en hauteur et au moins une vraie séance de jeu par jour. Un Bengal qui se dépense est un Bengal épanoui.</p></blockquote>",
                        'en' => '<h2>Affectionate and talkative</h2><p>Despite its energy, the Bengal is a very communicative and affectionate cat with its family, happily following its owner from room to room.</p><p>Well socialised from a young age — something we pay particular attention to with every one of our kittens — it adapts very well to family life, including with children or other pets.</p><blockquote><p><strong>Our advice</strong>: provide high places to climb and at least one real play session a day. A Bengal that gets enough exercise is a happy Bengal.</p></blockquote>',
                    ]),
                    self::meetKittensCta(),
                ],
            ),
            self::page(
                title: ['fr' => 'Alimentation du chat Bengal', 'en' => 'Bengal cat diet'],
                intro: [
                    'fr' => "Une alimentation de qualité, riche en protéines animales, soutient la musculature athlétique et le niveau d'énergie élevé du Bengal.",
                    'en' => "A high-quality diet, rich in animal protein, supports the Bengal's athletic build and high energy levels.",
                ],
                meta: [
                    'fr' => 'Nos conseils pour bien nourrir votre chat Bengal : alimentation adaptée, transition et bonnes pratiques.',
                    'en' => 'Our advice for feeding your Bengal cat well: a suitable diet, transitioning food, and best practices.',
                ],
                cover: 'home/slider-3.jpg',
                menuGroup: 'race_info',
                order: 3,
                blocks: [
                    self::text([
                        'fr' => "<h2>Une alimentation adaptée</h2><p>Comme tout chat de race, le Bengal a besoin d'une alimentation de qualité. Nous privilégions une alimentation premium, sans céréales ou à faible teneur en glucides, adaptée à son métabolisme de carnivore strict.</p>",
                        'en' => '<h2>A suitable diet</h2><p>Like any pedigree cat, the Bengal needs high-quality food. We favour premium, grain-free or low-carbohydrate food suited to its strict-carnivore metabolism.</p>',
                    ]),
                    self::imageText(
                        ['fr' => 'Les premières semaines', 'en' => 'The first few weeks'],
                        [
                            'fr' => '<p>Chaque chaton quitte notre élevage avec un carnet expliquant précisément son alimentation actuelle : marque, quantités et fréquence des repas.</p><p>Nous recommandons de conserver la même alimentation les premières semaines.</p><blockquote><p><strong>Bon à savoir</strong> : toute transition se fait progressivement, sur 7 à 10 jours, pour éviter les troubles digestifs.</p></blockquote>',
                            'en' => '<p>Every kitten leaves our cattery with a booklet detailing its current diet: brand, quantities and meal frequency.</p><p>We recommend keeping the same food for the first few weeks.</p><blockquote><p><strong>Good to know</strong>: make any change gradually, over 7 to 10 days, to avoid digestive upset.</p></blockquote>',
                        ],
                        'home/social/social-5.jpg',
                        'right',
                    ),
                    self::text([
                        'fr' => "<h2>Eau fraîche et poids de forme</h2><p>L'eau fraîche doit être disponible en permanence ; certains Bengals préfèrent boire à une fontaine à eau plutôt qu'à une gamelle classique.</p><p>Comme pour toute race, l'obésité doit être surveillée : mieux vaut des portions mesurées et quelques séances de jeu actif qu'une gamelle en libre-service.</p>",
                        'en' => '<h2>Fresh water and a healthy weight</h2><p>Fresh water should always be available; some Bengals actually prefer drinking from a water fountain rather than a regular bowl.</p><p>As with any breed, weight should be monitored — measured portions and a few active play sessions are better than food left out at all times.</p>',
                    ]),
                    self::cta(
                        ['fr' => "Une question sur l'alimentation ?", 'en' => 'A question about diet?'],
                        [
                            'fr' => "Nous vous conseillons volontiers, avant comme après l'adoption de votre chaton.",
                            'en' => "We're happy to advise you, before and after your kitten's adoption.",
                        ],
                        ['fr' => 'Nous contacter', 'en' => 'Contact us'],
                        self::CONTACT_URL,
                    ),
                ],
            ),
            self::page(
                title: ['fr' => 'Santé du chat Bengal', 'en' => 'Bengal cat health'],
                intro: [
                    'fr' => 'La santé de nos chats est notre priorité absolue, bien avant toute considération esthétique.',
                    'en' => "Our cats' health is our absolute priority, well ahead of any aesthetic consideration.",
                ],
                meta: [
                    'fr' => 'Dépistages génétiques, vaccination et suivi vétérinaire : la santé de nos chats Bengal est notre priorité.',
                    'en' => "Genetic screening, vaccination, and veterinary follow-up: our Bengal cats' health is our top priority.",
                ],
                cover: 'home/slider-1.jpg',
                menuGroup: 'race_info',
                order: 4,
                blocks: [
                    self::text([
                        'fr' => '<h2>Des reproducteurs dépistés</h2><p>Tous nos reproducteurs sont testés pour les principales prédispositions génétiques connues chez le Bengal, par test ADN ou dépistage échocardiographique selon le cas :</p><ul><li><strong>HCM</strong> — cardiomyopathie hypertrophique</li><li><strong>PK-Def</strong> — déficience en pyruvate kinase</li><li><strong>PRA-b</strong> — atrophie rétinienne progressive</li></ul>',
                        'en' => '<h2>Screened breeding cats</h2><p>All our breeding cats are tested for the main genetic predispositions known in the Bengal breed, via DNA testing or echocardiographic screening as appropriate:</p><ul><li><strong>HCM</strong> — hypertrophic cardiomyopathy</li><li><strong>PK-Def</strong> — pyruvate kinase deficiency</li><li><strong>PRA-b</strong> — progressive retinal atrophy</li></ul>',
                    ]),
                    self::imageText(
                        ['fr' => 'Avant le départ', 'en' => 'Before going home'],
                        [
                            'fr' => "<p>Chaque chaton quitte l'élevage :</p><ul><li>vermifugé et vacciné selon le protocole en vigueur ;</li><li>examiné par notre vétérinaire ;</li><li>identifié par puce électronique ;</li><li>avec un carnet de santé complet.</li></ul><p>Un contrat d'élevage précise les garanties sanitaires applicables à l'adoption.</p>",
                            'en' => '<p>Every kitten leaves the cattery:</p><ul><li>dewormed and vaccinated according to the current protocol;</li><li>examined by our veterinarian;</li><li>microchipped;</li><li>with a complete health record.</li></ul><p>A breeding contract sets out the health guarantees that apply to the adoption.</p>',
                        ],
                        'home/social/social-3.jpg',
                        'left',
                    ),
                    self::text([
                        'fr' => '<h2>Tout au long de sa vie</h2><p>Comme toute race, le Bengal bénéficie d’un suivi vétérinaire régulier tout au long de sa vie : vaccins de rappel, contrôle dentaire et vermifugation périodique.</p>',
                        'en' => '<h2>Throughout its life</h2><p>Like any breed, the Bengal benefits from regular veterinary follow-up throughout its life: booster vaccines, dental checks, and periodic deworming.</p>',
                    ]),
                    self::cta(
                        ['fr' => "Une question sur la santé d'un chaton ?", 'en' => "A question about a kitten's health?"],
                        [
                            'fr' => "N'hésitez pas à nous contacter avant votre visite.",
                            'en' => 'Feel free to contact us before your visit.',
                        ],
                        ['fr' => 'Nous contacter', 'en' => 'Contact us'],
                        self::CONTACT_URL,
                    ),
                ],
            ),
        ];
    }

    /** @return list<PageSpec> */
    private static function adoption(): array
    {
        return [
            self::page(
                title: ['fr' => 'Étapes pour adopter un chaton Bengal', 'en' => 'Steps to adopt a Bengal kitten'],
                intro: [
                    'fr' => "De la première prise de contact au jour du départ, voici comment se déroule l'adoption d'un chaton chez Geneva Bengal.",
                    'en' => 'From first contact to the day it goes home, here is how adopting a kitten from Geneva Bengal works.',
                ],
                meta: [
                    'fr' => 'Les 4 étapes pour adopter un chaton Bengal chez Geneva Bengal, de la prise de contact au jour du départ.',
                    'en' => 'The 4 steps to adopting a Bengal kitten from Geneva Bengal, from first contact to the day it goes home.',
                ],
                cover: 'home/slider-3.jpg',
                menuGroup: 'adoption',
                order: 0,
                blocks: [
                    self::text([
                        'fr' => "<h2>1. Prise de contact</h2><p>Parcourez nos chatons disponibles, ou inscrivez-vous sur notre liste d'attente si aucun chaton ne correspond encore à vos critères. Contactez-nous ensuite via le formulaire pour nous parler de votre projet.</p><h2>2. Échange et réservation</h2><p>Nous discutons ensemble de vos attentes : couleur, tempérament, présence d'autres animaux… Si un chaton vous correspond, vous pouvez le réserver avec un acompte. Le chaton est alors retiré de la liste des disponibles jusqu'à son départ.</p><h2>3. Suivi et rencontre</h2><p>Nous restons en contact durant les semaines qui précèdent le départ du chaton (photos, vidéos, nouvelles). Vous êtes les bienvenus pour venir le rencontrer à l'élevage avant l'adoption définitive.</p>",
                        'en' => "<h2>1. Getting in touch</h2><p>Browse our available kittens, or join our waiting list if none currently matches what you're looking for. Then contact us via the form to tell us about your project.</p><h2>2. Discussion and reservation</h2><p>We talk together about your expectations: color, temperament, other pets at home… If a kitten suits you, you can reserve it with a deposit. The kitten is then taken off the available list until it goes home.</p><h2>3. Follow-up and visit</h2><p>We stay in touch during the weeks before the kitten leaves (photos, videos, updates). You're welcome to come and meet it at the cattery before the final adoption.</p>",
                    ]),
                    self::imageText(
                        ['fr' => '4. Le départ du chaton', 'en' => '4. The kitten goes home'],
                        [
                            'fr' => "<p>Votre chaton part chez vous entre 12 et 16 semaines, jamais avant. Il est :</p><ul><li>sevré, vacciné et vermifugé ;</li><li>identifié par puce électronique ;</li><li>accompagné de son carnet de santé, de son contrat d'élevage et d'un kit de départ.</li></ul>",
                            'en' => '<p>Your kitten goes home between 12 and 16 weeks old, never earlier. It is:</p><ul><li>weaned, vaccinated and dewormed;</li><li>microchipped;</li><li>sent home with its health record, breeding contract and a starter kit.</li></ul>',
                        ],
                        'home/social/social-5.jpg',
                        'left',
                    ),
                    // Its empty state already points to the waiting list.
                    self::cats(),
                ],
            ),
            self::page(
                title: ['fr' => "Introduction d'un nouveau chaton à la maison", 'en' => 'Introducing a new kitten at home'],
                intro: [
                    'fr' => 'Les premiers jours sont déterminants pour que votre chaton se sente en confiance dans son nouvel environnement.',
                    'en' => 'The first few days are crucial for your kitten to feel confident in its new environment.',
                ],
                meta: [
                    'fr' => "Nos conseils pour bien accueillir votre nouveau chaton Bengal à la maison, seul ou avec d'autres animaux.",
                    'en' => 'Our tips for welcoming your new Bengal kitten home, whether alone or alongside other pets.',
                ],
                cover: 'home/slider-2.jpg',
                menuGroup: 'adoption',
                order: 1,
                blocks: [
                    self::imageText(
                        ['fr' => 'Préparer son arrivée', 'en' => 'Getting ready for its arrival'],
                        [
                            'fr' => '<p>Préparez une pièce calme avec :</p><ul><li>sa litière ;</li><li>sa gamelle et son eau ;</li><li>un espace pour se cacher.</li></ul><p>Laissez-le explorer à son rythme plutôt que de forcer le contact.</p>',
                            'en' => '<p>Prepare a quiet room with:</p><ul><li>its litter box;</li><li>its food and water bowls;</li><li>a hiding spot.</li></ul><p>Let it explore at its own pace rather than forcing contact.</p>',
                        ],
                        'home/social/social-3.jpg',
                        'right',
                    ),
                    self::text([
                        'fr' => "<h2>Avec d'autres animaux</h2><p>Si vous avez déjà un chat ou un chien à la maison, prévoyez une introduction progressive sur plusieurs jours :</p><ol><li>une séparation initiale ;</li><li>l'échange d'odeurs (couvertures, jouets) ;</li><li>des rencontres courtes et supervisées.</li></ol><blockquote><p>La patience est essentielle : une cohabitation réussie se construit rarement en un jour.</p></blockquote><h2>Les premiers jours</h2><p>Gardez la même alimentation que celle donnée à l'élevage durant les premiers jours (voir notre page <a href=\"/fr/pages/alimentation-du-chat-bengal\">Alimentation</a>), et prévoyez un rendez-vous chez votre vétérinaire dans les jours suivant l'adoption pour un premier contrôle et le suivi du protocole vaccinal.</p>",
                        'en' => '<h2>With other pets</h2><p>If you already have a cat or dog at home, plan a gradual introduction over several days:</p><ol><li>initial separation;</li><li>scent swapping (blankets, toys);</li><li>short, supervised meetings.</li></ol><blockquote><p>Patience is essential: a successful cohabitation is rarely built in a single day.</p></blockquote><h2>The first few days</h2><p>Keep feeding the same food given at the cattery for the first few days (see our <a href="/en/pages/alimentation-du-chat-bengal">Diet</a> page), and schedule a visit to your veterinarian in the days following the adoption for a first check-up and to continue the vaccination schedule.</p>',
                    ]),
                    self::meetKittensCta(),
                ],
            ),
            self::page(
                title: ['fr' => 'Prix de nos chats Bengal', 'en' => 'Prices of our Bengal cats'],
                intro: [
                    'fr' => "Le prix d'un chaton Bengal dépend de plusieurs critères. Voici ce qui le fait varier, et tout ce qu'il comprend.",
                    'en' => 'The price of a Bengal kitten depends on several factors. Here is what makes it vary, and everything it includes.',
                ],
                meta: [
                    'fr' => "Comprendre le prix d'un chaton Bengal chez Geneva Bengal : critères, tarif complet et modalités de réservation.",
                    'en' => "Understanding the price of a Bengal kitten from Geneva Bengal: pricing factors, what's included, and reservations.",
                ],
                cover: 'home/slider-1.jpg',
                menuGroup: 'adoption',
                order: 2,
                blocks: [
                    self::text([
                        'fr' => "<h2>Ce qui fait varier le prix</h2><ul><li>sa couleur et son motif ;</li><li>sa lignée et son pedigree ;</li><li>sa destination : compagnie, ou reproduction et exposition ;</li><li>son statut de stérilisation.</li></ul><p>Un chaton destiné uniquement à la compagnie, stérilisé avant son départ, est généralement proposé à un tarif plus accessible qu'un sujet destiné à l'élevage ou à l'exposition.</p><h2>Un prix tout compris</h2><p>Le prix affiché sur la fiche de chaque chaton disponible correspond au tarif complet. Il comprend :</p><ul><li>le premier vaccin et la vermifugation ;</li><li>l'identification par puce électronique ;</li><li>le contrat d'élevage ;</li><li>un kit de départ.</li></ul><blockquote><p><strong>Aucun frais caché</strong> ne s'ajoute par la suite.</p></blockquote><h2>Réserver avec un acompte</h2><p>Une réservation se fait via le versement d'un acompte, déduit du prix total au moment du départ du chaton.</p>",
                        'en' => "<h2>What makes the price vary</h2><ul><li>its color and pattern;</li><li>its bloodline and pedigree;</li><li>its intended purpose: companion, or breeding and showing;</li><li>its neuter/spay status.</li></ul><p>A companion-only kitten, neutered before it leaves, is generally offered at a more accessible price than one intended for breeding or showing.</p><h2>An all-inclusive price</h2><p>The price shown on each available kitten's page is the full price. It includes:</p><ul><li>the first vaccination and deworming;</li><li>microchip identification;</li><li>the breeding contract;</li><li>a starter kit.</li></ul><blockquote><p><strong>No hidden fees</strong> are added afterwards.</p></blockquote><h2>Reserving with a deposit</h2><p>A reservation is made with a deposit, which is deducted from the total price when the kitten goes home.</p>",
                    ]),
                    self::cats(),
                    self::cta(
                        ['fr' => 'Une question sur un prix ?', 'en' => 'A question about a price?'],
                        [
                            'fr' => "Pour le prix d'un chaton en particulier ou nos disponibilités à venir, n'hésitez pas à nous écrire.",
                            'en' => 'For the price of a specific kitten or our upcoming availability, feel free to write to us.',
                        ],
                        ['fr' => 'Nous contacter', 'en' => 'Contact us'],
                        self::CONTACT_URL,
                    ),
                ],
            ),
            self::page(
                title: ['fr' => 'FAQ', 'en' => 'FAQ'],
                intro: [
                    'fr' => "Vous avez une question sur nos chatons ou le processus d'adoption ? Vous trouverez peut-être déjà la réponse ci-dessous.",
                    'en' => 'Have a question about our kittens or the adoption process? You might already find the answer below.',
                ],
                meta: [
                    'fr' => "Les réponses aux questions les plus fréquentes sur l'adoption d'un chaton Bengal chez Geneva Bengal.",
                    'en' => 'Answers to the most frequently asked questions about adopting a Bengal kitten from Geneva Bengal.',
                ],
                cover: 'home/slider-2.jpg',
                menuGroup: 'adoption',
                order: 3,
                blocks: [
                    self::section('faq'),
                    self::cta(
                        ['fr' => "Vous n'avez pas trouvé votre réponse ?", 'en' => "Didn't find your answer?"],
                        [
                            'fr' => 'Écrivez-nous, nous vous répondrons rapidement.',
                            'en' => "Write to us, we'll get back to you quickly.",
                        ],
                        ['fr' => 'Nous contacter', 'en' => 'Contact us'],
                        self::CONTACT_URL,
                    ),
                ],
            ),
        ];
    }

    /**
     * @param  array{fr: string, en: string}  $title
     * @param  array{fr: string, en: string}  $intro
     * @param  array{fr: string, en: string}  $meta
     * @param  list<BlockSpec>  $blocks
     * @return PageSpec
     */
    private static function page(array $title, array $intro, array $meta, string $cover, array $blocks, ?string $menuGroup = null, int $order = 0): array
    {
        return [
            'title' => $title,
            'intro' => $intro,
            'meta' => $meta,
            'cover' => $cover,
            'menu_group' => $menuGroup,
            'order' => $order,
            'blocks' => $blocks,
        ];
    }

    /**
     * @param  array{fr: string, en: string}  $html
     * @return BlockSpec
     */
    private static function text(array $html): array
    {
        return ['type' => 'rich_text', 'data' => ['html' => $html]];
    }

    /**
     * @param  array{fr: string, en: string}  $title
     * @param  array{fr: string, en: string}  $html
     * @param  'left'|'right'  $position
     * @return BlockSpec
     */
    private static function imageText(array $title, array $html, string $image, string $position): array
    {
        return [
            'type' => 'image_text',
            'data' => ['title' => $title, 'html' => $html, 'image_position' => $position],
            'image' => $image,
        ];
    }

    /**
     * @param  array{fr: string, en: string}  $title
     * @param  array{fr: string, en: string}  $text
     * @param  array{fr: string, en: string}  $buttonLabel
     * @param  array{fr: string, en: string}  $buttonUrl
     * @return BlockSpec
     */
    private static function cta(array $title, array $text, array $buttonLabel, array $buttonUrl): array
    {
        return [
            'type' => 'cta',
            'data' => ['title' => $title, 'text' => $text, 'button_label' => $buttonLabel, 'button_url' => $buttonUrl],
        ];
    }

    /**
     * The four most recent available kittens (one row on desktop), all colors. With none
     * available, the block shows its own "no kitten right now" message.
     *
     * @return BlockSpec
     */
    private static function cats(): array
    {
        return [
            'type' => 'cats',
            'data' => ['title' => ['fr' => 'Nos chatons disponibles', 'en' => 'Our available kittens'], 'color_id' => null, 'limit' => 4],
        ];
    }

    /**
     * A section block with no settings of its own (testimonials, FAQ,
     * contact form, newsletter) — its title falls back to the site default.
     *
     * @return BlockSpec
     */
    private static function section(string $type): array
    {
        return ['type' => $type, 'data' => []];
    }

    /** @return BlockSpec */
    private static function meetKittensCta(): array
    {
        return self::cta(
            ['fr' => 'Rencontrez nos chatons', 'en' => 'Meet our kittens'],
            [
                'fr' => "Découvrez les chatons actuellement disponibles, ou inscrivez-vous sur notre liste d'attente pour une prochaine portée.",
                'en' => 'Discover the kittens currently available, or join our waiting list for an upcoming litter.',
            ],
            ['fr' => 'Voir les chatons disponibles', 'en' => 'See available kittens'],
            self::CATS_URL,
        );
    }
}
