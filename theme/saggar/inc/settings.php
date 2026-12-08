<?php

function saggar_setting_defaults(): array
{
    return [
        'firing_number'   => 31,
        'firing_pieces'   => 140,
        'firing_opened'   => '2026-12-05',
        'next_number'     => 32,
        'next_in'         => '2027-01-01',
        'next_on'         => '2027-01-02',
        'open_hours'      => __('10am to 4pm', 'saggar'),
        'post_cutoff'     => 14,
        'uk_days'         => 2,
        'studio_street'   => 'Unit 4, Uttoxeter Road',
        'studio_town'     => 'Longton, Stoke-on-Trent',
        'studio_postcode' => 'ST3 1PH',
        'studio_email'    => 'studio@saggar-longton.co.uk',
        'letter'          => implode("\n\n", [
            __('Longton once had nearly fifty bottle ovens. Each was packed with saggars, the fireclay boxes that kept smoke and ash off the ware. The boxes are gone; I named the studio after them because they did the patient part of the work.', 'saggar'),
            __('My clay is Etruria Marl, dug under the town. It fires a deep red wherever the glaze stops, which is why every foot on my pots is left bare. The pot you get will not match the photograph exactly. It will match its firing.', 'saggar'),
        ]),
        'letter_sign'     => __('Tom Ashby, potter', 'saggar'),
        'log'             => [
            ['day' => __('Friday', 'saggar'), 'step' => __('Pack the kiln, 140 pieces', 'saggar'), 'time' => __('6 hours', 'saggar')],
            ['day' => __('Friday', 'saggar'), 'step' => __('Cones 9, 10 and 11 at the spyhole', 'saggar'), 'time' => __('10 min', 'saggar')],
            ['day' => __('Saturday', 'saggar'), 'step' => __('Light at 5am, candle to 600°C', 'saggar'), 'time' => __('5 hours', 'saggar')],
            ['day' => __('Saturday', 'saggar'), 'step' => __('Body reduction at 1,000°C', 'saggar'), 'time' => __('2 hours', 'saggar')],
            ['day' => __('Saturday', 'saggar'), 'step' => __('Climb to 1,280°C', 'saggar'), 'time' => __('7 hours', 'saggar')],
            ['day' => __('Saturday', 'saggar'), 'step' => __('Cone 10 bends, damper shut', 'saggar'), 'time' => __('7pm', 'saggar')],
            ['day' => __('Sunday to Monday', 'saggar'), 'step' => __('Cool with the door sealed', 'saggar'), 'time' => __('48 hours', 'saggar')],
            ['day' => __('Sunday to Monday', 'saggar'), 'step' => __('Unpack and sort the seconds', 'saggar'), 'time' => __('4 hours', 'saggar')],
        ],
        'log_total'       => __('5 days', 'saggar'),
        'faq'             => [
            ['q' => __('Can it go in the dishwasher?', 'saggar'), 'a' => __('Everything but the platter, yes. The platter is safer washed by hand because of its size. Every piece is microwave safe.', 'saggar')],
            ['q' => __('How much is delivery?', 'saggar'), 'a' => __('£6.50 in the UK and free over £120. £18 to Europe and £32 to the rest of the world, all tracked.', 'saggar')],
            ['q' => __('What if it arrives broken?', 'saggar'), 'a' => __('Send a photograph of the piece and the box within 7 days and I replace it from the same firing if one is left, or refund it in full.', 'saggar')],
            ['q' => __('When is the next firing?', 'saggar'), 'a' => __('Firing {next} goes in on {next_in} and the door opens on {next_on}, {hours}, at {street}, Longton.', 'saggar')],
            ['q' => __('Do you make sets for restaurants?', 'saggar'), 'a' => __('Yes, from twenty pieces of one shape. Write with the shape, the glaze and how many you need.', 'saggar')],
        ],
    ];
}

function saggar_settings(): array
{
    static $settings = null;
    if ($settings === null) {
        $saved = get_option('saggar_settings', []);
        $settings = array_merge(saggar_setting_defaults(), is_array($saved) ? $saved : []);
    }
    return $settings;
}

function saggar_setting(string $key)
{
    return saggar_settings()[$key] ?? null;
}

function saggar_fill(string $text): string
{
    $firing = saggar_firing();
    return strtr($text, [
        '{number}'  => (string) $firing['number'],
        '{next}'    => (string) $firing['next'],
        '{next_in}' => $firing['next_in'],
        '{next_on}' => $firing['next_on'],
        '{opened}'  => $firing['opened'],
        '{hours}'   => (string) saggar_setting('open_hours'),
        '{street}'  => (string) saggar_setting('studio_street'),
    ]);
}

