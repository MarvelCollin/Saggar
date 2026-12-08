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
        $settings = saggar_stored_settings();
    }
    return $settings;
}

function saggar_stored_settings(): array
{
    $saved = get_option('saggar_settings', []);
    return array_merge(saggar_setting_defaults(), is_array($saved) ? $saved : []);
}

function saggar_update_settings(array $changes): void
{
    update_option('saggar_settings', array_merge(saggar_stored_settings(), $changes));
}

function saggar_add_firing_pieces(int $pieces): void
{
    if ($pieces !== 0) {
        saggar_update_settings(['firing_pieces' => max(0, (int) saggar_stored_settings()['firing_pieces'] + $pieces)]);
    }
}

function saggar_london_today(): DateTimeImmutable
{
    return new DateTimeImmutable('today', new DateTimeZone('Europe/London'));
}

function saggar_next_firing_plan(array $settings): array
{
    $today = saggar_london_today();
    $zone = new DateTimeZone('Europe/London');
    $goes_in = DateTimeImmutable::createFromFormat('!Y-m-d', $settings['next_in'], $zone) ?: $today;
    $opens = DateTimeImmutable::createFromFormat('!Y-m-d', $settings['next_on'], $zone) ?: $goes_in->modify('+1 day');
    do {
        $goes_in = $goes_in->modify('+28 days');
        $opens = $opens->modify('+28 days');
    } while ($goes_in <= $today);
    $number = max((int) $settings['next_number'], (int) $settings['firing_number'] + 1);
    return [
        'firing_number' => $number,
        'firing_opened' => $today->format('Y-m-d'),
        'firing_pieces' => saggar_pieces_left(),
        'next_number'   => $number + 1,
        'next_in'       => $goes_in->format('Y-m-d'),
        'next_on'       => $opens->format('Y-m-d'),
    ];
}

function saggar_setting(string $key)
{
    return saggar_settings()[$key] ?? null;
}

function saggar_fill_tokens(): array
{
    $firing = saggar_firing();
    return [
        '{number}'  => (string) $firing['number'],
        '{next}'    => (string) $firing['next'],
        '{next_in}' => $firing['next_in'],
        '{next_on}' => $firing['next_on'],
        '{opened}'  => $firing['opened'],
        '{hours}'   => (string) saggar_setting('open_hours'),
        '{street}'  => (string) saggar_setting('studio_street'),
    ];
}

