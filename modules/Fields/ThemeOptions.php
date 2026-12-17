<?php
/**
 * Theme Options - Carbon Fields containers
 *
 * Declares the option keys and the admin menu: the club page and its
 * sub-pages. The fields of each tab live in `Options/`.
 *
 * @package Lemur\Fields
 */

declare(strict_types=1);

namespace Lemur\Fields;

use Carbon_Fields\Carbon_Fields;
use Carbon_Fields\Container;
use Lemur\Fields\Options\AutoPages;
use Lemur\Fields\Options\ContactTab;
use Lemur\Fields\Options\FederationTab;
use Lemur\Fields\Options\HomePage;
use Lemur\Fields\Options\IdentityTab;
use Lemur\Fields\Options\LinksTab;
use Lemur\Fields\Options\MembershipTab;
use Lemur\Fields\Options\PlacesTab;
use Lemur\Fields\Options\ScheduleTab;
use Lemur\Fields\Options\SeoPage;
use Lemur\MemberArea\Auth\MemberSettings;

class ThemeOptions
{
    public const PAGE_FILE = 'lemur-options';
    public const HOME_PAGE_FILE = 'lemur-home';
    public const AUTO_PAGES_FILE = 'lemur-auto-pages';
    public const SEO_PAGE_FILE = 'lemur-seo';
    public const SCHEDULE_PAGE_FILE = 'lemur-schedule';
    public const VENUES_PAGE_FILE = 'lemur-venues';

    private const PAGES_MENU = 'edit.php?post_type=page';
    private const SETTINGS_MENU = 'options-general.php';

    public const SUB_PAGES = [
        self::HOME_PAGE_FILE,
        self::AUTO_PAGES_FILE,
        self::SEO_PAGE_FILE,
        self::SCHEDULE_PAGE_FILE,
        self::VENUES_PAGE_FILE,
        MemberSettings::PAGE,
    ];

    private const MENU_POSITION = 61;

    // Identity fields
    public const FIELD_LOGO = 'lemur_logo';
    public const FIELD_LOGO_FOOTER = 'lemur_logo_footer';
    public const FIELD_WORDMARK = 'lemur_wordmark';

    // Contact fields
    public const FIELD_PHONE = 'lemur_phone';
    public const FIELD_EMAIL = 'lemur_email';
    public const FIELD_TRANSPORT_LINES = 'lemur_transport_lines';

    // Places and slots fields
    public const FIELD_PLACES = 'lemur_places';
    public const FIELD_SCHEDULE_PUBLIC_URL = 'lemur_schedule_public_url';
    public const FIELD_SCHEDULE_LINK_PUBLIC = 'lemur_schedule_link_public';
    public const FIELD_SCHEDULE_LINK_MEMBER = 'lemur_schedule_link_member';
    public const FIELD_SCHEDULE_LINK_MAGIC = 'lemur_schedule_link_magic';

    // Membership button and external links fields
    public const FIELD_ADHESION_LINK = 'lemur_adhesion_link';
    public const FIELD_ADHESION_TEXT = 'lemur_adhesion_text';
    public const FIELD_ADHESION_TEXT_SHORT = 'lemur_adhesion_text_short';
    public const FIELD_MEMBER_BUTTON_HIDDEN = 'lemur_member_button_hidden';

    // Social fields
    public const FIELD_FACEBOOK = 'lemur_facebook';
    public const FIELD_INSTAGRAM = 'lemur_instagram';
    public const FIELD_YOUTUBE = 'lemur_youtube';
    public const FIELD_TWITTER_HANDLE = 'lemur_twitter_handle';

    // SEO fields
    public const FIELD_SITE_DESCRIPTION = 'lemur_site_description';
    public const FIELD_SEO_DEFAULT_IMAGE = 'lemur_seo_default_image';

    // Schema.org / Club info fields
    public const FIELD_CLUB_NAME = 'lemur_club_name';
    public const FIELD_CLUB_DESCRIPTION = 'lemur_club_description';
    public const FIELD_LATITUDE = 'lemur_latitude';
    public const FIELD_LONGITUDE = 'lemur_longitude';

