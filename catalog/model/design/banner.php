<?php
namespace Opencart\Catalog\Model\Design;
/**
 * Class Banner
 *
 * Can be called using $this->load->model('design/banner');
 *
 * @package Opencart\Catalog\Model\Design
 */
class Banner extends \Opencart\System\Engine\Model {
	private function ensureSchema(): void {
		$column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "banner_image` LIKE 'video'");

		if (!$column->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "banner_image` ADD COLUMN `video` VARCHAR(255) NOT NULL DEFAULT '' AFTER `mobile_image`");
		}

		$mobile_video = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "banner_image` LIKE 'mobile_video'");

		if (!$mobile_video->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "banner_image` ADD COLUMN `mobile_video` VARCHAR(255) NOT NULL DEFAULT '' AFTER `video`");
		}
	}

	/**
	 * Get Banner
	 *
	 * Get the record of the banner record in the database.
	 *
	 * @param int $banner_id primary key of the banner record
	 *
	 * @return array<int, array<string, mixed>> banner records that have banner ID
	 *
	 * @example
	 *
	 * $this->load->model('design/banner');
	 *
	 * $banner_info = $this->model_design_banner->getBanner($banner_id);
	 */
	public function getBanner(int $banner_id): array {
		$this->ensureSchema();

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "banner` `b` LEFT JOIN `" . DB_PREFIX . "banner_image` `bi` ON (`b`.`banner_id` = `bi`.`banner_id`) WHERE `b`.`banner_id` = '" . (int)$banner_id . "' AND `b`.`status` = '1' AND `bi`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY `bi`.`sort_order` ASC");

		return $query->rows;
	}

	/**
	 * Images for a banner, matched by the name shown in the admin banner list.
	 *
	 * @return array<int, array<string, string>>
	 */
	public function getPageBanners(string $name): array {
		$this->ensureSchema();

		$query = $this->db->query("SELECT `bi`.`title`, `bi`.`link`, `bi`.`image`, `bi`.`mobile_image`, `bi`.`video`, `bi`.`mobile_video` FROM `" . DB_PREFIX . "banner` `b` LEFT JOIN `" . DB_PREFIX . "banner_image` `bi` ON (`b`.`banner_id` = `bi`.`banner_id`) WHERE `b`.`name` = '" . $this->db->escape($name) . "' AND `b`.`status` = '1' AND `bi`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY `bi`.`sort_order` ASC, `bi`.`banner_image_id` ASC");

		$banners = [];

		foreach ($query->rows as $row) {
			$banner = $this->bannerImage($row);

			if ($banner) {
				$banners[] = $banner;
			}
		}

		return $banners;
	}

	/**
	 * Every enabled banner image for the homepage, skipping the sample catalog.
	 *
	 * @return array<int, array<string, string>>
	 */
	public function getAllPageBanners(): array {
		$this->ensureSchema();

		$query = $this->db->query("SELECT `b`.`name`, `bi`.`title`, `bi`.`link`, `bi`.`image`, `bi`.`mobile_image`, `bi`.`video`, `bi`.`mobile_video` FROM `" . DB_PREFIX . "banner` `b` LEFT JOIN `" . DB_PREFIX . "banner_image` `bi` ON (`b`.`banner_id` = `bi`.`banner_id`) WHERE `b`.`status` = '1' AND `bi`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY CASE WHEN `b`.`name` = 'Homepage' THEN 0 ELSE 1 END, `b`.`name` ASC, `bi`.`sort_order` ASC, `bi`.`banner_image_id` ASC");

		$banners = [];
		$seen = [];

		foreach ($query->rows as $row) {
			$image = html_entity_decode((string)$row['image'], ENT_QUOTES, 'UTF-8');

			if ($image === '' || str_starts_with($image, 'catalog/demo/') || isset($seen[$image])) {
				continue;
			}

			$banner = $this->bannerImage($row);

			if (!$banner) {
				continue;
			}

			$seen[$image] = true;
			$banner['title'] = (string)($row['title'] !== '' ? $row['title'] : $row['name']);
			$banners[] = $banner;
		}

		return $banners;
	}

	/**
	 * @param array<string, mixed> $row
	 *
	 * @return array<string, string>|null
	 */
	private function bannerImage(array $row): ?array {
		$image = html_entity_decode((string)$row['image'], ENT_QUOTES, 'UTF-8');
		$video = html_entity_decode((string)($row['video'] ?? ''), ENT_QUOTES, 'UTF-8');
		$mobile_video = html_entity_decode((string)($row['mobile_video'] ?? ''), ENT_QUOTES, 'UTF-8');
		$mobile = html_entity_decode((string)($row['mobile_image'] ?? ''), ENT_QUOTES, 'UTF-8');
		$image_is_video = $image !== '' && (bool)preg_match('/\.(mp4|webm|mov)(\?.*)?$/i', $image);

		if ($image_is_video && $video === '') {
			$video = $image;
			$image = '';
		}

		$video_url = $this->mediaUrl($video);
		$mobile_video_url = $this->mediaUrl($mobile_video);
		$image_url = $this->mediaUrl($image);
		$mobile_url = $this->mediaUrl($mobile);

		if ($video_url === '') {
			$video = '';
		}

		if ($mobile_video_url === '') {
			$mobile_video = '';
		}

		if ($image_url === '') {
			$image = '';
		}

		if ($mobile_url === '') {
			$mobile = '';
		}

		if ($image === '' && $video === '' && $mobile === '' && $mobile_video === '') {
			return null;
		}

		$poster_url = $image_url !== '' ? $image_url : $mobile_url;

		return [
			'title'        => (string)$row['title'],
			'link'         => (string)$row['link'],
			'image'        => $image_url !== '' ? $image_url : $mobile_url,
			'mobile'       => $mobile_url,
			'video'        => $video_url,
			'mobile_video' => $mobile_video_url,
			'poster'       => $poster_url
		];
	}

	/**
	 * Resolve a stored media path under image/ or the store root.
	 */
	private function mediaUrl(string $path): string {
		if ($path === '') {
			return '';
		}

		$root = rtrim((string)$this->config->get('config_url'), '/');

		if (is_file(DIR_IMAGE . $path)) {
			return $root . '/image/' . $path;
		}

		if (defined('DIR_OPENCART') && is_file(DIR_OPENCART . $path)) {
			return $root . '/' . ltrim($path, '/');
		}

		return '';
	}
}
