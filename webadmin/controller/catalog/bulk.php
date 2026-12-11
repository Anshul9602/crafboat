<?php
namespace Opencart\Admin\Controller\Catalog;
/**
 * Bulk upload & export
 */
class Bulk extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('catalog/bulk');

		$this->document->setTitle($this->language->get('heading_title'));

		$token = 'user_token=' . $this->session->data['user_token'];

		$data['breadcrumbs'] = [
			['text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', $token)],
			['text' => $this->language->get('heading_title'), 'href' => $this->url->link('catalog/bulk', $token)]
		];

		$data['inventory'] = $this->url->link('catalog/product', $token);
		$data['export'] = $this->url->link('catalog/bulk.export', $token);
		$data['import'] = $this->url->link('catalog/bulk.import', $token, true);
		$data['sample'] = $this->url->link('catalog/bulk.sample', $token);
		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('catalog/bulk', $data));
	}

	public function export(): void {
		if (!$this->user->hasPermission('access', 'catalog/product')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token']));

			return;
		}

		$this->load->model('catalog/product');

		$products = $this->model_catalog_product->getProducts(['start' => 0, 'limit' => 20000]);

		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename=craftboat-products.csv');

		$out = fopen('php://output', 'w');
		fputcsv($out, ['product_id', 'name', 'model', 'sku', 'price', 'quantity', 'status', 'location', 'minimum', 'sort_order']);

		foreach ($products as $product) {
			$product_id = (int)$product['product_id'];
			$sku = '';

			foreach ($this->model_catalog_product->getCodes($product_id) as $code) {
				if (($code['code'] ?? '') === 'sku') {
					$sku = (string)$code['value'];
					break;
				}
			}

			fputcsv($out, [
				$product_id,
				$product['name'],
				$product['model'],
				$sku,
				$product['price'],
				$product['quantity'],
				(int)$product['status'],
				$product['location'] ?? '',
				(int)($product['minimum'] ?? 1),
				(int)($product['sort_order'] ?? 0)
			]);
		}

		fclose($out);
		exit;
	}

	public function sample(): void {
		if (!$this->user->hasPermission('access', 'catalog/product')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token']));

			return;
		}

		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename=craftboat-products-sample.csv');

		$out = fopen('php://output', 'w');
		fputcsv($out, ['product_id', 'name', 'model', 'sku', 'price', 'quantity', 'status', 'location', 'minimum', 'sort_order']);
		fputcsv($out, ['', 'Sample Product Name', 'SAMPLE-001', 'SKU-001', '12.50', '25', '1', 'harbour-blue', '1', '0']);
		fclose($out);
		exit;
	}

	public function import(): void {
		$this->load->language('catalog/bulk');

		$json = [];

		if (!$this->user->hasPermission('modify', 'catalog/product')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json && empty($this->request->files['file']['tmp_name'])) {
			$json['error'] = $this->language->get('error_file');
		}

		if (!$json) {
			$file = $this->request->files['file'];
			$ext = oc_strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));

			if (!in_array($ext, ['csv', 'txt'], true)) {
				$json['error'] = $this->language->get('error_filetype');
			} elseif (!is_uploaded_file($file['tmp_name'])) {
				$json['error'] = $this->language->get('error_upload');
			}
		}

		if (!$json) {
			$handle = fopen($this->request->files['file']['tmp_name'], 'r');

			if ($handle === false) {
				$json['error'] = $this->language->get('error_upload');
			} else {
				$header = fgetcsv($handle);
				$map = $this->mapHeaders(is_array($header) ? $header : []);

				if (!isset($map['name']) && !isset($map['product_id'])) {
					$json['error'] = $this->language->get('error_columns');
					fclose($handle);
				} else {
					$this->load->model('catalog/product');

					$created = 0;
					$updated = 0;
					$skipped = 0;
					$row_num = 1;

					while (($row = fgetcsv($handle)) !== false) {
						$row_num++;

						if ($this->rowEmpty($row)) {
							continue;
						}

						$data = $this->rowData($row, $map);
						$product_id = (int)($data['product_id'] ?? 0);

						if ($product_id > 0) {
							$existing = $this->model_catalog_product->getProduct($product_id);

							if ($existing) {
								$update = $data;

								if (trim((string)($update['name'] ?? '')) === '') {
									unset($update['name']);
								}

								if (trim((string)($update['model'] ?? '')) === '') {
									unset($update['model']);
								}

								$this->model_catalog_product->bulkUpdateProductRow($product_id, $update);
								$updated++;
								continue;
							}
						}

						$name = trim((string)($data['name'] ?? ''));

						if ($name === '') {
							$skipped++;
							continue;
						}

						$new_id = $this->createProduct($data);

						if ($new_id) {
							$created++;
						} else {
							$skipped++;
						}
					}

					fclose($handle);

					$json['success'] = sprintf($this->language->get('text_import_success'), $created, $updated, $skipped);
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * @param array<int, string|null> $header
	 *
	 * @return array<string, int>
	 */
	private function mapHeaders(array $header): array {
		$aliases = [
			'product_id' => ['product_id', 'id', 'product id'],
			'name'       => ['name', 'product', 'product name', 'title'],
			'model'      => ['model', 'sku/model'],
			'sku'        => ['sku', 'product_sku'],
			'price'      => ['price', 'ws price', 'ws_price', 'wholesale', 'wholesale price'],
			'quantity'   => ['quantity', 'qty', 'stock'],
			'status'     => ['status', 'published'],
			'location'   => ['location', 'collection'],
			'minimum'    => ['minimum', 'min'],
			'sort_order' => ['sort_order', 'sort', 'sort order']
		];

		$map = [];

		foreach ($header as $index => $label) {
			$key = oc_strtolower(trim((string)$label));
			$key = preg_replace('/\s+/', ' ', $key) ?? $key;

			foreach ($aliases as $field => $names) {
				if (in_array($key, $names, true) && !isset($map[$field])) {
					$map[$field] = (int)$index;
					break;
				}
			}
		}

		return $map;
	}

	/**
	 * @param array<int, string|null> $row
	 * @param array<string, int>      $map
	 *
	 * @return array<string, mixed>
	 */
	private function rowData(array $row, array $map): array {
		$get = static function (string $field) use ($row, $map): string {
			if (!isset($map[$field]) || !array_key_exists($map[$field], $row)) {
				return '';
			}

			return trim((string)$row[$map[$field]]);
		};

		$status = null;

		if (isset($map['status'])) {
			$status_raw = oc_strtolower($get('status'));

			if (in_array($status_raw, ['1', 'published', 'enabled', 'true', 'yes'], true)) {
				$status = 1;
			} elseif (in_array($status_raw, ['0', 'unpublished', 'disabled', 'false', 'no'], true)) {
				$status = 0;
			} elseif ($status_raw !== '') {
				$status = (int)$status_raw ? 1 : 0;
			}
		}

		$out = [
			'product_id' => $get('product_id'),
			'name'       => $get('name'),
			'model'      => $get('model'),
			'sku'        => $get('sku'),
			'location'   => $get('location')
		];

		if ($get('price') !== '') {
			$out['price'] = $get('price');
		}

		if ($get('quantity') !== '') {
			$out['quantity'] = $get('quantity');
		}

		if ($status !== null) {
			$out['status'] = $status;
		}

		if ($get('minimum') !== '') {
			$out['minimum'] = max(1, (int)$get('minimum'));
		}

		if ($get('sort_order') !== '') {
			$out['sort_order'] = (int)$get('sort_order');
		}

		return $out;
	}

	/**
	 * @param array<int, string|null> $row
	 */
	private function rowEmpty(array $row): bool {
		foreach ($row as $cell) {
			if (trim((string)$cell) !== '') {
				return false;
			}
		}

		return true;
	}

	/**
	 * @param array<string, mixed> $data
	 */
	private function createProduct(array $data): int {
		$language_id = (int)$this->config->get('config_language_id');
		$name = trim((string)$data['name']);
		$model = trim((string)$data['model']);

		if ($model === '') {
			$model = $name !== '' ? substr(preg_replace('/[^A-Za-z0-9\-]+/', '-', $name) ?? 'product', 0, 64) : 'product';
		}

		$payload = [
			'master_id'           => 0,
			'model'               => $model,
			'location'            => (string)($data['location'] ?? ''),
			'variant'             => [],
			'override'            => [],
			'quantity'            => (int)($data['quantity'] ?? 0),
			'minimum'             => max(1, (int)($data['minimum'] ?? 1)),
			'subtract'            => 1,
			'stock_status_id'     => (int)($this->config->get('config_stock_status_id') ?: 5),
			'date_available'      => date('Y-m-d'),
			'manufacturer_id'     => 0,
			'shipping'            => 1,
			'price'               => (float)($data['price'] ?? 0),
			'points'              => 0,
			'weight'              => 0,
			'weight_class_id'     => (int)$this->config->get('config_weight_class_id'),
			'length'              => 0,
			'width'               => 0,
			'height'              => 0,
			'length_class_id'     => (int)$this->config->get('config_length_class_id'),
			'status'              => (int)($data['status'] ?? 0),
			'tax_class_id'        => 0,
			'sort_order'          => (int)($data['sort_order'] ?? 0),
			'image'               => '',
			'product_description' => [
				$language_id => [
					'name'             => $name,
					'description'      => '',
					'meta_title'       => $name,
					'meta_description' => '',
					'meta_keyword'     => '',
					'tag'              => ''
				]
			],
			'product_store'       => [0],
			'product_code'        => []
		];

		if (trim((string)$data['sku']) !== '') {
			$payload['product_code'][] = [
				'code'  => 'sku',
				'value' => (string)$data['sku']
			];
		}

		return (int)$this->model_catalog_product->addProduct($payload);
	}
}