    // Homepage fields
    public const FIELD_HOME_HERO_IMAGE = 'home_hero_image';
    public const FIELD_HOME_HERO_GALLERY = 'home_hero_gallery';
    public const FIELD_HOME_HERO_SLOGAN = 'home_hero_slogan';
    public const FIELD_HOME_HERO_SUBTITLE = 'home_hero_subtitle';
    public const FIELD_HOME_HERO_LOCATION = 'home_hero_location';
    public const FIELD_HOME_HERO_COLLECTIVES_ONE = 'home_hero_collectives_one';
    public const FIELD_HOME_HERO_COLLECTIVES_MANY = 'home_hero_collectives_many';
    public const FIELD_HOME_INTRO_TEXT = 'home_intro_text';
    public const FIELD_HOME_WAITLIST_EYEBROW = 'home_waitlist_eyebrow';
    public const FIELD_HOME_WAITLIST_TITLE = 'home_waitlist_title';
    public const FIELD_HOME_WAITLIST_TEXT = 'home_waitlist_text';
    public const FIELD_HOME_WAITLIST_CLUBS_URL = 'home_waitlist_clubs_url';
    public const FIELD_HOME_VALUES_TITLE = 'home_values_title';
    public const FIELD_HOME_VALUES_INTRO = 'home_values_intro';
    public const FIELD_HOME_VALUES_LIST = 'home_values_list';
    public const FIELD_HOME_GRIMPER_TITLE = 'home_grimper_title';
    public const FIELD_HOME_GRIMPER_INTRO = 'home_grimper_intro';
    public const FIELD_HOME_GRIMPER_UPCOMING_TITLE = 'home_grimper_upcoming_title';
    public const FIELD_HOME_GRIMPER_REGULAR_TITLE = 'home_grimper_regular_title';
    public const FIELD_HOME_GRIMPER_OPENING_NOTE = 'home_grimper_opening_note';
    public const FIELD_HOME_GRIMPER_SCHEDULE_LABEL = 'home_grimper_schedule_label';
    public const FIELD_HOME_GRIMPER_OTHER_TITLE = 'home_grimper_other_title';
    public const FIELD_HOME_GRIMPER_OTHER_GYMS = 'home_grimper_other_gyms';
    public const FIELD_HOME_GRIMPER_GALLERY_TITLE = 'home_grimper_gallery_title';
    public const FIELD_HOME_GRIMPER_GALLERY = 'home_grimper_gallery';
    public const FIELD_HOME_ACTU_TITLE = 'home_actu_title';
    public const FIELD_HOME_ACTIVITIES_TITLE = 'home_activities_title';
    public const FIELD_HOME_ACTIVITIES_INTRO = 'home_activities_intro';
    public const FIELD_HOME_ACTIVITIES_LIST = 'home_activities_list';
    public const FIELD_HOME_CHOUPISSON_IMAGE = 'home_choupisson_image';
    public const FIELD_HOME_CHOUPISSON_EMAIL = 'home_choupisson_email';
    public const FIELD_HOME_WORKSHOP_NAME = 'home_workshop_name';
    public const FIELD_HOME_WORKSHOP_TITLE = 'home_workshop_title';
    public const FIELD_HOME_WORKSHOP_TEXT = 'home_workshop_text';
    public const FIELD_HOME_WORKSHOP_POINTS = 'home_workshop_points';
    public const FIELD_HOME_WORKSHOP_CONTACT_LEAD = 'home_workshop_contact_lead';
    public const FIELD_HOME_CTA_TITLE = 'home_cta_title';
    public const FIELD_HOME_CTA_DESCRIPTION = 'home_cta_description';

