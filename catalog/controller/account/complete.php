<?php
namespace Opencart\Catalog\Controller\Account;

/**
 * Moment 2 — four short business questions at first checkout.
 */
class Complete extends \Opencart\System\Engine\Controller {
	/**
	 * @return void
	 */
	public function index(): void {
		$language = (string)$this->config->get('config_language');

		if (!$this->customer->isLogged()) {
			$this->session->data['redirect'] = $this->url->link('account/complete', 'language=' . $language, true);
			$this->response->redirect($this->url->link('account/login', 'language=' . $language, true));

			return;
		}

		$this->load->model('account/trade');

		if (!empty($this->session->data['cb_moment2_done'])) {
			unset($this->session->data['cb_moment2_done']);
			$this->done();

			return;
		}

		if (!$this->model_account_trade->requiresCompletion()) {
			$redirect = (string)($this->session->data['redirect'] ?? '');
			unset($this->session->data['redirect']);
			$this->response->redirect($redirect !== '' ? $redirect : $this->url->link('common/home', 'language=' . $language . '&customer_token=' . ($this->session->data['customer_token'] ?? ''), true));

			return;
		}

		$this->document->setTitle('A few details before checkout');

		$this->session->data['complete_token'] = oc_token(26);

		$profile = $this->model_account_trade->getProfile((int)$this->customer->getId());

		$data['save'] = $this->url->link('account/complete.save', 'language=' . $language . '&complete_token=' . $this->session->data['complete_token'] . '&customer_token=' . ($this->session->data['customer_token'] ?? ''));
		$data['language'] = $language;
		$data['firstname'] = $this->customer->getFirstName();
		$data['lastname'] = $this->customer->getLastName() === 'Wholesale' ? '' : $this->customer->getLastName();
		$data['telephone'] = $this->customer->getTelephone();
		$data['company'] = (string)($profile['company'] ?? '');
		$data['contact'] = (string)($profile['contact'] ?? trim($this->customer->getFirstName() . ' ' . $this->customer->getLastName()));
		$data['gstin'] = (string)($profile['gstin'] ?? '');
		$data['business_type'] = (string)($profile['business_type'] ?? '');
		$data['monthly_purchase'] = (string)($profile['monthly_purchase'] ?? '');
		$data['stores'] = (string)($profile['stores'] ?? '');
		$data['website'] = (string)($profile['website'] ?? '');
		$data['billing_address'] = (string)($profile['billing_address'] ?? '');
		$data['billing_city'] = (string)($profile['billing_city'] ?? '');
		$data['billing_postcode'] = (string)($profile['billing_postcode'] ?? '');
		$data['billing_country_id'] = 0;
		$data['billing_zone_id'] = 0;
		$data['reference'] = (string)($profile['reference'] ?? 'Faire');
		$data['stock_interests'] = (string)($profile['pan'] ?? '');
		$data['has_street'] = str_contains($data['business_type'], 'Brick & mortar');
		$data['sells_online'] = str_contains($data['business_type'], 'Online / pop-ups');

		$data['business_types'] = [
			'Concept store',
			'Gift & stationery store',
			'Museum store',
			'Home decor store',
			'Boutique hotel / hospitality',
			'Interior designer',
			'Online retailer',
			'Market / pop-up',
			'Florist',
			'Bookstore',
			'Gallery',
			'Other'
		];
		$data['store_ages'] = ['Opening soon', '2026', '2025', '2022–2024', '2018–2021', 'Before 2018'];
		$data['stock_interests_list'] = [
			'Lamp shades',
			'Jewelry & keepsake boxes',
			'Picture frames',
			'Decorative trays',
			'Baskets & bins',
			'Desk organizers',
			'Table linens & pillows',
			'Gift wrap & cards'
		];
		$data['sales_volumes'] = ['Under $100K', '$100K – $500K', '$500K – $1M', 'Over $1M'];
		$data['find_us'] = ['Faire', 'Instagram', 'Trade show', 'Another store owner', 'Google', 'Other'];

		$this->load->model('localisation/country');
		$data['countries'] = $this->model_localisation_country->getCountries();

		foreach ($data['countries'] as $country) {
			if (strcasecmp((string)($profile['billing_country'] ?? ''), (string)$country['name']) === 0) {
				$data['billing_country_id'] = (int)$country['country_id'];
				break;
			}
		}

		if (!$data['billing_country_id']) {
			foreach ($data['countries'] as $country) {
				if (strcasecmp((string)$country['name'], 'United States') === 0 || (string)$country['iso_code_2'] === 'US') {
					$data['billing_country_id'] = (int)$country['country_id'];
					break;
				}
			}
		}

		$data['column_left'] = '';
		$data['column_right'] = '';
		$data['content_top'] = '';
		$data['content_bottom'] = '';
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('account/complete', $data));
	}

	/**
	 * Welcome / done screen after Moment 2.
	 *
	 * @return void
	 */
	public function done(): void {
		$language = (string)$this->config->get('config_language');

		if (!$this->customer->isLogged()) {
			$this->response->redirect($this->url->link('account/login', 'language=' . $language, true));

			return;
		}

		$this->document->setTitle('Welcome aboard');

		$redirect = (string)($this->session->data['redirect'] ?? '');
		unset($this->session->data['redirect']);

		$token = (string)($this->session->data['customer_token'] ?? '');
		$data['firstname'] = $this->customer->getFirstName();
		$data['continue'] = $redirect !== '' ? $redirect : $this->url->link('common/home', 'language=' . $language . ($token !== '' ? '&customer_token=' . $token : ''), true);
		$data['continue_label'] = (str_contains($redirect, 'checkout') ? 'Continue to payment' : 'Start shopping');
		$data['hello_asset'] = 'catalog/view/image/craftboat/';
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('account/complete_done', $data));
	}

	/**
	 * @return void
	 */
	public function save(): void {
		$json = [];
		$language = (string)$this->config->get('config_language');

		if (!$this->customer->isLogged()) {
			$json['redirect'] = $this->url->link('account/login', 'language=' . $language, true);
		}

		if (!$json && (!isset($this->request->get['complete_token']) || !isset($this->session->data['complete_token']) || $this->session->data['complete_token'] != $this->request->get['complete_token'])) {
			$json['redirect'] = $this->url->link('account/complete', 'language=' . $language . '&customer_token=' . ($this->session->data['customer_token'] ?? ''), true);
		}

		$this->load->model('account/trade');

		if (!$json && !$this->model_account_trade->requiresCompletion()) {
			$json['redirect'] = $this->url->link('common/home', 'language=' . $language . '&customer_token=' . ($this->session->data['customer_token'] ?? ''), true);
		}

		$post_info = $this->request->post + [
			'company'            => '',
			'contact'            => '',
			'firstname'          => '',
			'lastname'           => '',
			'telephone'          => '',
			'business_type'      => '',
			'stock_interests'    => '',
			'has_street'         => 0,
			'sells_online'       => 0,
			'billing_address'    => '',
			'billing_city'       => '',
			'billing_postcode'   => '',
			'billing_country_id' => 0,
			'billing_zone_id'    => 0,
			'shipping_same'      => 1,
			'gstin'              => '',
			'monthly_purchase'   => '',
			'stores'             => '',
			'website'            => '',
			'reference'          => ''
		];

		if (!$json) {
			$firstname = trim((string)$post_info['firstname']);
			$lastname = trim((string)$post_info['lastname']);
			$contact = trim((string)$post_info['contact']);

			if ($contact === '' && ($firstname !== '' || $lastname !== '')) {
				$contact = trim($firstname . ' ' . $lastname);
			}

			if ($firstname === '' && $contact !== '') {
				$parts = preg_split('/\s+/', $contact, 2) ?: [];
				$firstname = (string)($parts[0] ?? '');
				$lastname = (string)($parts[1] ?? $firstname);
			}

			if (!preg_match('/^[\p{L}][\p{L}\s.\'-]{0,31}$/u', $firstname)) {
				$json['error']['firstname'] = 'Enter your first name.';
			}

			if (!preg_match('/^[\p{L}][\p{L}\s.\'-]{0,31}$/u', $lastname)) {
				$json['error']['lastname'] = 'Enter your last name.';
			}

			if (!preg_match('/^[\p{L}0-9][\p{L}0-9\s.&\'-]{1,254}$/u', trim((string)$post_info['company']))) {
				$json['error']['company'] = 'Enter your store name.';
			}

			if (!$this->validPhone((string)$post_info['telephone'])) {
				$json['error']['telephone'] = 'Enter a valid phone number.';
			}

			$types = array_values(array_filter(array_map('trim', explode('|', (string)$post_info['business_type']))));

			if (!$types) {
				$json['error']['business_type'] = 'Choose at least one business type.';
			}

			if (!empty($post_info['has_street'])) {
				$types[] = 'Brick & mortar';
			}

			if (!empty($post_info['sells_online'])) {
				$types[] = 'Online / pop-ups';
			}

			$post_info['business_type'] = implode('|', array_unique($types));

			if (!preg_match('/[\p{L}0-9]/u', trim((string)$post_info['billing_address'])) || !oc_validate_length(trim((string)$post_info['billing_address']), 3, 255)) {
				$json['error']['billing_address'] = 'Enter a store address.';
			}

			if (!preg_match('/^[\p{L}][\p{L}\s.\'-]{1,63}$/u', trim((string)$post_info['billing_city']))) {
				$json['error']['billing_city'] = 'Enter a city.';
			}

			if (!oc_validate_length(trim((string)$post_info['billing_postcode']), 2, 16)) {
				$json['error']['billing_postcode'] = 'Enter a postcode.';
			}

			$website = trim((string)$post_info['website']);

			if ($website !== '' && !$this->validWebsite($website)) {
				$json['error']['website'] = 'Enter a website or Instagram handle, or leave blank.';
			}

			$this->load->model('localisation/country');
			$this->load->model('localisation/zone');

			$billing_country = $this->model_localisation_country->getCountry((int)$post_info['billing_country_id']);

			if (!$billing_country) {
				$json['error']['billing_country'] = 'Select a country.';
			}

			$billing_zone = [];

			if ($billing_country) {
				$zones = $this->model_localisation_zone->getZonesByCountryId((int)$billing_country['country_id']);

				if ($zones) {
					$zone_id = (int)$post_info['billing_zone_id'];

					foreach ($zones as $zone) {
						if ((int)$zone['zone_id'] === $zone_id) {
							$billing_zone = $zone;
							break;
						}
					}

					if (!$billing_zone) {
						$billing_zone = $zones[0];
					}
				}
			}

			$post_info['_firstname'] = $firstname;
			$post_info['_lastname'] = $lastname;
			$post_info['_contact'] = $contact !== '' ? $contact : trim($firstname . ' ' . $lastname);
			$post_info['_billing_country'] = $billing_country;
			$post_info['_billing_zone'] = $billing_zone;
		}

		if (!$json) {
			$firstname = (string)$post_info['_firstname'];
			$lastname = (string)$post_info['_lastname'];
			$contact = (string)$post_info['_contact'];
			$billing_country = $post_info['_billing_country'];
			$billing_zone = $post_info['_billing_zone'];

			$this->load->model('account/customer');
			$this->model_account_customer->editCustomer((int)$this->customer->getId(), [
				'firstname'    => oc_substr($firstname, 0, 32),
				'lastname'     => oc_substr($lastname, 0, 32),
				'email'        => $this->customer->getEmail(),
				'telephone'    => trim((string)$post_info['telephone']),
				'custom_field' => []
			]);

			$address = trim((string)$post_info['billing_address']);
			$city = trim((string)$post_info['billing_city']);
			$postcode = trim((string)$post_info['billing_postcode']);

			$this->model_account_trade->addProfile((int)$this->customer->getId(), [
				'company'           => trim((string)$post_info['company']),
				'contact'           => $contact,
				'gstin'             => trim((string)$post_info['gstin']),
				'pan'               => trim((string)$post_info['stock_interests']),
				'business_type'     => (string)$post_info['business_type'],
				'monthly_purchase'  => trim((string)$post_info['monthly_purchase']),
				'stores'            => trim((string)$post_info['stores']),
				'website'           => trim((string)$post_info['website']),
				'billing_address'   => $address,
				'billing_city'      => $city,
				'billing_postcode'  => $postcode,
				'billing_country'   => (string)($billing_country['name'] ?? ''),
				'billing_zone'      => (string)($billing_zone['name'] ?? ''),
				'shipping_same'     => 1,
				'shipping_address'  => $address,
				'shipping_city'     => $city,
				'shipping_postcode' => $postcode,
				'shipping_country'  => (string)($billing_country['name'] ?? ''),
				'shipping_zone'     => (string)($billing_zone['name'] ?? ''),
				'trade_license'     => '',
				'pan_document'      => '',
				'cheque'            => '',
				'reference'         => trim((string)$post_info['reference']),
				'profile_complete'  => 1
			]);

			unset($this->session->data['complete_token']);
			$this->session->data['landing_passed'] = 1;
			$this->session->data['cb_moment2_done'] = 1;

			$json['redirect'] = $this->url->link('account/complete', 'language=' . $language . '&customer_token=' . ($this->session->data['customer_token'] ?? ''), true);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	private function validPhone(string $value): bool {
		$digits = preg_replace('/\D+/', '', $value) ?? '';

		return strlen($digits) >= 7 && strlen($digits) <= 15;
	}

	private function validWebsite(string $value): bool {
		$value = trim($value);

		if ($value === '') {
			return true;
		}

		if (str_starts_with($value, '@') && preg_match('/^@[A-Za-z0-9._]{2,40}$/', $value)) {
			return true;
		}

		if (preg_match('#instagram\.com/#i', $value)) {
			return true;
		}

		$website = preg_match('#^https?://#i', $value) ? $value : 'https://' . $value;

		return (bool)filter_var($website, FILTER_VALIDATE_URL);
	}
}
