<?php
/**
 * Plugin deactivation and uninstall handling.
 *
 * @package enable-media-replace
 */
namespace EnableMediaReplace;

use EnableMediaReplace\Notices\NoticeController as Notices;

class InstallHelper
{
	/**
	 * Cancels the recurring Bulk Enhance event left by an older installation.
	 * An in-place update can leave the event scheduled even without a callback.
	 */
	public static function clearLegacyBulkCron()
	{
		if (false !== wp_next_scheduled('emr_bulk_cron')) {
			wp_clear_scheduled_hook('emr_bulk_cron');
		}
	}

	/**
	 * Deletes plugin settings on uninstall.
	 */
	public static function uninstallPlugin()
	{
		self::clearLegacyBulkCron();
		delete_option('enable_media_replace');
		delete_option('emr_news');
		delete_option('emr_url_cache');
		delete_option('emr-promo-banner');
	}

	/**
	 * Clears stored notices and cancels the legacy event on deactivation.
	 */
	public static function deactivatePlugin()
	{
		self::clearLegacyBulkCron();
		Notices::resetNotices();
	}
}
