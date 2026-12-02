<?php
/**
 * Keep new uploads at their original file size and fit them to the post.
 *
 * @package enable-media-replace
 */
namespace EnableMediaReplace;

final class OriginalImages
{
	private const META_KEY = '_emr_keep_original_image';

	public static function register()
	{
		add_action('add_attachment', array(self::class, 'markNewImage'));
		add_filter('big_image_size_threshold', array(self::class, 'skipScaling'), 10, 4);
		add_filter('intermediate_image_sizes_advanced', array(self::class, 'skipSizes'), 10, 3);
		add_filter('wp_get_missing_image_subsizes', array(self::class, 'skipSizes'), 10, 3);
		add_filter('wp_get_attachment_url', array(self::class, 'useOriginalUrl'), 10, 2);
		add_filter('editor_max_image_size', array(self::class, 'fitClassicFullSize'), 10, 3);
		add_filter('wp_image_src_get_dimensions', array(self::class, 'fitPostImage'), 10, 4);
	}

	/** Store the policy with the attachment so it also applies on later replacements. */
	public static function markNewImage($attachment_id)
	{
		if (wp_attachment_is_image($attachment_id)) {
			add_post_meta($attachment_id, self::META_KEY, true, true);
		}
	}

	public static function skipScaling($threshold, $image_size, $file, $attachment_id)
	{
		return get_post_meta($attachment_id, self::META_KEY, true) ? false : $threshold;
	}

	public static function skipSizes($sizes, $image_meta, $attachment_id)
	{
		return get_post_meta($attachment_id, self::META_KEY, true) ? array() : $sizes;
	}

	/** Core can still make a rotated copy. Use the uploaded file's URL for the attachment. */
	public static function useOriginalUrl($url, $attachment_id)
	{
		if (!$url || !get_post_meta($attachment_id, self::META_KEY, true)) {
			return $url;
		}

		$meta = wp_get_attachment_metadata($attachment_id);
		return empty($meta['original_image']) ? $url : path_join(dirname($url), $meta['original_image']);
	}

	/** Fit Full Size when the editor calculates dimensions for an insertion. */
	public static function fitClassicFullSize($dimensions, $size, $context)
	{
		global $content_width;

		if ('full' === $size && 'edit' === $context && (int) $content_width > 0) {
			$dimensions[0] = min($dimensions[0], (int) $content_width);
		}
		return $dimensions;
	}

	/** Give core display dimensions for a post image with no width or height in its markup. */
	public static function fitPostImage($dimensions, $source, $image_meta, $attachment_id)
	{
		if (!doing_filter('the_content') || !get_post_meta($attachment_id, self::META_KEY, true)) {
			return $dimensions;
		}

		// For a rotated copy, core metadata has the browser's display orientation.
		if (!$dimensions && wp_basename($source) === ($image_meta['original_image'] ?? '')
			&& !empty($image_meta['width']) && !empty($image_meta['height'])) {
			$dimensions = array($image_meta['width'], $image_meta['height']);
		}
		if (!$dimensions) {
			return $dimensions;
		}

		global $content_width;
		$layout_width = wp_get_global_settings(array('layout', 'contentSize'));
		$max_width = (is_string($layout_width) && preg_match('/^\d+px$/D', $layout_width))
			? (int) $layout_width : (int) $content_width;

		return wp_constrain_dimensions($dimensions[0], $dimensions[1], $max_width);
	}
}
