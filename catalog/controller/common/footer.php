<?php
namespace Opencart\Catalog\Controller\Common;
/**
 * Class Footer
 *
 * Can be called from $this->load->controller('common/footer');
 *
 * @package Opencart\Catalog\Controller\Common
 */
class Footer extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return string
	 */
	public function index(): string {
		$this->load->language('common/footer');

		// Article
		$this->load->model('cms/article');

		$article_total = $this->model_cms_article->getTotalArticles();

		if ($article_total) {
			$data['blog'] = $this->url->link('cms/blog', 'language=' . $this->config->get('config_language'));
		} else {
			$data['blog'] = '';
		}

		// Information
		$data['informations'] = [];

		$this->load->model('catalog/information');

		$results = $this->model_catalog_information->getInformations();

		foreach ($results as $result) {
			$data['informations'][] = ['href' => $this->url->link('information/information', 'language=' . $this->config->get('config_language') . '&information_id=' . $result['information_id'])] + $result;
		}

		$data['contact'] = $this->url->link('information/contact', 'language=' . $this->config->get('config_language'));
		$data['return'] = $this->url->link('account/returns.add', 'language=' . $this->config->get('config_language'));

		if ($this->config->get('config_gdpr_id')) {
			$data['gdpr'] = $this->url->link('information/gdpr', 'language=' . $this->config->get('config_language'));
		} else {
			$data['gdpr'] = '';
		}

		$data['sitemap'] = $this->url->link('information/sitemap', 'language=' . $this->config->get('config_language'));
		$data['manufacturer'] = $this->url->link('product/manufacturer', 'language=' . $this->config->get('config_language'));

		if ($this->config->get('config_affiliate_status')) {
			$data['affiliate'] = $this->url->link('account/affiliate', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
		} else {
			$data['affiliate'] = '';
		}

		$data['special'] = $this->url->link('product/special', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
		$data['account'] = $this->url->link('account/account', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
		$data['order'] = $this->url->link('account/order', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
		$data['wishlist'] = $this->url->link('account/wishlist', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));
		$data['newsletter'] = $this->url->link('account/newsletter', 'language=' . $this->config->get('config_language') . (isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : ''));

		$data['powered'] = sprintf($this->language->get('text_powered'), $this->config->get('config_name'), date('Y', time()));
		$data['name'] = $this->config->get('config_name');
		$data['year'] = date('Y');
		$store_logo = html_entity_decode((string)$this->config->get('config_logo'), ENT_QUOTES, 'UTF-8');
		$data['logo'] = ($store_logo && is_file(DIR_IMAGE . $store_logo)) ? $this->config->get('config_url') . 'image/' . $store_logo : '';
		$lang = 'language=' . $this->config->get('config_language');
		$data['home'] = $this->url->link('common/home', $lang);
		$data['about'] = $this->url->link('information/about', $lang);
		$data['instagram'] = 'https://www.instagram.com/makeawish_bypreetysolanki';
		$data['shop_all'] = $this->url->link('product/special', $lang);
		$this->load->model('catalog/collection');
		$collections = $this->model_catalog_collection->getCollections();
		$data['collection'] = $collections
			? $this->url->link('product/collection', $lang . '&collection=' . $collections[0]['code'])
			: $this->url->link('common/home', $lang);
		$data['collections_link'] = $this->url->link('product/collection', $lang);
		$data['new_in'] = $this->url->link('product/category', $lang . '&path=100_108');
		$data['bestsellers'] = $this->url->link('product/category', $lang . '&path=100_109');
		$data['ready_to_ship'] = $this->url->link('product/category', $lang . '&path=100_110');
		$data['lab_link'] = $this->url->link('product/category', $lang . '&path=100_112');
		$data['register'] = $this->url->link('common/home', $lang . '&hello=1');
		$data['faq'] = $this->url->link('information/contact', $lang);
		$data['custom'] = $this->url->link('information/contact', $lang) . '#custom';
		$data['faire'] = 'https://www.faire.com/brand/b_bda0f3a3';
		$data['privacy'] = $data['gdpr'] ?: $this->url->link('information/information', $lang . '&information_id=3');
		$data['terms'] = $this->url->link('information/information', $lang . '&information_id=5');

		foreach ($data['informations'] as $info) {
			$title = oc_strtolower((string)($info['title'] ?? ''));

			if (!$data['privacy'] && str_contains($title, 'privacy')) {
				$data['privacy'] = $info['href'];
			}

			if (str_contains($title, 'term') || str_contains($title, 'sale')) {
				$data['terms'] = $info['href'];
			}
		}

		$this->load->model('catalog/category');

		$data['categories'] = [];

		foreach ($this->model_catalog_category->getCategories(0) as $category) {
			$data['categories'][] = [
				'name' => $category['name'],
				'href' => $this->url->link('product/category', $lang . '&path=' . $category['category_id'])
			];
		}

		if ($data['categories']) {
			$data['shop_all'] = $data['categories'][0]['href'];
		}

		// Prefer real Lab category id when present.
		foreach ($this->model_catalog_category->getCategories(100) as $child) {
			if (stripos((string)$child['name'], 'lab') !== false) {
				$data['lab_link'] = $this->url->link('product/category', $lang . '&path=100_' . (int)$child['category_id']);
				break;
			}
		}

		// Who's Online
		if ($this->config->get('config_customer_online')) {
			$this->load->model('tool/online');

			if (isset($this->request->server['HTTP_HOST']) && isset($this->request->server['REQUEST_URI'])) {
				$url = (!empty($this->request->server['HTTPS']) ? 'https://' : 'http://') . $this->request->server['HTTP_HOST'] . $this->request->server['REQUEST_URI'];
			} else {
				$url = '';
			}

			if (isset($this->request->server['HTTP_REFERER'])) {
				$referer = $this->request->server['HTTP_REFERER'];
			} else {
				$referer = '';
			}

			$this->model_tool_online->addOnline(oc_get_ip(), $this->customer->getId(), $url, $referer);
		}

		$data['bootstrap'] = 'catalog/view/javascript/bootstrap/js/bootstrap.bundle.min.js';
		$this->document->addScript('catalog/view/javascript/common.js?v=form3', 'footer');
		$data['scripts'] = $this->document->getScripts('footer');
		$data['logged'] = $this->customer->isLogged();
		$data['login'] = $this->url->link('account/login', 'language=' . $this->config->get('config_language'));
		$data['hello_action'] = $this->url->link('account/register.hello', 'language=' . $this->config->get('config_language'));
		$data['register_login'] = $this->url->link('account/register', 'language=' . $this->config->get('config_language') . '&account=login');
		$data['retail_store'] = 'https://www.seedsofanaar.com/';
		$data['hello_asset'] = 'catalog/view/image/craftboat/';
		$data['wishlist_add'] = $this->url->link('account/wishlist.add', 'language=' . $this->config->get('config_language'));
		$data['wishlist_remove'] = $this->url->link('account/wishlist.remove', 'language=' . $this->config->get('config_language'));
		$saved_ids = [];

		if ($this->customer->isLogged()) {
			$this->load->model('account/wishlist');

			foreach ($this->model_account_wishlist->getWishlist($this->customer->getId()) as $saved) {
				$saved_ids[] = (int)$saved['product_id'];
			}
		} elseif (!empty($this->session->data['wishlist']) && is_array($this->session->data['wishlist'])) {
			$saved_ids = array_map('intval', $this->session->data['wishlist']);
		}

		$data['saved_ids'] = $saved_ids;
		$data['cookie'] = $this->load->controller('common/cookie');

		$data['profile_notice'] = [];

		if (!empty($this->session->data['cb_profile_notice']) && is_array($this->session->data['cb_profile_notice'])) {
			$data['profile_notice'] = [
				'title'   => (string)($this->session->data['cb_profile_notice']['title'] ?? 'Update account information'),
				'message' => (string)($this->session->data['cb_profile_notice']['message'] ?? '')
			];
			unset($this->session->data['cb_profile_notice']);
		}

		return $this->load->view('common/footer', $data);
	}
}
