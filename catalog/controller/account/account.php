<?php
namespace Opencart\Catalog\Controller\Account;
/**
 * Class Account
 *
 * @package Opencart\Catalog\Controller\Account
 */
class Account extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('account/account');

		if (!$this->load->controller('account/login.validate')) {
			$this->session->data['redirect'] = $this->url->link('account/account', 'language=' . $this->config->get('config_language'));

			$this->response->redirect($this->url->link('account/login', 'language=' . $this->config->get('config_language'), true));
		}

		$this->document->setTitle($this->language->get('heading_title'));

		$language = (string)$this->config->get('config_language');
		$token = (string)$this->session->data['customer_token'];
		$lang = 'language=' . $language . '&customer_token=' . $token;
		$customer_id = (int)$this->customer->getId();

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];
			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

		$data['firstname'] = (string)$this->customer->getFirstName();
		$data['account'] = $this->url->link('account/account', $lang);
		$data['edit'] = $this->url->link('account/edit', $lang);
		$data['password'] = $this->url->link('account/password', $lang);
		$data['address'] = $this->url->link('account/address', $lang);
		$data['payment_method'] = $this->url->link('account/payment_method', $lang);
		$data['wishlist'] = $this->url->link('account/wishlist', $lang);
		$data['order'] = $this->url->link('account/order', $lang);
		$data['message'] = $this->url->link('account/message', $lang);
		$data['subscription'] = $this->url->link('account/subscription', $lang);
		$data['download'] = $this->url->link('account/download', $lang);
		$data['return'] = $this->url->link('account/returns', $lang);
		$data['transaction'] = $this->url->link('account/transaction', $lang);
		$data['newsletter'] = $this->url->link('account/newsletter', $lang);
		$data['logout'] = $this->url->link('account/logout', 'language=' . $language);
		$data['continue'] = $this->url->link('product/category', 'language=' . $language . '&path=100');
		$data['cart_add'] = $this->url->link('checkout/cart.add', 'language=' . $language);

		$this->load->model('account/message');
		$data['message_unread'] = $this->model_account_message->getUnreadCount($customer_id);

		$this->load->model('account/trade');
		$profile = $this->model_account_trade->getProfile($customer_id);

		$company = trim((string)($profile['company'] ?? ''));
		$city = trim((string)($profile['billing_city'] ?? ''));
		$zone = trim((string)($profile['billing_zone'] ?? ''));
		$place = trim(implode(', ', array_filter([$city, $zone])));
		$tax = trim((string)($profile['gstin'] ?? ($profile['pan'] ?? '')));

		$data['store'] = [
			'name'   => $company !== '' ? $company : trim($this->customer->getFirstName() . ' ' . $this->customer->getLastName()),
			'type'   => trim((string)($profile['business_type'] ?? '')),
			'place'  => $place,
			'tax_ok' => $tax !== ''
		];

		$data['studio'] = [
			'name' => 'Craft Boat studio',
			'note' => 'Replies within one working day (India time)'
		];

		$this->load->model('account/order');
		$this->load->model('localisation/order_status');
		$this->load->model('catalog/product');
		$this->load->model('tool/image');

		$orders = $this->model_account_order->getOrders(0, 50);
		$year_start = strtotime(date('Y-01-01 00:00:00'));
		$year_orders = 0;
		$year_total = 0.0;
		$year_pieces = 0;
		$reorder_map = [];

		foreach ($orders as $order) {
			$added = strtotime((string)$order['date_added']);
			$products = $this->model_account_order->getProducts((int)$order['order_id']);
			$pieces = 0;

			foreach ($products as $product) {
				$qty = max(1, (int)$product['quantity']);
				$pieces += $qty;
				$pid = (int)$product['product_id'];

				if ($pid < 1) {
					continue;
				}

				if (!isset($reorder_map[$pid])) {
					$reorder_map[$pid] = [
						'product_id' => $pid,
						'name'       => (string)$product['name'],
						'quantity'   => $qty,
						'date'       => (string)$order['date_added'],
						'count'      => 1
					];
				} else {
					$reorder_map[$pid]['count']++;

					if ($qty > (int)$reorder_map[$pid]['quantity']) {
						$reorder_map[$pid]['quantity'] = $qty;
					}

					if (strtotime((string)$order['date_added']) > strtotime((string)$reorder_map[$pid]['date'])) {
						$reorder_map[$pid]['date'] = (string)$order['date_added'];
						$reorder_map[$pid]['name'] = (string)$product['name'];
					}
				}
			}

			if ($added >= $year_start) {
				$year_orders++;
				$year_total += (float)$order['total'] * (float)$order['currency_value'];
				$year_pieces += $pieces;
			}
		}

		$data['year'] = [
			'orders' => $year_orders,
			'pieces' => $year_pieces,
			'total'  => $this->currency->format($year_total, $this->session->data['currency'])
		];

		$data['latest_order'] = null;

		if ($orders) {
			$latest = $orders[0];
			$order_id = (int)$latest['order_id'];
			$status_id = (int)$latest['order_status_id'];
			$status_info = $this->model_localisation_order_status->getOrderStatus($status_id);
			$status_name = strtolower((string)($status_info['name'] ?? ''));
			$complete = array_map('intval', (array)$this->config->get('config_complete_status'));
			$processing = array_map('intval', (array)$this->config->get('config_processing_status'));
			$pieces = 0;

			foreach ($this->model_account_order->getProducts($order_id) as $product) {
				$pieces += max(1, (int)$product['quantity']);
			}

			$shipped = in_array($status_id, $complete, true) || str_contains($status_name, 'ship') || str_contains($status_name, 'complete') || str_contains($status_name, 'deliver');
			$packed = $shipped || str_contains($status_name, 'pack') || str_contains($status_name, 'ready');
			$making = $packed || in_array($status_id, $processing, true) || str_contains($status_name, 'process') || str_contains($status_name, 'made') || str_contains($status_name, 'print');

			$payment = '';
			$method = $latest['payment_method'] ?? '';

			if (is_string($method) && $method !== '' && str_starts_with(trim($method), '{')) {
				$decoded = json_decode($method, true);
				$payment = (string)($decoded['name'] ?? '');
			} elseif (is_array($method)) {
				$payment = (string)($method['name'] ?? '');
			} elseif (is_string($method)) {
				$payment = $method;
			}

			if ($payment !== '') {
				$payment = 'paid by ' . oc_strtolower($payment);
			}

			$note = '';

			if ($making && !$packed) {
				$note = $status_info['name'] ?? 'in production';
			}

			$data['latest_order'] = [
				'number'  => 'CB-' . $order_id,
				'pieces'  => max(1, $pieces),
				'date'    => date('j M Y', strtotime((string)$latest['date_added'])),
				'payment' => $payment,
				'href'    => $this->url->link('account/order.info', $lang . '&order_id=' . $order_id),
				'steps'   => [
					['label' => 'Placed', 'done' => true, 'note' => ''],
					['label' => 'Being made', 'done' => $making, 'note' => $note],
					['label' => 'Packed', 'done' => $packed, 'note' => ''],
					['label' => 'Shipped', 'done' => $shipped, 'note' => '']
				]
			];
		}

		uasort($reorder_map, static function (array $a, array $b): int {
			if ($a['count'] === $b['count']) {
				return strtotime($b['date']) <=> strtotime($a['date']);
			}

			return $b['count'] <=> $a['count'];
		});

		$data['reorders'] = [];

		foreach (array_slice(array_values($reorder_map), 0, 4) as $item) {
			$info = $this->model_catalog_product->getProduct((int)$item['product_id']);
			$image = 'placeholder.png';

			if ($info && !empty($info['image']) && is_file(DIR_IMAGE . html_entity_decode($info['image'], ENT_QUOTES, 'UTF-8'))) {
				$image = $info['image'];
			}

			$min = $info ? max(1, (int)$info['minimum']) : max(1, (int)$item['quantity']);
			$qty = max($min, (int)$item['quantity']);

			$data['reorders'][] = [
				'product_id' => (int)$item['product_id'],
				'name'       => $item['name'],
				'quantity'   => $qty,
				'date'       => date('j M Y', strtotime((string)$item['date'])),
				'image'      => $this->model_tool_image->resize($image, 280, 280),
				'href'       => $this->url->link('product/product', 'language=' . $language . '&product_id=' . (int)$item['product_id'])
			];
		}

		$data['buyer_nav'] = $this->load->controller('account/nav', ['section' => 'overview']);
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('account/account', $data));
	}
}
