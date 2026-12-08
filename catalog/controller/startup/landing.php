<?php
namespace Opencart\Catalog\Controller\Startup;

/**
 * Legacy guest gate — disabled.
 *
 * Home now shows the wholesale popup; guests may browse products/collections
 * after dismissing it. Keep this file as a no-op so live installs that still
 * register catalog/startup/landing in config or oc_startup do not redirect
 * product/collection clicks to About Us.
 */
class Landing extends \Opencart\System\Engine\Controller {
	/**
	 * @return \Opencart\System\Engine\Action|null
	 */
	public function index(): ?\Opencart\System\Engine\Action {
		return null;
	}
}
