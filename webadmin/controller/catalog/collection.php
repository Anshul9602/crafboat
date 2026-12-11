<?php
namespace Opencart\Admin\Controller\Catalog;
/**
 * Class Collection
 */
class Collection extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('catalog/collection');

		$this->document->setTitle($this->language->get('heading_title'));

		$filter = (string)($this->request->get['filter'] ?? 'published');

		if (!in_array($filter, ['published', 'draft', 'unpublished'], true)) {
			$filter = 'published';
		}

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('catalog/collection', 'user_token=' . $this->session->data['user_token'])
		];

		$token = 'user_token=' . $this->session->data['user_token'];
		$data['add'] = $this->url->link('catalog/collection.form', $token);
		$data['delete'] = $this->url->link('catalog/collection.delete', $token);
		$data['export'] = $this->url->link('catalog/collection.export', $token);
		$data['sample'] = $this->url->link('catalog/collection.sample', $token);
		$data['import'] = $this->url->link('catalog/collection.import', $token, true);
		$data['bulk_update'] = $this->url->link('catalog/collection.bulkUpdate', $token, true);
		$data['filter'] = $filter;
		$data['filter_published'] = $this->url->link('catalog/collection', $token . '&filter=published');
		$data['filter_draft'] = $this->url->link('catalog/collection', $token . '&filter=draft');
		$data['filter_unpublished'] = $this->url->link('catalog/collection', $token . '&filter=unpublished');

		$this->load->model('catalog/collection');
		$totals = $this->model_catalog_collection->getStatusTotals();
		$data['total_published'] = $totals['published'];
		$data['total_draft'] = $totals['draft'];
		$data['total_unpublished'] = $totals['unpublished'];
		$data['list'] = $this->getList($filter);

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('catalog/collection', $data));
	}

	public function list(): void {
		$this->load->language('catalog/collection');

		$filter = (string)($this->request->get['filter'] ?? 'published');

		if (!in_array($filter, ['published', 'draft', 'unpublished'], true)) {
			$filter = 'published';
		}

		$this->response->setOutput($this->getList($filter));
	}

	public function getList(string $filter = 'published'): string {
		$this->load->model('catalog/collection');
		$this->load->model('tool/image');

		$data['action'] = $this->url->link('catalog/collection.list', 'user_token=' . $this->session->data['user_token'] . '&filter=' . $filter);
		$data['collections'] = [];
		$stats = $this->model_catalog_collection->getProductStats();

		foreach ($this->model_catalog_collection->getCollections($filter) as $result) {
			$stat = $stats[$result['name']] ?? ['total' => 0, 'image' => ''];
			$image = $result['image'] ?: $stat['image'];

			if ($image && is_file(DIR_IMAGE . html_entity_decode($image, ENT_QUOTES, 'UTF-8'))) {
				$thumb = $this->model_tool_image->resize($image, 96, 96);
			} else {
				$thumb = $this->model_tool_image->resize('no_image.png', 96, 96);
			}

			$status = (int)$result['status'];
			$status_label = $status === 1 ? $this->language->get('text_published') : ($status === 2 ? $this->language->get('text_drafts') : $this->language->get('text_unpublished'));
			$status_class = $status === 1 ? 'published' : ($status === 2 ? 'draft' : 'unpublished');

			$data['collections'][] = [
				'collection_id' => $result['collection_id'],
				'name'          => $result['name'],
				'code'          => $result['code'],
				'image'         => $thumb,
				'quantity'      => sprintf($this->language->get('text_products'), $stat['total']),
				'updated'       => sprintf($this->language->get('text_updated'), date('F j', strtotime($result['date_modified']))),
				'status'        => $status,
				'status_label'  => $status_label,
				'status_class'  => $status_class,
				'sort_order'    => $result['sort_order'],
				'edit'          => $this->url->link('catalog/collection.form', 'user_token=' . $this->session->data['user_token'] . '&collection_id=' . $result['collection_id'])
			];
		}

		$data['text_published'] = $this->language->get('text_published');
		$data['text_unpublished'] = $this->language->get('text_unpublished');
		$data['text_drafts'] = $this->language->get('text_drafts');
		$data['text_promotion'] = $this->language->get('text_promotion');
		$data['entry_code'] = $this->language->get('entry_code');
		$data['column_sort_order'] = $this->language->get('column_sort_order');
		$data['column_promotion'] = $this->language->get('column_promotion');

		return $this->load->view('catalog/collection_list', $data);
	}

	/**
	 * Save inline table edits for collections.
	 *
	 * @return void
	 */
	public function bulkUpdate(): void {
		$this->load->language('catalog/collection');

		$json = [];

		if (!$this->user->hasPermission('modify', 'catalog/collection')) {
			$json['error'] = $this->language->get('error_permission');
		}

		$rows = isset($this->request->post['collections']) && is_array($this->request->post['collections'])
			? $this->request->post['collections']
			: [];

		if (!$rows) {
			$json['error'] = $this->language->get('error_bulk_selected');
		}

		if (!$json) {
			$this->load->model('catalog/collection');

			$count = 0;

			foreach ($rows as $collection_id => $row) {
				$collection_id = (int)$collection_id;

				if ($collection_id < 1 || !is_array($row)) {
					continue;
				}

				$existing = $this->model_catalog_collection->getCollection($collection_id);

				if (!$existing) {
					continue;
				}

				$name = trim((string)($row['name'] ?? ''));

				if ($name === '') {
					$json['error'] = $this->language->get('error_name');
					break;
				}

				$code = trim((string)($row['code'] ?? ''));

				if ($code === '') {
					$code = $this->slugify($name);
				}

				$this->model_catalog_collection->editCollection($collection_id, [
					'name'       => $name,
					'code'       => $code,
					'image'      => (string)$existing['image'],
					'video'      => (string)($existing['video'] ?? ''),
					'blurb'      => (string)$existing['blurb'],
					'summary'    => (string)$existing['summary'],
					'sort_order' => (int)($row['sort_order'] ?? $existing['sort_order']),
					'status'     => (int)($row['status'] ?? $existing['status']),
					'menu'       => (int)($existing['menu'] ?? 1)
				]);

				$count++;
			}

			if (!isset($json['error'])) {
				$json['success'] = sprintf($this->language->get('text_bulk_table_success'), $count);
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function form(): void {
		$this->load->language('catalog/collection');

		$this->document->setTitle($this->language->get('heading_title'));

		$token = 'user_token=' . $this->session->data['user_token'];

		$data['breadcrumbs'] = [];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', $token)
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('catalog/collection', $token)
		];

		$data['save'] = $this->url->link('catalog/collection.save', $token, true);
		$data['back'] = $this->url->link('catalog/collection', $token);
		$data['delete'] = $this->url->link('catalog/collection.delete', $token);
		$data['assign'] = $this->url->link('catalog/collection.assignProduct', $token, true);
		$data['remove_product'] = $this->url->link('catalog/collection.removeProduct', $token, true);
		$data['picker'] = $this->url->link('catalog/collection.picker', $token, true);
		$data['sync_products'] = $this->url->link('catalog/collection.syncProducts', $token, true);
		$data['user_token'] = $this->session->data['user_token'];

		$this->load->model('catalog/collection');
		$this->load->model('tool/image');

		$collection_info = [];

		if (isset($this->request->get['collection_id'])) {
			$collection_info = $this->model_catalog_collection->getCollection((int)$this->request->get['collection_id']);
		}

		$data['collection_id'] = (int)($collection_info['collection_id'] ?? 0);
		$data['name'] = $collection_info['name'] ?? '';
		$data['code'] = $collection_info['code'] ?? '';
		$data['summary'] = $collection_info['summary'] ?? '';
		$data['blurb'] = $collection_info['blurb'] ?? '';
		$data['image'] = $collection_info['image'] ?? '';
		$data['video'] = $collection_info['video'] ?? '';
		$data['sort_order'] = $collection_info['sort_order'] ?? 0;
		$data['status'] = $collection_info['status'] ?? 1;
		$data['menu'] = isset($collection_info['menu']) ? (int)$collection_info['menu'] : 1;
		$data['text_form'] = $data['collection_id'] ? $this->language->get('text_edit') : $this->language->get('text_add');
		$data['page_title'] = $data['name'] !== '' ? $data['name'] : ($data['collection_id'] ? $this->language->get('text_edit') : $this->language->get('text_add'));

		$placeholder = $this->model_tool_image->resize('no_image.png', 200, 200);
		$data['placeholder'] = $placeholder;

		if ($data['image'] && is_file(DIR_IMAGE . html_entity_decode($data['image'], ENT_QUOTES, 'UTF-8'))) {
			$data['thumb'] = $this->model_tool_image->resize($data['image'], 200, 200);
		} else {
			$data['thumb'] = $placeholder;
		}

		$data['preview'] = '';
		if ($data['code'] !== '') {
			$data['preview'] = HTTP_CATALOG . 'index.php?route=product/collection&collection=' . urlencode($data['code']);
		}

		$data['products'] = [];
		if ($data['name'] !== '') {
			foreach ($this->model_catalog_collection->getProducts($data['name'], 0, 200) as $product) {
				$image = $product['image'];
				if ($image && is_file(DIR_IMAGE . html_entity_decode($image, ENT_QUOTES, 'UTF-8'))) {
					$thumb = $this->model_tool_image->resize($image, 80, 80);
				} else {
					$thumb = $this->model_tool_image->resize('no_image.png', 80, 80);
				}

				$qty = (int)$product['quantity'];
				$data['products'][] = [
					'product_id'   => $product['product_id'],
					'name'         => $product['name'],
					'model'        => $product['model'],
					'image'        => $thumb,
					'price'        => $this->currency->format((float)$product['price'], $this->config->get('config_currency')),
					'availability' => $qty > 0 ? sprintf($this->language->get('text_in_stock'), $qty) : $this->language->get('text_out_stock'),
					'status_label' => (int)$product['status'] ? $this->language->get('text_active') : $this->language->get('text_inactive'),
					'edit'         => $this->url->link('catalog/product.form', $token . '&product_id=' . $product['product_id'])
				];
			}
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('catalog/collection_form', $data));
	}

	public function save(): void {
		$this->load->language('catalog/collection');

		$json = [];

		if (!$this->user->hasPermission('modify', 'catalog/collection')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$post_info = $this->request->post + [
			'collection_id' => 0,
			'name'          => '',
			'code'          => '',
			'summary'       => '',
			'blurb'         => '',
			'image'         => '',
			'video'         => '',
			'sort_order'    => 0,
			'status'        => 1,
			'menu'          => 1
		];

		if (!oc_validate_length($post_info['name'], 1, 255)) {
			$json['error']['name'] = $this->language->get('error_name');
		}

		$this->load->model('catalog/collection');
		$this->model_catalog_collection->ensureSchema();

		$code = trim((string)$post_info['code']);
		if ($code === '') {
			$code = $this->model_catalog_collection->makeCode((string)$post_info['name']);
		} else {
			$code = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $code) ?? '');
			$code = trim($code, '-');
		}
		$post_info['code'] = $code;

		if ($this->model_catalog_collection->codeExists($code, (int)$post_info['collection_id'])) {
			$json['error']['code'] = $this->language->get('error_code');
		}

		// Hidden=1 + checkbox=0: last value wins; "0" is empty in PHP
		$post_info['menu'] = isset($this->request->post['menu']) && (string)$this->request->post['menu'] === '0' ? 0 : 1;

		if (!$json) {
			try {
				if (!(int)$post_info['collection_id']) {
					$collection_id = $this->model_catalog_collection->addCollection($post_info);
				} else {
					$collection_id = (int)$post_info['collection_id'];
					$this->model_catalog_collection->editCollection($collection_id, $post_info);
				}

				$json['collection_id'] = $collection_id;
				$json['success'] = $this->language->get('text_success');

				if (empty($this->request->post['stay'])) {
					$json['redirect'] = $this->url->link('catalog/collection.form', 'user_token=' . $this->session->data['user_token'] . '&collection_id=' . $collection_id, true);
				}
			} catch (\Throwable $e) {
				$json['error']['warning'] = 'Could not save collection. ' . $e->getMessage();
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function assignProduct(): void {
		$this->load->language('catalog/collection');

		$json = [];

		if (!$this->user->hasPermission('modify', 'catalog/collection')) {
			$json['error'] = $this->language->get('error_permission');
		}

		$product_id = (int)($this->request->post['product_id'] ?? 0);
		$location = (string)($this->request->post['location'] ?? '');

		if (!$product_id || $location === '') {
			$json['error'] = $this->language->get('error_product');
		}

		if (!$json) {
			$this->load->model('catalog/collection');
			$this->model_catalog_collection->assignProduct($product_id, $location);
			$json['success'] = $this->language->get('text_product_added');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function removeProduct(): void {
		$this->load->language('catalog/collection');

		$json = [];

		if (!$this->user->hasPermission('modify', 'catalog/collection')) {
			$json['error'] = $this->language->get('error_permission');
		}

		$product_id = (int)($this->request->post['product_id'] ?? 0);

		if (!$product_id) {
			$json['error'] = $this->language->get('error_product');
		}

		if (!$json) {
			$this->load->model('catalog/collection');
			$this->model_catalog_collection->removeProduct($product_id);
			$json['success'] = $this->language->get('text_product_removed');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function picker(): void {
		$json = [
			'products' => [],
			'total'    => 0,
			'page'     => 1,
			'pages'    => 1,
			'selected' => []
		];

		try {
			$this->load->language('catalog/collection');
			$this->load->model('catalog/collection');
			$this->load->model('tool/image');

			$location = (string)($this->request->get['location'] ?? '');
			$filter_name = (string)($this->request->get['filter_name'] ?? '');
			$page = max(1, (int)($this->request->get['page'] ?? 1));
			$limit = 50;
			$start = ($page - 1) * $limit;

			$selected = array_flip($this->model_catalog_collection->getProductIds($location));
			$result = $this->model_catalog_collection->getPickerProducts($filter_name, $start, $limit);
			$products = [];
			$placeholder = $this->model_tool_image->resize('no_image.png', 64, 64);

			foreach ($result['products'] as $product) {
				$image = (string)$product['image'];
				$thumb = $placeholder;

				if ($image && is_file(DIR_IMAGE . html_entity_decode($image, ENT_QUOTES, 'UTF-8'))) {
					try {
						$thumb = $this->model_tool_image->resize($image, 64, 64);
					} catch (\Throwable $e) {
						$thumb = $placeholder;
					}
				}

				$products[] = [
					'product_id' => (int)$product['product_id'],
					'name'       => (string)$product['name'],
					'model'      => (string)$product['model'],
					'image'      => $thumb,
					'price'      => $this->currency->format((float)$product['price'], $this->config->get('config_currency')),
					'checked'    => isset($selected[(int)$product['product_id']]),
					'in_other'   => $product['location'] !== '' && $product['location'] !== $location
				];
			}

			$json = [
				'products' => $products,
				'total'    => $result['total'],
				'page'     => $page,
				'pages'    => max(1, (int)ceil($result['total'] / $limit)),
				'selected' => array_map('intval', array_keys($selected))
			];
		} catch (\Throwable $e) {
			$json['error'] = $e->getMessage();
		}

		$this->response->addHeader('Content-Type: application/json; charset=utf-8');
		$this->response->setOutput(json_encode($json, JSON_INVALID_UTF8_SUBSTITUTE));
	}

	public function syncProducts(): void {
		$this->load->language('catalog/collection');

		$json = [];

		if (!$this->user->hasPermission('modify', 'catalog/collection')) {
			$json['error'] = $this->language->get('error_permission');
		}

		$location = (string)($this->request->post['location'] ?? '');
		$product_ids = isset($this->request->post['product_id']) ? (array)$this->request->post['product_id'] : [];

		if ($location === '') {
			$json['error'] = $this->language->get('error_product');
		}

		if (!$json) {
			$this->load->model('catalog/collection');
			$this->model_catalog_collection->syncProducts($location, $product_ids);
			$json['success'] = $this->language->get('text_products_synced');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function delete(): void {
		$this->load->language('catalog/collection');

		$json = [];

		$selected = isset($this->request->post['selected']) ? (array)$this->request->post['selected'] : [];

		if (!$this->user->hasPermission('modify', 'catalog/collection')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('catalog/collection');

			foreach ($selected as $collection_id) {
				$this->model_catalog_collection->deleteCollection((int)$collection_id);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function export(): void {
		if (!$this->user->hasPermission('access', 'catalog/collection')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token']));

			return;
		}

		$this->load->model('catalog/collection');

		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename=craftboat-collections.csv');

		$out = fopen('php://output', 'w');
		fputcsv($out, ['collection_id', 'name', 'code', 'blurb', 'summary', 'image', 'video', 'sort_order', 'status', 'menu']);

		foreach ($this->model_catalog_collection->getCollections('published') as $row) {
			fputcsv($out, $this->collectionCsvRow($row));
		}

		foreach ($this->model_catalog_collection->getCollections('unpublished') as $row) {
			fputcsv($out, $this->collectionCsvRow($row));
		}

		foreach ($this->model_catalog_collection->getCollections('draft') as $row) {
			fputcsv($out, $this->collectionCsvRow($row));
		}

		fclose($out);
		exit;
	}

	public function sample(): void {
		if (!$this->user->hasPermission('access', 'catalog/collection')) {
			$this->response->redirect($this->url->link('error/permission', 'user_token=' . $this->session->data['user_token']));

			return;
		}

		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename=craftboat-collections-sample.csv');

		$out = fopen('php://output', 'w');
		fputcsv($out, ['collection_id', 'name', 'code', 'blurb', 'summary', 'image', 'video', 'sort_order', 'status', 'menu']);
		fputcsv($out, ['', 'Sample Collection', 'sample-collection', 'Short blurb', 'Longer summary for the collection page', '', '', '0', '1', '1']);
		fclose($out);
		exit;
	}

	public function import(): void {
		$this->load->language('catalog/collection');

		$json = [];

		if (!$this->user->hasPermission('modify', 'catalog/collection')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json && empty($this->request->files['file']['tmp_name'])) {
			$json['error'] = $this->language->get('error_bulk_file');
		}

		if (!$json) {
			$file = $this->request->files['file'];
			$ext = oc_strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));

			if (!in_array($ext, ['csv', 'txt'], true)) {
				$json['error'] = $this->language->get('error_bulk_filetype');
			} elseif (!is_uploaded_file($file['tmp_name'])) {
				$json['error'] = $this->language->get('error_bulk_upload');
			}
		}

		if (!$json) {
			$handle = fopen($this->request->files['file']['tmp_name'], 'r');

			if ($handle === false) {
				$json['error'] = $this->language->get('error_bulk_upload');
			} else {
				$header = fgetcsv($handle);
				$map = $this->mapCollectionHeaders(is_array($header) ? $header : []);

				if (!isset($map['name']) && !isset($map['collection_id'])) {
					$json['error'] = $this->language->get('error_bulk_columns');
					fclose($handle);
				} else {
					$this->load->model('catalog/collection');

					$created = 0;
					$updated = 0;
					$skipped = 0;

					while (($row = fgetcsv($handle)) !== false) {
						if ($this->csvRowEmpty($row)) {
							continue;
						}

						$data = $this->collectionRowData($row, $map);
						$collection_id = (int)($data['collection_id'] ?? 0);

						if ($collection_id > 0) {
							$existing = $this->model_catalog_collection->getCollection($collection_id);

							if ($existing) {
								$payload = [
									'name'       => $data['name'] !== '' ? $data['name'] : (string)$existing['name'],
									'code'       => $data['code'] !== '' ? $data['code'] : (string)$existing['code'],
									'image'      => array_key_exists('image', $data) ? $data['image'] : (string)$existing['image'],
									'video'      => array_key_exists('video', $data) ? $data['video'] : (string)($existing['video'] ?? ''),
									'blurb'      => array_key_exists('blurb', $data) ? $data['blurb'] : (string)$existing['blurb'],
									'summary'    => array_key_exists('summary', $data) ? $data['summary'] : (string)$existing['summary'],
									'sort_order' => array_key_exists('sort_order', $data) ? $data['sort_order'] : (int)$existing['sort_order'],
									'status'     => array_key_exists('status', $data) ? $data['status'] : (int)$existing['status'],
									'menu'       => array_key_exists('menu', $data) ? $data['menu'] : (int)($existing['menu'] ?? 1)
								];

								$this->model_catalog_collection->editCollection($collection_id, $payload);
								$updated++;
								continue;
							}
						}

						$name = trim((string)($data['name'] ?? ''));

						if ($name === '') {
							$skipped++;
							continue;
						}

						$code = trim((string)($data['code'] ?? ''));

						if ($code === '') {
							$code = $this->slugify($name);
						}

						$this->model_catalog_collection->addCollection([
							'name'       => $name,
							'code'       => $code,
							'image'      => (string)($data['image'] ?? ''),
							'video'      => (string)($data['video'] ?? ''),
							'blurb'      => (string)($data['blurb'] ?? ''),
							'summary'    => (string)($data['summary'] ?? ''),
							'sort_order' => (int)($data['sort_order'] ?? 0),
							'status'     => (int)($data['status'] ?? 1),
							'menu'       => (int)($data['menu'] ?? 1)
						]);
						$created++;
					}

					fclose($handle);

					$json['success'] = sprintf($this->language->get('text_bulk_success'), $created, $updated, $skipped);
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * @param array<string, mixed> $row
	 *
	 * @return array<int, mixed>
	 */
	private function collectionCsvRow(array $row): array {
		return [
			(int)$row['collection_id'],
			$row['name'],
			$row['code'],
			$row['blurb'] ?? '',
			$row['summary'] ?? '',
			$row['image'] ?? '',
			$row['video'] ?? '',
			(int)($row['sort_order'] ?? 0),
			(int)($row['status'] ?? 1),
			(int)($row['menu'] ?? 1)
		];
	}

	/**
	 * @param array<int, string|null> $header
	 *
	 * @return array<string, int>
	 */
	private function mapCollectionHeaders(array $header): array {
		$aliases = [
			'collection_id' => ['collection_id', 'id'],
			'name'          => ['name', 'collection', 'collection name', 'title'],
			'code'          => ['code', 'slug'],
			'blurb'         => ['blurb', 'short description'],
			'summary'       => ['summary', 'description'],
			'image'         => ['image', 'featured image'],
			'video'         => ['video', 'video url'],
			'sort_order'    => ['sort_order', 'sort', 'sort order'],
			'status'        => ['status', 'published'],
			'menu'          => ['menu', 'show_in_menu']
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
	private function collectionRowData(array $row, array $map): array {
		$get = static function (string $field) use ($row, $map): string {
			if (!isset($map[$field]) || !array_key_exists($map[$field], $row)) {
				return '';
			}

			return trim((string)$row[$map[$field]]);
		};

		$out = [
			'collection_id' => $get('collection_id'),
			'name'          => $get('name'),
			'code'          => $get('code')
		];

		if (isset($map['blurb'])) {
			$out['blurb'] = $get('blurb');
		}

		if (isset($map['summary'])) {
			$out['summary'] = $get('summary');
		}

		if (isset($map['image'])) {
			$out['image'] = $get('image');
		}

		if (isset($map['video'])) {
			$out['video'] = $get('video');
		}

		if (isset($map['sort_order']) && $get('sort_order') !== '') {
			$out['sort_order'] = (int)$get('sort_order');
		}

		if (isset($map['status'])) {
			$status_raw = oc_strtolower($get('status'));

			if (in_array($status_raw, ['1', 'published', 'enabled', 'true', 'yes'], true)) {
				$out['status'] = 1;
			} elseif (in_array($status_raw, ['0', 'unpublished', 'disabled', 'false', 'no'], true)) {
				$out['status'] = 0;
			} elseif (in_array($status_raw, ['2', 'draft'], true)) {
				$out['status'] = 2;
			} elseif ($status_raw !== '') {
				$out['status'] = (int)$status_raw;
			}
		}

		if (isset($map['menu']) && $get('menu') !== '') {
			$menu_raw = oc_strtolower($get('menu'));
			$out['menu'] = in_array($menu_raw, ['0', 'false', 'no', 'exclude'], true) ? 0 : 1;
		}

		return $out;
	}

	/**
	 * @param array<int, string|null> $row
	 */
	private function csvRowEmpty(array $row): bool {
		foreach ($row as $cell) {
			if (trim((string)$cell) !== '') {
				return false;
			}
		}

		return true;
	}

	private function slugify(string $value): string {
		$slug = oc_strtolower(trim($value));
		$slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
		$slug = trim($slug, '-');

		return $slug !== '' ? substr($slug, 0, 128) : 'collection-' . time();
	}
}
