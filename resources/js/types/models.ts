export interface Color {
    id: number;
    name: string;
    slug: string;
    hex_code: string;
}

export interface CatPhoto {
    id: number;
    url: string;
    sm_url: string;
    md_url: string;
    lg_url: string;
}

export interface CatDeposit {
    id: number;
    status: 'pending' | 'paid' | 'failed' | 'refunded' | 'cancelled';
    amount: number;
    currency: string;
    payment_method: 'stripe' | 'cash' | 'bank_transfer' | 'twint_manual' | null;
    payment_link_url: string | null;
    paid_at: string | null;
    finalized_at: string | null;
    owner: { id: number; first_name: string; last_name: string; email: string; phone: string | null } | null;
}

export interface Cat {
    id: number;
    slug: string;
    name: string;
    type: "chaton" | "chat" | "reproducteur";
    sex: "male" | "femelle";
    color_id: number;
    second_color_id: number | null;
    color?: Color;
    second_color?: Color | null;
    description: { fr: string; en: string };
    price: number | null;
    birth_date: string | null;
    eye_color: string | null;
    available_at: string | null;
    diet: string | null;
    litter_trained: boolean;
    neutered: boolean;
    status: string;
    // Only set on Admin/Cats/Breeders/Index.vue's data (see
    // BreederCatController::index() -> CatResource::whenCounted()).
    sire_litters_count?: number;
    dam_litters_count?: number;
    // Only set on Admin/Cats/Adoption/Form.vue's edit data (see
    // AdoptionCatController::edit() -> CatResource::whenLoaded()).
    deposits?: CatDeposit[];
    photos: CatPhoto[];
}

export interface Owner {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    phone: string | null;
    city: string | null;
    desired_cat_id: number | null;
    desired_color_id: number | null;
    desired_cat?: { id: number; name: string } | null;
    desired_color?: { id: number; name: string } | null;
}

export interface OwnerCatOption {
    id: number;
    name: string;
}

export interface LitterCatOption {
    id: number;
    name: string;
}

export interface Litter {
    id: number;
    sire_cat_id: number | null;
    dam_cat_id: number | null;
    sire?: LitterCatOption | null;
    dam?: LitterCatOption | null;
    expected_date: string | null;
    notes: string | null;
    kittens_count?: number;
}

export type GalleryType = 'gallery' | 'hero_slide' | 'social_tile';

export interface Gallery {
    id: number;
    caption: string | null;
    position: number;
    type: GalleryType;
    image_url: string | null;
    image_sm_url: string | null;
    image_md_url: string | null;
    image_lg_url: string | null;
}

export interface CmsPage {
    id?: number;
    slug?: string;
    menu_group: PageMenuGroup | null;
    order: number;
    title: { fr: string; en: string };
    intro: { fr: string; en: string } | null;
    blocks: EditablePageBlock[];
    /** Thumbnail URL per media id used by image/gallery blocks, admin form only. */
    block_media?: Record<number, string>;
    meta_title: { fr: string; en: string } | null;
    meta_description: { fr: string; en: string } | null;
    is_published: boolean;
    /** Medium-size cover thumbnail, admin form only. */
    cover_url?: string | null;
}

/** A text in both site languages, as stored inside a page block. */
export interface Localized {
    fr: string;
    en: string;
}

export type PageBlockType =
    | 'rich_text'
    | 'image_text'
    | 'gallery'
    | 'cta'
    | 'cats'
    | 'faq'
    | 'testimonials'
    | 'contact_form'
    | 'newsletter';

export interface PageBlockTypeOption {
    value: PageBlockType;
    label: string;
    description: string;
}

/**
 * A page block as stored and edited in the back-office — both languages,
 * images as media ids. Mirrors App\Services\Pages\PageBlocks.
 */
export type EditablePageBlock =
    | { id: string; type: 'rich_text'; data: { html: Localized } }
    | { id: string; type: 'image_text'; data: { title: Localized; html: Localized; media_id: number | null; image_position: 'left' | 'right' } }
    | { id: string; type: 'gallery'; data: { title: Localized; media_ids: number[] } }
    | { id: string; type: 'cta'; data: { title: Localized; text: Localized; button_label: Localized; button_url: Localized } }
    | { id: string; type: 'cats'; data: { title: Localized; color_id: number | null; limit: number } }
    | { id: string; type: 'faq' | 'testimonials'; data: { title: Localized } }
    | { id: string; type: 'contact_form' | 'newsletter'; data: Record<string, never> };

/** Responsive URLs of one image inside a public page block. */
export interface BlockImage {
    url: string;
    sm_url: string | null;
    md_url: string | null;
    lg_url: string | null;
}

/**
 * A page block as the public page receives it — current language only,
 * images resolved, listed records loaded. Mirrors PublicPagePresenter.
 */
export type PublicPageBlock =
    | { id: string; type: 'rich_text'; data: { html: string } }
    | { id: string; type: 'image_text'; data: { title: string; html: string; image: BlockImage | null; image_position: 'left' | 'right' } }
    | { id: string; type: 'gallery'; data: { title: string; images: BlockImage[] } }
    | { id: string; type: 'cta'; data: { title: string; text: string; button_label: string; button_url: string | null } }
    | { id: string; type: 'cats'; data: { title: string; cats: Cat[]; color: { name: string; slug: string } | null } }
    | { id: string; type: 'faq'; data: { title: string; items: Array<{ id: number; question: string; answer: string }> } }
    | {
          id: string;
          type: 'testimonials';
          data: { title: string; items: Array<{ id: number; author_name: string; quote: string; rating: number | null }> };
      }
    | { id: string; type: 'contact_form' | 'newsletter'; data: Record<string, never> };

