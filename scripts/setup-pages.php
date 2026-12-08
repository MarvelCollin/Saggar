<?php

function saggar_blocks(array $parts): string
{
    $html = [];
    foreach ($parts as [$type, $text]) {
        $html[] = match ($type) {
            'note' => "<!-- wp:paragraph --><p><em>{$text}</em></p><!-- /wp:paragraph -->",
            'h2'   => "<!-- wp:heading --><h2>{$text}</h2><!-- /wp:heading -->",
            'list' => '<!-- wp:list --><ul><li>' . implode('</li><li>', $text) . '</li></ul><!-- /wp:list -->',
            default => "<!-- wp:paragraph --><p>{$text}</p><!-- /wp:paragraph -->",
        };
    }
    return implode("\n\n", $html);
}

function saggar_save_page(string $slug, string $title, string $content, int $id = 0): int
{
    $existing = $id ? get_post($id) : get_page_by_path($slug);
    return (int) wp_insert_post([
        'ID'           => $existing ? $existing->ID : 0,
        'post_type'    => 'page',
        'post_status'  => 'publish',
        'post_title'   => $title,
        'post_name'    => $slug,
        'post_content' => $content,
    ]);
}

$demo = 'Saggar is a demo store built as a portfolio project. No real orders are taken, nothing is charged and nothing is posted.';

saggar_save_page('shipping-returns', 'Shipping & returns', saggar_blocks([
    ['note', $demo],
    ['h2', 'When your order leaves'],
    ['p', 'We pack on Mondays and Thursdays. Each piece is wrapped in recycled paper and boxed in corrugated card with no plastic fill. Orders placed on kiln opening day may take up to a week to leave the studio.'],
    ['h2', 'Delivery costs'],
    ['list', [
        'United Kingdom: £6.50 by Royal Mail Tracked 48, free over £120.',
        'Europe: £18, tracked, 4 to 8 working days.',
        'Rest of the world: £32, tracked, 7 to 15 working days.',
    ]],
    ['h2', 'VAT and import charges'],
    ['p', 'Prices on the site include UK VAT at 20%. For delivery outside the UK the VAT is taken off at checkout once you enter the address, so the total you pay is lower than the price shown on the piece. Your own country may charge import VAT or duty when the parcel arrives; the courier collects it, not us.'],
    ['h2', 'Breakages'],
    ['p', 'If something arrives broken, send a photograph of the piece and the box within 7 days of delivery and we will replace it from the same firing if one is left, or refund it in full.'],
    ['h2', 'Returns'],
    ['p', 'You can return unused pieces within 30 days. Post them back to the studio at your own cost and we refund the price of the pieces within 5 working days of receiving them. Seconds sold at the kiln opening are not returnable.'],
]));

$privacy_id = (int) get_option('wp_page_for_privacy_policy');
$privacy_id = saggar_save_page('privacy-policy', 'Privacy', saggar_blocks([
    ['note', $demo . ' This page shows the privacy notice a small studio shop would publish.'],
    ['h2', 'Who we are'],
    ['p', 'Saggar is a one-kiln stoneware studio at Unit 4, Uttoxeter Road, Longton, Stoke-on-Trent ST3 1PH. Write to studio@saggar-longton.co.uk about anything on this page.'],
    ['h2', 'What we collect and why'],
    ['list', [
        'Your name, address, email and phone number when you order, so we can post your pieces and tell you when they leave.',
        'Your order history, for tax records and so you can see past orders in your account.',
        'Your email address if you leave a review, so we can reply. It is never shown on the site.',
    ]],
    ['p', 'We do not take card details. Payments go through the payment provider you choose at checkout, which handles the card under its own privacy notice.'],
    ['h2', 'Cookies'],
    ['p', 'The shop sets cookies to keep your basket and, if you log in, your session. There are no advertising or tracking cookies and no analytics.'],
    ['h2', 'Who we share it with'],
    ['p', 'Royal Mail or the courier gets your name and address to deliver the parcel. Our accountant sees order totals. Nobody else, and we never sell your details.'],
    ['h2', 'How long we keep it'],
    ['p', 'Order records are kept for six years because UK tax law asks for it. Accounts you no longer use are deleted on request. Reviews stay until you ask us to remove them.'],
    ['h2', 'Your rights'],
    ['p', 'You can ask for a copy of what we hold about you, ask us to correct it or delete it, and complain to the Information Commissioner\'s Office if you think we have handled it badly.'],
]), $privacy_id);
update_option('wp_page_for_privacy_policy', $privacy_id);
