<?php

namespace App\Support;

class LayoutComponentCatalog
{
    public static function components(): array
    {
        return [
            'heading' => ['Heading', 'basic', 'H', 'Page or section title. Set the heading level in Layout and Text, alignment and colors in Product Content.', 'heading'],
            'head_section' => ['Head Section', 'basic', 'HS', 'Primary section heading.', null, ['product_data', 'custom_page', 'guide']],
            'head_sub_section' => ['Head Sub Section', 'basic', 'HS', 'Secondary section heading.', null, ['product_data', 'custom_page', 'guide']],
            'guide_main' => ['Guide Main', 'basic', 'GM', 'Main guide content.', null, ['guide']],
            'rich_text' => ['Text', 'basic', '¶', 'Edit Content with the rich text toolbar. Set Appearance to Thought Bubble and select Bubble color for a speech-like cloud.', 'text'],
            'image' => ['Image', 'basic', '🖼', 'Set Image URL / Path, Alt Text and optional Image Link URL. Open image in modal gallery enables zoom.', 'image'],
            'image_detail_pair' => ['Image Detail Pair', 'basic', '', 'Add a main image and a detail image with separate labels under them. Set the main image width in Layout.'],
            'image_swatches' => ['Image Swatches', 'basic', '', 'Use for a grid of color or shape images. Set images per row, label position above/below, Text below image and the image modal option.', 'image_swatches'],
            'step_information' => ['Step Information', 'basic', 'STEP', 'Set Step Image, Step Image Alt Text and Content.', null, ['guide']],
            'multi_photo' => ['Multi Photo', 'basic', 'MP', 'Add display and optional large images. Set Appearance to Grid or Carousel. Two independent carousels use two Multi Photo blocks in one 50% / 50% row.', 'multi_photo', ['product', 'custom_page']],
            'youtube' => ['YouTube', 'basic', '▶', 'Set YouTube URL, optional Video Thumbnail and optional Detail Link. Tags appear under the video.', 'youtube'],
            'related_blogs' => ['Related Blogs', 'basic', '📰', 'Choose blog articles or a reusable preset. Set whether Article Title is underlined.', 'related_blogs', ['product', 'guide']],
            'button' => ['Button', 'basic', '▣', 'Set buttons per row and gap. Each button has Button text, Action type, Appearance and icon. Use Download file to attach a download. Save or load a reusable preset for the whole button group.', 'button'],
            'text_link' => ['Text Link', 'basic', '🔗', 'Set link text and URL, or select Download file. Adjust spacing above and below and the underline option.', 'text_link'],
            'custom_table' => ['Custom Table', 'basic', '▦', 'Use Preview to add rows and columns, edit text and merge cells. The image icon sets Image URL and Button label (default MORE) for an image modal. The calendar icon sets Business days. Use Price source to link prices.', 'table'],
            'info_card' => ['Info Card', 'basic', '▤', 'Set title, image, description and optional text link. Image Link URL makes the image clickable.', 'info_card'],
            'accordion' => ['Accordion', 'basic', '☰', 'Add child blocks inside the accordion in Layout, then set its title and edit each child in Content.', 'accordion'],
            'product_anatomy' => ['Product Anatomy', 'basic', '', 'Use for annotated product diagrams. Upload left/right images and add callouts, then drag points and labels in Live Preview.'],
            'gallery_showcase' => ['Gallery Showcase', 'basic', '', 'Choose a gallery and select images, or upload your own. Configure columns, tags and the gallery link.', 'gallery_showcase'],
            'usage_examples' => ['Usage Examples', 'basic', '', 'Add an image and Description per example. Set images per row. Appearance → Showcase shows a borderless grid and a zoom icon. Save or load reusable presets for the whole block.', 'usage_examples'],
            'product_features' => ['Product Features', 'basic', '', 'Add a feature with Title, Feature image, Image Alt Text and Description. Set Number color or upload a Custom number image.', 'product_features'],
            'product_catalog' => ['Product Catalog', 'basic', '', 'Set filter categories, then add product cards with images, descriptions and links.', 'product_catalog'],
            'custom_faq' => ['Custom FAQ', 'basic', '', 'Set FAQ category titles, icons, destinations and columns.'],
            'faq_accordion' => ['FAQ List', 'product', '', 'Enter questions, short answers and expandable details in Product Content. Add it inside an Accordion to make the whole list collapsible.', 'faq_accordion'],
            'x_posts' => ['X Posts', 'basic', '', 'Set columns and theme in Layout and add post URLs in Content.', 'x_posts'],
            'attachment_gallery' => ['Attachment Gallery', 'basic', '', 'Add images, titles and prices or load a preset. Set images per row and the option to reveal the remaining items.', 'attachment_gallery'],
            'option_card_grid' => ['OptionCardGrid', 'basic', '🗂', 'Configure attachment/option tabs, cards and a reusable preset. Inclusive-tax prices are calculated from the price excluding tax.'],
            'product_header' => ['Product Header', 'product', '', 'Set title, updated date, sharing, text color and background color.', 'header'],
            'product_gallery' => ['Product Gallery', 'product', '', 'Add and reorder images, then choose 2–4 thumbnails per row and where to place them.', 'gallery'],
            'product_details' => ['Product Details', 'product', '', 'Set product details, optional price table, and Shipping Note.', 'product_details'],
            'faq' => ['Product FAQ', 'product', '', 'Choose the product whose existing FAQ entries should be shown.'],
            'review' => ['Product Review', 'product', '', 'Set the product review type to show its reviews.', 'review'],
            'template_button' => ['Template Button', 'product', 'DL', 'Set button text and attach a downloadable template.', null, ['product', 'product_data', 'custom_page', 'guide']],
            'price_matrix' => ['Price Matrix', 'product', '', 'Set option groups and column headings, then enter quantity rows and prices per combination or select a Price source.', 'price_matrix'],
            'price_accordion' => ['Price', 'product', '', 'Displays the existing product pricing information in an expandable section.'],
            'shipping_schedule' => ['Shipping Schedule', 'product', '', 'Configure shipping labels and working-day lead times.', 'shipping_schedule'],
            'production_schedule' => ['Production Schedule', 'product', '', 'Displays the existing product production schedule.'],
            'divider' => ['Divider', 'layout', '─', 'Add a horizontal break between sections.', 'divider'],
            'spacer' => ['Spacer', 'layout', '↕', 'Add vertical space between sections.'],
        ];
    }

