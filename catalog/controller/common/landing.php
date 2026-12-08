<?php
namespace Opencart\Catalog\Controller\Common;

/**
 * Legacy landing URL — send visitors to the shop homepage.
 */
class Landing extends \Opencart\System\Engine\Controller {
	/**
	 * @return void
	 */
	public function index(): void {
		$this->response->redirect($this->url->link('common/home', 'language=' . $this->config->get('config_language'), true));
	}
}
