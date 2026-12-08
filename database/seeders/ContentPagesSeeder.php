<?php

namespace Database\Seeders;

use App\Models\EditorUpload;
use App\Models\FaqItem;
use App\Models\Page;
use App\Services\Pages\PageBlocks;
use Database\Seeders\Content\EditorialPages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Real editorial content for the site's CMS-driven pages — always run
 * (dev/staging/prod), unlike DemoDataSeeder's Faker-generated content.
 * Without this, a fresh production deploy would go live with an empty
 * "Informations sur le Bengal" / "Adoption" nav dropdown (see
 * PublicLayout.vue) and "a-propos"/"contact" — routes/web.php's own
 * hardcoded literal routes — would 404 outright.
 *
 * Idempotent: safe to re-run in any environment (deploy.sh runs db:seed on
 * every deploy) — Page and FaqItem rows are keyed by a slug derived from
 * their French title/question text (Str::slug), same convention as
 * ColorSeeder. An existing page is never overwritten, with one exception:
 * see upgradeLegacyLayout().
 */
class ContentPagesSeeder extends Seeder
{
    /**
     * Fingerprint (sha1 of the French HTML of the first text block) of
     * each editorial page as it was first seeded, before the block layout
     * existed: a single text block, plus the extra sections listed here.
     * A page still matching this has never been edited by the client, so
     * it is safe to replace with the current layout from EditorialPages.
     *
     * @var array<string, array{hash: string, types: list<string>}>
     */
    private const LEGACY_LAYOUTS = [
        'a-propos' => ['hash' => '59f55ecfbf8d2bb082ac1cb301f9f8cb07b542cc', 'types' => ['rich_text', 'testimonials', 'newsletter']],
        'contact' => ['hash' => '80814584828be9a071a24875bfe20f7e7694c6b7', 'types' => ['rich_text', 'contact_form']],
        'caracteristiques-de-la-race' => ['hash' => '9db636fd42968543a7b75971eac4b98c8f2d44be', 'types' => ['rich_text']],
        'motifs-et-couleurs' => ['hash' => '0866eec6a9309f742e72a0b05ac9dec439711699', 'types' => ['rich_text']],
        'personnalite-du-chat-bengal' => ['hash' => 'c64c0182ccc1f3b81b3db06aba3a318184623ebe', 'types' => ['rich_text']],
        'alimentation-du-chat-bengal' => ['hash' => '207fae58512658008fe287712f88e66a90cae52d', 'types' => ['rich_text']],
        'sante-du-chat-bengal' => ['hash' => '9f9158a23619fef2c069c560751aea3ef527e68f', 'types' => ['rich_text']],
        'etapes-pour-adopter-un-chaton-bengal' => ['hash' => '582fedbdf5700986a69b5d4a15b6f4c500d339cc', 'types' => ['rich_text']],
        'introduction-dun-nouveau-chaton-a-la-maison' => ['hash' => '4c430af5826e05376aa86f76d9485b6abd85a5f6', 'types' => ['rich_text']],
        'prix-de-nos-chats-bengal' => ['hash' => '0d2b634b92c354e5bcf6e7d58353a92c47938291', 'types' => ['rich_text']],
        'faq' => ['hash' => '73568915ac2e139b3f0940cd315652ba9aee2546', 'types' => ['rich_text', 'faq']],
    ];

    public function run(): void
    {
        $this->seedEditorialPages();
        $this->seedLegalPages();
        $this->seedFaqItems();
    }

    private function seedEditorialPages(): void
    {
        foreach (EditorialPages::all() as $spec) {
            $page = Page::where('slug', Str::slug($spec['title']['fr']))->first();

            if ($page === null) {
                $page = Page::create([
                    'slug' => Str::slug($spec['title']['fr']),
                    'menu_group' => $spec['menu_group'],
                    'order' => $spec['order'],
                    'title' => $spec['title'],
                    'intro' => $spec['intro'],
                    'blocks' => $this->buildBlocks($spec['blocks']),
                    'meta_title' => ['fr' => $spec['title']['fr'].' — Geneva Bengal', 'en' => $spec['title']['en'].' — Geneva Bengal'],
                    'meta_description' => $spec['meta'],
                    'is_published' => true,
                ]);
                $this->attachCover($page, $spec['cover']);
            } elseif ($this->hasLegacyLayout($page)) {
                $this->upgradeLegacyLayout($page, $spec);
            }
        }
    }

