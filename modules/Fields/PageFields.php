<?php
/**
 * Page Fields - Page Builder with Carbon Fields Complex
 *
 * Provides the section builder and configures the page editor.
 *
 * @package Lemur\Fields
 */

declare(strict_types=1);

namespace Lemur\Fields;

use Carbon_Fields\Container;
use Carbon_Fields\Field;
use Lemur\Core\TemplateLoader;
use Lemur\Fields\Blocks\ClimbingBlocks;
use Lemur\Fields\Blocks\ClubBlocks;
use Lemur\Fields\Blocks\EditorialBlocks;
use Lemur\Fields\Blocks\LayoutBlocks;
use Lemur\Fields\Blocks\MembershipBlocks;
use Lemur\Fields\Blocks\PricingBlocks;
use Lemur\Fields\Options\HomePage;
use Lemur\Fields\Pages\AgendaPage;
use Lemur\Fields\Pages\TopoPage;
use Lemur\Fields\Pages\CollectivesPage;
use Lemur\Fields\Pages\FaqPage;
use Lemur\Fields\Pages\MembershipPage;
use Lemur\Fields\Pages\NewsPage;

class PageFields
{
    private const MEMBER_TEMPLATES = [
        'page-annuaire.php',
        'page-calendrier-membres.php',
        'page-documents.php',
        'page-espace-membre.php',
        'page-todo-list.php',
    ];

    private const TEMPLATES_WITHOUT_SECTIONS = [
        FaqPage::TEMPLATE,
        NewsPage::TEMPLATE,
        CollectivesPage::TEMPLATE,
        AgendaPage::TEMPLATE,
        TopoPage::TEMPLATE,
        ...self::MEMBER_TEMPLATES,
    ];

    public static function init(): void
    {
        add_action('carbon_fields_register_fields', [self::class, 'registerFields']);
        add_action('add_meta_boxes_page', [self::class, 'configureEditor']);
        add_action('edit_form_after_title', [self::class, 'explainEditorLocation']);
    }

    public static function registerFields(): void
    {
        $container = Container::make('post_meta', __('Sections de la page', 'lemur'))
            ->where('post_type', '=', 'page')
            ->where('post_template', 'NOT IN', array_merge(...array_map(
                [TemplateLoader::class, 'storedForms'],
                self::TEMPLATES_WITHOUT_SECTIONS
            )));

        $frontPage = HomePage::staticPageId();
        if ($frontPage > 0) {
            $container->where('post_id', '!=', $frontPage);
        }

        $container->set_priority('high')
            ->add_fields([
                Field::make('complex', 'page_sections', __('Sections', 'lemur'))
                    ->set_layout('tabbed-vertical')
                    ->set_collapsed(true)
                    ->set_help_text(__('Les sections s’affichent dans l’ordre de la liste. Faites-les glisser pour changer leur ordre.', 'lemur'))
                    ->setup_labels([
                        'plural_name' => __('Sections', 'lemur'),
                        'singular_name' => __('Section', 'lemur'),
                    ])
                    // Common sections
                    ->add_fields('hero', __('En-tête de page', 'lemur'), LayoutBlocks::hero())
                    ->set_header_template('<%- title %>')
                    ->add_fields('text_image', __('Texte et image', 'lemur'), LayoutBlocks::textImage())
                    ->set_header_template('<%- title %>')
                    ->add_fields('features', __('Points clés', 'lemur'), EditorialBlocks::features())
                    ->set_header_template('<%- title %>')
                    ->add_fields('gallery', __('Galerie', 'lemur'), LayoutBlocks::gallery())
                    ->set_header_template('<%- title %>')
                    ->add_fields('cta', __('Bandeau avec bouton', 'lemur'), LayoutBlocks::cta())
                    ->set_header_template('<%- title %>')
                    ->add_fields('levels', __('Niveaux', 'lemur'), ClimbingBlocks::levels())
                    ->add_fields('locations', __('Lieux', 'lemur'), ClimbingBlocks::locations())
                    ->add_fields('equipment', __('Matériel', 'lemur'), ClimbingBlocks::equipment())
                    ->add_fields('contact_info', __('Contact', 'lemur'), ClubBlocks::contactInfo())
                    ->add_fields('values', __('Valeurs', 'lemur'), EditorialBlocks::values())
                    ->add_fields('stats', __('Chiffres clés', 'lemur'), EditorialBlocks::stats())
                    ->add_fields('timeline', __('Chronologie', 'lemur'), EditorialBlocks::timeline())

                    // Advanced sections: saved pages refer to their keys, which must not change.
                    ->add_fields('activities', __('Activités (avancé)', 'lemur'), ClimbingBlocks::activities())
                    ->add_fields('adhesion_formules', __('Formules d’adhésion (avancé)', 'lemur'), PricingBlocks::adhesionFormules())
                    ->add_fields('pricing', __('Tarifs (avancé)', 'lemur'), PricingBlocks::pricing())
                    ->add_fields('whats_included', __('Ce qui est inclus (avancé)', 'lemur'), MembershipBlocks::whatsIncluded())
                    ->add_fields('licence_decouverte', __('Licence découverte (avancé)', 'lemur'), MembershipBlocks::licenceDecouverte())
                    ->add_fields('process', __('Étapes (avancé)', 'lemur'), MembershipBlocks::process())
                    ->add_fields('transparence', __('Répartition de la cotisation (avancé)', 'lemur'), PricingBlocks::transparence())
                    ->add_fields('events_list', __('Liste d’événements (avancé)', 'lemur'), ClubBlocks::eventsList())
                    ->add_fields('team', __('Équipe (avancé)', 'lemur'), ClubBlocks::team())
                    ->add_fields('testimonials', __('Témoignages (avancé)', 'lemur'), EditorialBlocks::testimonials())
                    ->add_fields('partners', __('Partenaires (avancé)', 'lemur'), ClubBlocks::partners())
                    ->add_fields('faq_inline', __('FAQ intégrée (avancé)', 'lemur'), EditorialBlocks::faq())
                    ->add_fields('spacer', __('Espacement (avancé)', 'lemur'), LayoutBlocks::spacer())
                    ->add_fields('html_custom', __('HTML filtré (avancé)', 'lemur'), LayoutBlocks::htmlCustom()),
            ]);
    }