function saggar_kiln_log(): array
{
    $days = [];
    foreach ((array) saggar_setting('log') as $row) {
        $days[$row['day']][] = [$row['step'], $row['time']];
    }
    return $days;
}

function saggar_sanitize_settings($input): array
{
    $input = is_array($input) ? wp_unslash($input) : [];
    $defaults = saggar_setting_defaults();
    $clean = [];
    foreach (['firing_number', 'firing_pieces', 'next_number'] as $key) {
        $clean[$key] = isset($input[$key]) ? absint($input[$key]) : $defaults[$key];
    }
    $clean['post_cutoff'] = isset($input['post_cutoff']) ? min(23, absint($input['post_cutoff'])) : $defaults['post_cutoff'];
    $clean['uk_days'] = isset($input['uk_days']) ? max(1, min(10, absint($input['uk_days']))) : $defaults['uk_days'];
    foreach (['firing_opened', 'next_in', 'next_on'] as $key) {
        $value = (string) ($input[$key] ?? '');
        $clean[$key] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : $defaults[$key];
    }
    foreach (['open_hours', 'studio_street', 'studio_town', 'studio_postcode', 'letter_sign', 'log_total'] as $key) {
        $clean[$key] = sanitize_text_field($input[$key] ?? $defaults[$key]);
    }
    $clean['studio_email'] = sanitize_email($input['studio_email'] ?? '') ?: $defaults['studio_email'];
    $clean['letter'] = sanitize_textarea_field($input['letter'] ?? $defaults['letter']);
    $clean['log'] = [];
    foreach ((array) ($input['log'] ?? []) as $row) {
        $row = array_map('sanitize_text_field', array_merge(['day' => '', 'step' => '', 'time' => ''], (array) $row));
        if ($row['day'] !== '' && $row['step'] !== '') {
            $clean['log'][] = ['day' => $row['day'], 'step' => $row['step'], 'time' => $row['time']];
        }
    }
    $clean['faq'] = [];
    foreach ((array) ($input['faq'] ?? []) as $row) {
        $q = sanitize_text_field($row['q'] ?? '');
        $a = sanitize_textarea_field($row['a'] ?? '');
        if ($q !== '' && $a !== '') {
            $clean['faq'][] = ['q' => $q, 'a' => $a];
        }
    }
    delete_transient('saggar_catalog');
    return $clean;
}

add_action('admin_init', function () {
    register_setting('saggar_settings', 'saggar_settings', ['type' => 'array', 'sanitize_callback' => 'saggar_sanitize_settings']);
});

add_action('admin_menu', function () {
    add_menu_page(__('Studio settings', 'saggar'), __('Studio', 'saggar'), 'edit_theme_options', 'saggar-studio', 'saggar_settings_page', 'dashicons-store', 56);
});

function saggar_settings_field(string $key, string $label, string $type = 'text', string $help = ''): void
{
    $value = saggar_setting($key);
    printf('<tr><th scope="row"><label for="saggar-%1$s">%2$s</label></th><td>', esc_attr($key), esc_html($label));
    if ($type === 'textarea') {
        printf('<textarea id="saggar-%1$s" name="saggar_settings[%1$s]" rows="8" class="large-text">%2$s</textarea>', esc_attr($key), esc_textarea((string) $value));
    } else {
        printf('<input id="saggar-%1$s" name="saggar_settings[%1$s]" type="%2$s" value="%3$s" class="%4$s">', esc_attr($key), esc_attr($type), esc_attr((string) $value), $type === 'number' ? 'small-text' : 'regular-text');
    }
    if ($help !== '') {
        printf('<p class="description">%s</p>', esc_html($help));
    }
    echo '</td></tr>';
}

