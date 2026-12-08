<?php
namespace Opencart\Catalog\Model\Account;

class Trade extends \Opencart\System\Engine\Model {
	private bool $schema_ready = false;

	public function ensureSchema(): void {
		if ($this->schema_ready) {
			return;
		}

		$column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "customer_trade` LIKE 'profile_complete'");

		if (!$column->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "customer_trade` ADD COLUMN `profile_complete` TINYINT(1) NOT NULL DEFAULT 0 AFTER `reference`");
			$this->db->query("UPDATE `" . DB_PREFIX . "customer_trade` SET `profile_complete` = 1 WHERE TRIM(`company`) <> ''");
		}

		$this->schema_ready = true;
	}

	public function getProfile(int $customer_id): array {
		$this->ensureSchema();

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "customer_trade` WHERE `customer_id` = '" . (int)$customer_id . "'");

		return $query->row;
	}

	public function isProfileComplete(int $customer_id = 0): bool {
		$this->ensureSchema();

		if (!$customer_id) {
			$customer_id = (int)$this->customer->getId();
		}

		if (!$customer_id) {
			return false;
		}

		$profile = $this->getProfile($customer_id);

		return !empty($profile) && (int)($profile['profile_complete'] ?? 0) === 1;
	}

	public function getRoleName(int $customer_group_id = 0): string {
		if (!$customer_group_id) {
			$customer_group_id = (int)$this->customer->getGroupId();
		}

		if (!$customer_group_id) {
			return '';
		}

		$group = $this->db->query("SELECT `name` FROM `" . DB_PREFIX . "customer_group_description` WHERE `customer_group_id` = '" . (int)$customer_group_id . "' AND `language_id` = '" . (int)$this->config->get('config_language_id') . "' LIMIT 1");

		return oc_strtolower((string)($group->row['name'] ?? ''));
	}

	public function hasTradeRole(): bool {
		if (!$this->customer->isLogged()) {
			return false;
		}

		return in_array($this->getRoleName(), ['trade', 'wholesale'], true);
	}

	public function canAccessCatalog(): bool {
		// Guests may only use the homepage; product/category/collection need a signed-in trade account.
		return $this->hasTradeRole();
	}

	/**
	 * Shared chrome for logged-in wholesale catalog / collection pages.
	 *
	 * @param array<int, array<string, mixed>> $cards
	 *
	 * @return array<string, mixed>
	 */
	public function getCatalogChrome(array $cards = []): array {
		$opening = 500.0;
		$cart_total = 0.0;

		if ($this->customer->isLogged() && $this->cart->hasProducts()) {
			foreach ($this->cart->getProducts() as $product) {
				$cart_total += (float)$product['total'];
			}
		}

		$remaining = max(0, $opening - $cart_total);

		$category_defs = [
			['label' => 'Lamp shades', 'key' => 'lamp'],
			['label' => 'Jewelry & keepsake boxes', 'key' => 'jewelry'],
			['label' => 'Picture frames', 'key' => 'frame'],
			['label' => 'Decorative trays', 'key' => 'tray'],
			['label' => 'Baskets & bins', 'key' => 'basket'],
			['label' => 'Desk trays', 'key' => 'desk tray'],
			['label' => 'Desk organizers', 'key' => 'organizer'],
			['label' => 'Tissue box covers', 'key' => 'tissue'],
			['label' => 'Table linens', 'key' => 'linen'],
			['label' => 'Throw pillows', 'key' => 'pillow'],
			['label' => 'Gift wrapping', 'key' => 'gift']
		];

		$craft_defs = ['Hand marbled', 'Block printed', 'Handmade paper', 'Embroidered', 'Natural dyed', 'Handwoven', 'Quilted', 'Handmade'];
		$color_defs = [
			['name' => 'Harbour Blue', 'bg' => '#2E4A6B'],
			['name' => 'Garnet Red', 'bg' => '#7A2E2A'],
			['name' => 'Celadon Green', 'bg' => '#3F5E4A'],
			['name' => 'Lilac', 'bg' => '#5B4A72'],
			['name' => 'Canary', 'bg' => '#D9B23A'],
			['name' => 'Moss Green', 'bg' => '#5E6B3A'],
			['name' => 'Ocean', 'bg' => '#2F6F7A'],
			['name' => 'Saffron', 'bg' => '#C98A2E'],
			['name' => 'Indigo', 'bg' => '#3D4F7A'],
			['name' => 'Ivory', 'bg' => '#F3EADF'],
			['name' => 'Natural', 'bg' => '#D9CBB2'],
			['name' => 'Black', 'bg' => '#2F3133'],
			['name' => 'White', 'bg' => '#F7F4EE']
		];
		$price_defs = [
			['label' => 'Under $10', 'max' => 10, 'min' => 0],
			['label' => '$10 – $25', 'max' => 25, 'min' => 10],
			['label' => '$25 and up', 'max' => 0, 'min' => 25]
		];

		$categories = [];
		$crafts = [];
		$colors = [];
		$prices = [];
		$has_ready = false;
		$has_made = false;

		foreach ($category_defs as $cat) {
			$count = 0;

			foreach ($cards as $card) {
				$hay = oc_strtolower((string)($card['name'] ?? '') . ' ' . (string)($card['category'] ?? '') . ' ' . (string)($card['collection'] ?? ''));

				if (str_contains($hay, $cat['key'])) {
					$count++;
				}
			}

			if ($count > 0) {
				$cat['count'] = $count;
				$categories[] = $cat;
			}
		}

		foreach ($craft_defs as $craft) {
			$key = oc_strtolower($craft);
			$count = 0;

			foreach ($cards as $card) {
				$craft_key = oc_strtolower((string)($card['craft_key'] ?? $card['craft'] ?? ''));
				$hay = oc_strtolower((string)($card['name'] ?? '') . ' ' . (string)($card['collection'] ?? ''));

				if ($craft_key === $key || str_contains($craft_key, $key) || str_contains($hay, $key)) {
					$count++;
				}
			}

			if ($count > 0) {
				$crafts[] = ['label' => $craft, 'key' => $key, 'count' => $count];
			}
		}

		foreach ($color_defs as $color) {
			$key = oc_strtolower($color['name']);
			$count = 0;

			foreach ($cards as $card) {
				$hay = oc_strtolower((string)($card['name'] ?? '') . ' ' . (string)($card['collection'] ?? ''));

				foreach (($card['swatches'] ?? []) as $swatch) {
					$hay .= ' ' . oc_strtolower((string)($swatch['name'] ?? ''));
				}

				if (str_contains($hay, $key)) {
					$count++;
				}
			}

			if ($count > 0) {
				$color['count'] = $count;
				$colors[] = $color;
			}
		}

		foreach ($price_defs as $band) {
			$count = 0;

			foreach ($cards as $card) {
				$price = (float)($card['wholesale_value'] ?? 0);

				if ($price <= 0) {
					continue;
				}

				$min = (float)$band['min'];
				$max = (float)$band['max'];

				if ($max > 0) {
					if ($price >= $min && $price < $max) {
						$count++;
					}
				} elseif ($price >= $min) {
					$count++;
				}
			}

			if ($count > 0) {
				$band['count'] = $count;
				$prices[] = $band;
			}
		}

		foreach ($cards as $card) {
			if (!empty($card['wait'])) {
				$has_made = true;
			} else {
				$has_ready = true;
			}
		}

		return [
			'order_minimum'     => $opening,
			'order_remaining'   => $remaining,
			'order_remaining_f' => '$' . number_format($remaining, $remaining == floor($remaining) ? 0 : 2),
			'order_minimum_f'   => '$' . number_format($opening, 0),
			'status_handmade'   => 'Every piece made by hand in Jaipur',
			'status_ready'      => 'Ready-stock ships in 3–5 days',
			'filter_categories' => $categories,
			'filter_crafts'     => $crafts,
			'filter_colors'     => $colors,
			'filter_prices'     => $prices,
			'filter_has_ready'  => $has_ready,
			'filter_has_made'   => $has_made
		];
	}

	public function needsBusinessProfile(): bool {
		if (!$this->customer->isLogged()) {
			return false;
		}

		if (!$this->hasTradeRole()) {
			return true;
		}

		return !$this->isProfileComplete((int)$this->customer->getId());
	}

	public function requiresCompletion(): bool {
		if (!$this->hasTradeRole()) {
			return false;
		}

		return !$this->isProfileComplete((int)$this->customer->getId());
	}

	public function addLeadProfile(int $customer_id): void {
		$this->ensureSchema();

		$this->db->query("REPLACE INTO `" . DB_PREFIX . "customer_trade` SET `customer_id` = '" . (int)$customer_id . "', `company` = '', `contact` = '', `gstin` = '', `pan` = '', `business_type` = '', `monthly_purchase` = '', `stores` = '', `website` = '', `billing_address` = '', `billing_city` = '', `billing_postcode` = '', `billing_country` = '', `billing_zone` = '', `shipping_same` = '1', `shipping_address` = '', `shipping_city` = '', `shipping_postcode` = '', `shipping_country` = '', `shipping_zone` = '', `trade_license` = '', `pan_document` = '', `cheque` = '', `reference` = '', `profile_complete` = '0'");
	}

	public function addProfile(int $customer_id, array $data): void {
		$this->ensureSchema();

		$complete = array_key_exists('profile_complete', $data) ? (int)$data['profile_complete'] : 1;

		$this->db->query("REPLACE INTO `" . DB_PREFIX . "customer_trade` SET `customer_id` = '" . (int)$customer_id . "', `company` = '" . $this->db->escape((string)$data['company']) . "', `contact` = '" . $this->db->escape((string)$data['contact']) . "', `gstin` = '" . $this->db->escape((string)$data['gstin']) . "', `pan` = '" . $this->db->escape((string)$data['pan']) . "', `business_type` = '" . $this->db->escape((string)$data['business_type']) . "', `monthly_purchase` = '" . $this->db->escape((string)$data['monthly_purchase']) . "', `stores` = '" . $this->db->escape((string)$data['stores']) . "', `website` = '" . $this->db->escape((string)$data['website']) . "', `billing_address` = '" . $this->db->escape((string)$data['billing_address']) . "', `billing_city` = '" . $this->db->escape((string)$data['billing_city']) . "', `billing_postcode` = '" . $this->db->escape((string)$data['billing_postcode']) . "', `billing_country` = '" . $this->db->escape((string)$data['billing_country']) . "', `billing_zone` = '" . $this->db->escape((string)$data['billing_zone']) . "', `shipping_same` = '" . (int)$data['shipping_same'] . "', `shipping_address` = '" . $this->db->escape((string)$data['shipping_address']) . "', `shipping_city` = '" . $this->db->escape((string)$data['shipping_city']) . "', `shipping_postcode` = '" . $this->db->escape((string)$data['shipping_postcode']) . "', `shipping_country` = '" . $this->db->escape((string)$data['shipping_country']) . "', `shipping_zone` = '" . $this->db->escape((string)$data['shipping_zone']) . "', `trade_license` = '" . $this->db->escape((string)$data['trade_license']) . "', `pan_document` = '" . $this->db->escape((string)$data['pan_document']) . "', `cheque` = '" . $this->db->escape((string)$data['cheque']) . "', `reference` = '" . $this->db->escape((string)$data['reference']) . "', `profile_complete` = '" . (int)$complete . "'");
	}
}
