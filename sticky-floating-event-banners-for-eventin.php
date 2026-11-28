<?php

/**
 * Plugin Name: Sticky & Floating Event Banners for Eventin
 * Description: Dynamic banner that displays upcoming Eventin events across all pages of the website.
 * Version: 1.0.0
 * Author: Marco Petrucci
 * Author URI: https://linktr.ee/marco00petrucci
 * Text Domain: sticky-floating-event-banners-for-eventin
 * Domain Path: /languages
 * Requires at least: 5.8
 * Tested up to: 7.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * Requires Plugins: wp-event-solution
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (! defined('ABSPATH')) exit;

define('SFEB_VERSION', '1.0.0');
define('SFEB_FILE', __FILE__);
define('SFEB_URL', plugin_dir_url(__FILE__));

/* -------------------------------------------------------------------------
 * DEPENDENCY CHECK
 * ---------------------------------------------------------------------- */

function sfeb_dependency_check()
{
  if (is_admin() && !post_type_exists('etn')) {
    add_action('admin_notices', 'sfeb_missing_dependency_notice');
  }
}
add_action('admin_init', 'sfeb_dependency_check');

function sfeb_missing_dependency_notice()
{
  $class = 'notice notice-error';
  // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
  $message = __('<strong>Sticky & Floating Event Banners for Eventin</strong> requires the <em>Eventin</em> plugin to work correctly. Please activate Eventin to use the banner.', 'sticky-floating-event-banners-for-eventin');
  printf('<div class="%1$s"><p>%2$s</p></div>', esc_attr($class), wp_kses_post($message));
}

/* -------------------------------------------------------------------------
 * ACTIVATION & DEFAULT OPTIONS
 * ---------------------------------------------------------------------- */

/**
 * Returns the default settings array for the plugin.
 */
function sfeb_get_default_options()
{
  $defaults = [
    'enable_banner'         => 1,
    'frequency'             => 'always',
    'posts_per_page'        => 6,
    'exclude_urls'          => '',
    'appear_delay'          => 0,
    'delay'                 => 3000,
    'scroll_trigger'        => 0,
    'countdown_mode'        => 'disabled',
    'countdown_limit'       => 3,
    'categories'            => [],
    'tags'                  => [],
    'include_no_categories' => 1,
    'include_no_tags'       => 1,
    'exclude_events'        => [],
    'badge_text'            => __('Bookings Open', 'sticky-floating-event-banners-for-eventin'),
    'label_text'            => __('Choose your event and book your seat', 'sticky-floating-event-banners-for-eventin'),
    'primary_color'         => '#177c44',
    'secondary_color'       => '#1f9860',
    'use_gradient'          => 1,
    'hide_images'           => 0,
    'hide_time_t1'          => 0,
    'hide_time_t2'          => 0,
    'date_format_t1'        => 'l j F Y',
    'date_format_t2'        => 'l j F Y',
    'disable_mobile_t1'     => 0,
    'disable_mobile_t2'     => 0,
    'nav_arrows_t1'         => 1,
    'nav_arrows_t2'         => 1,
    'page_layouts'          => [],
    'banner_position'       => 'bottom',
  ];

  // Assign Homepage to Template 1 by default
  $front_page_id = (int) get_option('page_on_front');
  if ($front_page_id > 0) {
    $defaults['page_layouts'][$front_page_id] = 'layout1';
  }

  return $defaults;
}

function sfeb_plugin_activation()
{
  $saved = get_option('sfeb_options');
  if ($saved === false) {
    add_option('sfeb_options', sfeb_get_default_options());
  }

  // Set a temporary transient to force redirect after activation
  set_transient('sfeb_activation_redirect', true, 30);
}
register_activation_hook(SFEB_FILE, 'sfeb_plugin_activation');

// If the transient is present, redirect to the settings page
function sfeb_redirect_on_activation()
{
  if (get_transient('sfeb_activation_redirect')) {
    delete_transient('sfeb_activation_redirect');

    // Only redirect if the user hasn't opted to skip the redirect
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if (!isset($_GET['activate-multi'])) {
      wp_safe_redirect(admin_url('admin.php?page=sfeb-settings'));
      exit;
    }
  }
}
add_action('admin_init', 'sfeb_redirect_on_activation');

/**
 * Retrieves plugin options with fallbacks to default values.
 */
function sfeb_get_options()
{
  $saved = get_option('sfeb_options');
  $defaults = sfeb_get_default_options();

  if (!is_array($saved)) {
    $saved = [];
  }

  $options = wp_parse_args($saved, $defaults);

  // Automatically check all categories/tags upon first run
  if ($saved === [] && taxonomy_exists('etn_tags')) {
    $tags = get_terms(['taxonomy' => 'etn_tags', 'hide_empty' => false]);
    if (!is_wp_error($tags) && !empty($tags)) {
      $options['tags'] = wp_list_pluck($tags, 'slug');
    }
    $cats = get_terms(['taxonomy' => 'etn_category', 'hide_empty' => false]);
    if (!is_wp_error($cats) && !empty($cats)) {
      $options['categories'] = wp_list_pluck($cats, 'slug');
    }
  }

  return $options;
}

/* -------------------------------------------------------------------------
 * HELPERS & CACHE INVALIDATION
 * ---------------------------------------------------------------------- */

function sfeb_clean_slugs(array $arr)
{
  $out = [];
  if (is_array($arr)) {
    foreach ($arr as $s) {
      $s = sanitize_text_field($s);
      if ($s !== '') $out[] = $s;
    }
  }
  return array_values(array_unique($out));
}

function sfeb_future_meta_query(string $today)
{
  return [
    'relation' => 'OR',
    [
      'key'     => 'etn_end_date',
      'value'   => $today,
      'compare' => '>=',
      'type'    => 'DATE',
    ],
    [
      'relation' => 'AND',
      [
        'key'     => 'etn_end_date',
        'compare' => 'NOT EXISTS'
      ],
      [
        'key'     => 'etn_start_date',
        'value'   => $today,
        'compare' => '>=',
        'type'    => 'DATE',
      ]
    ]
  ];
}

function sfeb_build_tax_query(array $tags, array $cats, bool $include_no_tags, bool $include_no_cats)
{
  $tags = sfeb_clean_slugs($tags);
  $cats = sfeb_clean_slugs($cats);
  $clauses = [];

  if ($tags || $include_no_tags) {
    $c = ['relation' => 'OR'];
    if ($tags) $c[] = ['taxonomy' => 'etn_tags', 'field' => 'slug', 'terms' => $tags];
    if ($include_no_tags) $c[] = ['taxonomy' => 'etn_tags', 'operator' => 'NOT EXISTS'];
    $clauses[] = $c;
  }

  if ($cats || $include_no_cats) {
    $c = ['relation' => 'OR'];
    if ($cats) $c[] = ['taxonomy' => 'etn_category', 'field' => 'slug', 'terms' => $cats];
    if ($include_no_cats) $c[] = ['taxonomy' => 'etn_category', 'operator' => 'NOT EXISTS'];
    $clauses[] = $c;
  }

  if (!$clauses) return [];
  if (count($clauses) == 1) return $clauses[0];
  return array_merge(['relation' => 'AND'], $clauses);
}

function sfeb_print_pill(string $name, string $value, string $label, bool $checked, string $data_page_id = '')
{
  $active_class = $checked ? ' sfeb-pill-active' : '';
  $data_attr = $data_page_id !== '' ? ' data-sfeb-page="' . esc_attr($data_page_id) . '"' : '';

  // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
  echo '<label class="sfeb-pill' . esc_attr($active_class) . '"' . $data_attr . '>';
  // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
  echo '<input type="checkbox" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" ' . checked($checked, true, false) . ' />';
  echo '<span class="sfeb-pill-label">' . esc_html($label) . '</span></label>';
}

function sfeb_render_exclude_events_pills(array $tags, array $cats, bool $include_no_tags, bool $include_no_cats, array $saved)
{
  $today     = current_time('Y-m-d');
  $tax_query = sfeb_build_tax_query($tags, $cats, $include_no_tags, $include_no_cats);

  // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key
  // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_query
  // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_tax_query
  $args = [
    'post_type'      => 'etn',
    'post_status'    => 'publish',
    'posts_per_page' => 50,
    'meta_key'       => 'etn_start_date',
    'orderby'        => 'meta_value',
    'order'          => 'ASC',
    'fields'         => 'ids',
    'meta_query'     => sfeb_future_meta_query($today),
  ];
  if ($tax_query) $args['tax_query'] = $tax_query;
  // phpcs:enable

  $events = get_posts($args);
  if (! $events) return false;

  foreach ($events as $event_id) {
    $title    = get_the_title($event_id);
    $date_raw = get_post_meta($event_id, 'etn_start_date', true);
    $date     = $date_raw ? wp_date('d/m/Y', strtotime($date_raw)) : '';
    $label    = $title . ($date ? ' — ' . $date : '');
    $checked  = in_array((int) $event_id, $saved, true);
    sfeb_print_pill('sfeb_options[exclude_events][]', (string) (int) $event_id, $label, $checked);
  }
  return true;
}

