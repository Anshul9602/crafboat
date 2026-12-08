<?php
namespace Opencart\Catalog\Controller\Startup;

/**
 * Block guests from product / collection / checkout routes.
 *
 * Homepage stays open (with the stockist popup). Signed-in non-trade customers
 * are sent to the trade apply flow; everyone else is sent to login.
 */
class Landing extends \Opencart\System\Engine\Controller {
	/**
	 * @return void
	 */
	public function index(): void {
		if ($this->customer->isLogged()) {
			$this->load->model('account/trade');

			if ($this->model_account_trade->hasTradeRole()) {
				return;
			}
		}

		$route = isset($this->request->get['route'])
			? (string)$this->request->get['route']
			: (string)$this->config->get('action_default');

		if (
			$route === ''
			|| $route === 'common/home'
			|| str_starts_with($route, 'account/')
			|| str_starts_with($route, 'api/')
			|| str_starts_with($route, 'extension/')
			|| str_starts_with($route, 'tool/')
			|| str_starts_with($route, 'information/')
			|| str_starts_with($route, 'common/language')
			|| str_starts_with($route, 'common/currency')
			|| str_starts_with($route, 'common/header')
			|| str_starts_with($route, 'common/footer')
			|| str_starts_with($route, 'common/cart')
			|| str_starts_with($route, 'common/menu')
			|| str_starts_with($route, 'common/search')
			|| str_starts_with($route, 'common/column_')
			|| str_starts_with($route, 'common/content_')
			|| str_starts_with($route, 'localisation/')
			|| str_starts_with($route, 'event/')
			|| str_starts_with($route, 'startup/')
		) {
			return;
		}

		$blocked = str_starts_with($route, 'product/')
			|| str_starts_with($route, 'checkout/')
			|| in_array($route, ['common/landing'], true);

		if (!$blocked) {
			return;
		}

		$language = (string)$this->config->get('config_language');

		if ($this->customer->isLogged()) {
			$token = (string)($this->session->data['customer_token'] ?? '');
			$this->response->redirect($this->url->link('account/register', 'language=' . $language . '&account=trade' . ($token !== '' ? '&customer_token=' . $token : ''), true));
		}

		$this->response->redirect($this->url->link('account/login', 'language=' . $language, true));
	}
}
