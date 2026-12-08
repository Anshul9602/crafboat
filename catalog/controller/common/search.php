<?php
namespace Opencart\Catalog\Controller\Common;
/**
 * Class Search
 *
 * Can be called from $this->load->controller('common/search');
 *
 * @package Opencart\Catalog\Controller\Common
 */
class Search extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return string
	 */
	public function index(): string {
		$this->load->language('common/search');

		$data['text_search'] = $this->language->get('text_search');

		$data['action'] = $this->url->link('common/search.redirect', 'language=' . $this->config->get('config_language'));

		if (isset($this->request->get['search'])) {
			$data['search'] = $this->request->get['search'];
		} else {
			$data['search'] = '';
		}

		return $this->load->view('common/search', $data);
	}

	/**
	 * Redirect
	 */
	public function redirect(): void {
		if (isset($this->request->post['search'])) {
			$search = urlencode(html_entity_decode($this->request->post['search'], ENT_QUOTES, 'UTF-8'));
		} else {
			$search = '';
		}

		$this->response->redirect($this->url->link('product/search', 'language=' . $this->config->get('config_language') . '&search=' . $search, true));
	}

	/**
	 * Live typeahead suggestions for the header search field.
	 */
	public function suggest(): void {
		$language = (string)$this->config->get('config_language');
		$lang = 'language=' . $language;
		$q = trim((string)($this->request->get['search'] ?? $this->request->get['q'] ?? ''));
		$q = html_entity_decode($q, ENT_QUOTES, 'UTF-8');

		$json = [
			'query'       => $q,
			'suggestions' => [],
			'products'    => [],
			'total'       => 0,
			'results_url' => $this->url->link('product/search', $lang . '&search=' . rawurlencode($q)),
			'popular'     => [
				['label' => 'Marbled trays', 'href' => $this->url->link('product/search', $lang . '&search=' . rawurlencode('marbled trays'))],
				['label' => 'Lampshades', 'href' => $this->url->link('product/search', $lang . '&search=' . rawurlencode('lampshades'))],
				['label' => 'Notebooks', 'href' => $this->url->link('product/search', $lang . '&search=' . rawurlencode('notebooks'))],
				['label' => 'Gift wrap', 'href' => $this->url->link('product/search', $lang . '&search=' . rawurlencode('gift wrap'))],
				['label' => 'Picture frames', 'href' => $this->url->link('product/search', $lang . '&search=' . rawurlencode('picture frames'))],
				['label' => 'Harbour Blue', 'href' => $this->url->link('product/search', $lang . '&search=' . rawurlencode('Harbour Blue'))],
			]
		];

		if (oc_strlen($q) < 2) {
			$this->response->addHeader('Content-Type: application/json; charset=utf-8');
			$this->response->setOutput(json_encode($json));

			return;
		}

		$this->load->model('catalog/product');
		$this->load->model('tool/image');

		$filter_data = [
			'filter_search'      => $q,
			'filter_description' => 0,
			'filter_tag'         => $q,
			'sort'               => 'p.sort_order',
			'order'              => 'ASC',
			'start'              => 0,
			'limit'              => 8
		];

		$results = $this->model_catalog_product->getProducts($filter_data);
		$total = $this->model_catalog_product->getTotalProducts($filter_data);
		$json['total'] = (int)$total;

		$suggestion_map = [];

		foreach ($results as $result) {
			$name = html_entity_decode((string)$result['name'], ENT_QUOTES, 'UTF-8');
			$tags = array_map('trim', explode(',', (string)($result['tag'] ?? '')));
			$made = in_array('made', $tags, true);
			$collection = trim((string)($result['location'] ?? ''));
			$meta_bits = array_filter([
				$collection !== '' ? $collection : null,
				$made ? 'made to order' : 'ready to ship'
			]);

			$image = (string)($result['image'] ?? '');

			if ($image !== '' && is_file(DIR_IMAGE . html_entity_decode($image, ENT_QUOTES, 'UTF-8'))) {
				$thumb = $this->model_tool_image->resize($image, 88, 88);
			} else {
				$thumb = $this->model_tool_image->resize('placeholder.png', 88, 88);
			}

			$json['products'][] = [
				'name'  => $name,
				'meta'  => implode(' · ', $meta_bits),
				'image' => $thumb,
				'href'  => $this->url->link('product/product', $lang . '&product_id=' . (int)$result['product_id'])
			];

			$lower = oc_strtolower($name);
			$needle = oc_strtolower($q);
			$pos = oc_strpos($lower, $needle);

			if ($pos === false) {
				continue;
			}

			$phrase = trim(oc_substr($name, $pos));

			if ($phrase === '' || isset($suggestion_map[oc_strtolower($phrase)])) {
				continue;
			}

			$suggestion_map[oc_strtolower($phrase)] = $phrase;

			if (count($suggestion_map) >= 4) {
				break;
			}
		}

		foreach ($suggestion_map as $phrase) {
			$json['suggestions'][] = [
				'label' => $phrase,
				'href'  => $this->url->link('product/search', $lang . '&search=' . rawurlencode($phrase))
			];
		}

		if (!$json['suggestions']) {
			$json['suggestions'][] = [
				'label' => $q,
				'href'  => $json['results_url']
			];
		}

		$json['products'] = array_slice($json['products'], 0, 3);

		$this->response->addHeader('Content-Type: application/json; charset=utf-8');
		$this->response->setOutput(json_encode($json));
	}
}