function sfeb_get_current_layout()
{
  $post_id = is_singular() ? get_queried_object_id() : 0;
  $o = sfeb_get_options();

  if (is_page() && $post_id) {
    if (isset($o['page_layouts'][$post_id])) {
      return $o['page_layouts'][$post_id];
    }
    // If it's a page but not assigned to any template, do not show the banner
    return 'none';
  }

  return is_front_page() ? 'layout1' : 'layout2';
}

/**
 * Invalidates the frontend events cache when an event is updated.
 */
function sfeb_invalidate_events_cache(int $post_id)
{
  if (get_post_type($post_id) !== 'etn') return;
  update_option('sfeb_cache_version', time());
}
add_action('save_post_etn', 'sfeb_invalidate_events_cache');

// Change the hook deleted_post to before_delete_post and add the trash:
add_action('before_delete_post', 'sfeb_invalidate_events_cache');
add_action('wp_trash_post', 'sfeb_invalidate_events_cache');
add_action('untrashed_post', 'sfeb_invalidate_events_cache');

/* -------------------------------------------------------------------------
 * SETTINGS API
 * ---------------------------------------------------------------------- */

function sfeb_register_settings()
{
  register_setting('sfeb_settings', 'sfeb_options', 'sfeb_sanitize_settings');

  add_settings_section('sfeb_main_section', __('Event Banner Configuration', 'sticky-floating-event-banners-for-eventin'), null, 'sfeb-settings');

  // Basic Configuration
  add_settings_field('sfeb_enable_banner', __('Banner Status', 'sticky-floating-event-banners-for-eventin'), 'sfeb_enable_banner_callback', 'sfeb-settings', 'sfeb_main_section');
  add_settings_field('sfeb_frequency', __('Display Frequency', 'sticky-floating-event-banners-for-eventin'), 'sfeb_frequency_callback', 'sfeb-settings', 'sfeb_main_section');

  // Two Columns
  add_settings_field('sfeb_posts_per_page', __('Maximum Events', 'sticky-floating-event-banners-for-eventin'), 'sfeb_posts_per_page_callback', 'sfeb-settings', 'sfeb_main_section', ['class' => 'sfeb-grid-half']);
  add_settings_field('sfeb_exclude_urls', __('Exclude URLs', 'sticky-floating-event-banners-for-eventin'), 'sfeb_exclude_urls_callback', 'sfeb-settings', 'sfeb_main_section', ['class' => 'sfeb-grid-half']);

  // Two Columns
  add_settings_field('sfeb_interactivity', __('Interactivity', 'sticky-floating-event-banners-for-eventin'), 'sfeb_interactivity_callback', 'sfeb-settings', 'sfeb_main_section', ['class' => 'sfeb-grid-half']);
  add_settings_field('sfeb_countdown', __('Dynamic Countdown', 'sticky-floating-event-banners-for-eventin'), 'sfeb_countdown_callback', 'sfeb-settings', 'sfeb_main_section', ['class' => 'sfeb-grid-half']);

  // Full Width Lists
  add_settings_field('sfeb_categories', __('Event Categories', 'sticky-floating-event-banners-for-eventin'), 'sfeb_categories_callback', 'sfeb-settings', 'sfeb_main_section');
  add_settings_field('sfeb_tags', __('Event Tags', 'sticky-floating-event-banners-for-eventin'), 'sfeb_tags_callback', 'sfeb-settings', 'sfeb_main_section');
  add_settings_field('sfeb_exclude_events', __('Exclude Events', 'sticky-floating-event-banners-for-eventin'), 'sfeb_exclude_events_callback', 'sfeb-settings', 'sfeb_main_section');

  // Design & Layouts
  add_settings_field('sfeb_ui_tweaks', __('UI & Layout Tweaks', 'sticky-floating-event-banners-for-eventin'), 'sfeb_ui_tweaks_callback', 'sfeb-settings', 'sfeb_main_section');
  add_settings_field('sfeb_page_layouts', __('Template Assignment (Pages)', 'sticky-floating-event-banners-for-eventin'), 'sfeb_page_layouts_callback', 'sfeb-settings', 'sfeb_main_section');
}
add_action('admin_init', 'sfeb_register_settings');

function sfeb_sanitize_settings(array $input)
{
  $out = [];
  $out['enable_banner'] = ! empty($input['enable_banner']) ? 1 : 0;

  $allowed_freq = ['always', 'session', 'hour', 'exit_intent'];
  $out['frequency'] = in_array($input['frequency'] ?? 'always', $allowed_freq, true) ? $input['frequency'] : 'always';

  $out['posts_per_page'] = max(1, min(12, intval($input['posts_per_page'] ?? 6)));

  $raw_urls = isset($input['exclude_urls']) ? (string) $input['exclude_urls'] : '';
  $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw_urls)));
  $out['exclude_urls'] = implode("\n", array_map('sanitize_text_field', $lines));

  $out['appear_delay']    = max(0, intval($input['appear_delay'] ?? 0));
  $out['delay']           = max(0, intval($input['delay'] ?? 3000));
  $out['scroll_trigger']  = max(0, min(100, intval($input['scroll_trigger'] ?? 0)));

  $allowed_cd = ['disabled', 'all', 'limit'];
  $out['countdown_mode']  = in_array($input['countdown_mode'] ?? 'disabled', $allowed_cd, true) ? $input['countdown_mode'] : 'disabled';
  $out['countdown_limit'] = max(1, intval($input['countdown_limit'] ?? 3));

  $out['categories'] = sfeb_clean_slugs($input['categories'] ?? []);
  $out['include_no_categories'] = !empty($input['include_no_categories']) ? 1 : 0;

  $out['tags'] = sfeb_clean_slugs($input['tags'] ?? []);
  $out['include_no_tags'] = !empty($input['include_no_tags']) ? 1 : 0;

  $out['exclude_events'] = [];
  if (! empty($input['exclude_events']) && is_array($input['exclude_events'])) {
    foreach ($input['exclude_events'] as $post_id) {
      $id = intval($post_id);
      if ($id > 0) $out['exclude_events'][] = $id;
    }
    $out['exclude_events'] = array_values(array_unique($out['exclude_events']));
  }

  $out['badge_text'] = sanitize_text_field($input['badge_text'] ?? __('Bookings Open', 'sticky-floating-event-banners-for-eventin'));
  $out['label_text'] = sanitize_text_field($input['label_text'] ?? __('Choose your event and book your seat', 'sticky-floating-event-banners-for-eventin'));

  $primary = $input['primary_color'] ?? '#177c44';
  $out['primary_color'] = preg_match('/^#([A-Fa-f0-9]{3}){1,2}$/', $primary) ? $primary : '#177c44';

  $secondary = $input['secondary_color'] ?? '#1f9860';
  $out['secondary_color'] = preg_match('/^#([A-Fa-f0-9]{3}){1,2}$/', $secondary) ? $secondary : '#1f9860';

  $out['use_gradient']      = isset($input['use_gradient']) ? 1 : 0;

  // Specific settings for Templates
  $out['hide_images']       = isset($input['hide_images']) ? 1 : 0;
  $out['hide_time_t1']      = isset($input['hide_time_t1']) ? 1 : 0;
  $out['hide_time_t2']      = isset($input['hide_time_t2']) ? 1 : 0;

  $allowed_formats = ['wp_default', 'd/m/Y', 'm/d/Y', 'Y-m-d', 'j F Y', 'F j, Y', 'l j F Y'];
  $out['date_format_t1'] = in_array($input['date_format_t1'] ?? '', $allowed_formats, true) ? $input['date_format_t1'] : 'l j F Y';
  $out['date_format_t2'] = in_array($input['date_format_t2'] ?? '', $allowed_formats, true) ? $input['date_format_t2'] : 'l j F Y';

  $out['disable_mobile_t1'] = isset($input['disable_mobile_t1']) ? 1 : 0;
  $out['nav_arrows_t1']     = isset($input['nav_arrows_t1']) ? 1 : 0;

  $out['banner_position']   = ($input['banner_position'] ?? 'bottom') === 'top' ? 'top' : 'bottom';
  $out['disable_mobile_t2'] = isset($input['disable_mobile_t2']) ? 1 : 0;
  $out['nav_arrows_t2']     = isset($input['nav_arrows_t2']) ? 1 : 0;

  $t1 = array_filter(array_map('intval', (array) ($input['template1'] ?? [])));
  $t2 = array_filter(array_map('intval', (array) ($input['template2'] ?? [])));
  $t2 = array_diff($t2, $t1);

  $out['page_layouts'] = [];
  foreach ($t1 as $id) $out['page_layouts'][$id] = 'layout1';
  foreach ($t2 as $id) $out['page_layouts'][$id] = 'layout2';

  update_option('sfeb_cache_version', time());
  return $out;
}