function saggar_settings_page(): void
{
    if (!current_user_can('edit_theme_options')) {
        return;
    }
    $log = array_merge((array) saggar_setting('log'), array_fill(0, 3, ['day' => '', 'step' => '', 'time' => '']));
    $faq = array_merge((array) saggar_setting('faq'), array_fill(0, 2, ['q' => '', 'a' => '']));
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Studio settings', 'saggar'); ?></h1>
        <p><?php esc_html_e('Everything here shows on the home page, the shop and the footer. Dates use the calendar; the weekday is worked out for you.', 'saggar'); ?></p>
        <form method="post" action="options.php">
            <?php settings_fields('saggar_settings'); ?>
            <h2><?php esc_html_e('This firing', 'saggar'); ?></h2>
            <table class="form-table" role="presentation">
                <?php
                saggar_settings_field('firing_number', __('Firing number', 'saggar'), 'number');
                saggar_settings_field('firing_pieces', __('Pieces in the firing', 'saggar'), 'number');
                saggar_settings_field('firing_opened', __('Door opened on', 'saggar'), 'date');
                ?>
            </table>
            <h2><?php esc_html_e('Next firing', 'saggar'); ?></h2>
            <table class="form-table" role="presentation">
                <?php
                saggar_settings_field('next_number', __('Firing number', 'saggar'), 'number');
                saggar_settings_field('next_in', __('Goes in on', 'saggar'), 'date');
                saggar_settings_field('next_on', __('Door opens on', 'saggar'), 'date');
                saggar_settings_field('open_hours', __('Opening hours', 'saggar'));
                ?>
            </table>
            <h2><?php esc_html_e('Posting', 'saggar'); ?></h2>
            <table class="form-table" role="presentation">
                <?php
                saggar_settings_field('post_cutoff', __('Posted the same day if ordered before (hour, 24h)', 'saggar'), 'number');
                saggar_settings_field('uk_days', __('Working days in the post to UK addresses', 'saggar'), 'number', __('Shown as a "with you by" date on the home page, product pages, basket and checkout.', 'saggar'));
                ?>
            </table>
            <h2><?php esc_html_e('Studio', 'saggar'); ?></h2>
            <table class="form-table" role="presentation">
                <?php
                saggar_settings_field('studio_street', __('Street', 'saggar'));
                saggar_settings_field('studio_town', __('Town', 'saggar'));
                saggar_settings_field('studio_postcode', __('Postcode', 'saggar'));
                saggar_settings_field('studio_email', __('Email', 'saggar'), 'email');
                saggar_settings_field('letter', __('Letter from the potter', 'saggar'), 'textarea', __('Leave a blank line between paragraphs.', 'saggar'));
                saggar_settings_field('letter_sign', __('Signed', 'saggar'));
                ?>
            </table>
            <h2><?php esc_html_e('Kiln log', 'saggar'); ?></h2>
            <p class="description"><?php esc_html_e('Rows with the same day are grouped. Clear the step to remove a row.', 'saggar'); ?></p>
            <table class="widefat striped" style="max-width:900px">
                <thead><tr><th><?php esc_html_e('Day', 'saggar'); ?></th><th><?php esc_html_e('Step', 'saggar'); ?></th><th><?php esc_html_e('Time', 'saggar'); ?></th></tr></thead>
                <tbody>
                <?php foreach ($log as $i => $row) : ?>
                    <tr>
                        <td><input name="saggar_settings[log][<?php echo (int) $i; ?>][day]" value="<?php echo esc_attr($row['day']); ?>" aria-label="<?php esc_attr_e('Day', 'saggar'); ?>"></td>
                        <td><input name="saggar_settings[log][<?php echo (int) $i; ?>][step]" value="<?php echo esc_attr($row['step']); ?>" class="large-text" aria-label="<?php esc_attr_e('Step', 'saggar'); ?>"></td>
                        <td><input name="saggar_settings[log][<?php echo (int) $i; ?>][time]" value="<?php echo esc_attr($row['time']); ?>" aria-label="<?php esc_attr_e('Time', 'saggar'); ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <table class="form-table" role="presentation">
                <?php saggar_settings_field('log_total', __('Total time', 'saggar')); ?>
            </table>
            <h2><?php esc_html_e('Questions', 'saggar'); ?></h2>
            <p class="description"><?php esc_html_e('Answers can use {next}, {next_in}, {next_on}, {hours} and {street}. Clear the question to remove it.', 'saggar'); ?></p>
            <table class="widefat striped" style="max-width:900px">
                <thead><tr><th><?php esc_html_e('Question', 'saggar'); ?></th><th><?php esc_html_e('Answer', 'saggar'); ?></th></tr></thead>
                <tbody>
                <?php foreach ($faq as $i => $row) : ?>
                    <tr>
                        <td style="width:35%"><input name="saggar_settings[faq][<?php echo (int) $i; ?>][q]" value="<?php echo esc_attr($row['q']); ?>" class="large-text" aria-label="<?php esc_attr_e('Question', 'saggar'); ?>"></td>
                        <td><textarea name="saggar_settings[faq][<?php echo (int) $i; ?>][a]" rows="2" class="large-text" aria-label="<?php esc_attr_e('Answer', 'saggar'); ?>"><?php echo esc_textarea($row['a']); ?></textarea></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}
