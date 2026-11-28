<?php

/**
 * Eseguito durante la disinstallazione del plugin.
 *
 * Questo file viene invocato automaticamente da WordPress quando l'utente
 * elimina il plugin tramite la bacheca.
 *
 * @package SFEB
 */

if (! defined('WP_UNINSTALL_PLUGIN')) {
  exit;
}

delete_option('sfeb_options');
delete_option('sfeb_cache_version');

global $wpdb;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
  "DELETE FROM {$wpdb->options} 
    WHERE option_name LIKE '_transient_sfeb_evts_v%' 
    OR option_name LIKE '_transient_timeout_sfeb_evts_v%'"
);