// --- FIELD CALLBACKS ---

function sfeb_enable_banner_callback()
{
  $o  = sfeb_get_options();
  $on = ! empty($o['enable_banner']);
?>
  <div class="sfeb-switch-row">
    <label class="sfeb-switch">
      <input type="checkbox" name="sfeb_options[enable_banner]" value="1" <?php checked($on); ?> />
      <span class="sfeb-slider"></span>
    </label>
    <div class="sfeb-switch-text">
      <strong><?php echo $on ? esc_html__('Banner active', 'sticky-floating-event-banners-for-eventin') : esc_html__('Banner disabled', 'sticky-floating-event-banners-for-eventin'); ?></strong>
    </div>
  </div>
  <p class="description" style="margin-top: 10px;"><?php esc_html_e('Use the switch to globally enable or disable the banner across your entire website.', 'sticky-floating-event-banners-for-eventin'); ?></p>
<?php
}

function sfeb_frequency_callback()
{
  $o = sfeb_get_options();
  $v = $o['frequency'];
?>
  <div class="sfeb-segmented-control">
    <label class="sfeb-segment">
      <input type="radio" name="sfeb_options[frequency]" value="always" <?php checked($v, 'always'); ?>>
      <span class="sfeb-segment-label"><?php esc_html_e('Always visible', 'sticky-floating-event-banners-for-eventin'); ?></span>
    </label>
    <label class="sfeb-segment">
      <input type="radio" name="sfeb_options[frequency]" value="session" <?php checked($v, 'session'); ?>>
      <span class="sfeb-segment-label"><?php esc_html_e('Per session', 'sticky-floating-event-banners-for-eventin'); ?></span>
    </label>
    <label class="sfeb-segment">
      <input type="radio" name="sfeb_options[frequency]" value="hour" <?php checked($v, 'hour'); ?>>
      <span class="sfeb-segment-label"><?php esc_html_e('Every hour', 'sticky-floating-event-banners-for-eventin'); ?></span>
    </label>
    <label class="sfeb-segment">
      <input type="radio" name="sfeb_options[frequency]" value="exit_intent" <?php checked($v, 'exit_intent'); ?>>
      <span class="sfeb-segment-label"><?php esc_html_e('On Exit Intent', 'sticky-floating-event-banners-for-eventin'); ?></span>
    </label>
  </div>
  <p class="description" style="margin-top: 10px;"><?php esc_html_e('Adjust the behavior after a user clicks the X to close the banner, or choose to trigger it exactly when they try to leave the site (Exit Intent).', 'sticky-floating-event-banners-for-eventin'); ?></p>
<?php
}

function sfeb_posts_per_page_callback()
{
  $o = sfeb_get_options();
  echo '<input type="number" name="sfeb_options[posts_per_page]" value="' . esc_attr($o['posts_per_page']) . '" min="1" max="12" class="small-text" style="margin-bottom:8px; display:block;" />';
  echo '<p class="description">' . esc_html__('Set the maximum number of upcoming events to display in the slider (choose between 1 and 12).', 'sticky-floating-event-banners-for-eventin') . '</p>';
}

function sfeb_exclude_urls_callback()
{
  $o = sfeb_get_options();
  $v = $o['exclude_urls'];
  echo '<textarea name="sfeb_options[exclude_urls]" id="sfeb-exclude-urls-raw" style="display:none;">' . esc_textarea($v) . '</textarea>';
  echo '<div id="sfeb-url-repeater" class="sfeb-url-list-wrap"><div class="sfeb-url-list"></div>';
  echo '<div class="sfeb-url-add-row"><input type="text" id="sfeb-url-input" placeholder="' . esc_attr__('E.g. /checkout', 'sticky-floating-event-banners-for-eventin') . '" />';
  echo '<button type="button" id="sfeb-url-add-btn" class="button">' . esc_html__('Add URL', 'sticky-floating-event-banners-for-eventin') . '</button></div></div>';
  echo '<p class="description" style="margin-top: 12px;">' . esc_html__('Hide the banner completely on specific URL paths. Type the path and press Enter or click Add.', 'sticky-floating-event-banners-for-eventin') . '</p>';
}

function sfeb_interactivity_callback()
{
  $o = sfeb_get_options();
?>
  <div style="display:flex; flex-direction:column; gap:16px;">
    <div>
      <label style="display:block;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Rotation Delay', 'sticky-floating-event-banners-for-eventin'); ?></label>
      <div class="sfeb-input-group" style="margin-bottom:4px;">
        <input type="number" name="sfeb_options[delay]" value="<?php echo esc_attr($o['delay']); ?>" min="0" step="250" />
        <span class="sfeb-input-suffix">ms</span>
      </div>
      <p class="description" style="margin:0;"><?php esc_html_e('Display time for each event in the slider. Set to 0 to completely disable automatic rotation (users can still use arrows or swipe gestures).', 'sticky-floating-event-banners-for-eventin'); ?></p>
    </div>
    <div class="sfeb-interactivity-item">
      <label style="display:block;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Appearance Delay', 'sticky-floating-event-banners-for-eventin'); ?></label>
      <div class="sfeb-input-group" style="margin-bottom:4px;">
        <input type="number" name="sfeb_options[appear_delay]" value="<?php echo esc_attr($o['appear_delay']); ?>" min="0" step="500" />
        <span class="sfeb-input-suffix">ms</span>
      </div>
      <p class="description" style="margin:0;"><?php esc_html_e('Time delay before the banner initially appears on the screen (set to 0 for instant appearance).', 'sticky-floating-event-banners-for-eventin'); ?></p>
    </div>
    <div class="sfeb-interactivity-item">
      <label style="display:block;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Scroll Trigger', 'sticky-floating-event-banners-for-eventin'); ?></label>
      <div class="sfeb-input-group" style="margin-bottom:4px;">
        <input type="number" name="sfeb_options[scroll_trigger]" value="<?php echo esc_attr($o['scroll_trigger']); ?>" min="0" max="100" step="10" />
        <span class="sfeb-input-suffix">%</span>
      </div>
      <p class="description" style="margin:0;"><?php esc_html_e('Show the banner only after the user scrolls down a specific percentage of the page (set to 0 to disable scroll trigger).', 'sticky-floating-event-banners-for-eventin'); ?></p>
    </div>
  </div>
<?php
}

function sfeb_countdown_callback()
{
  $o = sfeb_get_options();
  $m = $o['countdown_mode'];
  $l = $o['countdown_limit'];
?>
  <div>
    <div class="sfeb-segmented-control">
      <label class="sfeb-segment">
        <input type="radio" name="sfeb_options[countdown_mode]" value="disabled" <?php checked($m, 'disabled'); ?>>
        <span class="sfeb-segment-label"><?php esc_html_e('Disabled', 'sticky-floating-event-banners-for-eventin'); ?></span>
      </label>
      <label class="sfeb-segment">
        <input type="radio" name="sfeb_options[countdown_mode]" value="all" <?php checked($m, 'all'); ?>>
        <span class="sfeb-segment-label"><?php esc_html_e('All Events', 'sticky-floating-event-banners-for-eventin'); ?></span>
      </label>
      <label class="sfeb-segment">
        <input type="radio" name="sfeb_options[countdown_mode]" value="limit" <?php checked($m, 'limit'); ?>>
        <span class="sfeb-segment-label"><?php esc_html_e('First N Events', 'sticky-floating-event-banners-for-eventin'); ?></span>
      </label>
    </div>

    <div id="sfeb_countdown_limit_wrap" style="<?php echo $m === 'limit' ? '' : 'display:none;'; ?> background: #f9fafb; padding: 16px; border: 1px solid var(--sfeb-border); border-radius: 8px; margin-top: 10px">
      <label style="font-weight:600; display:block; margin-bottom:8px;"><?php esc_html_e('Number of events (N):', 'sticky-floating-event-banners-for-eventin'); ?></label>
      <input type="number" name="sfeb_options[countdown_limit]" value="<?php echo esc_attr($l); ?>" min="1" class="small-text" />
      <p class="description" style="margin-top: 6px;"><?php esc_html_e('The live countdown will only be visible on the first N upcoming events in the rotation.', 'sticky-floating-event-banners-for-eventin'); ?></p>
    </div>
  </div>
  <p class="description" style="margin-top: 12px;"><?php esc_html_e('Display a dynamic, live countdown to increase booking urgency and conversions.', 'sticky-floating-event-banners-for-eventin'); ?></p>
<?php
}

