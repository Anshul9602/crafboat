<?php
namespace Opencart\Catalog\Controller\Information;
/**
 * Wholesale FAQ page.
 */
class Faq extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 */
	public function index(): void {
		$language = (string)$this->config->get('config_language');
		$lang = 'language=' . $language;

		$this->document->setTitle('FAQ — Craft Boat Wholesale');
		$this->document->setDescription('Answers for Craft Boat wholesale stockists on orders, shipping, payments, custom work and more.');

		$token = isset($this->session->data['customer_token']) ? '&customer_token=' . $this->session->data['customer_token'] : '';

		$data['home'] = $this->url->link('common/home', $lang);
		$data['contact'] = $this->url->link('information/contact', $lang);
		$data['message'] = $this->customer->isLogged()
			? $this->url->link('account/message', $lang . $token)
			: $this->url->link('information/contact', $lang);
		$data['custom'] = $this->url->link('common/home', $lang) . '#custom';
		$data['studio_logo'] = 'catalog/view/image/craftboat-logo-blue.webp?v=logo1';

		$data['topics'] = [
			['id' => 'getting-started', 'label' => 'Getting Started'],
			['id' => 'orders-minimums', 'label' => 'Orders & Minimums'],
			['id' => 'paying', 'label' => 'Paying'],
			['id' => 'shipping-duties', 'label' => 'Shipping & Duties'],
			['id' => 'damage-returns', 'label' => 'Damage & Returns'],
			['id' => 'custom-private-label', 'label' => 'Custom & Private Label'],
			['id' => 'selling-our-pieces', 'label' => 'Selling Our Pieces'],
		];

		$data['sections'] = [
			[
				'id'    => 'getting-started',
				'title' => 'Getting Started',
				'items' => [
					[
						'q' => 'Who can buy from Craft Boat Wholesale?',
						'a' => 'Any business that sells or uses our pieces: shops, museum stores, concept stores, online shops, interior designers, event planners, hotels and cafés.'
					],
					[
						'q' => 'Do I have to wait for approval?',
						'a' => 'No. Once you share a few details about your store, wholesale pricing is visible. Our team reviews each new account and will be in touch if anything further is needed.'
					],
					[
						'q' => 'I already buy from you on Faire. Can I keep doing that?',
						'a' => 'Yes. Your Faire account stays as it is. Buying here gives you the full collection of 900+ handmade pieces, early access to new collections and a direct line to our studio.'
					],
					[
						'q' => 'I want something for my own home.',
						'a' => 'This site is for businesses. Our retail shop is Seeds of Anaar.'
					],
				]
			],
			[
				'id'    => 'orders-minimums',
				'title' => 'Orders & Minimums',
				'items' => [
					[
						'q' => 'What is the minimum order?',
						'a' => '$500 for your first order and $500 for reorders. You can mix any products.'
					],
					[
						'q' => 'Why do some products have a minimum quantity?',
						'a' => 'Some pieces are packed in sets or cartons. The minimum is shown under each price.'
					],
					[
						'q' => 'What is the difference between Ready to ship and Made to order?',
						'a' => 'Ready-to-ship pieces are in our warehouse and leave in 3–5 days. Made-to-order pieces are made for you; the ship date is shown before you pay.'
					],
					[
						'q' => 'Will my pieces look exactly like the photos?',
						'a' => 'Each piece is marbled, printed or stitched by hand, so patterns and colours vary a little. That is what makes each one unique.'
					],
				]
			],
			[
				'id'    => 'paying',
				'title' => 'Paying',
				'items' => [
					[
						'q' => 'How do I pay?',
						'a' => 'Securely by card (Visa, Mastercard, Amex) at checkout. Your card is charged when the order is placed.'
					],
					[
						'q' => 'Which currency are prices in?',
						'a' => 'US dollars. You can change currency in the header if other options are available.'
					],
				]
			],
			[
				'id'    => 'shipping-duties',
				'title' => 'Shipping & Duties',
				'items' => [
					[
						'q' => 'Where do you ship from?',
						'a' => 'We ship from Jaipur, India. You get a tracking link as soon as your parcel leaves.'
					],
					[
						'q' => 'How long does delivery take?',
						'a' => 'US: 5–10 working days after dispatch. UK, EU and Australia: 7–14 working days.'
					],
					[
						'q' => 'Will I pay import duties?',
						'a' => 'Import duties and taxes may apply depending on your country. They are paid on delivery unless otherwise noted at checkout.'
					],
				]
			],
			[
				'id'    => 'damage-returns',
				'title' => 'Damage & Returns',
				'items' => [
					[
						'q' => 'Something arrived damaged.',
						'a' => 'Send a photo within 7 days of delivery from Orders in your account. We replace it or refund it.'
					],
					[
						'q' => 'Can I return pieces that don\'t sell?',
						'a' => 'Wholesale orders are generally final sale. If something arrives damaged or incorrect, contact the studio and we will make it right.'
					],
				]
			],
			[
				'id'    => 'custom-private-label',
				'title' => 'Custom & Private Label',
				'items' => [
					[
						'q' => 'Can you make a colour or design just for my store?',
						'a' => 'Yes. We make custom colours, private-label products and collections for museums, hotels and brands. Start a custom project and our design team replies within a few working days.'
					],
					[
						'q' => 'What are the minimums for custom work?',
						'a' => 'Custom minimums start from around 100 units per design, depending on the piece. Message the studio for a quote.'
					],
					[
						'q' => 'How long does custom work take?',
						'a' => 'Sampling is usually about 3–4 weeks, then production about 6–8 weeks, depending on the project.'
					],
				]
			],
			[
				'id'    => 'selling-our-pieces',
				'title' => 'Selling Our Pieces',
				'items' => [
					[
						'q' => 'Can I use your photos on my website and Instagram?',
						'a' => 'Yes. Download them from your account. Please tag @craftboat when you share.'
					],
					[
						'q' => 'Can I sell on Amazon or other marketplaces?',
						'a' => 'Please ask the studio before listing on major marketplaces so we can confirm territory and brand guidelines.'
					],
				]
			],
		];

		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('information/faq', $data));
	}
}
