<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ComponentShowcaseController extends Controller
{
    /**
     * Display the UI Storybook & Component Explorer page.
     */
    public function index(Request $request): View
    {
        $sections = $this->sectionCatalog();
        $requestedSection = (string) $request->query('section', 'buttons');
        $currentSection = array_key_exists($requestedSection, $sections) ? $requestedSection : 'buttons';

        $groupedSections = [];
        foreach ($sections as $slug => $section) {
            $groupedSections[$section['category']][$slug] = $section;
        }

        $keys = array_keys($sections);
        $currentIndex = array_search($currentSection, $keys, true);
        $prevSection = ($currentIndex !== false && $currentIndex > 0)
            ? $sections[$keys[$currentIndex - 1]] + ['slug' => $keys[$currentIndex - 1]]
            : null;
        $nextSection = ($currentIndex !== false && $currentIndex < count($keys) - 1)
            ? $sections[$keys[$currentIndex + 1]] + ['slug' => $keys[$currentIndex + 1]]
            : null;

        return view('storybook.index', [
            'currentSection' => $currentSection,
            'activeSection' => $sections[$currentSection],
            'groupedSections' => $groupedSections,
            'totalSections' => count($sections),
            'prevSection' => $prevSection,
            'nextSection' => $nextSection,
        ]);
    }

    /**
     * Structured metadata for every documentation section and component.
     *
     * @return array<string, array{
     *     category: string,
     *     label: string,
     *     icon: string,
     *     color: string,
     *     tag: string|null,
     *     title: string,
     *     description: string,
     *     view: string,
     *     toc: array<int, array{id: string, label: string}>
     * }>
     */
    private function sectionCatalog(): array
    {
        return [
            'tokens' => [
                'category' => 'Foundations',
                'label' => 'Design Tokens',
                'icon' => 'palette',
                'color' => 'primary',
                'tag' => 'CSS Vars',
                'title' => 'Design Tokens & Theme Surfaces',
                'description' => 'Centralized CSS custom properties, semantic color palettes, brand gradients, border radii, and elevation shadows calibrated for both Light and Dark modes.',
                'view' => 'storybook.sections.tokens',
                'toc' => [
                    ['id' => 'token-colors', 'label' => 'Semantic Colors'],
                    ['id' => 'token-gradients', 'label' => 'Brand Gradients'],
                    ['id' => 'token-surfaces', 'label' => 'Surfaces & Shadows'],
                    ['id' => 'token-radii', 'label' => 'Border Radii'],
                ],
            ],
            'background-colors' => [
                'category' => 'Foundations',
                'label' => 'Background Colors',
                'icon' => 'background',
                'color' => 'primary',
                'tag' => 'bg-* / --app-*',
                'title' => 'Background Colors',
                'description' => 'Semantic background utilities, adaptive app surfaces, and label tints with practical examples for Light and Dark mode.',
                'view' => 'storybook.sections.background-colors',
                'toc' => [
                    ['id' => 'bg-semantic', 'label' => 'Semantic Backgrounds'],
                    ['id' => 'bg-surfaces', 'label' => 'Adaptive App Surfaces'],
                    ['id' => 'bg-tints', 'label' => 'Tint & Label Backgrounds'],
                    ['id' => 'bg-examples', 'label' => 'Usage Examples'],
                    ['id' => 'bg-utilities', 'label' => 'Utilities & Notes'],
                ],
            ],
            'buttons' => [
                'category' => 'UI Elements',
                'label' => 'Buttons',
                'icon' => 'click',
                'color' => 'primary',
                'tag' => '<x-button>',
                'title' => 'Buttons',
                'description' => 'Use the centralized <x-button> Blade component for solid actions, soft label styles, outlines, icon adornments, loading spinners, and automatic anchor links.',
                'view' => 'storybook.sections.buttons',
                'toc' => [
                    ['id' => 'basic-buttons', 'label' => 'Basic Buttons'],
                    ['id' => 'label-buttons', 'label' => 'Label Buttons'],
                    ['id' => 'outline-buttons', 'label' => 'Outline Buttons'],
                    ['id' => 'buttons-icons', 'label' => 'With Icons'],
                    ['id' => 'buttons-sizes', 'label' => 'Sizes & States'],
                    ['id' => 'buttons-props', 'label' => 'Props Reference'],
                ],
            ],
            'cards' => [
                'category' => 'UI Elements',
                'label' => 'Cards',
                'icon' => 'id',
                'color' => 'info',
                'tag' => '<x-card>',
                'title' => 'Cards',
                'description' => 'Standardized panel container <x-card> supporting icons, subtitles, hover elevation, bordered dividers, header actions, and footer slots.',
                'view' => 'storybook.sections.cards',
                'toc' => [
                    ['id' => 'card-basic', 'label' => 'Header Actions & Footer'],
                    ['id' => 'card-variants', 'label' => 'Hoverable & Bordered'],
                    ['id' => 'card-custom', 'label' => 'Custom & Minimal'],
                    ['id' => 'card-props', 'label' => 'Props & Slots'],
                ],
            ],
            'stat-cards' => [
                'category' => 'UI Elements',
                'label' => 'Stat Cards',
                'icon' => 'chart-bar',
                'color' => 'warning',
                'tag' => '<x-stat-card>',
                'title' => 'Stat Cards (KPI)',
                'description' => 'Key performance indicator metric cards <x-stat-card> with adaptive icon blocks, pill badges, directional trends, footer slots, and optional clickable links.',
                'view' => 'storybook.sections.stat-cards',
                'toc' => [
                    ['id' => 'stat-cards-grid', 'label' => 'KPI Color Grid'],
                    ['id' => 'stat-cards-trends', 'label' => 'Trends & Footer Slot'],
                    ['id' => 'stat-cards-clickable', 'label' => 'Clickable Cards'],
                    ['id' => 'stat-cards-props', 'label' => 'Props Reference'],
                ],
            ],
            'hero-banners' => [
                'category' => 'UI Elements',
                'label' => 'Hero Banners',
                'icon' => 'sparkles',
                'color' => 'success',
                'tag' => '<x-hero-banner>',
                'title' => 'Hero Banners',
                'description' => 'Ambient gradient header banner <x-hero-banner> for dashboard welcomes and module headers with glassmorphic stat boxes and CTA slots.',
                'view' => 'storybook.sections.hero-banners',
                'toc' => [
                    ['id' => 'hero-banner-demo', 'label' => 'Hero with Stat Boxes'],
                    ['id' => 'hero-gradients', 'label' => 'Gradient Themes'],
                    ['id' => 'hero-actions', 'label' => 'With Action Buttons'],
                    ['id' => 'hero-props', 'label' => 'Props & Slots'],
                ],
            ],
            'page-headers' => [
                'category' => 'UI Elements',
                'label' => 'Page Headers',
                'icon' => 'layout-navbar',
                'color' => 'info',
                'tag' => '<x-page-header>',
                'title' => 'Page Headers',
                'description' => 'Consistent page header <x-page-header> combining breadcrumb trails, section headings, subtitles, and responsive right-aligned action buttons.',
                'view' => 'storybook.sections.page-headers',
                'toc' => [
                    ['id' => 'page-header-breadcrumbs', 'label' => 'Breadcrumbs & Actions'],
                    ['id' => 'page-header-minimal', 'label' => 'Minimal Header'],
                    ['id' => 'page-header-props', 'label' => 'Props & Slots'],
                ],
            ],
            'badges' => [
                'category' => 'UI Elements',
                'label' => 'Badges',
                'icon' => 'tag',
                'color' => 'secondary',
                'tag' => '<x-badge>',
                'title' => 'Badges',
                'description' => 'Semantic status badges <x-badge> supporting soft labels, solid fills, outlines, icons, pill shapes, and live pulsing indicator dots.',
                'view' => 'storybook.sections.badges',
                'toc' => [
                    ['id' => 'badge-variants', 'label' => 'Label, Solid & Outline'],
                    ['id' => 'badge-status', 'label' => 'Live Dots & Icons'],
                    ['id' => 'badge-props', 'label' => 'Props Reference'],
                ],
            ],
            'alerts' => [
                'category' => 'UI Elements',
                'label' => 'Alerts',
                'icon' => 'alert-circle',
                'color' => 'danger',
                'tag' => '<x-alert>',
                'title' => 'Alerts',
                'description' => 'Contextual feedback banners <x-alert> with automatic semantic icons, optional bold headings, and dismissible controls.',
                'view' => 'storybook.sections.alerts',
                'toc' => [
                    ['id' => 'alert-colors', 'label' => 'Semantic Alerts'],
                    ['id' => 'alert-options', 'label' => 'Custom Icons & Static'],
                    ['id' => 'alert-props', 'label' => 'Props Reference'],
                ],
            ],
            'avatars' => [
                'category' => 'UI Elements',
                'label' => 'Avatars',
                'icon' => 'user',
                'color' => 'primary',
                'tag' => '<x-avatar>',
                'title' => 'Avatars',
                'description' => 'User and entity avatars <x-avatar> with automatic initials extraction, color tints, multiple sizes, shapes, and live presence indicators.',
                'view' => 'storybook.sections.avatars',
                'toc' => [
                    ['id' => 'avatar-colors', 'label' => 'Initials & Colors'],
                    ['id' => 'avatar-sizes', 'label' => 'Sizes & Shapes'],
                    ['id' => 'avatar-status', 'label' => 'Presence & Groups'],
                    ['id' => 'avatar-props', 'label' => 'Props Reference'],
                ],
            ],
            'inputs' => [
                'category' => 'Forms & Inputs',
                'label' => 'Inputs & Textarea',
                'icon' => 'forms',
                'color' => 'danger',
                'tag' => '<x-input>',
                'title' => 'Inputs, Textareas & Form Groups',
                'description' => 'Accessible form fields (<x-input>, <x-textarea>, <x-form-group>) with icon adornments, helper text, old() preservation, and Laravel validation error binding.',
                'view' => 'storybook.sections.inputs',
                'toc' => [
                    ['id' => 'input-basic', 'label' => 'Text, Email & Icons'],
                    ['id' => 'input-states', 'label' => 'Types & States'],
                    ['id' => 'input-textarea', 'label' => 'Textarea & Form Group'],
                    ['id' => 'input-props', 'label' => 'Props Reference'],
                ],
            ],
            'selects' => [
                'category' => 'Forms & Inputs',
                'label' => 'Selects',
                'icon' => 'selector',
                'color' => 'warning',
                'tag' => '<x-select>',
                'title' => 'Select Dropdowns',
                'description' => 'Standardized select menus <x-select> supporting associative option arrays, custom option slots, placeholders, and validation feedback.',
                'view' => 'storybook.sections.selects',
                'toc' => [
                    ['id' => 'select-basic', 'label' => 'Standard Select'],
                    ['id' => 'select-states', 'label' => 'Slot Options & States'],
                    ['id' => 'select-props', 'label' => 'Props Reference'],
                ],
            ],
            'checkboxes' => [
                'category' => 'Forms & Inputs',
                'label' => 'Checkboxes',
                'icon' => 'toggle-right',
                'color' => 'success',
                'tag' => '<x-checkbox>',
                'title' => 'Checkbox & Toggle Switch',
                'description' => 'Binary selection controls <x-checkbox> rendering either classic checkboxes or modern toggle switches with helper descriptions.',
                'view' => 'storybook.sections.checkboxes',
                'toc' => [
                    ['id' => 'checkbox-standard', 'label' => 'Standard Checkboxes'],
                    ['id' => 'checkbox-switches', 'label' => 'Toggle Switches'],
                    ['id' => 'checkbox-props', 'label' => 'Props Reference'],
                ],
            ],
            'tables' => [
                'category' => 'Data & Overlays',
                'label' => 'Tables',
                'icon' => 'table',
                'color' => 'primary',
                'tag' => '<x-table>',
                'title' => 'Data Tables',
                'description' => 'Responsive table wrapper <x-table> with consistent header typography, hover/striped/bordered modes, and integrated pagination footer.',
                'view' => 'storybook.sections.tables',
                'toc' => [
                    ['id' => 'table-standard', 'label' => 'Standard Data Table'],
                    ['id' => 'table-responsive-modal', 'label' => 'Responsive with Expandable Modal'],
                    ['id' => 'table-variants', 'label' => 'Striped, Bordered & Compact'],
                    ['id' => 'table-empty', 'label' => 'With Empty State'],
                    ['id' => 'table-props', 'label' => 'Props & Slots'],
                ],
            ],
            'modals' => [
                'category' => 'Data & Overlays',
                'label' => 'Modals',
                'icon' => 'window',
                'color' => 'secondary',
                'tag' => '<x-modal>',
                'title' => 'Modals',
                'description' => 'Encapsulated Bootstrap 5 dialog <x-modal> with optional trigger slot, size presets, centered alignment, scrollable bodies, and static backdrops.',
                'view' => 'storybook.sections.modals',
                'toc' => [
                    ['id' => 'modal-sizes', 'label' => 'Sizes & Triggers'],
                    ['id' => 'modal-patterns', 'label' => 'Confirmation & Form Modals'],
                    ['id' => 'modal-props', 'label' => 'Props & Slots'],
                ],
            ],
            'empty-states' => [
                'category' => 'Data & Overlays',
                'label' => 'Empty States',
                'icon' => 'folder-off',
                'color' => 'info',
                'tag' => '<x-empty-state>',
                'title' => 'Empty States',
                'description' => 'Polished zero-data placeholders <x-empty-state> with semantic color tints, optional action CTAs, and compact mode for dashboard widgets.',
                'view' => 'storybook.sections.empty-states',
                'toc' => [
                    ['id' => 'empty-standard', 'label' => 'Standard with CTA'],
                    ['id' => 'empty-colors', 'label' => 'Color Variants'],
                    ['id' => 'empty-compact', 'label' => 'Compact Widget Mode'],
                    ['id' => 'empty-props', 'label' => 'Props & Slots'],
                ],
            ],
            'dropdowns' => [
                'category' => 'Data & Overlays',
                'label' => 'Dropdowns',
                'icon' => 'dots-vertical',
                'color' => 'info',
                'tag' => '<x-dropdown>',
                'title' => 'Dropdown Menus',
                'description' => 'Contextual action menus <x-dropdown> supporting button triggers, custom avatar/icon triggers, sizes, and start/end menu alignment.',
                'view' => 'storybook.sections.dropdowns',
                'toc' => [
                    ['id' => 'dropdown-basic', 'label' => 'Trigger Variants'],
                    ['id' => 'dropdown-custom', 'label' => 'Custom Trigger & Alignment'],
                    ['id' => 'dropdown-props', 'label' => 'Props & Slots'],
                ],
            ],
        ];
    }
}