function sfeb_categories_callback()
{
  $o     = sfeb_get_options();
  $saved = $o['categories'];
  $terms = get_terms(['taxonomy' => 'etn_category', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC']);

  echo '<div class="sfeb-multiselect-wrap sfeb-multiselect-pill-wrap"><div class="sfeb-pills-container" data-sfeb-pills="categories">';
  if (! is_wp_error($terms) && ! empty($terms)) {
    foreach ($terms as $term) {
      $active = in_array($term->slug, $saved, true);
      sfeb_print_pill('sfeb_options[categories][]', $term->slug, $term->name, $active);
    }
  } else {
    echo '<span class="sfeb-pill sfeb-pill-empty">' . esc_html__('No Eventin categories available.', 'sticky-floating-event-banners-for-eventin') . '</span>';
  }
  $checked = !empty($o['include_no_categories']);
  sfeb_print_pill('sfeb_options[include_no_categories]', '1', __('Include events without categories', 'sticky-floating-event-banners-for-eventin'), $checked);
  echo '</div></div>';
  echo '<p class="description" style="margin-top: 10px;">' . esc_html__('Click categories to deselect and exclude them from being shown in the banner.', 'sticky-floating-event-banners-for-eventin') . '</p>';
}

function sfeb_tags_callback()
{
  $o     = sfeb_get_options();
  $saved = $o['tags'];
  $terms = get_terms(['taxonomy' => 'etn_tags', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC']);

  echo '<div class="sfeb-multiselect-wrap sfeb-multiselect-pill-wrap"><div class="sfeb-pills-container" data-sfeb-pills="tags">';
  if (! is_wp_error($terms) && ! empty($terms)) {
    foreach ($terms as $term) {
      $active = in_array($term->slug, $saved, true);
      sfeb_print_pill('sfeb_options[tags][]', $term->slug, $term->name, $active);
    }
  } else {
    echo '<span class="sfeb-pill sfeb-pill-empty">' . esc_html__('No Eventin tags available.', 'sticky-floating-event-banners-for-eventin') . '</span>';
  }
  $checked = !empty($o['include_no_tags']);
  sfeb_print_pill('sfeb_options[include_no_tags]', '1', __('Include events without tags', 'sticky-floating-event-banners-for-eventin'), $checked);
  echo '</div></div>';
  echo '<p class="description" style="margin-top: 10px;">' . esc_html__('Click tags to deselect and exclude them from being shown in the banner.', 'sticky-floating-event-banners-for-eventin') . '</p>';
}

function sfeb_exclude_events_callback()
{
  $o = sfeb_get_options();
  $saved = isset($o['exclude_events']) && is_array($o['exclude_events']) ? array_map('intval', $o['exclude_events']) : [];
  echo '<div class="sfeb-multiselect-wrap sfeb-multiselect-pill-wrap"><div class="sfeb-pills-container" data-sfeb-pills="exclude-events">';
  $has_events = sfeb_render_exclude_events_pills($o['tags'], $o['categories'], !empty($o['include_no_tags']), !empty($o['include_no_categories']), $saved);
  if (! $has_events) {
    echo '<span class="sfeb-pill sfeb-pill-empty">' . esc_html__('No future events found matching current filters.', 'sticky-floating-event-banners-for-eventin') . '</span>';
  }
  echo '</div></div>';
  echo '<p class="description" style="margin-top: 10px;">' . esc_html__('Select specific individual events to hide them manually from the banner rotation.', 'sticky-floating-event-banners-for-eventin') . '</p>';
}

function sfeb_ui_tweaks_callback()
{
  $o = sfeb_get_options();
  $pos = $o['banner_position'];
?>
  <div style="background:#f9fafb; padding:20px; border-radius:12px; border:1px solid var(--sfeb-border);">

    <div style="display:grid; gap:20px; margin-bottom:20px;">
      <div>
        <label style="font-weight:700; display:block; margin-bottom:8px;"><?php esc_html_e('Badge Text', 'sticky-floating-event-banners-for-eventin'); ?></label>
        <input type="text" name="sfeb_options[badge_text]" value="<?php echo esc_attr($o['badge_text']); ?>" style="width:100%;">
        <p class="description"><?php esc_html_e('Text appearing in the small pulsing top pill (e.g., "Bookings open!").', 'sticky-floating-event-banners-for-eventin'); ?></p>
      </div>
      <div>
        <label style="font-weight:700; display:block; margin-bottom:8px;"><?php esc_html_e('Label Text', 'sticky-floating-event-banners-for-eventin'); ?></label>
        <input type="text" name="sfeb_options[label_text]" value="<?php echo esc_attr($o['label_text']); ?>" style="width:100%;">
        <p class="description"><?php esc_html_e('Main headline text appearing above the events slider (e.g., "Choose your event and book your seat").', 'sticky-floating-event-banners-for-eventin'); ?></p>
      </div>
    </div>

    <div class="sfeb-color-pickers-grid">
      <div class="sfeb-color-picker-box" style="box-shadow:none; padding: 15px;">
        <label><?php esc_html_e('Primary Color', 'sticky-floating-event-banners-for-eventin'); ?></label>
        <input type="text" name="sfeb_options[primary_color]" value="<?php echo esc_attr($o['primary_color']); ?>" class="sfeb-color-picker" />
        <p class="description"><?php esc_html_e('Main brand color used for buttons, icons, and backgrounds.', 'sticky-floating-event-banners-for-eventin'); ?></p>
      </div>
      <div class="sfeb-color-picker-box" id="sfeb_secondary_color_wrap" style="box-shadow:none; padding: 15px; <?php echo !empty($o['use_gradient']) ? '' : 'display:none;'; ?>">
        <label><?php esc_html_e('Secondary Color', 'sticky-floating-event-banners-for-eventin'); ?></label>
        <input type="text" name="sfeb_options[secondary_color]" value="<?php echo esc_attr($o['secondary_color']); ?>" class="sfeb-color-picker" />
        <p class="description"><?php esc_html_e('Secondary color used to blend the gradient background.', 'sticky-floating-event-banners-for-eventin'); ?></p>
      </div>
    </div>

    <div style="border-top:1px solid #e5e7eb; padding-top:20px; display:flex; flex-direction:column; gap:10px;">
      <label><input type="checkbox" name="sfeb_options[use_gradient]" value="1" <?php checked(!empty($o['use_gradient'])); ?> id="sfeb_use_gradient"> <strong><?php esc_html_e('Enable Gradient Background', 'sticky-floating-event-banners-for-eventin'); ?></strong></label>
      <p class="description" style="margin-top: -5px; margin-left: 30px;"><?php esc_html_e('Apply a modern gradient mixing Primary and Secondary colors to the banner header.', 'sticky-floating-event-banners-for-eventin'); ?></p>
    </div>

    <div class="sfeb-template-columns">

      <div class="sfeb-template-col" id="sfeb-t1-tweaks">
        <h3 style="margin-top:0; padding-bottom:12px; border-bottom:1px solid #e5e7eb; font-size:16px;"><?php esc_html_e('Template 1 (Lightbox) Settings', 'sticky-floating-event-banners-for-eventin'); ?></h3>

        <div style="display:flex; flex-direction:column; gap:16px; margin-top:16px;">
          <div>
            <label class="sfeb-hide-img-label"><input type="checkbox" name="sfeb_options[hide_images]" value="1" <?php checked(!empty($o['hide_images'])); ?>> <strong><?php esc_html_e('Hide Cover Images', 'sticky-floating-event-banners-for-eventin'); ?></strong></label>
            <p class="description" style="margin-top: 4px; margin-left: 30px;"><?php esc_html_e('Do not load or display featured images to save space.', 'sticky-floating-event-banners-for-eventin'); ?></p>
          </div>
          <div>
            <label><input type="checkbox" name="sfeb_options[disable_mobile_t1]" value="1" <?php checked(!empty($o['disable_mobile_t1'])); ?>> <strong><?php esc_html_e('Disable on Mobile (< 768px)', 'sticky-floating-event-banners-for-eventin'); ?></strong></label>
            <p class="description" style="margin-top: 4px; margin-left: 30px;"><?php esc_html_e('Hide the Lightbox completely on mobile devices.', 'sticky-floating-event-banners-for-eventin'); ?></p>
          </div>
          <div>
            <label><input type="checkbox" name="sfeb_options[nav_arrows_t1]" value="1" <?php checked(!empty($o['nav_arrows_t1'])); ?>> <strong><?php esc_html_e('Show Navigation Arrows', 'sticky-floating-event-banners-for-eventin'); ?></strong></label>
            <p class="description" style="margin-top: 4px; margin-left: 30px;"><?php esc_html_e('Display left and right arrow buttons to manually slide between events.', 'sticky-floating-event-banners-for-eventin'); ?></p>
          </div>
          <div>
            <label><input type="checkbox" name="sfeb_options[hide_time_t1]" value="1" <?php checked(!empty($o['hide_time_t1'])); ?>> <strong><?php esc_html_e('Hide Event Time', 'sticky-floating-event-banners-for-eventin'); ?></strong></label>
            <p class="description" style="margin-top: 4px; margin-left: 30px;"><?php esc_html_e('Do not display the start time of the event.', 'sticky-floating-event-banners-for-eventin'); ?></p>
          </div>
          <div>
            <label style="font-weight:700; display:block; margin-bottom:8px;"><?php esc_html_e('Date Format', 'sticky-floating-event-banners-for-eventin'); ?></label>
            <select name="sfeb_options[date_format_t1]">
              <option value="wp_default" <?php selected($o['date_format_t1'], 'wp_default'); ?>><?php esc_html_e('Inherit from WordPress Settings', 'sticky-floating-event-banners-for-eventin'); ?></option>
              <option value="d/m/Y" <?php selected($o['date_format_t1'], 'd/m/Y'); ?>>31/12/2026 (d/m/Y)</option>
              <option value="m/d/Y" <?php selected($o['date_format_t1'], 'm/d/Y'); ?>>12/31/2026 (m/d/Y)</option>
              <option value="Y-m-d" <?php selected($o['date_format_t1'], 'Y-m-d'); ?>>2026-12-31 (Y-m-d)</option>
              <option value="j F Y" <?php selected($o['date_format_t1'], 'j F Y'); ?>>31 December 2026 (j F Y)</option>
              <option value="F j, Y" <?php selected($o['date_format_t1'], 'F j, Y'); ?>>December 31, 2026 (F j, Y)</option>
              <option value="l j F Y" <?php selected($o['date_format_t1'], 'l j F Y'); ?>>Thursday 31 December 2026 (l j F Y)</option>
            </select>
            <p class="description" style="margin-top: 4px;"><?php esc_html_e('Choose how the event date should be displayed.', 'sticky-floating-event-banners-for-eventin'); ?></p>
          </div>
        </div>
      </div>

      <div class="sfeb-template-col" id="sfeb-t2-tweaks">
        <h3 style="margin-top:0; padding-bottom:12px; border-bottom:1px solid #e5e7eb; font-size:16px;"><?php esc_html_e('Template 2 (Bottom Banner) Settings', 'sticky-floating-event-banners-for-eventin'); ?></h3>

        <div style="display:flex; flex-direction:column; gap:16px; margin-top:16px;">
          <div>
            <label style="font-weight:700; display:block; margin-bottom:8px;"><?php esc_html_e('Banner Position', 'sticky-floating-event-banners-for-eventin'); ?></label>
            <div class="sfeb-segmented-control" style="display:inline-flex;">
              <label class="sfeb-segment">
                <input type="radio" name="sfeb_options[banner_position]" value="bottom" <?php checked($pos, 'bottom'); ?>>
                <span class="sfeb-segment-label"><?php esc_html_e('Bottom', 'sticky-floating-event-banners-for-eventin'); ?></span>
              </label>
              <label class="sfeb-segment">
                <input type="radio" name="sfeb_options[banner_position]" value="top" <?php checked($pos, 'top'); ?>>
                <span class="sfeb-segment-label"><?php esc_html_e('Top', 'sticky-floating-event-banners-for-eventin'); ?></span>
              </label>
            </div>
            <p class="description" style="margin-top: 8px;"><?php esc_html_e('Anchor the sticky banner to the bottom or top of the viewport.', 'sticky-floating-event-banners-for-eventin'); ?></p>
          </div>
          <div>
            <label><input type="checkbox" name="sfeb_options[disable_mobile_t2]" value="1" <?php checked(!empty($o['disable_mobile_t2'])); ?>> <strong><?php esc_html_e('Disable on Mobile (< 768px)', 'sticky-floating-event-banners-for-eventin'); ?></strong></label>
            <p class="description" style="margin-top: 4px; margin-left: 30px;"><?php esc_html_e('Hide the sticky banner completely on mobile devices.', 'sticky-floating-event-banners-for-eventin'); ?></p>
          </div>
          <div>
            <label><input type="checkbox" name="sfeb_options[nav_arrows_t2]" value="1" <?php checked(!empty($o['nav_arrows_t2'])); ?>> <strong><?php esc_html_e('Show Navigation Arrows', 'sticky-floating-event-banners-for-eventin'); ?></strong></label>
            <p class="description" style="margin-top: 4px; margin-left: 30px;"><?php esc_html_e('Display left and right arrow buttons to manually slide between events.', 'sticky-floating-event-banners-for-eventin'); ?></p>
          </div>
          <div>
            <label><input type="checkbox" name="sfeb_options[hide_time_t2]" value="1" <?php checked(!empty($o['hide_time_t2'])); ?>> <strong><?php esc_html_e('Hide Event Time', 'sticky-floating-event-banners-for-eventin'); ?></strong></label>
            <p class="description" style="margin-top: 4px; margin-left: 30px;"><?php esc_html_e('Do not display the start time of the event.', 'sticky-floating-event-banners-for-eventin'); ?></p>
          </div>
          <div>
            <label style="font-weight:700; display:block; margin-bottom:8px;"><?php esc_html_e('Date Format', 'sticky-floating-event-banners-for-eventin'); ?></label>
            <select name="sfeb_options[date_format_t2]">
              <option value="wp_default" <?php selected($o['date_format_t2'], 'wp_default'); ?>><?php esc_html_e('Inherit from WordPress Settings', 'sticky-floating-event-banners-for-eventin'); ?></option>
              <option value="d/m/Y" <?php selected($o['date_format_t2'], 'd/m/Y'); ?>>31/12/2026 (d/m/Y)</option>
              <option value="m/d/Y" <?php selected($o['date_format_t2'], 'm/d/Y'); ?>>12/31/2026 (m/d/Y)</option>
              <option value="Y-m-d" <?php selected($o['date_format_t2'], 'Y-m-d'); ?>>2026-12-31 (Y-m-d)</option>
              <option value="j F Y" <?php selected($o['date_format_t2'], 'j F Y'); ?>>31 December 2026 (j F Y)</option>
              <option value="F j, Y" <?php selected($o['date_format_t2'], 'F j, Y'); ?>>December 31, 2026 (F j, Y)</option>
              <option value="l j F Y" <?php selected($o['date_format_t2'], 'l j F Y'); ?>>Thursday 31 December 2026 (l j F Y)</option>
            </select>
            <p class="description" style="margin-top: 4px;"><?php esc_html_e('Choose how the event date should be displayed.', 'sticky-floating-event-banners-for-eventin'); ?></p>
          </div>
        </div>
      </div>

    </div>
  </div>
<?php
}

function sfeb_page_layouts_callback()
{
  $o     = sfeb_get_options();
  $saved = $o['page_layouts'];
  $pages = get_pages(['sort_column' => 'post_title', 'sort_order' => 'ASC']);
?>
  <div class="sfeb-template-picker">
    <div class="sfeb-template-box" id="sfeb-template1-wrap" style="margin-bottom:24px;">
      <div style="display:flex; align-items:center; gap:15px; margin-bottom:12px;">
        <strong style="font-size:15px;"><?php esc_html_e('Template 1 (Lightbox Modal)', 'sticky-floating-event-banners-for-eventin'); ?></strong>
        <div style="display:flex; gap:8px;">
          <button type="button" class="button sfeb-select-all" data-target="template1"><?php esc_html_e('Select All', 'sticky-floating-event-banners-for-eventin'); ?></button>
          <button type="button" class="button sfeb-deselect-all" data-target="template1"><?php esc_html_e('Deselect All', 'sticky-floating-event-banners-for-eventin'); ?></button>
        </div>
      </div>
      <div class="sfeb-pills-container" data-sfeb-pills="template1">
        <?php
        if (!$pages) {
          echo '<span class="sfeb-pill sfeb-pill-empty">' . esc_html__('No pages found.', 'sticky-floating-event-banners-for-eventin') . '</span>';
        } else {
          foreach ($pages as $page) {
            $checked = (($saved[$page->ID] ?? '') === 'layout1');
            $label = get_the_title($page) . (((int) get_option('page_on_front') === $page->ID) ? ' (' . __('Home', 'sticky-floating-event-banners-for-eventin') . ')' : '');
            sfeb_print_pill('sfeb_options[template1][]', (string) $page->ID, $label, $checked, (string) $page->ID);
          }
        }
        ?>
      </div>
    </div>

    <div class="sfeb-template-box" id="sfeb-template2-wrap">
      <div style="display:flex; align-items:center; gap:15px; margin-bottom:12px;">
        <strong style="font-size:15px;"><?php esc_html_e('Template 2 (Sticky Bottom/Top Banner)', 'sticky-floating-event-banners-for-eventin'); ?></strong>
        <div style="display:flex; gap:8px;">
          <button type="button" class="button sfeb-select-all" data-target="template2"><?php esc_html_e('Select All', 'sticky-floating-event-banners-for-eventin'); ?></button>
          <button type="button" class="button sfeb-deselect-all" data-target="template2"><?php esc_html_e('Deselect All', 'sticky-floating-event-banners-for-eventin'); ?></button>
        </div>
      </div>

      <div class="sfeb-pills-container" data-sfeb-pills="template2">
        <?php
        if ($pages) {
          foreach ($pages as $page) {
            $checked = (($saved[$page->ID] ?? '') === 'layout2');
            $label = get_the_title($page) . (((int) get_option('page_on_front') === $page->ID) ? ' (' . __('Home', 'sticky-floating-event-banners-for-eventin') . ')' : '');
            sfeb_print_pill('sfeb_options[template2][]', (string) $page->ID, $label, $checked, (string) $page->ID);
          }
        }
        ?>
      </div>
    </div>
  </div>
  <p class="description" style="margin-top: 10px;"><?php esc_html_e('A specific page can only be assigned to one template. Assigning a page to one layout will automatically remove it from the other.', 'sticky-floating-event-banners-for-eventin'); ?></p>
<?php
}

function sfeb_admin_menu()
{
  add_options_page(__('Sticky & Floating Event Banners for Eventin', 'sticky-floating-event-banners-for-eventin'), __('Sticky & Floating Event Banners for Eventin', 'sticky-floating-event-banners-for-eventin'), 'manage_options', 'sfeb-settings', 'sfeb_settings_page');
}
add_action('admin_menu', 'sfeb_admin_menu');

function sfeb_settings_page()
{
  $version = SFEB_VERSION;
?>
  <div class="sfeb-dashboard-wrap">
    <div class="sfeb-bg-shape sfeb-shape-1"></div>
    <div class="sfeb-bg-shape sfeb-shape-2"></div>
    <header class="sfeb-header">
      <div class="sfeb-brand">
        <div class="sfeb-logo-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
        </div>
        <div>
          <h1><?php esc_html_e('Sticky & Floating Event Banners for Eventin', 'sticky-floating-event-banners-for-eventin'); ?></h1>
          <p><?php esc_html_e('Manage and configure the sticky and floating event banner experience for your users.', 'sticky-floating-event-banners-for-eventin'); ?></p>
        </div>
      </div>
      <div class="sfeb-header-meta"><span class="sfeb-version-badge">v<?php echo esc_html($version); ?></span></div>
    </header>
    <form method="post" action="options.php" id="sfeb-main-form">
      <?php settings_fields('sfeb_settings'); ?>
      <div class="sfeb-grid-layout">
        <div class="sfeb-main-col">
          <?php do_settings_sections('sfeb-settings'); ?>
        </div>
      </div>
      <div class="sfeb-floating-bar">
        <div class="sfeb-bar-content">
          <div class="sfeb-bar-text">
            <strong><?php esc_html_e('Made any changes?', 'sticky-floating-event-banners-for-eventin'); ?></strong>
            <span><?php esc_html_e('Remember to save to apply them to the site.', 'sticky-floating-event-banners-for-eventin'); ?></span>
          </div>
          <button type="submit" class="sfeb-btn-primary" disabled>
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
              <polyline points="17 21 17 13 7 13 7 21"></polyline>
              <polyline points="7 3 7 8 15 8"></polyline>
            </svg>
            <?php esc_html_e('Save Configuration', 'sticky-floating-event-banners-for-eventin'); ?>
          </button>
        </div>
      </div>
    </form>
  </div>
<?php
}

/* -------------------------------------------------------------------------
 * ADMIN ASSETS
 * ---------------------------------------------------------------------- */
function sfeb_admin_assets(string $hook)
{
  if ($hook !== 'settings_page_sfeb-settings') return;

  $theme_palette = current((array) get_theme_support('editor-color-palette'));
  $palette_colors = [];
  if (!empty($theme_palette) && is_array($theme_palette)) {
    foreach ($theme_palette as $color) {
      if (isset($color['color'])) $palette_colors[] = $color['color'];
    }
  }

  wp_enqueue_style('wp-color-picker');
  wp_enqueue_script('jquery');
  wp_enqueue_style('sfeb-admin-css', SFEB_URL . 'assets/css/admin.css', [], SFEB_VERSION);
  wp_enqueue_script('sfeb-admin-js', SFEB_URL . 'assets/js/admin.js', ['jquery', 'wp-color-picker'], SFEB_VERSION, true);

  wp_localize_script('sfeb-admin-js', 'sfebAdmin', [
    'ajaxUrl'     => admin_url('admin-ajax.php'),
    'nonce'       => wp_create_nonce('sfeb_admin_nonce'),
    'themeColors' => !empty($palette_colors) ? $palette_colors : true
  ]);
}
add_action('admin_enqueue_scripts', 'sfeb_admin_assets');

function sfeb_ajax_get_exclude_events()
{
  check_ajax_referer('sfeb_admin_nonce', 'nonce');
  if (! current_user_can('manage_options')) wp_send_json_error();

  $tags = isset($_POST['tags']) ? array_map('sanitize_text_field', (array) wp_unslash($_POST['tags'])) : [];
  $categories = isset($_POST['categories']) ? array_map('sanitize_text_field', (array) wp_unslash($_POST['categories'])) : [];
  $saved = isset($_POST['saved']) ? array_map('intval', (array) wp_unslash($_POST['saved'])) : [];
  $o = sfeb_get_options();

  $include_no_tags = isset($_POST['include_no_tags']) ? (bool) $_POST['include_no_tags'] : !empty($o['include_no_tags']);
  $include_no_categories = isset($_POST['include_no_categories']) ? (bool) $_POST['include_no_categories'] : !empty($o['include_no_categories']);

  ob_start();
  $has_events = sfeb_render_exclude_events_pills($tags, $categories, $include_no_tags, $include_no_categories, $saved);
  if (! $has_events) {
    echo '<span class="sfeb-pill sfeb-pill-empty">' . esc_html__('No future events found with current filters.', 'sticky-floating-event-banners-for-eventin') . '</span>';
  }
  wp_send_json_success(['html' => ob_get_clean()]);
}
add_action('wp_ajax_sfeb_get_exclude_events', 'sfeb_ajax_get_exclude_events');

/* -------------------------------------------------------------------------
 * FRONTEND: DATA RETRIEVAL (CACHED)
 * ---------------------------------------------------------------------- */

function sfeb_get_eventin_events()
{
  $options = sfeb_get_options();
  if (empty($options['enable_banner']) || !post_type_exists('etn')) return [];

  $today = current_time('Y-m-d');
  $cache_version = get_option('sfeb_cache_version', 1);
  $transient_key = 'sfeb_evts_v' . $cache_version . '_' . md5(serialize($options) . $today);

  $cached_events = get_transient($transient_key);
  if (false !== $cached_events) {
    return $cached_events;
  }

  // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key
  // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_query
  // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_tax_query
  $args  = [
    'post_type'      => 'etn',
    'post_status'    => 'publish',
    'posts_per_page' => intval($options['posts_per_page'] ?? 6),
    'meta_key'       => 'etn_start_date',
    'orderby'        => 'meta_value',
    'order'          => 'ASC',
    'meta_query'     => sfeb_future_meta_query($today),
  ];

  $inc_no_tags = !empty($options['include_no_tags']);
  $inc_no_cats = !empty($options['include_no_categories']);
  $tax_query = sfeb_build_tax_query($options['tags'], $options['categories'], $inc_no_tags, $inc_no_cats);

  if ($tax_query) $args['tax_query'] = $tax_query;

  // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
  if (! empty($options['exclude_events']) && is_array($options['exclude_events'])) {
    // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
    $args['post__not_in'] = array_map('intval', $options['exclude_events']);
  }
  // phpcs:enable

  $q = new WP_Query($args);
  $evts = [];
  if ($q->have_posts()) {
    while ($q->have_posts()) {
      $q->the_post();
      $evts[] = get_post();
    }
    wp_reset_postdata();
  }

  set_transient($transient_key, $evts, 12 * HOUR_IN_SECONDS);
  return $evts;
}

/* -------------------------------------------------------------------------
 * META BOX FOR SINGLE EVENT
 * ---------------------------------------------------------------------- */

function sfeb_add_event_meta_box()
{
  add_meta_box('sfeb_event_settings', __('Event Banner Settings (Sticky Banner)', 'sticky-floating-event-banners-for-eventin'), 'sfeb_event_meta_box_html', 'etn', 'normal', 'high');
}
add_action('add_meta_boxes', 'sfeb_add_event_meta_box');

function sfeb_event_meta_box_html(object $post)
{
  wp_nonce_field('sfeb_save_event_meta', 'sfeb_event_meta_nonce');
  $custom_text = get_post_meta($post->ID, '_sfeb_custom_text', true);
  $button_text = get_post_meta($post->ID, '_sfeb_button_text', true);
  $custom_link = get_post_meta($post->ID, '_sfeb_custom_link', true);
?>
  <div style="padding: 10px 0;">
    <p>
      <label for="sfeb_custom_text"><strong><?php esc_html_e('Custom Text:', 'sticky-floating-event-banners-for-eventin'); ?></strong></label><br>
      <textarea name="sfeb_custom_text" id="sfeb_custom_text" rows="3" style="width:100%; margin-top:5px;"><?php echo esc_textarea($custom_text); ?></textarea>
      <small><?php esc_html_e('Used on the Homepage, splitting the first line from the rest of the dropdown.', 'sticky-floating-event-banners-for-eventin'); ?></small>
    </p>
    <p style="margin-top: 15px;">
      <label for="sfeb_button_text"><strong><?php esc_html_e('Custom Button Text:', 'sticky-floating-event-banners-for-eventin'); ?></strong></label><br>
      <input type="text" name="sfeb_button_text" id="sfeb_button_text" value="<?php echo esc_attr($button_text); ?>" style="width:100%; margin-top:5px;" placeholder="<?php esc_attr_e('E.g. View event', 'sticky-floating-event-banners-for-eventin'); ?>" />
    </p>
    <p style="margin-top: 15px;">
      <label for="sfeb_custom_link"><strong><?php esc_html_e('Custom Button Link:', 'sticky-floating-event-banners-for-eventin'); ?></strong></label><br>
      <input type="url" name="sfeb_custom_link" id="sfeb_custom_link" value="<?php echo esc_attr($custom_link); ?>" style="width:100%; margin-top:5px;" placeholder="https://..." />
    </p>
  </div>
<?php
}

function sfeb_save_event_meta(int $post_id)
{
  if (!isset($_POST['sfeb_event_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sfeb_event_meta_nonce'])), 'sfeb_save_event_meta')) return;
  if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
  if (!current_user_can('edit_post', $post_id)) return;

  if (isset($_POST['sfeb_custom_text'])) update_post_meta($post_id, '_sfeb_custom_text', sanitize_textarea_field(wp_unslash($_POST['sfeb_custom_text'])));
  if (isset($_POST['sfeb_button_text'])) update_post_meta($post_id, '_sfeb_button_text', sanitize_text_field(wp_unslash($_POST['sfeb_button_text'])));
  if (isset($_POST['sfeb_custom_link'])) update_post_meta($post_id, '_sfeb_custom_link', esc_url_raw(wp_unslash($_POST['sfeb_custom_link'])));
}
add_action('save_post_etn', 'sfeb_save_event_meta');

/* -------------------------------------------------------------------------
 * FRONTEND: HTML & ENQUEUE ASSETS
 * ---------------------------------------------------------------------- */

function sfeb_get_icons()
{
  return [
    'date' => '<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>',
    'time' => '<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>',
    'x'    => '<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>',
    'prev' => '<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>',
    'next' => '<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>',
    'down' => '<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>',
    'up'   => '<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"></polyline></svg>',
  ];
}

function sfeb_render_banner()
{
  if (is_admin() || !post_type_exists('etn')) return;
  $opt = sfeb_get_options();
  if (empty($opt['enable_banner'])) return;

  global $wp;
  $current_url = home_url(isset($wp->request) ? $wp->request : '');

  if (!empty($opt['exclude_urls'])) {
    foreach (array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $opt['exclude_urls']))) as $p) {
      if ($p !== '' && strpos($current_url, $p) !== false) return;
    }
  }

  $evts = sfeb_get_eventin_events();
  if (empty($evts)) return;

  $layout = sfeb_get_current_layout();
  if ($layout === 'none') return;

  $lbl  = esc_html($opt['label_text']);
  $bdg  = esc_html($opt['badge_text']);
  $isV2 = ($layout === 'layout1');

  $hide_imgs       = !empty($opt['hide_images']);
  $mobile_disabled = $isV2 ? !empty($opt['disable_mobile_t1']) : !empty($opt['disable_mobile_t2']);
  $show_arrows     = $isV2 ? !empty($opt['nav_arrows_t1']) : !empty($opt['nav_arrows_t2']);
  $hide_time       = $isV2 ? !empty($opt['hide_time_t1']) : !empty($opt['hide_time_t2']);

  $tz              = wp_timezone();

  $format_t1       = $opt['date_format_t1'] === 'wp_default' ? get_option('date_format') : $opt['date_format_t1'];
  $format_t2       = $opt['date_format_t2'] === 'wp_default' ? get_option('date_format') : $opt['date_format_t2'];
  $date_format     = $isV2 ? $format_t1 : $format_t2;

  $cd_mode    = $opt['countdown_mode'];
  $cd_limit   = intval($opt['countdown_limit']);

  $ico  = sfeb_get_icons();
  $c = count($evts);

  $count_class = '';
  $pos_class = ($opt['banner_position'] === 'top') ? ' sfeb-top' : '';
  $mobile_class = $mobile_disabled ? ' sfeb-mobile-disabled' : '';

  if (!$isV2) {
    if ($c === 1) $count_class = ' sfeb-count-1';
    elseif ($c === 2) $count_class = ' sfeb-count-2';
    elseif ($c === 3) $count_class = ' sfeb-count-3 sfeb-count-multi';
    else $count_class = ' sfeb-count-multi';
  }

  // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
  echo $isV2 ? '<div id="sfeb-event-banner" class="sfeb-hidden' . $mobile_class . '" role="dialog" aria-modal="true" aria-labelledby="sfeb-banner-title"><div class="sfeb-modal-wrapper">' : '<div id="sfeb-event-banner" class="sfeb-hidden sfeb-bottom' . $count_class . $pos_class . $mobile_class . '" role="region" aria-labelledby="sfeb-banner-title">';
  $has_nav = $c > 1;
  $prv = '';
  $nxt = '';

  if ($has_nav && $show_arrows) {
    $btn_prev_class = $isV2 ? 'sfeb-slider-btn sfeb-slider-prev' : 'sfeb-nav sfeb-nav-prev';
    $btn_next_class = $isV2 ? 'sfeb-slider-btn sfeb-slider-next' : 'sfeb-nav sfeb-nav-next';

    $prev_aria = esc_attr__('Previous event', 'sticky-floating-event-banners-for-eventin');
    $next_aria = esc_attr__('Next event', 'sticky-floating-event-banners-for-eventin');

    $prv = '<button class="' . esc_attr($btn_prev_class) . '" type="button" aria-label="' . $prev_aria . '" title="' . $prev_aria . '">' . ($isV2 ? $ico['prev'] : '<span aria-hidden="true">&lsaquo;</span>') . '</button>';
    $nxt = '<button class="' . esc_attr($btn_next_class) . '" type="button" aria-label="' . $next_aria . '" title="' . $next_aria . '">' . ($isV2 ? $ico['next'] : '<span aria-hidden="true">&rsaquo;</span>') . '</button>';

    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    if ($isV2) echo $prv . $nxt;
  }

  echo '<div class="sfeb-container">';
  $btn_close_class = $isV2 ? 'sfeb-btn-close' : 'sfeb-close';
  $close_aria = esc_attr__('Close banner', 'sticky-floating-event-banners-for-eventin');

  // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
  echo '<button class="' . esc_attr($btn_close_class) . '" aria-label="' . $close_aria . '" title="' . $close_aria . '">' . ($isV2 ? $ico['x'] : '<span aria-hidden="true">&times;</span>') . '</button>';

  echo '<div class="sfeb-header">';
  echo '<span class="sfeb-badge"><span class="sfeb-pulse-dot" aria-hidden="true"></span><span class="sfeb-badge-text">' . esc_html($bdg) . '</span></span>';
  echo '<' . ($isV2 ? 'h2' : 'span') . ' class="sfeb-label" id="sfeb-banner-title">' . esc_html($lbl) . '</' . ($isV2 ? 'h2' : 'span') . '>';
  echo '</div>';

  // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
  if (!$isV2 && $has_nav && $show_arrows) echo $prv . $nxt;

  echo '<div class="sfeb-inner" role="list">';
  foreach ($evts as $i => $p) {
    setup_postdata($p);

    $d = get_post_meta($p->ID, 'etn_start_date', true);
    $date = '';
    if ($d) {
      $dt_date = date_create($d, $tz);
      $date = $dt_date ? ucfirst(wp_date($date_format, $dt_date->getTimestamp())) : '';
    }

    $t = get_post_meta($p->ID, 'etn_start_time', true);
    $time = '';
    if ($t) {
      $dt_time = date_create($t, $tz);
      $time = $dt_time ? wp_date(get_option('time_format'), $dt_time->getTimestamp()) : '';
    }

    $btn = get_post_meta($p->ID, '_sfeb_button_text', true) ?: __('View event', 'sticky-floating-event-banners-for-eventin');
    $lnk = get_post_meta($p->ID, '_sfeb_custom_link', true) ?: get_permalink($p);
    $title = esc_html(get_the_title($p));
    $btn_aria = esc_attr($btn . ': ' . $title);
    $event_url = get_permalink($p);

    $show_timer = false;
    if ($cd_mode === 'all' || ($cd_mode === 'limit' && $i < $cd_limit)) {
      $show_timer = true;
    }

    if ($isV2) {
      $img = get_the_post_thumbnail_url($p->ID, 'medium_large');
      $txt = get_post_meta($p->ID, '_sfeb_custom_text', true);
      $event_url = get_permalink($p);
      echo '<div class="sfeb-event-card" role="listitem">';
      if ($img && !$hide_imgs) {
        /* translators: %s: Event title */
        $img_alt = sprintf(__('Cover image for event: %s', 'sticky-floating-event-banners-for-eventin'), $title);
        echo '<div class="sfeb-image-wrap"><a href="' . esc_url($event_url) . '" tabindex="-1" aria-hidden="true"><img src="' . esc_url($img) . '" alt="' . esc_attr($img_alt) . '" class="sfeb-event-img" loading="lazy"></a></div>';
      }
      echo '<h3 class="sfeb-event-title"><a href="' . esc_url($event_url) . '" class="sfeb-title-link">' . esc_html($title) . '</a></h3><div class="sfeb-event-meta">';

      if ($date) {
        /* translators: %s: Event date */
        $date_label = sprintf(__('Event date: %s', 'sticky-floating-event-banners-for-eventin'), $date);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<div class="sfeb-meta-item">' . $ico['date'] . ' <span aria-label="' . esc_attr($date_label) . '">' . esc_html($date) . '</span></div>';
      }

      if ($time && !$hide_time) {
        /* translators: %s: Event start time */
        $time_label = sprintf(__('Event start time: %s', 'sticky-floating-event-banners-for-eventin'), $time);
        /* translators: %s: Event start time */
        $from_time = sprintf(__('from %s', 'sticky-floating-event-banners-for-eventin'), $time);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<div class="sfeb-meta-item">' . $ico['time'] . ' <span aria-label="' . esc_attr($time_label) . '">' . esc_html($from_time) . '</span></div></div>';
      } else {
        echo '</div>';
      }

      if (!trim((string) $txt)) {
        $raw_content = $p->post_excerpt ?: strip_shortcodes($p->post_content);
        $exc = wp_trim_words($raw_content, 30, ' [...]');
        if ($exc) echo '<div class="sfeb-event-excerpt">' . esc_html($exc) . '</div>';
      } else {
        $lns = explode("\n", $txt, 2);
        $f = trim($lns[0]);
        $r = trim($lns[1] ?? '');
        if ($r !== '') {
          /* translators: %s: Event title */
          $expand_label = sprintf(__('Expand to read all details of: %s', 'sticky-floating-event-banners-for-eventin'), $title);
          echo '<details class="sfeb-accordion"><summary class="sfeb-accordion-summary" aria-label="' . esc_attr($expand_label) . '"><span class="sfeb-summary-text">' . esc_html($f) . '</span><span class="sfeb-summary-hint" aria-hidden="true">' . esc_html__('Find out more', 'sticky-floating-event-banners-for-eventin') . ' ';
          // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
          echo $ico['down'] . '</span><span class="sfeb-summary-hint-open" aria-hidden="true">' . esc_html__('Close', 'sticky-floating-event-banners-for-eventin') . ' ';
          // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
          echo $ico['up'] . '</span></summary><div class="sfeb-accordion-content">' . wp_kses_post(nl2br(esc_html($r))) . '</div></details>';
        } else {
          echo '<div class="sfeb-event-excerpt">' . esc_html($f) . '</div>';
        }
      }

      echo '<div class="sfeb-action-area">';
      if ($show_timer && $d && $t) {
        $dt_combined = date_create($d . ' ' . $t, $tz);
        $timestamp = $dt_combined ? $dt_combined->getTimestamp() : 0;
        if ($timestamp) {
          echo '<div class="sfeb-countdown-wrap" data-time="' . esc_attr($timestamp) . '" style="margin-bottom: 12px;"></div>';
        }
      }
      echo '<a class="sfeb-event-btn" href="' . esc_url($lnk) . '" aria-label="' . esc_attr($btn_aria) . '" title="' . esc_attr($btn_aria) . '">' . esc_html($btn) . '</a></div></div>';
    } else {
      echo '<div class="sfeb-event-card' . ($i === 0 ? ' sfeb-event-first' : ' sfeb-event-extra') . '" role="listitem"><div class="sfeb-event-meta">';
      if ($date) {
        /* translators: %s: Event date */
        $date_label = sprintf(__('Date: %s', 'sticky-floating-event-banners-for-eventin'), $date);
        echo '<div class="sfeb-event-date" aria-label="' . esc_attr($date_label) . '">' . esc_html($date) . '</div>';
      }
      if ($time && !$hide_time) {
        /* translators: %s: Event start time */
        $time_label = sprintf(__('Time: %s', 'sticky-floating-event-banners-for-eventin'), $time);
        /* translators: %s: Event start time */
        $from_time = sprintf(__('from %s', 'sticky-floating-event-banners-for-eventin'), $time);
        echo '<div class="sfeb-event-time" aria-label="' . esc_attr($time_label) . '">' . esc_html($from_time) . '</div>';
      }
      echo '</div><div class="sfeb-event-title"><a href="' . esc_url($event_url) . '" class="sfeb-title-link">' . esc_html($title) . '</a></div>';

      if ($show_timer && $d && $t) {
        $dt_combined = date_create($d . ' ' . $t, $tz);
        $timestamp = $dt_combined ? $dt_combined->getTimestamp() : 0;
        if ($timestamp) {
          echo '<div class="sfeb-countdown-wrap" data-time="' . esc_attr($timestamp) . '"></div>';
        }
      }

      echo '<a class="sfeb-event-btn" href="' . esc_url($lnk) . '" aria-label="' . esc_attr($btn_aria) . '" title="' . esc_attr($btn_aria) . '">' . esc_html($btn) . '</a></div>';
    }
  }
  wp_reset_postdata();
  echo '</div></div>' . ($isV2 ? '</div>' : '') . '</div>';
}
add_action('wp_footer', 'sfeb_render_banner');