    // Texts of the screens WordPress builds without a page to edit
    public const FIELD_EVENTS_ARCHIVE_EYEBROW = 'events_archive_eyebrow';
    public const FIELD_EVENTS_ARCHIVE_TITLE = 'events_archive_title';
    public const FIELD_EVENTS_ARCHIVE_LEAD = 'events_archive_lead';
    public const FIELD_POSTS_ARCHIVE_EYEBROW = 'posts_archive_eyebrow';
    public const FIELD_POSTS_ARCHIVE_TITLE = 'posts_archive_title';
    public const FIELD_NOT_FOUND_TITLE = 'not_found_title';
    public const FIELD_NOT_FOUND_TEXT = 'not_found_text';
    public const FIELD_NOT_FOUND_LINKS_TITLE = 'not_found_links_title';
    public const FIELD_NOT_FOUND_LINKS = 'not_found_links';
    public const FIELD_LOGIN_HINT = 'login_hint';

    // Federation fields
    public const FIELD_FSGT_ACRONYM = 'fsgt_acronym';
    public const FIELD_FSGT_NAME = 'fsgt_name';
    public const FIELD_FSGT_URL = 'fsgt_url';
    public const FIELD_FSGT_LOGO = 'fsgt_logo';
    public const FIELD_FSGT_WORDMARK = 'fsgt_wordmark';
    public const FIELD_FSGT_TEXT = 'fsgt_text';
    public const FIELD_FSGT_AFFILIATION_LEAD = 'fsgt_affiliation_lead';
    public const FIELD_FSGT_LINK_LABEL = 'fsgt_link_label';
    public const FIELD_FSGT_CLUBS_LABEL = 'fsgt_clubs_label';

    // Adhesion fields
    public const FIELD_ADHESION_ADULTE_PALIERS = 'adhesion_adulte_paliers';
    public const FIELD_ADHESION_FAMILLE_PALIERS = 'adhesion_famille_paliers';
    public const FIELD_ADHESION_DOUBLE_PALIERS = 'adhesion_double_paliers';


    public static function init(): void
    {
        add_action('carbon_fields_register_fields', [self::class, 'registerFields']);
        add_filter('carbon_fields_should_save_field_value', [self::class, 'validateFieldValue'], 10, 3);
        add_action('admin_menu', [self::class, 'redirectMovedPages'], 99);
        add_action('admin_menu', [self::class, 'attachNativeMenuSaves'], 20);
    }

    /**
     * @param bool                          $save  Whether to save the value
     * @param mixed                         $value The field value
     * @param \Carbon_Fields\Field\Field    $field The field object
     * @return bool
     */
    public static function validateFieldValue(bool $save, mixed $value, $field): bool
    {
        if (!$save) {
            return false;
        }

        $fieldName = $field->get_base_name();

        if ($fieldName === self::FIELD_EMAIL && !empty($value) && !is_email($value)) {
            return false;
        }

        $urlFields = [
            self::FIELD_ADHESION_LINK,
            self::FIELD_FSGT_URL,
            self::FIELD_FACEBOOK,
            self::FIELD_INSTAGRAM,
            self::FIELD_YOUTUBE,
        ];

        if (in_array($fieldName, $urlFields, true) && !empty($value) && !filter_var($value, FILTER_VALIDATE_URL)) {
            return false;
        }

        return true;
    }