function saggar_fill(string $text): string
{
    return strtr($text, saggar_fill_tokens());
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
    $input = is_array($input) ? $input : [];
    $defaults = saggar_setting_defaults();
    $clean = [];
    foreach (['firing_number', 'next_number'] as $key) {
        $clean[$key] = isset($input[$key]) ? absint($input[$key]) : $defaults[$key];
    }
    $clean['firing_pieces'] = absint($input['firing_pieces'] ?? saggar_stored_settings()['firing_pieces']);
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

add_action('admin_post_saggar_start_firing', function () {
    if (!current_user_can('manage_woocommerce')) {
        wp_die(esc_html__('You cannot start a firing.', 'saggar'), 403);
    }
    check_admin_referer('saggar_start_firing');
    $settings = saggar_stored_settings();
    $started = absint($_POST['from_firing'] ?? 0) === (int) $settings['firing_number'];
    if ($started) {
        $plan = saggar_next_firing_plan($settings);
        saggar_update_settings($plan);
        $target = add_query_arg(['page' => 'saggar-stock', 'started' => $plan['firing_number']], admin_url('admin.php'));
    } else {
        $target = add_query_arg(['page' => 'saggar-studio', 'already' => (int) $settings['firing_number']], admin_url('admin.php'));
    }
    wp_safe_redirect($target);
    exit;
});

function saggar_token_labels(): array
{
    return [
        '{number}'  => __('this firing number', 'saggar'),
        '{opened}'  => __('the day this firing opened', 'saggar'),
        '{next}'    => __('the next firing number', 'saggar'),
        '{next_in}' => __('the day the next firing goes in', 'saggar'),
        '{next_on}' => __('the day its door opens', 'saggar'),
        '{hours}'   => __('opening hours', 'saggar'),
        '{street}'  => __('studio street', 'saggar'),
    ];
}

function saggar_start_firing_box(): void
{
    if (!current_user_can('manage_woocommerce')) {
        return;
    }
    $settings = saggar_stored_settings();
    $plan = saggar_next_firing_plan($settings);
    $confirm = sprintf(
        __('Start Firing %1$d now? It opens today, %2$s, and the %3$d pieces still on the shelf carry over. Firing %4$d is then planned to go in on %5$s.', 'saggar'),
        $plan['firing_number'],
        saggar_day($plan['firing_opened'], true),
        $plan['firing_pieces'],
        $plan['next_number'],
        saggar_day($plan['next_in'], true)
    );
    ?>
    <div class="card saggar-start">
        <h2><?php echo esc_html(sprintf(__('Kiln unpacked? Start Firing %d', 'saggar'), $plan['firing_number'])); ?></h2>
        <p><?php echo esc_html(sprintf(__('Firing %1$d becomes the firing on sale, opened today. The next firing moves to Firing %2$d, four weeks on, so check its dates below afterwards. You then type what came out of the kiln in Firing stock.', 'saggar'), $plan['firing_number'], $plan['next_number'])); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-confirm="<?php echo esc_attr($confirm); ?>">
            <input type="hidden" name="action" value="saggar_start_firing">
            <input type="hidden" name="from_firing" value="<?php echo (int) $settings['firing_number']; ?>">
            <?php wp_nonce_field('saggar_start_firing'); ?>
            <?php submit_button(sprintf(__('Start Firing %d', 'saggar'), $plan['firing_number']), 'secondary', 'submit', false); ?>
        </form>
    </div>
    <?php
}

function saggar_firing_pieces_row(): void
{
    $firing = saggar_firing();
    ?>
    <tr>
        <th scope="row"><?php esc_html_e('Pieces in the firing', 'saggar'); ?></th>
        <td>
            <p class="saggar-computed"><strong><?php echo (int) $firing['pieces']; ?></strong> <?php echo esc_html(sprintf(__('(%d still on the shelf)', 'saggar'), saggar_pieces_left())); ?></p>
            <p class="description"><?php esc_html_e('Worked out for you. Counts you add or take off in Firing stock change it; sales do not.', 'saggar'); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=saggar-stock')); ?>"><?php esc_html_e('Open Firing stock', 'saggar'); ?></a></p>
        </td>
    </tr>
    <?php
}

function saggar_settings_page(): void
{
    if (!current_user_can('edit_theme_options')) {
        return;
    }
    $log = array_merge((array) saggar_setting('log'), array_fill(0, 3, ['day' => '', 'step' => '', 'time' => '']));
    $faq = array_merge((array) saggar_setting('faq'), array_fill(0, 2, ['q' => '', 'a' => '']));
    $tokens = saggar_fill_tokens();
    ?>
    <div class="wrap saggar-studio">
        <h1><?php esc_html_e('Studio settings', 'saggar'); ?></h1>
        <?php settings_errors(); ?>
        <?php if (isset($_GET['already'])) : ?>
            <div class="notice notice-info is-dismissible"><p><?php echo esc_html(sprintf(__('Firing %d had already started, so nothing changed.', 'saggar'), absint($_GET['already']))); ?></p></div>
        <?php endif; ?>
        <p><?php esc_html_e('Everything here shows on the home page, the shop and the footer. Dates use the calendar; the weekday is worked out for you.', 'saggar'); ?></p>
        <?php saggar_start_firing_box(); ?>
        <form method="post" action="options.php">
            <?php settings_fields('saggar_settings'); ?>
            <h2><?php esc_html_e('This firing', 'saggar'); ?></h2>
            <table class="form-table" role="presentation">
                <?php
                saggar_settings_field('firing_number', __('Firing number', 'saggar'), 'number');
                saggar_firing_pieces_row();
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
            <table class="widefat striped saggar-rows saggar-rows--log">
                <thead><tr><th scope="col"><?php esc_html_e('Day', 'saggar'); ?></th><th scope="col"><?php esc_html_e('Step', 'saggar'); ?></th><th scope="col"><?php esc_html_e('Time', 'saggar'); ?></th></tr></thead>
                <tbody>
                <?php foreach ($log as $i => $row) : ?>
                    <tr>
                        <td data-label="<?php esc_attr_e('Day', 'saggar'); ?>"><input name="saggar_settings[log][<?php echo (int) $i; ?>][day]" value="<?php echo esc_attr($row['day']); ?>" aria-label="<?php esc_attr_e('Day', 'saggar'); ?>"></td>
                        <td data-label="<?php esc_attr_e('Step', 'saggar'); ?>"><input name="saggar_settings[log][<?php echo (int) $i; ?>][step]" value="<?php echo esc_attr($row['step']); ?>" aria-label="<?php esc_attr_e('Step', 'saggar'); ?>"></td>
                        <td data-label="<?php esc_attr_e('Time', 'saggar'); ?>"><input name="saggar_settings[log][<?php echo (int) $i; ?>][time]" value="<?php echo esc_attr($row['time']); ?>" aria-label="<?php esc_attr_e('Time', 'saggar'); ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <table class="form-table" role="presentation">
                <?php saggar_settings_field('log_total', __('Total time', 'saggar')); ?>
            </table>
            <h2><?php esc_html_e('Questions', 'saggar'); ?></h2>
            <p class="description"><?php esc_html_e('Clear the question to remove it. To keep a date or number up to date by itself, click in an answer, then click a word below to put it in.', 'saggar'); ?></p>
            <ul class="saggar-tokens" aria-label="<?php esc_attr_e('Words that fill themselves in', 'saggar'); ?>">
                <?php foreach (saggar_token_labels() as $token => $label) : ?>
                    <li>
                        <button type="button" class="button button-small" data-token="<?php echo esc_attr($token); ?>" aria-describedby="saggar-token-<?php echo esc_attr(trim($token, '{}')); ?>"><?php echo esc_html($token); ?></button>
                        <span id="saggar-token-<?php echo esc_attr(trim($token, '{}')); ?>"><?php echo esc_html($label); ?>, <?php esc_html_e('now', 'saggar'); ?> <strong><?php echo esc_html($tokens[$token] ?? ''); ?></strong></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <table class="widefat striped saggar-rows saggar-rows--faq">
                <thead><tr><th scope="col"><?php esc_html_e('Question', 'saggar'); ?></th><th scope="col"><?php esc_html_e('Answer', 'saggar'); ?></th></tr></thead>
                <tbody>
                <?php foreach ($faq as $i => $row) : ?>
                    <tr>
                        <td data-label="<?php esc_attr_e('Question', 'saggar'); ?>"><input name="saggar_settings[faq][<?php echo (int) $i; ?>][q]" value="<?php echo esc_attr($row['q']); ?>" aria-label="<?php esc_attr_e('Question', 'saggar'); ?>"></td>
                        <td data-label="<?php esc_attr_e('Answer', 'saggar'); ?>"><textarea name="saggar_settings[faq][<?php echo (int) $i; ?>][a]" rows="3" aria-label="<?php esc_attr_e('Answer', 'saggar'); ?>"><?php echo esc_textarea($row['a']); ?></textarea></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

function saggar_next_open_day(): string
{
    $today = new DateTimeImmutable('today', wp_timezone());
    $day = $today->modify('first saturday of this month');
    if ($day < $today) {
        $day = $today->modify('first saturday of next month');
    }
    return wp_date(__('l j F', 'saggar'), $day->getTimestamp());
}