function sfeb_enqueue_frontend_assets()
{
  if (!post_type_exists('etn')) return;

  $opt = sfeb_get_options();
  if (empty($opt['enable_banner'])) return;

  $layout = sfeb_get_current_layout();
  if ($layout === 'none') return;

  $isV2 = ($layout === 'layout1');
  $css_file = $isV2 ? 'frontend-lightbox.css' : 'frontend-bottom.css';
  $js_file  = $isV2 ? 'frontend-lightbox.js' : 'frontend-bottom.js';

  wp_enqueue_style('sfeb-frontend-css', SFEB_URL . 'assets/css/' . $css_file, [], SFEB_VERSION);

  $col  = $opt['primary_color'];
  $sec  = $opt['secondary_color'];
  $grad = $opt['use_gradient'];

  $bg_bottom = $grad ? "linear-gradient(135deg, {$col} 0%, {$sec} 60%, {$col} 100%)" : $col;

  $css_vars = ":root { 
    --sfeb-primary: " . esc_html($col) . "; 
    --sfeb-secondary: " . esc_html($sec) . ";
    --sfeb-bg-bottom: " . esc_html($bg_bottom) . ";
    --sfeb-bg-blur: rgba(15, 23, 42, 0.4); 
  }";
  wp_add_inline_style('sfeb-frontend-css', $css_vars);

  wp_enqueue_script('sfeb-frontend-js', SFEB_URL . 'assets/js/' . $js_file, [], SFEB_VERSION, true);
  wp_localize_script('sfeb-frontend-js', 'sfebData', [
    'freq'          => esc_js($opt['frequency']),
    'delay'         => intval($opt['delay']),
    'appearDelay'   => intval($opt['appear_delay']),
    'scrollTrigger' => intval($opt['scroll_trigger']),
    'txtStartsIn'   => esc_html__('Starts in:', 'sticky-floating-event-banners-for-eventin'),
    'txtStarted'    => esc_html__('Started / Over', 'sticky-floating-event-banners-for-eventin')
  ]);
}
add_action('wp_enqueue_scripts', 'sfeb_enqueue_frontend_assets');