    /** Hide the classic content editor on this edit screen only. */
    public static function configureEditor(\WP_Post $post): void
    {
        if (self::editorLocation($post) !== '') {
            remove_post_type_support('page', 'editor');
        }
    }

    /** Point editors to the fields that the active template actually renders. */
    public static function explainEditorLocation(\WP_Post $post): void
    {
        if ($post->post_type !== 'page') {
            return;
        }

        $message = self::editorLocation($post);
        if ($message !== '') {
            printf('<p class="description">%s</p>', esc_html($message));
        }
    }

    private static function editorLocation(\WP_Post $post): string
    {
        if ($post->ID === HomePage::staticPageId()) {
            return __('Modifiez la bannière, les textes et la galerie dans « Contenu de l’accueil ».', 'lemur');
        }

        $template = basename(get_page_template_slug($post) ?: '');
        return match (true) {
            $template === NewsPage::TEMPLATE => '',
            $template === FaqPage::TEMPLATE => __('Modifiez les textes de la page ci-dessous et les questions dans le menu FAQ.', 'lemur'),
            $template === CollectivesPage::TEMPLATE => __('Modifiez les textes de la page ci-dessous et les fiches dans le menu Collectifs.', 'lemur'),
            $template === AgendaPage::TEMPLATE => __('Renseignez le lien du calendrier ci-dessous. Les événements se gèrent dans l’agenda partagé du club.', 'lemur'),
            $template === TopoPage::TEMPLATE => __('Renseignez le lien d’intégration ci-dessous. Les voies se gèrent dans Oblyk.', 'lemur'),
            $template === MembershipPage::TEMPLATE => __('Modifiez les textes et sections ci-dessous. Le lien du formulaire se règle dans Le club → Adhésion.', 'lemur'),
            in_array($template, self::MEMBER_TEMPLATES, true) => __('Cette page affiche les données de l’espace membre.', 'lemur'),
            lemur_has_page_sections($post->ID) => __('Cette page affiche les sections ci-dessous. Pour revenir à un texte libre, retirez les sections et enregistrez la page.', 'lemur'),
            default => '',
        };
    }
}
