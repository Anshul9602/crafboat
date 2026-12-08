<?php
namespace Opencart\Catalog\Controller\Account;
/**
 * Shared buyer-account sidebar chrome.
 */
class Nav extends \Opencart\System\Engine\Controller {
	/**
	 * @param array<string, mixed> $args
	 */
	public function index(array $args = []): string {
		if (!$this->customer->isLogged() || empty($this->session->data['customer_token'])) {
			return '';
		}

		$language = (string)$this->config->get('config_language');
		$token = (string)$this->session->data['customer_token'];
		$lang = 'language=' . $language . '&customer_token=' . $token;
		$section = (string)($args['section'] ?? '');

		$this->load->model('account/message');

		$data = [
			'section'         => $section,
			'account'         => $this->url->link('account/account', $lang),
			'order'           => $this->url->link('account/order', $lang),
			'wishlist'        => $this->url->link('account/wishlist', $lang),
			'payment_method'  => $this->url->link('account/payment_method', $lang),
			'transaction'     => $this->url->link('account/transaction', $lang),
			'download'        => $this->url->link('account/download', $lang),
			'message'         => $this->url->link('account/message', $lang),
			'edit'            => $this->url->link('account/edit', $lang),
			'address'         => $this->url->link('account/address', $lang),
			'password'        => $this->url->link('account/password', $lang),
			'logout'          => $this->url->link('account/logout', 'language=' . $language),
			'message_unread'  => $this->model_account_message->getUnreadCount((int)$this->customer->getId())
		];

		return $this->load->view('account/buyer_nav', $data);
	}
}
