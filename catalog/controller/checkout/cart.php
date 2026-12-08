<?php
namespace Opencart\Catalog\Controller\Checkout;
/**
 * Class Cart
 *
 * Can be loaded using $this->load->controller('checkout/cart');
 *
 * @package Opencart\Catalog\Controller\Checkout
 */
class Cart extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('checkout/cart');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'))
		];

		$data['list'] = $this->load->controller('checkout/cart.getList');

		$data['language'] = $this->config->get('config_language');

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('checkout/cart', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('checkout/cart');

		$this->response->setOutput($this->getList());
	}

	/**
	 * Drawer
	 *
	 * @return void
	 */
	public function drawer(): void {
		$this->load->language('checkout/cart');

		$this->response->setOutput($this->getList(true));
	}

	/**
	 * Get List
	 *
	 * @return string
	 */
	public function getList(bool $drawer = false): string {
		$this->cart->applyMinimum();

		if (isset($this->session->data['error'])) {
			$data['error_warning'] = $this->session->data['error'];

			unset($this->session->data['error']);
		} else {
			$data['error_warning'] = '';
		}

		if (!$this->cart->hasStock() && (!$this->config->get('config_stock_checkout') || $this->config->get('config_stock_warning'))) {
			$data['error_stock'] = $this->language->get('error_stock');
		} else {
			$data['error_stock'] = '';
		}

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];

			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

		if ($this->config->get('config_customer_price') && !$this->customer->isLogged()) {
			$data['attention'] = sprintf($this->language->get('text_login'), $this->url->link('account/login', 'language=' . $this->config->get('config_language')), $this->url->link('common/home', 'language=' . $this->config->get('config_language') . '&hello=1'));
		} else {
			$data['attention'] = '';
		}

		if ($this->config->get('config_cart_weight')) {
			$data['weight'] = $this->weight->format($this->cart->getWeight(), $this->config->get('config_weight_class_id'), $this->language->get('decimal_point'), $this->language->get('thousand_point'));
		} else {
			$data['weight'] = '';
		}

		$data['edit'] = $this->url->link('checkout/cart.edit', 'language=' . $this->config->get('config_language'));

		// Display prices
		if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
			$price_status = true;
		} else {
			$price_status = false;
		}

		// Image
		$this->load->model('tool/image');

		// Upload
		$this->load->model('tool/upload');

		// Cart
		$data['products'] = [];

		$this->load->model('checkout/cart');

		$products = $this->model_checkout_cart->getProducts();

		foreach ($products as $product) {
			if ($product['option']) {
				foreach ($product['option'] as $key => $option) {
					if ($option['type'] != 'file') {
						$value = $option['value'];
					} else {
						$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);

						if ($upload_info) {
							$value = $upload_info['name'];
						} else {
							$value = '';
						}
					}

					$product['option'][$key]['value'] = (oc_strlen($value) > 20 ? oc_substr($value, 0, 20) . '..' : $value);
				}
			}

			$subscription = '';

			if ($product['subscription'] && $price_status) {
				if ($product['subscription']['trial_status']) {
					$subscription .= sprintf($this->language->get('text_subscription_trial'), $product['subscription']['trial_price_text'], $product['subscription']['trial_cycle'], $product['subscription']['trial_frequency'], $product['subscription']['trial_duration']);
				}

				if ($product['subscription']['duration']) {
					$subscription .= sprintf($this->language->get('text_subscription_duration'), $product['subscription']['price_text'], $product['subscription']['cycle'], $product['subscription']['frequency'], $product['subscription']['duration']);
				} else {
					$subscription .= sprintf($this->language->get('text_subscription_cancel'), $product['subscription']['price_text'], $product['subscription']['cycle'], $product['subscription']['frequency']);
				}
			}

			$tags = array_map('trim', explode(',', (string)($product['tag'] ?? '')));
			$made = in_array('made', $tags, true);
			$option_bits = [];

			foreach ($product['option'] as $option) {
				$value = trim((string)($option['value'] ?? ''));

				if ($value !== '') {
					$option_bits[] = $value;
				}
			}

			$ship_bit = $made ? 'made to order, ships in 10–12 days' : 'ready to ship';
			$meta_bits = array_filter(array_merge($option_bits, [$ship_bit]));

			$data['products'][] = [
				'thumb'        => $this->model_tool_image->resize($product['image'] ?: 'catalog/craftboat/p1.png', 160, 160),
				'subscription' => $subscription,
				'stock'        => $product['stock_status'] ? true : !(!$this->config->get('config_stock_checkout') || $this->config->get('config_stock_warning')),
				'pack'         => max(1, (int)$product['minimum']),
				'short'        => !$product['minimum_status'],
				'price'        => $price_status ? $product['price_text'] : '',
				'total'        => $price_status ? $product['total_text'] : '',
				'meta'         => implode(' · ', $meta_bits),
				'wait'         => $made,
				'href'         => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product['product_id']),
				'remove'       => $this->url->link('checkout/cart.remove', 'language=' . $this->config->get('config_language') . '&key=' . $product['cart_id'])
			] + $product;
		}

		$data['totals'] = [];

		$totals = [];
		$taxes = $this->cart->getTaxes();
		$total = 0;

		// Display prices
		if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
			($this->model_checkout_cart->getTotals)($totals, $taxes, $total);

			foreach ($totals as $result) {
				$data['totals'][] = ['text' => $price_status ? $this->currency->format($result['value'], $this->session->data['currency']) : ''] + $result;
			}
		}

		$data['modules'] = [];

		// Extensions
		$this->load->model('setting/extension');

		$extensions = $this->model_setting_extension->getExtensionsByType('total');

		foreach ($extensions as $extension) {
			$result = $this->load->controller('extension/' . $extension['extension'] . '/checkout/' . $extension['code']);

			if (!$result instanceof \Exception) {
				$data['modules'][] = $result;
			}
		}

		$lang = 'language=' . $this->config->get('config_language');

		$data['continue'] = $this->url->link('common/home', $lang);
		$data['cart'] = $this->url->link('checkout/cart', $lang);
		$data['checkout'] = $this->url->link('checkout/checkout', $lang);

		$data['register'] = $this->url->link('common/home', $lang . '&hello=1');
		$data['login'] = $this->url->link('account/login', $lang);
		$data['contact'] = $this->url->link('information/contact', $lang);
		$data['ready'] = $this->url->link('product/category', $lang . '&path=100&availability=ready');
		$data['favourites'] = $this->url->link('product/search', $lang . '&tag=bestseller');
		$data['assortment'] = $this->url->link('product/category', $lang . '&path=100');
		$data['unit_count'] = 0;

		foreach ($data['products'] as $product) {
			$data['unit_count'] += (int)$product['quantity'];
		}

		$data['item_count'] = count($data['products']);
		$data['shop'] = $this->url->link('product/category', $lang . '&path=100');
		$data['cart_add'] = $this->url->link('checkout/cart.add', $lang);
		$data['suggestions'] = [];

		if (!$data['weight']) {
			$data['weight'] = $this->weight->format($this->cart->getWeight(), $this->config->get('config_weight_class_id'), $this->language->get('decimal_point'), $this->language->get('thousand_point'));
		}

		if (!$drawer) {
			$this->load->model('catalog/product');
			$skip = array_map('intval', array_column($data['products'], 'product_id'));
			$sql = "SELECT `p`.`product_id` FROM `" . DB_PREFIX . "product` `p` LEFT JOIN `" . DB_PREFIX . "product_to_store` `p2s` ON (`p`.`product_id` = `p2s`.`product_id`) WHERE `p`.`status` = '1' AND `p`.`date_available` <= NOW() AND `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "'";

			if ($skip) {
				$sql .= " AND `p`.`product_id` NOT IN (" . implode(',', $skip) . ")";
			}

			$sql .= " ORDER BY `p`.`sort_order` ASC, `p`.`product_id` ASC LIMIT 4";
			$suggest = $this->db->query($sql);

			foreach ($suggest->rows as $row) {
				$info = $this->model_catalog_product->getProduct((int)$row['product_id']);

				if (!$info) {
					continue;
				}

				$tags = array_map('trim', explode(',', (string)($info['tag'] ?? '')));
				$made = in_array('made', $tags, true);
				$image = (string)($info['image'] ?? '');
				$data['suggestions'][] = [
					'product_id' => (int)$info['product_id'],
					'name'       => $info['name'],
					'sku'        => $info['model'],
					'category'   => (string)($info['meta_keyword'] ?? ''),
					'collection' => (string)($info['location'] ?? ''),
					'image'      => 'image/' . ($image !== '' ? $image : 'catalog/craftboat/p1.png'),
					'href'       => $this->url->link('product/product', $lang . '&product_id=' . (int)$info['product_id']),
					'badge'      => in_array('new', $tags, true) ? 'new' : (in_array('bestseller', $tags, true) ? 'bestseller' : 'ready'),
					'ship'       => $made ? 'Made to order - Ships in 10-12 days' : 'Ready to ship - Dispatches in 3-5 days',
					'wait'       => $made
				];
			}

			$data['suggestions'] = $this->model_catalog_product->withRolePrices($data['suggestions']);
		}

		$data['logged'] = $this->customer->isLogged();
		$data['priced'] = $this->canBuy();
		$data['can_buy'] = $data['priced'];
		$data['login'] = $this->url->link('account/login', $lang);
		$data['register'] = $this->url->link('common/home', $lang . '&hello=1');
		$data['home'] = $this->url->link('common/home', $lang);

		$order_minimum = 500.0;
		$data['order_minimum'] = $order_minimum;
		$data['order_minimum_f'] = $this->currency->format($order_minimum, $this->session->data['currency']);
		$data['order_remaining'] = max(0, $order_minimum - (float)$total);
		$data['order_remaining_f'] = $this->currency->format($data['order_remaining'], $this->session->data['currency']);
		$data['draft_total'] = $data['priced'] ? $this->currency->format((float)$total, $this->session->data['currency']) : '';
		$data['progress'] = min(100, (int)round(((float)$total / $order_minimum) * 100));
		$data['minimum_met'] = (float)$total >= $order_minimum;
		$data['studio_note'] = (string)($this->session->data['comment'] ?? '');

		$data['items_total'] = '';
		$data['shipping_total'] = '';
		$data['grand_total'] = '';

		foreach ($data['totals'] as $row) {
			$code = (string)($row['code'] ?? '');

			if ($code === 'sub_total') {
				$data['items_total'] = (string)$row['text'];
			} elseif ($code === 'shipping') {
				$data['shipping_total'] = (string)$row['text'];
			} elseif ($code === 'total') {
				$data['grand_total'] = (string)$row['text'];
			}
		}

		if ($data['grand_total'] === '' && $data['totals']) {
			$last = $data['totals'][array_key_last($data['totals'])];
			$data['grand_total'] = (string)($last['text'] ?? '');
		}

		if ($data['items_total'] === '' && $data['draft_total'] !== '') {
			$data['items_total'] = $data['draft_total'];
		}

		if ($data['shipping_total'] === '') {
			$data['shipping_total'] = 'Calculated at checkout';
		}

		$ship_to = '';

		if (!empty($this->session->data['shipping_address'])) {
			$addr = $this->session->data['shipping_address'];
			$city = trim((string)($addr['city'] ?? ''));
			$zone = trim((string)($addr['zone_code'] ?? $addr['zone'] ?? ''));
			$ship_to = trim($city . ($city && $zone ? ', ' : '') . $zone);
		}

		if ($ship_to === '' && $this->customer->isLogged()) {
			$this->load->model('account/trade');
			$profile = $this->model_account_trade->getProfile((int)$this->customer->getId());
			$city = trim((string)($profile['shipping_city'] ?? ''));
			$zone = trim((string)($profile['shipping_zone'] ?? ''));

			if ($city === '') {
				$city = trim((string)($profile['billing_city'] ?? ''));
				$zone = trim((string)($profile['billing_zone'] ?? ''));
			}

			$ship_to = trim($city . ($city && $zone ? ', ' : '') . $zone);
		}

		$data['shipping_to'] = $ship_to !== '' ? $ship_to : 'your address';

		return $this->load->view($drawer ? 'checkout/cart_drawer' : 'checkout/cart_list', $data);
	}

	/**
	 * Add
	 *
	 * @return void
	 */
	public function add(): void {
		$this->load->language('checkout/cart');

		$json = [];

		if (!$this->canBuy()) {
			$json['error']['warning'] = 'Please sign in with an approved Trade or Wholesale account to add products to your cart.';
			$json['redirect'] = $this->url->link('account/login', 'language=' . $this->config->get('config_language'), true);

			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if (isset($this->request->post['product_id'])) {
			$product_id = (int)$this->request->post['product_id'];
		} else {
			$product_id = 0;
		}

		if (isset($this->request->post['quantity'])) {
			$quantity = (int)$this->request->post['quantity'];
		} else {
			$quantity = 1;
		}

		if (isset($this->request->post['option'])) {
			$option = array_filter((array)$this->request->post['option']);
		} else {
			$option = [];
		}

		if (isset($this->request->post['subscription_plan_id'])) {
			$subscription_plan_id = (int)$this->request->post['subscription_plan_id'];
		} else {
			$subscription_plan_id = 0;
		}

		// Product
		$this->load->model('catalog/product');

		$product_info = $this->model_catalog_product->getProduct($product_id);

		if ($product_info) {
			// If variant get master product
			if ($product_info['master_id']) {
				$product_id = $product_info['master_id'];
			}

			// Only use values in the override
			if (isset($product_info['override']['variant'])) {
				$override = $product_info['override']['variant'];
			} else {
				$override = [];
			}

			// Merge variant code with options
			foreach ($product_info['variant'] as $key => $value) {
				if (array_key_exists($key, $override)) {
					$option[$key] = $value;
				}
			}

			// Validate options
			$product_options = $this->model_catalog_product->getOptions($product_id);

			foreach ($product_options as $product_option) {
				if ($product_option['required'] && empty($option[$product_option['product_option_id']])) {
					$json['error']['option_' . $product_option['product_option_id']] = sprintf($this->language->get('error_required'), $product_option['name']);
				} elseif (($product_option['type'] == 'text') && !empty($product_option['validation']) && !oc_validate_regex($option[$product_option['product_option_id']], $product_option['validation'])) {
					$json['error']['option_' . $product_option['product_option_id']] = sprintf($this->language->get('error_regex'), $product_option['name']);
				}
			}

			// Validate subscription products
			$subscriptions = $this->model_catalog_product->getSubscriptions($product_info['product_id']);

			if ($subscriptions && (!$subscription_plan_id || !in_array($subscription_plan_id, array_column($subscriptions, 'subscription_plan_id')))) {
				$json['error']['subscription'] = $this->language->get('error_subscription');
			}
		} else {
			$json['error']['warning'] = $this->language->get('error_product');
		}

		if (!$json) {
			$minimum = max(1, (int)$product_info['minimum']);

			if ($quantity < $minimum) {
				$quantity = $minimum;
			}

			$existing = $this->db->query("SELECT `cart_id`, `quantity` FROM `" . DB_PREFIX . "cart` WHERE `store_id` = '" . (int)$this->config->get('config_store_id') . "' AND `customer_id` = '" . (int)$this->customer->getId() . "' AND `session_id` = '" . $this->db->escape($this->session->getId()) . "' AND `product_id` = '" . (int)$product_info['product_id'] . "' AND `subscription_plan_id` = '" . (int)$subscription_plan_id . "' AND `option` = '" . $this->db->escape(json_encode($option)) . "'");

			if ($existing->num_rows && (int)$existing->row['quantity'] < $minimum) {
				$this->cart->update((int)$existing->row['cart_id'], $minimum);
			} else {
				$this->cart->add($product_info['product_id'], $quantity, $option, $subscription_plan_id);
			}

			$json['success'] = sprintf($this->language->get('text_success'), $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product_info['product_id']), $product_info['name'], $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language')));

			// Unset all shipping and payment methods
			unset($this->session->data['order_id']);
			unset($this->session->data['shipping_method']);
			unset($this->session->data['shipping_methods']);
			unset($this->session->data['payment_method']);
			unset($this->session->data['payment_methods']);
		} else {
			$json['redirect'] = $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product_id, true);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Edit
	 *
	 * @return void
	 */
	public function edit(): void {
		$this->load->language('checkout/cart');

		$json = [];

		if (!$this->canBuy()) {
			$json['error']['warning'] = 'Please sign in with an approved Trade or Wholesale account to update your cart.';
			$json['redirect'] = $this->url->link('account/login', 'language=' . $this->config->get('config_language'), true);

			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));

			return;
		}

		if (isset($this->request->post['key'])) {
			$key = (int)$this->request->post['key'];
		} else {
			$key = 0;
		}

		if (isset($this->request->post['quantity'])) {
			$quantity = (int)$this->request->post['quantity'];
		} else {
			$quantity = 1;
		}

		$pack = 1;

		foreach ($this->cart->getProducts() as $product) {
			if ((int)$product['cart_id'] === $key) {
				$pack = max(1, (int)$product['minimum']);
				break;
			}
		}

		if ($quantity < $pack) {
			$quantity = $pack;
		}

		// Handles single item update
		$this->cart->update($key, $quantity);

		if ($this->cart->hasProducts()) {
			$json['success'] = $this->language->get('text_edit');
		} else {
			$json['redirect'] = $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'), true);
		}

		unset($this->session->data['order_id']);
		unset($this->session->data['shipping_method']);
		unset($this->session->data['shipping_methods']);
		unset($this->session->data['payment_method']);
		unset($this->session->data['payment_methods']);
		unset($this->session->data['reward']);

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Remove
	 *
	 * @return void
	 */
	public function remove(): void {
		$this->load->language('checkout/cart');

		$json = [];

		if (isset($this->request->get['key'])) {
			$key = (int)$this->request->get['key'];
		} else {
			$key = 0;
		}

		// Remove
		$this->cart->remove($key);

		if ($this->cart->hasProducts()) {
			$json['success'] = $this->language->get('text_remove');
		} else {
			$json['redirect'] = $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'), true);
		}

		unset($this->session->data['order_id']);
		unset($this->session->data['shipping_method']);
		unset($this->session->data['shipping_methods']);
		unset($this->session->data['payment_method']);
		unset($this->session->data['payment_methods']);
		unset($this->session->data['reward']);

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Note
	 *
	 * Store an optional studio note before checkout.
	 *
	 * @return void
	 */
	public function note(): void {
		$json = [];

		if ($this->request->server['REQUEST_METHOD'] == 'POST') {
			$comment = trim((string)($this->request->post['comment'] ?? ''));

			if (oc_strlen($comment) > 1000) {
				$comment = oc_substr($comment, 0, 1000);
			}

			$this->session->data['comment'] = $comment;
			$json['success'] = true;
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	private function canBuy(): bool {
		if (!$this->customer->isLogged()) {
			return false;
		}

		$query = $this->db->query("SELECT `name` FROM `" . DB_PREFIX . "customer_group_description` WHERE `customer_group_id` = '" . (int)$this->customer->getGroupId() . "' AND `language_id` = '" . (int)$this->config->get('config_language_id') . "' LIMIT 1");
		$role = oc_strtolower((string)($query->row['name'] ?? ''));

		if (!in_array($role, ['trade', 'wholesale'], true)) {
			return false;
		}

		return true;
	}
}