    /**
     * Register the club options page and its sub-pages
     */
    public static function registerFields(): void
    {
        $club = Container::make('theme_options', __('Le club', 'lemur'))
            ->set_page_file(self::PAGE_FILE)
            ->set_page_menu_position(self::MENU_POSITION)
            ->set_icon('dashicons-location-alt')
            ->add_tab(__('Identité', 'lemur'), IdentityTab::fields())
            ->add_tab(__('Contact et réseaux', 'lemur'), array_merge(ContactTab::fields(), LinksTab::socialFields()))
            ->add_tab(__('Adhésion', 'lemur'), MembershipTab::fields())
            ->add_tab(__('Fédération', 'lemur'), FederationTab::fields());

        Container::make('theme_options', __('Salles et accès', 'lemur'))
            ->set_page_parent($club)
            ->set_page_file(self::VENUES_PAGE_FILE)
            ->add_tab(__('Salles et horaires', 'lemur'), PlacesTab::fields())
            ->add_tab(__('Transports et localisation', 'lemur'), array_merge(ContactTab::transportFields(), PlacesTab::mapFields()));

        Container::make('theme_options', __('Créneaux', 'lemur'))
            ->set_page_file(self::SCHEDULE_PAGE_FILE)
            ->set_page_menu_position(self::MENU_POSITION + 1)
            ->set_icon('dashicons-calendar-alt')
            ->add_fields(ScheduleTab::fields());

        $home = Container::make('theme_options', __('Page d\'accueil', 'lemur'))
            ->set_page_parent(self::PAGES_MENU)
            ->set_page_file(self::HOME_PAGE_FILE);
        self::addTabs($home, HomePage::tabs());

        $frontPage = HomePage::staticPageId();
        if ($frontPage > 0) {
            // Keep the theme-options schema for public templates and WP-CLI. The
            // page metabox edits the same option keys, including complex fields.
            $home->where('current_user_capability', '=', 'do_not_allow');
            $homeContent = Container::make('post_meta', __('Contenu de l’accueil', 'lemur'))
                ->where('post_type', '=', 'page')
                ->where('post_id', '=', $frontPage)
                ->where('current_user_capability', '=', 'manage_options')
                ->set_datastore(clone $home->get_datastore())
                ->set_revisions_disabled(true)
                ->set_priority('high');
            self::addTabs($homeContent, HomePage::tabs());
        }

        $autoPages = Container::make('theme_options', __('Pages automatiques', 'lemur'))
            ->set_page_parent(self::PAGES_MENU)
            ->set_page_file(self::AUTO_PAGES_FILE);
        self::addTabs($autoPages, AutoPages::tabs());

        Container::make('theme_options', __('Référencement', 'lemur'))
            ->set_page_parent(self::SETTINGS_MENU)
            ->set_page_file(self::SEO_PAGE_FILE)
            ->add_fields(SeoPage::generalFields());
    }

    public static function attachNativeMenuSaves(): void
    {
        $parents = [
            self::HOME_PAGE_FILE => self::PAGES_MENU,
            self::AUTO_PAGES_FILE => self::PAGES_MENU,
            self::SEO_PAGE_FILE => self::SETTINGS_MENU,
            MemberSettings::PAGE => self::SETTINGS_MENU,
        ];

        // Carbon computes its save hook without the parent slug. Native WordPress
        // menus can resolve to a different hook, especially Pages.
        foreach (Carbon_Fields::resolve('container_repository')->get_containers('theme_options') as $container) {
            $slug = $container->get_page_file();
            if (!isset($parents[$slug])) {
                continue;
            }

            $hook = get_plugin_page_hook($slug, $parents[$slug]);
            $save = [$container, '_save'];
            if ($hook !== null && has_action('load-' . $hook, $save) === false) {
                add_action('load-' . $hook, $save);
            }
        }
    }

    public static function redirectMovedPages(): void
    {
        global $pagenow;

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !current_user_can('manage_options')) {
            return;
        }

        $frontPage = HomePage::staticPageId();
        $page = $_GET['page'] ?? null;
        $destination = match (true) {
            $page === self::HOME_PAGE_FILE && $frontPage > 0 && in_array($pagenow, ['admin.php', 'edit.php'], true)
                => get_edit_post_link($frontPage, 'raw'),
            $page === self::HOME_PAGE_FILE && $pagenow === 'admin.php'
                => add_query_arg('page', self::HOME_PAGE_FILE, admin_url(self::PAGES_MENU)),
            $page === self::AUTO_PAGES_FILE && $pagenow === 'admin.php'
                => add_query_arg('page', self::AUTO_PAGES_FILE, admin_url(self::PAGES_MENU)),
            $page === self::SEO_PAGE_FILE && $pagenow === 'admin.php'
                => add_query_arg('page', self::SEO_PAGE_FILE, admin_url(self::SETTINGS_MENU)),
            default => null,
        };
        if ($destination) {
            wp_safe_redirect($destination);
            exit;
        }
    }

    /**
     * @param \Carbon_Fields\Container\Container                      $container Options page
     * @param array<string, array<int, \Carbon_Fields\Field\Field>> $tabs      Fields by tab label
     */
    private static function addTabs($container, array $tabs): void
    {
        foreach ($tabs as $label => $fields) {
            $container->add_tab($label, $fields);
        }
    }
}