/** Image URLs PageBanner.vue needs for one slide (a Gallery row or a page cover). */
export type BannerImage = Pick<Gallery, 'image_url' | 'image_sm_url' | 'image_md_url' | 'image_lg_url'>;

export type PageMenuGroup = 'race_info' | 'adoption' | 'legal';

export interface PageMenuGroupOption {
    value: PageMenuGroup;
    label: string;
}

export interface MenuPage {
    id: number;
    slug: string;
    menu_group: PageMenuGroup;
    order: number;
    title: string;
}

export interface FaqItem {
    id: number;
    question: { fr: string; en: string };
    answer: { fr: string; en: string };
    order: number;
}

export interface Testimonial {
    id: number;
    author_name: string;
    quote: { fr: string; en: string };
    rating: number | null;
    is_published: boolean;
    order: number;
}

export interface SiteSettings {
    social_facebook: string | null;
    social_instagram: string | null;
    social_youtube: string | null;
    social_tiktok: string | null;
    address: string | null;
    phone: string | null;
    email: string | null;
    deposit_amount: number | null;
    price_range_min: number | null;
    price_range_max: number | null;
    default_seo_title: string | null;
    default_seo_description: string | null;
}

/** Public-site module switches, as shared on every page (camelCase). */
export interface SiteFeatures {
    onlineDeposits: boolean;
    newsletter: boolean;
    newsletterDoubleOptIn: boolean;
    littersPage: boolean;
    breedersPage: boolean;
}

/** The same switches as stored, keyed by site_settings key (Settings screen). */
export type SiteFeatureSettings = Record<
    | 'feature_online_deposits'
    | 'feature_newsletter'
    | 'feature_newsletter_double_opt_in'
    | 'feature_litters_page'
    | 'feature_breeders_page',
    boolean
>;

export interface Honeypot {
    enabled: boolean;
    nameFieldName: string;
    unrandomizedNameFieldName: string;
    validFromFieldName: string;
    encryptedValidFrom: string;
    withCsp: boolean;
}

export interface ContactRequest {
    id: number;
    name: string;
    email: string;
    reason: 'adopt' | 'waiting_list' | 'question';
    cat_id: number | null;
    cat?: { id: number; name: string } | null;
    city: string | null;
    message: string;
    status: 'new' | 'processed' | 'archived';
    created_at: string;
}

export interface NewsletterSubscriber {
    id: number;
    email: string;
    confirmed_at: string | null;
    unsubscribed_at: string | null;
    created_at: string;
}

export interface Deposit {
    id: number;
    cat_id: number | null;
    cat?: { id: number; name: string } | null;
    owner_id: number | null;
    owner?: { id: number; first_name: string; last_name: string } | null;
    name: string;
    email: string;
    phone: string | null;
    amount: number;
    currency: string;
    status: 'pending' | 'paid' | 'failed' | 'refunded' | 'cancelled';
    payment_method: 'stripe' | 'cash' | 'bank_transfer' | 'twint_manual' | null;
    payment_link_url: string | null;
    provider: string;
    provider_reference: string | null;
    paid_at: string | null;
    finalized_at: string | null;
    created_at: string;
}

export interface OwnerOption {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    phone: string | null;
}

export interface ChartData {
    labels: string[];
    datasets: { label: string; data: number[] }[];
}

export interface DashboardKpis {
    available_cats: number;
    adoptions_in_period: number;
    deposit_revenue_in_period: number;
    pending_contact_requests: number;
}

export interface DashboardStats {
    kpis: DashboardKpis;
    charts: {
        adoptionsByMonth: ChartData;
        depositRevenueByMonth: ChartData;
        catsByStatus: ChartData;
        catsByColor: ChartData;
    };
}

export interface DashboardPeriod {
    from: string;
    to: string;
}

export interface AdminUser {
    id: number;
    name: string;
    email: string;
    role: string;
    is_active: boolean;
    last_login_at: string | null;
}

// `type` mirrors the `data` payload each App\Notifications\* class writes
// via toDatabase() — see HandleInertiaRequests::notifications().
export interface AppNotification {
    id: string;
    type: 'contact_request' | 'deposit_created' | 'stripe_issue' | 'confirmation_undelivered' | 'newsletter_subscriber' | null;
    title: string | null;
    message: string | null;
    url: string | null;
    read_at: string | null;
    created_at: string;
}

export interface AppNotifications {
    unread_count: number;
    recent: AppNotification[];
}

export interface ActivityLogCauser {
    id: number;
    name: string;
    email: string;
}

// Mirrors spatie/laravel-activitylog's Activity model columns — see
// Admin\ActivityLogController.
export interface ActivityLogEntry {
    id: number;
    log_name: string | null;
    description: string;
    subject_type: string | null;
    subject_id: number | null;
    causer: ActivityLogCauser | null;
    event: string | null;
    properties: {
        attributes?: Record<string, unknown>;
        old?: Record<string, unknown>;
    } | null;
    created_at: string;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}