    public static function forMode(string $mode = 'product'): array
    {
        $catalog = [];
        foreach (self::components() as $type => $definition) {
            [$label, $group, $icon, $guide] = $definition;
            $modes = $definition[5] ?? (in_array($type, ['heading', 'rich_text', 'image', 'youtube', 'button', 'text_link', 'custom_table', 'info_card', 'accordion', 'divider', 'spacer'], true)
                ? ['product', 'product_data', 'custom_page', 'guide']
                : ['product']);
            if (! in_array($mode, $modes, true)) {
                continue;
            }
            if ($mode !== 'product' && $type === 'template_button') {
                $group = 'basic';
            }
            if ($mode === 'product_data') {
                $label = match ($type) {
                    'heading' => 'Page / Section Heading',
                    'youtube' => 'YouTube Video',
                    'button' => 'Download / Action Button',
                    'custom_table' => 'Guide Table',
                    'info_card' => 'Title / Notice Box',
                    'accordion' => 'Expandable Note',
                    default => $label,
                };
            }
            $catalog[$type] = compact('label', 'group', 'icon', 'guide') + [
                'import_rule' => $definition[4] ?? null,
                'accordion_child' => $type !== 'accordion',
            ];
        }

        return $catalog;
    }

    public static function importType(string $rule): ?string
    {
        foreach (self::forMode() as $type => $entry) {
            if ($entry['import_rule'] === $rule) {
                return $type;
            }
        }

        return null;
    }
}