    /**
     * Gives a page still in its original single-text-block form the
     * current block layout (intro, cover photo, images, call-to-actions).
     * Title, meta, menu, order and published state are left as they are.
     *
     * @param  array{intro: array{fr: string, en: string}, cover: string, blocks: list<array{type: string, data: array<string, mixed>, image?: string}>}  $spec
     */
    private function upgradeLegacyLayout(Page $page, array $spec): void
    {
        $page->update([
            'intro' => $spec['intro'],
            'blocks' => $this->buildBlocks($spec['blocks']),
        ]);
        $this->attachCover($page, $spec['cover']);
    }

    private function hasLegacyLayout(Page $page): bool
    {
        $legacy = self::LEGACY_LAYOUTS[$page->slug] ?? null;
        $blocks = $page->blocks ?? [];

        return $legacy !== null
            && array_column($blocks, 'type') === $legacy['types']
            && sha1((string) ($blocks[0]['data']['html']['fr'] ?? '')) === $legacy['hash']
            && blank($page->getTranslation('intro', 'fr', false))
            && ! $page->hasMedia('cover');
    }

    /**
     * Turns block specs into stored blocks: each image path becomes a real
     * upload (an EditorUpload, like an image added from the editor), then
     * PageBlocks::normalize() gives every block the exact stored shape.
     *
     * @param  list<array{type: string, data: array<string, mixed>, image?: string}>  $specs
     * @return list<array{id: string, type: string, data: array<string, mixed>}>
     */
    private function buildBlocks(array $specs): array
    {
        $blocks = array_map(function (array $spec) {
            $data = $spec['data'];

            if (isset($spec['image'])) {
                $data['media_id'] = $this->uploadImage($spec['image']);
            }

            return ['id' => (string) Str::uuid(), 'type' => $spec['type'], 'data' => $data];
        }, $specs);

        return PageBlocks::normalize($blocks);
    }

    /**
     * preservingOriginal(): addMedia() would otherwise move the file out of
     * resources/images — see DemoDataSeeder.
     */
    private function uploadImage(string $path): int
    {
        return EditorUpload::create()
            ->addMedia(resource_path('images/'.$path))
            ->preservingOriginal()
            ->toMediaCollection('editor-uploads')
            ->id;
    }

    private function attachCover(Page $page, string $path): void
    {
        $page->addMedia(resource_path('images/'.$path))
            ->preservingOriginal()
            ->toMediaCollection('cover');
    }

    private function seedLegalPages(): void
    {
        foreach ($this->legalPages() as $order => $page) {
            Page::firstOrCreate(['slug' => Str::slug($page['title']['fr'])], [
                'menu_group' => 'legal',
                'order' => $order,
                'title' => $page['title'],
                'blocks' => [PageBlocks::richText($page['body'])],
                'meta_title' => ['fr' => $page['title']['fr'].' — Geneva Bengal', 'en' => $page['title']['en'].' — Geneva Bengal'],
                'meta_description' => $page['meta'],
                'is_published' => false,
            ]);
        }
    }

