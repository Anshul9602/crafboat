<?php
namespace Opencart\Catalog\Controller\Common;
/**
 * Class Home
 *
 * Can be called from $this->load->controller('common/home');
 *
 * @package Opencart\Catalog\Controller\Common
 */
class Home extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$description = $this->config->get('config_description');
		$language_id = $this->config->get('config_language_id');

		if (isset($description[$language_id])) {
			$this->document->setTitle($description[$language_id]['meta_title']);
			$this->document->setDescription($description[$language_id]['meta_description']);
			$this->document->setKeywords($description[$language_id]['meta_keyword']);
		}

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$language = $this->config->get('config_language');
		$data['shop'] = $this->url->link('product/category', 'language=' . $language . '&path=100');
		$data['arrivals'] = $this->url->link('product/category', 'language=' . $language . '&path=100_108');
		$this->load->model('design/banner');
		$data['banners'] = $this->model_design_banner->getPageBanners('Homepage');
		$hero = $data['banners'][0] ?? null;
		$data['hero'] = [
			'link'         => ($hero['link'] ?? '') !== '' ? $hero['link'] : $data['shop'],
			'video'        => (string)($hero['video'] ?? ''),
			'mobile_video' => (string)($hero['mobile_video'] ?? ''),
			'poster'       => (string)(($hero['poster'] ?? '') !== '' ? $hero['poster'] : ($hero['image'] ?? '')),
			'title'        => (string)($hero['title'] ?? 'Shop the current edit')
		];

		$data['categories'] = $this->homeCategories();
		$data['new_in'] = $this->homeCategoryCards(108, 8);
		$lab_id = $this->ensureLabCategory();
		$data['lab'] = $this->homeLabCards($lab_id, 4);
		$data['lab_link'] = $this->url->link('product/category', 'language=' . $language . '&path=100_' . $lab_id);
		$data['curated_stories'] = $this->homeCuratedStories();
		$data['collections_link'] = $this->url->link('product/collection', 'language=' . $language);
		$data['making'] = $this->homeMakingFilm($data['hero']);
		$data['stockist_notes'] = [
			[
				'quote' => '“Everything is so lovely! Quality is top notch.”',
				'meta'  => 'Lauren · Shreveport, Louisiana · via Faire, Aug 2026',
				'tilt'  => -1.2
			],
			[
				'quote' => '“All the products we ordered are beautiful! Very pleased with the quality.”',
				'meta'  => 'Lauren · Shreveport, Louisiana · via Faire, Aug 2026',
				'tilt'  => 0.8
			],
			[
				'quote' => '“Everything is so lovely! Quality is top notch.”',
				'meta'  => 'Lauren · Shreveport, Louisiana · via Faire, Aug 2026',
				'tilt'  => -0.6
			]
		];
		$data['faire_reviews'] = 'https://www.faire.com/';
		$data['how_wholesale'] = [
			[
				'num'   => '01',
				'title' => 'Create a wholesale account',
				'copy'  => 'Share a few details about your store to view wholesale pricing.',
				'image' => 'catalog/view/image/craftboat/how-01-account.png?v=howArt2'
			],
			[
				'num'   => '02',
				'title' => 'Opening order minimum $500',
				'copy'  => 'Reorder minimum $250. Pieces may be combined across categories and collections.',
				'image' => 'catalog/view/image/craftboat/how-02-order.png?v=howArt2'
			],
			[
				'num'   => '03',
				'title' => 'Secure payment',
				'copy'  => 'Visa, Mastercard and American Express, charged in US dollars at checkout.',
				'image' => 'catalog/view/image/craftboat/how-03-pay.png?v=howArt2'
			],
			[
				'num'   => '04',
				'title' => 'Lead time 3–12 days',
				'copy'  => 'Each piece shows its lead time on the product page, so you can plan your delivery.',
				'image' => 'catalog/view/image/craftboat/how-04-lead.png?v=howArt2'
			]
		];
		$data['logged'] = $this->customer->isLogged();
		$data['contact'] = $this->url->link('information/contact', 'language=' . $language);
		$data['register_login'] = $this->url->link('account/register', 'language=' . $language . '&account=login');
		$data['lead'] = $this->url->link('account/register.lead', 'language=' . $language);
		$data['lead_asset'] = 'image/catalog/craftboat/landing/';
		$data['show_register_popup'] = !$data['logged'];

		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('common/home', $data));
	}

	/**
	 * Shop-by-category tiles from Catalog > Categories (parent Shop / 100).
	 * Uses each category's admin image.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function homeCategories(): array {
		$language = $this->config->get('config_language');
		$shop_id = 100;
		$skip = [108, 109, 110, 111, 129]; // New Arrivals, Bestsellers, Ready to ship, Holiday 2026, Lab
		$fallback = 'catalog/view/image/craftboat/dept-home.png';

		$this->load->model('catalog/category');
		$this->load->model('tool/image');

		$tiles = [];

		foreach ($this->model_catalog_category->getCategories($shop_id) as $category) {
			$id = (int)$category['category_id'];

			if (in_array($id, $skip, true)) {
				continue;
			}

			$name = (string)$category['name'];

			if (stripos($name, 'lab') !== false) {
				continue;
			}

			$image = '';
			$path = html_entity_decode((string)($category['image'] ?? ''), ENT_QUOTES, 'UTF-8');

			if ($path !== '' && is_file(DIR_IMAGE . $path)) {
				$image = (string)$this->model_tool_image->resize($path, 640, 640);
			}

			if ($image === '') {
				$image = $fallback;
			}

			$tiles[] = [
				'name'  => $name,
				'image' => $image,
				'href'  => $this->url->link('product/category', 'language=' . $language . '&path=' . $shop_id . '_' . $id)
			];

			if (count($tiles) >= 8) {
				break;
			}
		}

		return $tiles;
	}

	/**
	 * Full-bleed making film strip (admin banner "Making" / "Film", else homepage hero video).
	 *
	 * @param array<string, mixed> $hero
	 *
	 * @return array<string, string>
	 */
	private function homeMakingFilm(array $hero): array {
		$local_video = 'catalog/view/image/homesecondvideo.mp4';
		$film = [
			'video'  => is_file(DIR_APPLICATION . 'view/image/homesecondvideo.mp4') ? $local_video : '',
			'poster' => 'catalog/view/image/craftboat/paper-mill.png'
		];

		foreach (['Making', 'Film', 'Craft Boat Film'] as $name) {
			$banners = $this->model_design_banner->getPageBanners($name);

			if (!$banners) {
				continue;
			}

			$row = $banners[0];
			$banner_video = (string)($row['video'] ?? '');
			$poster = (string)(($row['poster'] ?? '') !== '' ? $row['poster'] : ($row['image'] ?? ''));

			if ($banner_video !== '') {
				$film['video'] = $banner_video;
			}

			if ($poster !== '') {
				$film['poster'] = $poster;
			}

			break;
		}

		if ($film['video'] === '' && !empty($hero['video'])) {
			$film['video'] = (string)$hero['video'];

			if (!empty($hero['poster'])) {
				$film['poster'] = (string)$hero['poster'];
			}
		}

		return $film;
	}

	/**
	 * Featured colour edits for the Curated Collections band.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function homeCuratedStories(): array {
		$language = $this->config->get('config_language');
		$edits = [
			[
				'code'   => 'harbor-blue-new-lauch',
				'folder' => 'harbour-blue',
				'label'  => 'The current edit',
				'title'  => 'Harbour Blue',
				'blurb'  => 'Cool and calm, like a still morning by the sea.'
			],
			[
				'code'   => 'garnet-red-new-launch',
				'folder' => 'garnet-red',
				'label'  => 'Edit № 02',
				'title'  => 'Garnet Red',
				'blurb'  => 'Warm and celebratory, made for gathering in.'
			],
			[
				'code'   => 'celadon-green-new-lauch',
				'folder' => 'celadon-green',
				'label'  => 'Edit № 03',
				'title'  => 'Celadon Green',
				'blurb'  => 'Fresh and quiet, like a garden just after the rain.'
			]
		];

		$this->load->model('catalog/collection');
		$stories = [];

		foreach ($edits as $edit) {
			$collection = $this->model_catalog_collection->getCollectionByCode($edit['code']);
			$href = $collection
				? $this->url->link('product/collection', 'language=' . $language . '&collection=' . $edit['code'])
				: $this->url->link('product/search', 'language=' . $language . '&search=' . rawurlencode($edit['title']));

			$stories[] = [
				'label'  => $edit['label'],
				'title'  => $edit['title'],
				'folder' => $edit['folder'],
				'blurb'  => $edit['blurb'],
				'images' => $this->curatedStoryImages($edit['folder']),
				'href'   => $href
			];
		}

		return $stories;
	}

	/**
	 * Build collage images from image/cache/mercury/{folder}/ (and nested same-name folder).
	 *
	 * @return array<int, string>
	 */
	private function curatedStoryImages(string $folder): array {
		$folder = preg_replace('/[^a-z0-9\-]+/i', '', str_replace(' ', '-', oc_strtolower($folder))) ?? '';
		$picked = [];

		if ($folder === '') {
			return $picked;
		}

		$base = rtrim(DIR_IMAGE, '/\\') . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'mercury' . DIRECTORY_SEPARATOR . $folder;
		$candidates = [
			$base,
			$base . DIRECTORY_SEPARATOR . $folder
		];

		$files = [];

		foreach ($candidates as $dir) {
			if (!is_dir($dir)) {
				continue;
			}

			foreach (scandir($dir) ?: [] as $name) {
				if ($name === '.' || $name === '..') {
					continue;
				}

				$path = $dir . DIRECTORY_SEPARATOR . $name;

				if (!is_file($path)) {
					continue;
				}

				$ext = oc_strtolower(pathinfo($name, PATHINFO_EXTENSION));

				if (!in_array($ext, ['webp', 'png', 'jpg', 'jpeg', 'gif'], true)) {
					continue;
				}

				$files[] = $path;
			}

			if ($files) {
				break;
			}
		}

		natsort($files);
		$files = array_values($files);
		$root = rtrim(str_replace('\\', '/', DIR_IMAGE), '/');

		foreach ($files as $path) {
			if (count($picked) >= 6) {
				break;
			}

			$rel = ltrim(str_replace('\\', '/', substr($path, strlen($root))), '/');
			$picked[] = 'image/' . $rel;
		}

		return $picked;
	}

	/**
	 * Cache a transparent PNG cutout: edge-connected studio plate removed, product + soft shadow kept.
	 */
	private function mercuryCutout(string $image): string {
		$image = html_entity_decode($image, ENT_QUOTES, 'UTF-8');
		$fallback = 'image/' . $image;

		if ($image === '' || !is_file(DIR_IMAGE . $image)) {
			return $fallback;
		}

		$cache_dir = DIR_IMAGE . 'cache/mercury/';
		$cache_name = md5($image) . '.png';
		$cache_file = $cache_dir . $cache_name;
		$cache_url = 'image/cache/mercury/' . $cache_name;

		if (is_file($cache_file) && filemtime($cache_file) >= filemtime(DIR_IMAGE . $image)) {
			return $cache_url;
		}

		if (!is_dir($cache_dir) && !mkdir($cache_dir, 0755, true) && !is_dir($cache_dir)) {
			return $fallback;
		}

		$info = @getimagesize(DIR_IMAGE . $image);

		if ($info === false) {
			return $fallback;
		}

		$src = match ($info['mime'] ?? '') {
			'image/jpeg' => @imagecreatefromjpeg(DIR_IMAGE . $image),
			'image/png'  => @imagecreatefrompng(DIR_IMAGE . $image),
			'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp(DIR_IMAGE . $image) : false,
			default      => false
		};

		if (!$src) {
			return $fallback;
		}

		$sw = imagesx($src);
		$sh = imagesy($src);
		$max = 720;
		$scale = min(1, $max / max($sw, $sh));
		$w = max(1, (int)round($sw * $scale));
		$h = max(1, (int)round($sh * $scale));
		$dst = imagecreatetruecolor($w, $h);

		imagealphablending($dst, false);
		imagesavealpha($dst, true);
		imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $sw, $sh);
		imagedestroy($src);

		$corners = [
			imagecolorat($dst, 0, 0),
			imagecolorat($dst, $w - 1, 0),
			imagecolorat($dst, 0, $h - 1),
			imagecolorat($dst, $w - 1, $h - 1)
		];
		$br = $bg = $bb = 0;

		foreach ($corners as $c) {
			$br += ($c >> 16) & 0xFF;
			$bg += ($c >> 8) & 0xFF;
			$bb += $c & 0xFF;
		}

		$br = (int)round($br / 4);
		$bg = (int)round($bg / 4);
		$bb = (int)round($bb / 4);
		$threshold = 30;
		$visited = array_fill(0, $w * $h, false);
		$queue = [];

		$isPlate = static function (int $rgb) use ($br, $bg, $bb, $threshold): bool {
			$r = ($rgb >> 16) & 0xFF;
			$g = ($rgb >> 8) & 0xFF;
			$b = $rgb & 0xFF;

			return (abs($r - $br) + abs($g - $bg) + abs($b - $bb)) <= $threshold * 3;
		};

		$enqueue = static function (int $x, int $y) use (&$queue, &$visited, $w, $h, $dst, $isPlate): void {
			if ($x < 0 || $y < 0 || $x >= $w || $y >= $h) {
				return;
			}

			$i = $y * $w + $x;

			if ($visited[$i]) {
				return;
			}

			$visited[$i] = true;

			if ($isPlate(imagecolorat($dst, $x, $y))) {
				$queue[] = [$x, $y];
			}
		};

		for ($x = 0; $x < $w; $x++) {
			$enqueue($x, 0);
			$enqueue($x, $h - 1);
		}

		for ($y = 0; $y < $h; $y++) {
			$enqueue(0, $y);
			$enqueue($w - 1, $y);
		}

		$transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);

		while ($queue) {
			[$x, $y] = array_pop($queue);
			imagesetpixel($dst, $x, $y, $transparent);
			$enqueue($x + 1, $y);
			$enqueue($x - 1, $y);
			$enqueue($x, $y + 1);
			$enqueue($x, $y - 1);
		}

		imagepng($dst, $cache_file, 6);
		imagedestroy($dst);

		return is_file($cache_file) ? $cache_url : $fallback;
	}

	/**
	 * Ensure a Craft Boat Lab category exists under Shop for admin product assignment.
	 */
	private function ensureLabCategory(): int {
		$find = $this->db->query("SELECT `c`.`category_id` FROM `" . DB_PREFIX . "category` `c` LEFT JOIN `" . DB_PREFIX . "category_description` `cd` ON (`c`.`category_id` = `cd`.`category_id`) WHERE `cd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND (LCASE(`cd`.`name`) = 'craft boat lab' OR LCASE(`cd`.`name`) = 'lab') LIMIT 1");

		if ($find->num_rows) {
			return (int)$find->row['category_id'];
		}

		$this->db->query("INSERT INTO `" . DB_PREFIX . "category` SET `image` = '', `parent_id` = '100', `sort_order` = '50', `status` = '1'");
		$category_id = (int)$this->db->getLastId();

		$languages = $this->db->query("SELECT `language_id` FROM `" . DB_PREFIX . "language`");

		foreach ($languages->rows as $language) {
			$this->db->query("INSERT INTO `" . DB_PREFIX . "category_description` SET `category_id` = '" . $category_id . "', `language_id` = '" . (int)$language['language_id'] . "', `name` = 'Craft Boat Lab', `description` = '', `meta_title` = 'Craft Boat Lab', `meta_description` = '', `meta_keyword` = ''");
		}

		$this->db->query("INSERT INTO `" . DB_PREFIX . "category_to_store` SET `category_id` = '" . $category_id . "', `store_id` = '0'");
		$this->db->query("INSERT INTO `" . DB_PREFIX . "category_path` SET `category_id` = '" . $category_id . "', `path_id` = '100', `level` = '0'");
		$this->db->query("INSERT INTO `" . DB_PREFIX . "category_path` SET `category_id` = '" . $category_id . "', `path_id` = '" . $category_id . "', `level` = '1'");

		return $category_id;
	}

	/**
	 * Lab band: four curated real-catalog pieces (not the tiny placeholder lab JPGs).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function homeLabCards(int $category_id, int $limit): array {
		$slots = [
			[
				'note'     => 'marbling on a moulded paper form ~',
				'title'    => 'Marbled Scalloped Bowl',
				'patterns' => ['%scalloped%tray%', '%scalloped%bowl%', '%round desk tray%', '%desk tray%']
			],
			[
				'note'     => 'our paper marbling, tried on cotton ~',
				'title'    => 'Marbled Cotton Pouch',
				'patterns' => ['%jewellery pouch%', '%jewelry pouch%', '%quilted pouch%', '%pouch%']
			],
			[
				'note'     => 'a new stitch, worked entirely by hand ~',
				'title'    => 'Embroidered Linen Cushion',
				'patterns' => ['%cushion cover%', '%cushion%', '%embroider%']
			],
			[
				'note'     => 'a new marbling colourway ~',
				'title'    => 'Marbled Journal',
				'patterns' => ['%gilded%journal%', '%exposed bound journal%', '%marbled%journal%', '%journal%']
			]
		];

		$slots = array_slice($slots, 0, max(1, $limit));
		$used = [];
		$cards = [];
		$index = 1;

		foreach ($slots as $slot) {
			$row = $this->findLabCatalogProduct($slot['patterns'], $used);

			if (!$row) {
				continue;
			}

			$used[(int)$row['product_id']] = true;

			$cards[] = [
				'product_id' => (int)$row['product_id'],
				'name'       => $this->labDisplayName((string)$row['name'], (string)$slot['title']),
				'image'      => $this->homeProductThumb((string)$row['image'], 'image/' . $row['image']),
				'href'       => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . (int)$row['product_id']),
				'lab_no'     => 'LAB № ' . str_pad((string)$index, 2, '0', STR_PAD_LEFT),
				'note'       => (string)$slot['note']
			];
			$index++;
		}

		// Last resort: anything assigned to the Lab category with a non-placeholder image.
		if (count($cards) < $limit) {
			$query = $this->db->query("SELECT `p`.`product_id`, `p`.`image`, `pd`.`name`, `pd`.`meta_description`, `pd`.`description` FROM `" . DB_PREFIX . "product_to_category` `p2c` LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `p2c`.`product_id`) LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`) WHERE `p2c`.`category_id` = '" . (int)$category_id . "' AND `p`.`status` = '1' AND `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `p`.`image` <> '' AND `p`.`image` NOT LIKE 'catalog/craftboat/lab/%' ORDER BY `p`.`sort_order` ASC, `p`.`product_id` DESC LIMIT 12");

			foreach ($query->rows as $row) {
				if (isset($used[(int)$row['product_id']])) {
					continue;
				}

				$used[(int)$row['product_id']] = true;
				$cards[] = [
					'product_id' => (int)$row['product_id'],
					'name'       => $this->labDisplayName((string)$row['name'], (string)$row['name']),
					'image'      => $this->homeProductThumb((string)$row['image'], 'image/' . $row['image']),
					'href'       => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . (int)$row['product_id']),
					'lab_no'     => 'LAB № ' . str_pad((string)(count($cards) + 1), 2, '0', STR_PAD_LEFT),
					'note'       => $this->labNote((string)($row['meta_description'] ?? ''), (string)($row['description'] ?? ''), 'an exploration from the sampling room ~')
				];

				if (count($cards) >= $limit) {
					break;
				}
			}
		}

		return $cards;
	}

	/**
	 * @param array<int, string>   $patterns
	 * @param array<int, bool>     $used
	 *
	 * @return array<string, mixed>|null
	 */
	private function findLabCatalogProduct(array $patterns, array $used): ?array {
		foreach ($patterns as $pattern) {
			$query = $this->db->query("SELECT `p`.`product_id`, `p`.`image`, `pd`.`name`, `pd`.`meta_description`, `pd`.`description` FROM `" . DB_PREFIX . "product` `p` LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`) WHERE `p`.`status` = '1' AND `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `p`.`image` <> '' AND `p`.`image` NOT LIKE 'catalog/craftboat/lab/%' AND LCASE(`pd`.`name`) LIKE '" . $this->db->escape(oc_strtolower($pattern)) . "' ORDER BY CASE WHEN `p`.`image` LIKE 'catalog/faire/%' THEN 0 ELSE 1 END, `p`.`date_available` DESC, `p`.`product_id` DESC LIMIT 20");

			foreach ($query->rows as $row) {
				$id = (int)$row['product_id'];

				if (isset($used[$id])) {
					continue;
				}

				$path = DIR_IMAGE . str_replace(['\\', "\0"], '', (string)$row['image']);

				if (!is_file($path) || filesize($path) < 40000) {
					continue;
				}

				return $row;
			}
		}

		return null;
	}

	private function labDisplayName(string $name, string $fallback): string {
		$display = trim((string)preg_replace('/^\s*new\s+/i', '', $name));
		$display = preg_replace('/\s+/', ' ', $display) ?? $display;

		// Prefer a short shopper-facing title: text before colourway / variant dash.
		if (preg_match('/^(.+?)\s*[-–]\s*(.+)$/u', $display, $match)) {
			$left = trim($match[1]);
			$right = trim($match[2]);

			// Keep left when it already names the object; otherwise use curated fallback title.
			if (oc_strlen($left) >= 12 && oc_strlen($left) <= 48) {
				$display = $left;
			} elseif ($fallback !== '') {
				$display = $fallback;
			}
		} elseif ($fallback !== '' && oc_strlen($display) > 48) {
			$display = $fallback;
		}

		$display = ucwords(oc_strtolower($display));
		$display = str_replace([' Of ', ' And ', ' The '], [' of ', ' and ', ' the '], $display);

		return $display !== '' ? $display : $fallback;
	}

	private function labNote(string $meta, string $description, string $fallback): string {
		$note = trim(strip_tags(html_entity_decode($meta !== '' ? $meta : $description, ENT_QUOTES, 'UTF-8')));
		$note = preg_replace('/\s+/', ' ', $note) ?? '';
		$note = oc_substr($note, 0, 72);

		if ($note === '' || oc_strlen($note) < 12) {
			return $fallback;
		}

		if (!str_ends_with($note, '~')) {
			$note .= ' ~';
		}

		return $note;
	}

	/**
	 * Products from a store category (e.g. New Arrivals = 108).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function homeCategoryCards(int $category_id, int $limit): array {
		// Pull a wider pool so we can diversify colourways / silhouettes like the mock.
		$pool = max($limit * 8, 40);
		$query = $this->db->query("SELECT `p`.`product_id`, `p`.`model`, `p`.`image`, `p`.`location`, `pd`.`name`, `pd`.`tag`, `pd`.`meta_keyword` FROM `" . DB_PREFIX . "product_to_category` `p2c` LEFT JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `p2c`.`product_id`) LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`) WHERE `p2c`.`category_id` = '" . (int)$category_id . "' AND `p`.`status` = '1' AND `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY `p`.`date_available` DESC, `p`.`sort_order` ASC, `p`.`product_id` DESC LIMIT " . (int)$pool);

		if (!$query->num_rows) {
			$query = $this->db->query("SELECT `p`.`product_id`, `p`.`model`, `p`.`image`, `p`.`location`, `pd`.`name`, `pd`.`tag`, `pd`.`meta_keyword` FROM `" . DB_PREFIX . "product` `p` LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`) WHERE `p`.`status` = '1' AND `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND (FIND_IN_SET('new', IFNULL(`pd`.`tag`, '')) OR LCASE(`pd`.`name`) LIKE 'new %') ORDER BY `p`.`date_available` DESC, `p`.`product_id` DESC LIMIT " . (int)$pool);
		}

		$cards = $this->mapHomeCards($query->rows);
		$picked = [];
		$used_keys = [];

		foreach ($cards as $card) {
			$card = $this->enrichNewInCard($card);
			$key = $this->newInDiversityKey($card);

			if (isset($used_keys[$key])) {
				continue;
			}

			$used_keys[$key] = true;
			$picked[] = $card;

			if (count($picked) >= $limit) {
				break;
			}
		}

		// Fill remaining slots if diversity filter was too strict.
		if (count($picked) < $limit) {
			foreach ($cards as $card) {
				$card = $this->enrichNewInCard($card);
				$exists = false;

				foreach ($picked as $row) {
					if ((int)$row['product_id'] === (int)$card['product_id']) {
						$exists = true;
						break;
					}
				}

				if ($exists) {
					continue;
				}

				$picked[] = $card;

				if (count($picked) >= $limit) {
					break;
				}
			}
		}

		return $picked;
	}

	/**
	 * @param array<string, mixed> $card
	 */
	private function newInDiversityKey(array $card): string {
		$base = oc_strtolower((string)($card['display_name'] ?? $card['name'] ?? ''));
		$base = preg_replace('/\b(small|large|set of \d+|set)\b/i', '', $base) ?? $base;
		$base = preg_replace('/[^a-z0-9]+/', ' ', $base) ?? $base;
		$parts = preg_split('/\s+/', trim($base)) ?: [];
		$parts = array_slice($parts, 0, 4);

		return implode(' ', $parts) ?: (string)($card['product_id'] ?? uniqid('p', true));
	}

	/**
	 * @param array<string, mixed> $card
	 *
	 * @return array<string, mixed>
	 */
	private function enrichNewInCard(array $card): array {
		$row_tags = [];

		if (!empty($card['product_id'])) {
			$tag_query = $this->db->query("SELECT `tag` FROM `" . DB_PREFIX . "product_description` WHERE `product_id` = '" . (int)$card['product_id'] . "' AND `language_id` = '" . (int)$this->config->get('config_language_id') . "' LIMIT 1");
			$row_tags = array_map('strtolower', array_map('trim', explode(',', (string)($tag_query->row['tag'] ?? ''))));
		}

		// New In grid always reads as fresh stock; keep badge language aligned to the mock.
		$label = 'NEW';

		if (in_array('bestseller', $row_tags, true) || ($card['badge'] ?? '') === 'bestseller') {
			$label = 'BESTSELLER';
		}

		$name = (string)$card['name'];
		$display = trim((string)preg_replace('/^\s*new\s+/i', '', $name));
		$display = preg_replace('/\s+/', ' ', $display) ?? $display;
		$display = ucwords(oc_strtolower($display));
		// Keep short connectors tidy after title-case.
		$display = str_replace([' Of ', ' And ', ' The '], [' of ', ' and ', ' the '], $display);

		$craft = 'Handmade';

		if (preg_match('/\b(hand marbled|block printed|handmade paper|natural dyed|embroidered|handwoven|quilted)\b/i', $name, $match)) {
			$craft = ucwords(strtolower($match[1]));
		} elseif (!empty($card['collection'])) {
			$craft = trim((string)preg_replace('/\s*[-–]\s*new\s+launch.*$/i', '', (string)$card['collection'])) ?: (string)$card['collection'];
			$craft = ucwords(oc_strtolower($craft));
		}

		$swatches = $this->productColorSwatches((int)$card['product_id'], (string)$card['collection'], (string)$card['name']);
		$shown = array_slice($swatches, 0, 3);
		$extra = max(0, count($swatches) - count($shown));

		$card['tag_label'] = $label;
		$card['display_name'] = $display !== '' ? $display : $name;
		$card['craft'] = $craft;
		$card['swatches'] = $shown;
		$card['swatch_more'] = $extra > 0 ? '+' . $extra : '';
		$card['thumb'] = $this->homeProductThumb((string)($card['image_raw'] ?? ''), (string)($card['image'] ?? ''));

		return $card;
	}

	private function homeProductThumb(string $image_raw, string $fallback): string {
		$path = $image_raw !== '' ? $image_raw : ltrim(preg_replace('#^image/#', '', $fallback) ?? $fallback, '/');

		if ($path === '') {
			$path = 'placeholder.png';
		}

		$this->load->model('tool/image');

		$thumb = $this->model_tool_image->resize(html_entity_decode($path, ENT_QUOTES, 'UTF-8'), 640, 640);

		return $thumb ?: ($fallback !== '' ? $fallback : 'image/' . $path);
	}

	/**
	 * @return array<int, array{name: string, bg: string}>
	 */
	private function productColorSwatches(int $product_id, string $location, string $name): array {
		$palette = [
			'harbour blue'  => '#2E4A6B',
			'harbor blue'   => '#2E4A6B',
			'garnet red'    => '#7A2E2A',
			'celadon green' => '#3F5E4A',
			'lilac'         => '#5B4A72',
			'canary'        => '#D9B23A',
			'moss green'    => '#5E6B3A',
			'ocean'         => '#2F6F7A',
			'mint'          => '#8FB8A0',
			'saffron'       => '#C98A2E',
			'indigo'        => '#3D4F7A',
			'ivory'         => '#F3EADF',
			'natural'       => '#D9CBB2',
			'black'         => '#2F3133',
			'white'         => '#F7F4EE'
		];

		$found = [];
		$hay = oc_strtolower($location . ' ' . $name);

		foreach ($palette as $label => $hex) {
			if (str_contains($hay, $label)) {
				$found[$label] = ['name' => ucwords($label), 'bg' => $hex];
			}
		}

		// Prefer colourways from the same silhouette / family name.
		$family = trim((string)preg_replace('/\b(harbour blue|harbor blue|garnet red|celadon green|lilac|canary|moss green|ocean|mint|saffron|indigo|ivory|natural|black|white|new)\b/i', '', $name));
		$family = trim((string)preg_replace('/\s*[-–|].*$/', '', $family));
		$family = oc_strtolower(preg_replace('/[^a-z0-9 ]+/i', ' ', $family) ?? $family);
		$tokens = array_values(array_filter(preg_split('/\s+/', $family) ?: [], static fn(string $t): bool => strlen($t) > 3));
		$tokens = array_slice($tokens, 0, 3);

		$where = "`p`.`status` = '1' AND `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `p`.`product_id` <> '" . (int)$product_id . "'";

		if ($tokens) {
			foreach ($tokens as $token) {
				$where .= " AND LCASE(`pd`.`name`) LIKE '%" . $this->db->escape($token) . "%'";
			}
		}

		$related = $this->db->query("SELECT DISTINCT `p`.`location`, `pd`.`name` FROM `" . DB_PREFIX . "product` `p` LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`p`.`product_id` = `pd`.`product_id`) WHERE " . $where . " LIMIT 50");

		foreach ($related->rows as $row) {
			$related_hay = oc_strtolower((string)$row['location'] . ' ' . (string)$row['name']);

			foreach ($palette as $label => $hex) {
				if (isset($found[$label])) {
					continue;
				}

				if (str_contains($related_hay, $label)) {
					$found[$label] = ['name' => ucwords($label), 'bg' => $hex];
				}
			}
		}

		return array_values($found);
	}

	/**
	 * @param array<int, array<string, mixed>> $rows
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function mapHomeCards(array $rows, bool $force_ready = false): array {
		$cards = [];

		foreach ($rows as $row) {
			$tags = array_map('trim', explode(',', (string)$row['tag']));
			$made = !$force_ready && in_array('made', $tags, true);

			$cards[] = [
				'product_id' => $row['product_id'],
				'name'       => $row['name'],
				'sku'        => $row['model'],
				'category'   => $row['meta_keyword'],
				'collection' => $row['location'],
				'image_raw'  => (string)$row['image'],
				'image'      => 'image/' . $row['image'],
				'href'       => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $row['product_id']),
				'badge'      => in_array('new', $tags, true) ? 'new' : (in_array('bestseller', $tags, true) ? 'bestseller' : 'ready'),
				'ship'       => $made ? 'Made to order - Ships in 10-12 days' : 'Ready to ship - Dispatches in 3-5 days',
				'wait'       => $made
			];
		}

		$this->load->model('catalog/product');

		return $this->model_catalog_product->withRolePrices($cards);
	}
}
