<?php
namespace Opencart\Admin\Controller\Catalog;
/**
 * Price verification
 */
class Price extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('catalog/price');

		$this->document->setTitle($this->language->get('heading_title'));

		$token = 'user_token=' . $this->session->data['user_token'];
		$page = max(1, (int)($this->request->get['page'] ?? 1));
		$limit = (int)$this->config->get('config_pagination_admin');

		$data['breadcrumbs'] = [
			['text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', $token)],
			['text' => $this->language->get('heading_title'), 'href' => $this->url->link('catalog/price', $token)]
		];

		$this->load->model('catalog/product');

		$filter_data = [
			'start' => ($page - 1) * $limit,
			'limit' => $limit,
			'sort'  => 'p.price',
			'order' => 'ASC'
		];

		$product_total = $this->model_catalog_product->getTotalProducts([]);
		$products = $this->model_catalog_product->getProducts($filter_data);
		$data['rows'] = [];

		foreach ($products as $product) {
			$price = (float)$product['price'];
			$msrp = $price * 2;
			$margin = $msrp > 0 ? round((($msrp - $price) / $msrp) * 100) : 0;

			$data['rows'][] = [
				'product_id' => (int)$product['product_id'],
				'name'       => $product['name'],
				'model'      => $product['model'],
				'price'      => rtrim(rtrim(number_format($price, 4, '.', ''), '0'), '.') ?: '0',
				'msrp'       => rtrim(rtrim(number_format($msrp, 4, '.', ''), '0'), '.') ?: '0',
				'margin'     => $margin,
				'edit'       => $this->url->link('catalog/product.form', $token . '&product_id=' . $product['product_id'])
			];
		}

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $product_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('catalog/price', $token . '&page={page}')
		]);

		$data['inventory'] = $this->url->link('catalog/product', $token);
		$data['save'] = $this->url->link('catalog/price.save', $token, true);
		$data['select_ids'] = $this->url->link('catalog/price.selectIds', $token, true);
		$data['product_total'] = $product_total;
		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('catalog/price', $data));
	}

	/**
	 * Return every product ID for price verification select-all.
	 *
	 * @return void
	 */
	public function selectIds(): void {
		$this->load->language('catalog/price');

		$json = [];

		if (!$this->user->hasPermission('access', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('catalog/product');

			$ids = $this->model_catalog_product->getProductIds([]);

			$json['ids'] = $ids;
			$json['total'] = count($ids);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Save inline wholesale prices from the verification table.
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('catalog/price');

		$json = [];

		if (!$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
		}

		$prices = isset($this->request->post['price']) && is_array($this->request->post['price'])
			? $this->request->post['price']
			: [];

		if (!$prices) {
			$json['error'] = $this->language->get('error_selected');
		}

		if (!$json) {
			$this->load->model('catalog/product');

			$count = 0;

			foreach ($prices as $product_id => $price) {
				$product_id = (int)$product_id;

				if ($product_id < 1) {
					continue;
				}

				$value = trim((string)$price);

				if ($value === '' || !is_numeric($value)) {
					continue;
				}

				if ($this->model_catalog_product->bulkUpdateProductRow($product_id, [
					'price' => (float)$value
				])) {
					$count++;
				}
			}

			$json['success'] = sprintf($this->language->get('text_success'), $count);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