    /**
     * Legal pages linked from the footer (menu_group = legal).
     *
     * Seeded as unpublished drafts on purpose: they need facts only the
     * client can supply (legal identity, address, cancellation/refund
     * terms), marked "[À COMPLÉTER …]" in the text. The admin fills those
     * in and publishes each page; the footer and form links only appear
     * once a page is published, so nothing half-written ever goes live.
     *
     * Factual statements (hosting, Stripe, cookies, retention) describe
     * what the code actually does — keep them in sync if that changes.
     *
     * @return list<array{title: array{fr: string, en: string}, body: array{fr: string, en: string}, meta: array{fr: string, en: string}}>
     */
    private function legalPages(): array
    {
        return [
            [
                'title' => ['fr' => 'Mentions légales', 'en' => 'Legal notice'],
                'body' => [
                    'fr' => <<<'HTML'
<h2>Éditeur du site</h2>
<p>Le site genevabengals.ch est édité par :<br><strong>[À COMPLÉTER : nom et prénom de l'éleveur ou raison sociale et forme juridique]</strong><br><strong>[À COMPLÉTER : adresse postale complète]</strong><br>Suisse</p>
<p>E-mail : <strong>[À COMPLÉTER : adresse e-mail de contact]</strong><br>Téléphone : <strong>[À COMPLÉTER : numéro de téléphone]</strong></p>
<p>Numéro IDE : <strong>[À COMPLÉTER : CHE-xxx.xxx.xxx si l'élevage est inscrit au registre du commerce — sinon supprimer cette ligne]</strong></p>
<p>Responsable de la publication : <strong>[À COMPLÉTER : nom]</strong></p>
<h2>Hébergement</h2>
<p>Infomaniak Network SA<br>Rue Eugène-Marziano 25<br>1227 Les Acacias (GE), Suisse<br>www.infomaniak.com</p>
<h2>Propriété intellectuelle</h2>
<p>L'ensemble des contenus de ce site (textes, photographies de nos chats et chatons, logo) est la propriété de Geneva Bengal, sauf mention contraire. Toute reproduction, même partielle, sans autorisation écrite préalable est interdite.</p>
<h2>Responsabilité</h2>
<p>Nous apportons le plus grand soin aux informations publiées, mais ne pouvons garantir leur exactitude ni leur exhaustivité en tout temps. Les chatons présentés comme disponibles peuvent avoir été réservés entre-temps. Les liens vers des sites tiers (réseaux sociaux notamment) sont fournis à titre informatif ; nous n'avons aucun contrôle sur leur contenu.</p>
<h2>Données personnelles</h2>
<p>Le traitement de vos données personnelles est décrit dans notre politique de confidentialité.</p>
<h2>Droit applicable</h2>
<p>Le présent site est soumis au droit suisse. Le for est à Genève, sous réserve des fors impératifs prévus par la loi.</p>
HTML,
                    'en' => <<<'HTML'
<h2>Site publisher</h2>
<p>The genevabengals.ch website is published by:<br><strong>[TO COMPLETE: breeder's full name or company name and legal form]</strong><br><strong>[TO COMPLETE: full postal address]</strong><br>Switzerland</p>
<p>Email: <strong>[TO COMPLETE: contact email address]</strong><br>Phone: <strong>[TO COMPLETE: phone number]</strong></p>
<p>Business ID (UID): <strong>[TO COMPLETE: CHE-xxx.xxx.xxx if the cattery is listed in the commercial register — otherwise remove this line]</strong></p>
<p>Publication manager: <strong>[TO COMPLETE: name]</strong></p>
<h2>Hosting</h2>
<p>Infomaniak Network SA<br>Rue Eugène-Marziano 25<br>1227 Les Acacias (GE), Switzerland<br>www.infomaniak.com</p>
<h2>Intellectual property</h2>
<p>All content on this website (texts, photographs of our cats and kittens, logo) is the property of Geneva Bengal unless stated otherwise. Any reproduction, even partial, without prior written permission is prohibited.</p>
<h2>Liability</h2>
<p>We take great care with the information we publish, but cannot guarantee that it is accurate or complete at all times. Kittens shown as available may have been reserved in the meantime. Links to third-party websites (social networks in particular) are provided for information only; we have no control over their content.</p>
<h2>Personal data</h2>
<p>How we process your personal data is described in our privacy policy.</p>
<h2>Governing law</h2>
<p>This website is governed by Swiss law. The place of jurisdiction is Geneva, subject to any mandatory jurisdiction provided by law.</p>
HTML,
                ],
                'meta' => [
                    'fr' => 'Mentions légales du site Geneva Bengal : éditeur, hébergement, propriété intellectuelle et droit applicable.',
                    'en' => 'Legal notice for the Geneva Bengal website: publisher, hosting, intellectual property and governing law.',
                ],
            ],
            [
                'title' => ['fr' => 'Politique de confidentialité', 'en' => 'Privacy policy'],
                'body' => [
                    'fr' => <<<'HTML'
<p>Cette politique explique quelles données personnelles nous collectons via ce site, pourquoi, et quels sont vos droits. Elle est établie conformément à la loi fédérale suisse sur la protection des données (LPD) et, pour les visiteurs de l'Union européenne, au Règlement général sur la protection des données (RGPD).</p>
<h2>Responsable du traitement</h2>
<p><strong>[À COMPLÉTER : nom et prénom ou raison sociale]</strong>, <strong>[À COMPLÉTER : adresse postale]</strong>, Suisse — e-mail : <strong>[À COMPLÉTER : adresse e-mail]</strong>.</p>
<h2>Données que nous collectons</h2>
<ul>
<li><strong>Formulaire de contact</strong> : nom, adresse e-mail, ville, motif de la demande, chaton concerné le cas échéant et votre message. Utilisées uniquement pour vous répondre et donner suite à votre demande d'adoption.</li>
<li><strong>Newsletter</strong> : adresse e-mail et dates d'inscription et de confirmation. Votre inscription n'est active qu'après avoir cliqué sur le lien de confirmation reçu par e-mail ; chaque envoi contient un lien de désinscription en un clic.</li>
<li><strong>Réservation avec acompte</strong> : nom, adresse e-mail, numéro de téléphone, chaton réservé et montant versé. Le paiement est traité directement par notre prestataire Stripe : nous n'avons jamais accès à vos données de carte bancaire ni à votre compte TWINT.</li>
<li><strong>Données techniques</strong> : comme tout site web, notre hébergeur enregistre des journaux techniques (adresse IP, date, page consultée, navigateur) nécessaires à la sécurité et au bon fonctionnement du site.</li>
</ul>
<h2>Bases légales (RGPD)</h2>
<p>Exécution de mesures précontractuelles et du contrat de réservation (demande d'adoption, acompte), consentement (newsletter, retirable à tout moment), obligations légales (conservation comptable) et intérêt légitime (sécurité du site, réponse à vos questions).</p>
<h2>Destinataires et sous-traitants</h2>
<p>Vos données ne sont jamais vendues ni utilisées à des fins publicitaires. Elles sont uniquement transmises aux prestataires nécessaires au fonctionnement du site :</p>
<ul>
<li><strong>Infomaniak Network SA</strong> (Genève, Suisse) : hébergement du site, de la base de données et envoi des e-mails.</li>
<li><strong>Stripe Payments Europe Ltd.</strong> (Irlande) et ses sociétés affiliées, dont Stripe, Inc. (États-Unis) : traitement des paiements par carte et TWINT. Les transferts vers les États-Unis sont encadrés par des clauses contractuelles types et le cadre de protection des données Suisse–États-Unis.</li>
<li><strong>bunny.net</strong> (BunnyWay d.o.o., Slovénie) : fourniture des polices de caractères du site.</li>
</ul>
<h2>Durée de conservation</h2>
<ul>
<li>Demandes de contact : le temps nécessaire au traitement de votre demande, puis au maximum <strong>[À COMPLÉTER : durée, par ex. 2 ans]</strong>.</li>
<li>Newsletter : jusqu'à votre désinscription. Une inscription non confirmée est supprimée automatiquement après 30 jours.</li>
<li>Réservations et paiements : 10 ans, conformément aux obligations de conservation comptable du Code des obligations suisse.</li>
</ul>
<h2>Cookies</h2>
<p>Ce site n'utilise aucun cookie publicitaire ni outil de mesure d'audience. Seuls des cookies techniques strictement nécessaires sont déposés : un cookie de session et un cookie de sécurité protégeant les formulaires. Sur la page de paiement, Stripe dépose ses propres cookies, nécessaires à la prévention de la fraude.</p>
<h2>Vos droits</h2>
<p>Vous pouvez à tout moment demander l'accès à vos données, leur rectification ou leur effacement, vous opposer à leur traitement, en demander la portabilité ou retirer votre consentement, en nous écrivant à l'adresse ci-dessus. Vous pouvez également déposer une réclamation auprès du Préposé fédéral à la protection des données et à la transparence (PFPDT) ou, si vous résidez dans l'Union européenne, auprès de l'autorité de protection des données de votre pays.</p>
<h2>Modifications</h2>
<p>Nous pouvons mettre à jour cette politique ; la version en vigueur est toujours celle publiée sur cette page. Dernière mise à jour : <strong>[À COMPLÉTER : date de publication]</strong>.</p>
HTML,
                    'en' => <<<'HTML'
<p>This policy explains which personal data we collect through this website, why, and what your rights are. It is drawn up in accordance with the Swiss Federal Act on Data Protection (FADP) and, for visitors from the European Union, the General Data Protection Regulation (GDPR).</p>
<h2>Data controller</h2>
<p><strong>[TO COMPLETE: full name or company name]</strong>, <strong>[TO COMPLETE: postal address]</strong>, Switzerland — email: <strong>[TO COMPLETE: email address]</strong>.</p>
<h2>Data we collect</h2>
<ul>
<li><strong>Contact form</strong>: name, email address, city, reason for your request, the kitten concerned if any, and your message. Used only to reply to you and follow up on your adoption request.</li>
<li><strong>Newsletter</strong>: email address and the dates you signed up and confirmed. Your subscription only becomes active once you click the confirmation link sent by email; every mailing contains a one-click unsubscribe link.</li>
<li><strong>Reservation with a deposit</strong>: name, email address, phone number, the kitten reserved and the amount paid. Payment is processed directly by our provider Stripe: we never have access to your card details or your TWINT account.</li>
<li><strong>Technical data</strong>: like any website, our host records technical logs (IP address, date, page visited, browser) needed for the security and proper operation of the site.</li>
</ul>
<h2>Legal bases (GDPR)</h2>
<p>Pre-contractual steps and performance of the reservation contract (adoption request, deposit), consent (newsletter, which you can withdraw at any time), legal obligations (accounting records) and legitimate interest (site security, answering your questions).</p>
<h2>Recipients and processors</h2>
<p>Your data is never sold or used for advertising. It is only shared with the providers needed to run the site:</p>
<ul>
<li><strong>Infomaniak Network SA</strong> (Geneva, Switzerland): hosting of the website and database, and sending emails.</li>
<li><strong>Stripe Payments Europe Ltd.</strong> (Ireland) and its affiliates, including Stripe, Inc. (United States): processing card and TWINT payments. Transfers to the United States are covered by standard contractual clauses and the Swiss–U.S. Data Privacy Framework.</li>
<li><strong>bunny.net</strong> (BunnyWay d.o.o., Slovenia): serving the website's fonts.</li>
</ul>
<h2>Retention periods</h2>
<ul>
<li>Contact requests: as long as needed to handle your request, then at most <strong>[TO COMPLETE: period, e.g. 2 years]</strong>.</li>
<li>Newsletter: until you unsubscribe. An unconfirmed signup is deleted automatically after 30 days.</li>
<li>Reservations and payments: 10 years, in line with the accounting record-keeping obligations of the Swiss Code of Obligations.</li>
</ul>
<h2>Cookies</h2>
<p>This website uses no advertising cookies and no audience-measurement tools. Only strictly necessary technical cookies are set: a session cookie and a security cookie protecting the forms. On the payment page, Stripe sets its own cookies, which are needed for fraud prevention.</p>
<h2>Your rights</h2>
<p>You may at any time request access to your data, its correction or deletion, object to its processing, ask for its portability or withdraw your consent, by writing to us at the address above. You may also lodge a complaint with the Swiss Federal Data Protection and Information Commissioner (FDPIC) or, if you live in the European Union, with your country's data protection authority.</p>
<h2>Changes</h2>
<p>We may update this policy; the version in force is always the one published on this page. Last updated: <strong>[TO COMPLETE: publication date]</strong>.</p>
HTML,
                ],
                'meta' => [
                    'fr' => 'Politique de confidentialité de Geneva Bengal : données collectées, finalités, durée de conservation, cookies et vos droits (LPD/RGPD).',
                    'en' => 'Geneva Bengal privacy policy: data collected, purposes, retention periods, cookies and your rights (FADP/GDPR).',
                ],
            ],
            [
                'title' => ['fr' => 'Conditions de réservation', 'en' => 'Reservation terms'],
                'body' => [
                    'fr' => <<<'HTML'
<p>Les présentes conditions s'appliquent à toute réservation d'un chaton, ou de place sur notre liste d'attente, effectuée auprès de Geneva Bengal, en ligne ou directement auprès de l'élevage.</p>
<h2>1. Réservation et acompte</h2>
<p>Une réservation est confirmée par le versement d'un acompte, dont le montant est indiqué au moment de la réservation. En ligne, le paiement s'effectue par carte bancaire ou TWINT via notre prestataire sécurisé Stripe. La réservation n'est définitive qu'à la confirmation du paiement, qui vous est envoyée par e-mail.</p>
<p>Si le chaton choisi a été réservé par une autre personne au même moment, votre paiement est annulé et vous n'êtes pas débité, ou, pour un paiement TWINT déjà prélevé, intégralement remboursé. Vous en êtes informé par e-mail.</p>
<h2>2. Prix et imputation de l'acompte</h2>
<p>Le prix du chaton est celui affiché sur sa fiche au moment de la réservation. L'acompte est déduit du prix total ; le solde est payable <strong>[À COMPLÉTER : moment et moyens de paiement du solde, par ex. au plus tard le jour du départ du chaton, en espèces ou par virement]</strong>.</p>
<h2>3. Annulation par l'adoptant</h2>
<p><strong>[À COMPLÉTER : conditions d'annulation — par ex. acompte non remboursable, remboursable jusqu'à une certaine date, ou reportable sur une prochaine portée]</strong></p>
<h2>4. Annulation par l'élevage</h2>
<p>Si l'élevage ne peut pas vous confier le chaton réservé (problème de santé, décès ou toute autre raison indépendante de votre volonté), vous pouvez choisir entre le remboursement intégral de l'acompte et son report sur un autre chaton ou une prochaine portée. <strong>[À VALIDER par l'élevage]</strong></p>
<h2>5. Départ du chaton</h2>
<p>Le chaton rejoint sa nouvelle famille entre 12 et 16 semaines, jamais avant, sevré, vacciné, vermifugé, identifié par puce électronique, avec son carnet de santé et un kit de départ. Un contrat d'élevage est signé au moment de l'adoption ; il précise notamment les garanties de santé et les conditions de stérilisation éventuelles.</p>
<p>La date et les modalités de remise (à l'élevage ou livraison) sont convenues ensemble. <strong>[À COMPLÉTER : délai maximal pour venir chercher le chaton après la date convenue, et frais éventuels de pension ou de transport]</strong></p>
<h2>6. Liste d'attente</h2>
<p>Un acompte versé pour une place sur la liste d'attente est imputé sur le prix du chaton finalement choisi. <strong>[À COMPLÉTER : conditions si aucun chaton ne convient, par ex. remboursement ou report]</strong></p>
<h2>7. Droit applicable et for</h2>
<p>Les présentes conditions sont soumises au droit suisse. Le for est à Genève, sous réserve des fors impératifs prévus par la loi, notamment en faveur des consommateurs.</p>
HTML,
                    'en' => <<<'HTML'
<p>These terms apply to every reservation of a kitten, or of a place on our waiting list, made with Geneva Bengal, whether online or directly with the cattery.</p>
<h2>1. Reservation and deposit</h2>
<p>A reservation is confirmed by paying a deposit, whose amount is shown when you reserve. Online, payment is made by card or TWINT through our secure provider Stripe. The reservation only becomes final once the payment is confirmed, which we send you by email.</p>
<p>If the kitten you chose was reserved by someone else at the same moment, your payment is cancelled and you are not charged, or, for a TWINT payment already taken, refunded in full. You are informed by email.</p>
<h2>2. Price and deposit</h2>
<p>The kitten's price is the one shown on its page at the time of reservation. The deposit is deducted from the total price; the balance is payable <strong>[TO COMPLETE: when and how the balance is paid, e.g. no later than the day the kitten leaves, in cash or by bank transfer]</strong>.</p>
<h2>3. Cancellation by the adopter</h2>
<p><strong>[TO COMPLETE: cancellation terms — e.g. non-refundable deposit, refundable until a given date, or transferable to a future litter]</strong></p>
<h2>4. Cancellation by the cattery</h2>
<p>If the cattery cannot entrust you with the reserved kitten (health problem, death or any other reason beyond your control), you may choose between a full refund of the deposit and transferring it to another kitten or a future litter. <strong>[TO BE CONFIRMED by the cattery]</strong></p>
<h2>5. Kitten departure</h2>
<p>The kitten joins its new family between 12 and 16 weeks old, never earlier, weaned, vaccinated, dewormed, microchipped, with its health record and a starter kit. A breeding contract is signed at adoption; it sets out in particular the health guarantees and any neutering conditions.</p>
<p>The date and arrangements for handover (at the cattery or by delivery) are agreed together. <strong>[TO COMPLETE: maximum delay to collect the kitten after the agreed date, and any boarding or transport fees]</strong></p>
<h2>6. Waiting list</h2>
<p>A deposit paid for a place on the waiting list is deducted from the price of the kitten eventually chosen. <strong>[TO COMPLETE: terms if no kitten suits you, e.g. refund or transfer]</strong></p>
<h2>7. Governing law and jurisdiction</h2>
<p>These terms are governed by Swiss law. The place of jurisdiction is Geneva, subject to any mandatory jurisdiction provided by law, in particular in favour of consumers.</p>
HTML,
                ],
                'meta' => [
                    'fr' => "Conditions de réservation d'un chaton Bengal chez Geneva Bengal : acompte, prix, annulation et départ du chaton.",
                    'en' => 'Terms for reserving a Bengal kitten from Geneva Bengal: deposit, price, cancellation and kitten departure.',
                ],
            ],
        ];
    }

    private function seedFaqItems(): void
    {
        $faqs = [
            [
                'question' => ['fr' => "Quel est le prix d'un chaton Bengal ?", 'en' => 'What is the price of a Bengal kitten?'],
                'answer' => [
                    'fr' => 'Le prix varie selon la couleur, le motif, la lignée et la destination du chaton (compagnie ou reproduction). Retrouvez le détail sur notre page Prix, ou consultez directement la fiche du chaton qui vous intéresse pour son tarif exact.',
                    'en' => "The price varies depending on the kitten's color, pattern, bloodline, and intended purpose (companion or breeding). See our Pricing page for details, or check the specific kitten's page for its exact price.",
                ],
            ],
            [
                'question' => ['fr' => "Livrez-vous à l'international ?", 'en' => 'Do you ship internationally?'],
                'answer' => [
                    'fr' => "Nous privilégions une remise en main propre à l'élevage, à Genève, ou un point de rencontre à convenir en Suisse. Une livraison internationale peut être envisagée au cas par cas, avec les formalités sanitaires et administratives à la charge de l'adoptant — contactez-nous pour en discuter.",
                    'en' => 'We prefer handing the kitten over in person at our cattery in Geneva, or at an agreed meeting point in Switzerland. International delivery can be considered case by case, with health and administrative formalities to be handled by the adopter — contact us to discuss it.',
                ],
            ],
            [
                'question' => ['fr' => "Quel est le délai d'attente pour adopter ?", 'en' => 'What is the waiting time to adopt?'],
                'answer' => [
                    'fr' => "Cela dépend des disponibilités du moment et de vos critères (couleur, motif, sexe...). Si aucun chaton disponible ne vous correspond, nous vous inscrivons sur notre liste d'attente pour une prochaine portée — le délai est alors généralement de quelques semaines à quelques mois.",
                    'en' => "It depends on current availability and your criteria (color, pattern, sex...). If no available kitten matches what you're looking for, we'll add you to our waiting list for an upcoming litter — the wait is usually a few weeks to a few months.",
                ],
            ],
            [
                'question' => ['fr' => 'Les chatons sont-ils vaccinés et vermifugés ?', 'en' => 'Are the kittens vaccinated and dewormed?'],
                'answer' => [
                    'fr' => "Oui, chaque chaton quitte notre élevage vacciné selon le protocole en vigueur, vermifugé, identifié par puce électronique et examiné par notre vétérinaire, avec un carnet de santé complet remis à l'adoption.",
                    'en' => 'Yes, every kitten leaves our cattery vaccinated according to the current protocol, dewormed, microchipped, and examined by our veterinarian, with a complete health record provided at adoption.',
                ],
            ],
        ];

        foreach ($faqs as $order => $item) {
            FaqItem::firstOrCreate(['slug' => Str::slug($item['question']['fr'])], [
                'question' => $item['question'],
                'answer' => $item['answer'],
                'order' => $order,
            ]);
        }
    }
}
