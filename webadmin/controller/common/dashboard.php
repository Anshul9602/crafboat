<?php
namespace Opencart\Admin\Controller\Common;
/**
 * Faire-style Home dashboard
 *
 * @package Opencart\Admin\Controller\Common
 */
class Dashboard extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 */
	public function index(): void {
		$this->load->language('common/dashboard');

		$this->document->setTitle($this->language->get('heading_title'));

		$token = 'user_token=' . $this->session->data['user_token'];
		$hour = (int)date('G');

		if ($hour < 12) {
			$greeting_key = 'text_greeting_morning';
		} elseif ($hour < 17) {
			$greeting_key = 'text_greeting_afternoon';
		} else {
			$greeting_key = 'text_greeting_evening';
		}

		$firstname = trim((string)$this->user->getFirstName()) ?: 'there';

		$data['greeting'] = sprintf($this->language->get($greeting_key), $firstname);
		$data['see_updates'] = $this->language->get('text_see_updates');
		$data['updates_href'] = $this->url->link('sale/order', $token);

		$data['tip'] = [
			'title' => $this->language->get('text_tip_title'),
			'body'  => $this->language->get('text_tip_body'),
			'link'  => $this->language->get('text_tip_link'),
			'href'  => $this->url->link('catalog/product', $token)
		];

		$data['potential_title'] = $this->language->get('text_potential_title');
		$data['potential_sub'] = $this->language->get('text_potential_sub');
		$data['text_view_all'] = $this->language->get('text_view_all');
		$data['text_beta'] = $this->language->get('text_beta');
		$data['text_no_potential'] = $this->language->get('text_no_potential');
		$data['potential_href'] = $this->url->link('customer/customer', $token . '&tab=potential');
		$data['potentials'] = $this->getHighPotentialCustomers(3);

		$orders = $this->getOpenOrders(6);
		$data['open_orders_title'] = $this->language->get('text_open_orders');
		$open_total = (int)$orders['new_count'] + (int)$orders['unfulfilled_count'];
		$data['open_orders_summary'] = sprintf($this->language->get('text_open_summary'), $open_total);
		$data['text_no_orders'] = $this->language->get('text_no_orders');
		$data['orders_href'] = $this->url->link('sale/order', $token);
		$data['open_orders'] = $orders['rows'];

		$analytics = $this->getSalesAnalytics();
		$data['analytics_title'] = $this->language->get('text_analytics_title');
		$data['analytics_sub'] = $this->language->get('text_analytics_sub');
		$data['report_title'] = $this->language->get('text_report_title');
		$data['report_sub'] = $this->language->get('text_report_sub');
		$data['text_chart_daily'] = $this->language->get('text_chart_daily');
		$data['text_chart_monthly'] = $this->language->get('text_chart_monthly');
		$data['text_chart_status'] = $this->language->get('text_chart_status');
		$data['text_metric_today'] = $this->language->get('text_metric_today');
		$data['text_metric_week'] = $this->language->get('text_metric_week');
		$data['text_metric_month'] = $this->language->get('text_metric_month');
		$data['text_metric_orders'] = $this->language->get('text_metric_orders');
		$data['text_metric_aov'] = $this->language->get('text_metric_aov');
		$data['text_orders_label'] = $this->language->get('text_orders_label');
		$data['reports_href'] = $this->url->link('sale/order', $token);
		$data['analytics'] = $analytics['metrics'];
		$data['charts'] = $analytics['charts'];

		$data['developer_status'] = $this->user->hasPermission('access', 'common/developer');
		$data['user_token'] = $this->session->data['user_token'];
		$data['security'] = $this->load->controller('common/security');

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('common/dashboard', $data));
	}

	/**
	 * @return array{metrics: array<string, mixed>, charts: array<string, mixed>}
	 */
	private function getSalesAnalytics(): array {
		$currency = (string)$this->config->get('config_currency');
		$empty = [
			'metrics' => [
				'today'        => $this->currency->format(0, $currency),
				'today_orders' => 0,
				'week'         => $this->currency->format(0, $currency),
				'week_orders'  => 0,
				'month'        => $this->currency->format(0, $currency),
				'month_orders' => 0,
				'orders_30'    => 0,
				'aov'          => $this->currency->format(0, $currency)
			],
			'charts' => [
				'daily'   => ['labels' => [], 'sales' => [], 'orders' => []],
				'monthly' => ['labels' => [], 'sales' => [], 'orders' => []],
				'status'  => ['labels' => [], 'values' => []]
			]
		];

		try {
			$today = $this->db->query("SELECT COUNT(*) AS `orders`, COALESCE(SUM(`total`), 0) AS `sales` FROM `" . DB_PREFIX . "order` WHERE `order_status_id` > '0' AND DATE(`date_added`) = CURDATE()")->row;
			$week = $this->db->query("SELECT COUNT(*) AS `orders`, COALESCE(SUM(`total`), 0) AS `sales` FROM `" . DB_PREFIX . "order` WHERE `order_status_id` > '0' AND `date_added` >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)")->row;
			$month = $this->db->query("SELECT COUNT(*) AS `orders`, COALESCE(SUM(`total`), 0) AS `sales` FROM `" . DB_PREFIX . "order` WHERE `order_status_id` > '0' AND `date_added` >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)")->row;

			$orders_30 = (int)($month['orders'] ?? 0);
			$sales_30 = (float)($month['sales'] ?? 0);
			$aov = $orders_30 > 0 ? ($sales_30 / $orders_30) : 0;

			$daily_map = [];
			$daily_rows = $this->db->query("SELECT DATE(`date_added`) AS `day`, COUNT(*) AS `orders`, COALESCE(SUM(`total`), 0) AS `sales` FROM `" . DB_PREFIX . "order` WHERE `order_status_id` > '0' AND `date_added` >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) GROUP BY DATE(`date_added`)")->rows;

			foreach ($daily_rows as $row) {
				$daily_map[(string)$row['day']] = [
					'orders' => (int)$row['orders'],
					'sales'  => round((float)$row['sales'], 2)
				];
			}

			$daily_labels = [];
			$daily_sales = [];
			$daily_orders = [];

			for ($i = 29; $i >= 0; $i--) {
				$day = date('Y-m-d', strtotime('-' . $i . ' days'));
				$daily_labels[] = date('M j', strtotime($day));
				$daily_sales[] = $daily_map[$day]['sales'] ?? 0;
				$daily_orders[] = $daily_map[$day]['orders'] ?? 0;
			}

			$monthly_map = [];
			$monthly_rows = $this->db->query("SELECT DATE_FORMAT(`date_added`, '%Y-%m') AS `month`, COUNT(*) AS `orders`, COALESCE(SUM(`total`), 0) AS `sales` FROM `" . DB_PREFIX . "order` WHERE `order_status_id` > '0' AND `date_added` >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 11 MONTH), '%Y-%m-01') GROUP BY DATE_FORMAT(`date_added`, '%Y-%m')")->rows;

			foreach ($monthly_rows as $row) {
				$monthly_map[(string)$row['month']] = [
					'orders' => (int)$row['orders'],
					'sales'  => round((float)$row['sales'], 2)
				];
			}

			$monthly_labels = [];
			$monthly_sales = [];
			$monthly_orders = [];

			for ($i = 11; $i >= 0; $i--) {
				$month_key = date('Y-m', strtotime('first day of -' . $i . ' month'));
				$monthly_labels[] = date('M Y', strtotime($month_key . '-01'));
				$monthly_sales[] = $monthly_map[$month_key]['sales'] ?? 0;
				$monthly_orders[] = $monthly_map[$month_key]['orders'] ?? 0;
			}

			$status_rows = $this->db->query("SELECT COALESCE(`os`.`name`, 'Unknown') AS `name`, COUNT(*) AS `total` FROM `" . DB_PREFIX . "order` `o` LEFT JOIN `" . DB_PREFIX . "order_status` `os` ON (`o`.`order_status_id` = `os`.`order_status_id` AND `os`.`language_id` = '" . (int)$this->config->get('config_language_id') . "') WHERE `o`.`order_status_id` > '0' AND `o`.`date_added` >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) GROUP BY `o`.`order_status_id`, `os`.`name` ORDER BY `total` DESC")->rows;

			$status_labels = [];
			$status_values = [];

			foreach ($status_rows as $row) {
				$status_labels[] = (string)$row['name'];
				$status_values[] = (int)$row['total'];
			}

			return [
				'metrics' => [
					'today'        => $this->currency->format((float)($today['sales'] ?? 0), $currency),
					'today_orders' => (int)($today['orders'] ?? 0),
					'week'         => $this->currency->format((float)($week['sales'] ?? 0), $currency),
					'week_orders'  => (int)($week['orders'] ?? 0),
					'month'        => $this->currency->format($sales_30, $currency),
					'month_orders' => $orders_30,
					'orders_30'    => $orders_30,
					'aov'          => $this->currency->format($aov, $currency)
				],
				'charts' => [
					'daily'   => ['labels' => $daily_labels, 'sales' => $daily_sales, 'orders' => $daily_orders],
					'monthly' => ['labels' => $monthly_labels, 'sales' => $monthly_sales, 'orders' => $monthly_orders],
					'status'  => ['labels' => $status_labels, 'values' => $status_values]
				]
			];
		} catch (\Throwable $e) {
			return $empty;
		}
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function getHighPotentialCustomers(int $limit = 3): array {
		$token = 'user_token=' . $this->session->data['user_token'];

		try {
			$rows = $this->db->query("SELECT `c`.`customer_id`, CONCAT(TRIM(`c`.`firstname`), ' ', TRIM(`c`.`lastname`)) AS `name`, `c`.`firstname`, `c`.`date_added`, COALESCE((SELECT `a`.`company` FROM `" . DB_PREFIX . "address` `a` WHERE `a`.`customer_id` = `c`.`customer_id` ORDER BY `a`.`default` DESC, `a`.`address_id` ASC LIMIT 1), '') AS `company`, (SELECT COUNT(*) FROM `" . DB_PREFIX . "order` `o` WHERE `o`.`customer_id` = `c`.`customer_id` AND `o`.`order_status_id` > '0') AS `orders`, (SELECT COALESCE(SUM(`o`.`total`), 0) FROM `" . DB_PREFIX . "order` `o` WHERE `o`.`customer_id` = `c`.`customer_id` AND `o`.`order_status_id` > '0') AS `volume`, (SELECT MAX(`o`.`date_added`) FROM `" . DB_PREFIX . "order` `o` WHERE `o`.`customer_id` = `c`.`customer_id` AND `o`.`order_status_id` > '0') AS `last_order` FROM `" . DB_PREFIX . "customer` `c` ORDER BY `volume` DESC, `c`.`date_added` DESC LIMIT 40")->rows;
		} catch (\Throwable $e) {
			return [];
		}

		$with_orders = [];

		foreach ($rows as $row) {
			if ((int)$row['orders'] > 0) {
				$with_orders[] = $row;
			}
		}

		usort($with_orders, static function ($a, $b) {
			return (float)$b['volume'] <=> (float)$a['volume'];
		});

		$top_count = max(1, (int)ceil(count($with_orders) * 0.1));
		$top_ids = array_column(array_slice($with_orders, 0, $top_count), 'customer_id');

		$out = [];

		foreach ($rows as $row) {
			$orders = (int)$row['orders'];
			$days = $row['last_order'] ? (int)floor((time() - strtotime($row['last_order'])) / 86400) : null;
			$store = trim((string)$row['company']) !== '' ? trim((string)$row['company']) : trim((string)$row['name']);
			$initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $store) ?: 'C', 0, 1));
			$first = trim((string)$row['firstname']) ?: explode(' ', $store)[0];

			if ($orders > 0 && $days !== null && $days >= 30) {
				$badge = in_array($row['customer_id'], $top_ids, true) ? $this->language->get('text_top_account') : $this->language->get('text_account');
				$insight = "Hasn't ordered in " . $days . " days";
			} elseif ($orders === 0) {
				$badge = $this->language->get('text_lead');
				$insight = 'Has an account but has not ordered yet';
			} elseif ($orders === 1) {
				$badge = $this->language->get('text_new_account');
				$insight = 'Placed their first order recently';
			} else {
				continue;
			}

			$out[] = [
				'badge'   => $badge,
				'initial' => $initial,
				'store'   => $store,
				'insight' => $insight,
				'action'  => 'Message ' . $first,
				'href'    => $this->url->link('customer/message', $token . '&customer_id=' . (int)$row['customer_id'])
			];

			if (count($out) >= $limit) {
				break;
			}
		}

		return $out;
	}

	/**
	 * @return array{rows: array<int, array<string, mixed>>, new_count: int, unfulfilled_count: int}
	 */
	private function getOpenOrders(int $limit = 6): array {
		$token = 'user_token=' . $this->session->data['user_token'];
		$complete = array_map('intval', (array)$this->config->get('config_complete_status'));
		$processing = array_map('intval', (array)$this->config->get('config_processing_status'));

		$exclude = $complete ?: [-1];
		$exclude_sql = implode(',', array_map('intval', $exclude));

		try {
			$total_q = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "order` WHERE `order_status_id` > '0' AND `order_status_id` NOT IN (" . $exclude_sql . ")");
			$unfulfilled = (int)$total_q->row['total'];

			$new_count = 0;
			if ($processing) {
				$proc_sql = implode(',', array_map('intval', $processing));
				$new_count = (int)$this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "order` WHERE `order_status_id` IN (" . $proc_sql . ")")->row['total'];
			}

			$rows = $this->db->query("SELECT `o`.`order_id`, `o`.`firstname`, `o`.`lastname`, `o`.`total`, `o`.`currency_code`, `o`.`currency_value`, `o`.`date_added`, `o`.`order_status_id`, `os`.`name` AS `order_status`, COALESCE((SELECT `a`.`company` FROM `" . DB_PREFIX . "address` `a` WHERE `a`.`customer_id` = `o`.`customer_id` ORDER BY `a`.`default` DESC, `a`.`address_id` ASC LIMIT 1), '') AS `company`, (SELECT COALESCE(SUM(`ot`.`value`), 0) FROM `" . DB_PREFIX . "order_total` `ot` WHERE `ot`.`order_id` = `o`.`order_id` AND `ot`.`code` = 'coupon') AS `discount` FROM `" . DB_PREFIX . "order` `o` LEFT JOIN `" . DB_PREFIX . "order_status` `os` ON (`o`.`order_status_id` = `os`.`order_status_id` AND `os`.`language_id` = '" . (int)$this->config->get('config_language_id') . "') WHERE `o`.`order_status_id` > '0' AND `o`.`order_status_id` NOT IN (" . $exclude_sql . ") ORDER BY `o`.`date_added` DESC LIMIT " . (int)$limit)->rows;
		} catch (\Throwable $e) {
			return ['rows' => [], 'new_count' => 0, 'unfulfilled_count' => 0];
		}

		$out = [];

		foreach ($rows as $row) {
			$is_new = in_array((int)$row['order_status_id'], $processing, true);
			$name = trim((string)$row['company']);
			if ($name === '') {
				$name = trim($row['firstname'] . ' ' . $row['lastname']);
			}

			$discount = abs((float)$row['discount']);
			$order_total = abs((float)$row['total']);
			$discount_label = '';

			if ($discount > 0 && $order_total > 0) {
				$discount_label = (string)round(($discount / max($order_total + $discount, 0.01)) * 100) . '%';
			}

			$out[] = [
				'status'         => $is_new ? $this->language->get('text_status_new') : $this->language->get('text_status_unfulfilled'),
				'status_class'   => $is_new ? 'new' : 'unfulfilled',
				'date'           => date('M j, Y', strtotime($row['date_added'])),
				'customer'       => $name,
				'discount'       => $discount_label,
				'total'          => $this->currency->format($row['total'], $row['currency_code'], $row['currency_value']),
				'href'           => $this->url->link('sale/order.info', $token . '&order_id=' . (int)$row['order_id'])
			];
		}

		return [
			'rows'               => $out,
			'new_count'          => $new_count,
			'unfulfilled_count'  => max(0, $unfulfilled - $new_count)
		];
	}
}
