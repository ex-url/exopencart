<?php
class ControllerExtensionFeedYafeed extends Controller {
  private $error = array();

  public function index() {
    $this->load->language('extension/feed/yafeed');

    $this->document->setTitle($this->language->get('heading_title'));

    $this->load->model('setting/setting');

    if (isset($this->request->post['feed_yafeed_settings'])) {
      if (!is_array($this->request->post['feed_yafeed_settings'])) {
        $this->request->post['feed_yafeed_settings'] = array();
      }

      if (!isset($this->request->post['feed_yafeed_settings']['categories']) || !is_array($this->request->post['feed_yafeed_settings']['categories'])) {
        $this->request->post['feed_yafeed_settings']['categories'] = array();
      }

      if (!isset($this->request->post['feed_yafeed_settings']['manufacturers']) || !is_array($this->request->post['feed_yafeed_settings']['manufacturers'])) {
        $this->request->post['feed_yafeed_settings']['manufacturers'] = array();
      }
    }

    if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
      if (!isset($this->request->post['feed_yafeed_settings']) || !is_array($this->request->post['feed_yafeed_settings'])) {
        $this->request->post['feed_yafeed_settings'] = array();
      }

      $settings = &$this->request->post['feed_yafeed_settings'];

      if (!isset($settings['image_quantity']) || !is_numeric($settings['image_quantity'])) {
        $settings['image_quantity'] = 10;
      }

      $settings['image_quantity'] = max(1, min(10, (int)$settings['image_quantity']));

      if (!empty($settings['access_key'])) {
        $settings['access_key'] = trim($settings['access_key']);
      } else {
        $settings['access_key'] = '';
      }

      if (empty($this->request->post['feed_yafeed_cron_token'])) {
        $this->request->post['feed_yafeed_cron_token'] = $this->config->get('feed_yafeed_cron_token') ? $this->config->get('feed_yafeed_cron_token') : token(32);
      }

      $this->model_setting_setting->editSetting('feed_yafeed', $this->request->post);

      $this->cache->delete('yafeed.products');
      $this->cache->delete('yafeed.categories');

      $this->session->data['success'] = $this->language->get('text_success');

      if (isset($this->request->post['apply']) && $this->request->post['apply'] == 1) {
        $this->response->redirect($this->url->link('extension/feed/yafeed', 'user_token=' . $this->session->data['user_token'], true));
      } else {
        $this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=feed', true));
      }
    }

    if (isset($this->session->data['error'])) {
      $this->error['warning'] = $this->session->data['error'];

      unset($this->session->data['error']);
    }

    $errors = array('warning', 'image_width', 'image_height', 'image_width_min', 'image_height_min', 'image_width_max', 'image_height_max');

    foreach ($errors as $error) {
      if (isset($this->error[$error])) {
        $data['error_' . $error] = $this->error[$error];
      } else {
        $data['error_' . $error] = '';
      }
    }

    if (isset($this->session->data['success'])) {
      $data['success'] = $this->session->data['success'];

      unset($this->session->data['success']);
    } else {
      $data['success'] = '';
    }

    $data['breadcrumbs'] = array();

    $data['breadcrumbs'][] = array(
      'text' => $this->language->get('text_home'),
      'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
    );

    $data['breadcrumbs'][] = array(
      'text' => $this->language->get('text_extension'),
      'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=feed', true)
    );

    $data['breadcrumbs'][] = array(
      'text' => $this->language->get('heading_title'),
      'href' => $this->url->link('extension/feed/yafeed', 'user_token=' . $this->session->data['user_token'], true)
    );

    $data['action'] = $this->url->link('extension/feed/yafeed', 'user_token=' . $this->session->data['user_token'], true);

    $data['clear_cache'] = $this->url->link('extension/feed/yafeed/clearCache', 'user_token=' . $this->session->data['user_token'], true);

    $data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=feed', true);

    if (isset($this->request->post['feed_yafeed_status'])) {
      $data['feed_yafeed_status'] = $this->request->post['feed_yafeed_status'];
    } else {
      $data['feed_yafeed_status'] = $this->config->get('feed_yafeed_status');
    }

    if (isset($this->request->post['feed_yafeed_cron_token']) && $this->request->post['feed_yafeed_cron_token'] !== '') {
      $data['feed_yafeed_cron_token'] = $this->request->post['feed_yafeed_cron_token'];
    } elseif ($this->config->get('feed_yafeed_cron_token')) {
      $data['feed_yafeed_cron_token'] = $this->config->get('feed_yafeed_cron_token');
    } else {
      $data['feed_yafeed_cron_token'] = token(32);
    }

    $defaults = array(
      'shop_name' => '',
      'company' => '',
      'access_key' => '',
      'name' => 'name',
      'vendorcode' => 'sku',
      'image' => '1',
      'image_width' => '600',
      'image_height' => '600',
      'image_quantity' => '10',
      'main_category' => '1',
      'categories' => array(),
      'manufacturers' => array(),
      'currency' => $this->config->get('config_currency'),
      'in_stock' => '7',
      'out_of_stock' => '5',
      'quantity_status' => '0'
    );

    $settings = $defaults;

    $stored = $this->config->get('feed_yafeed_settings');

    if (is_array($stored)) {
      $settings = array_merge($settings, $stored);
    }

    if (isset($this->request->post['feed_yafeed_settings']) && is_array($this->request->post['feed_yafeed_settings'])) {
      $settings = array_merge($settings, $this->request->post['feed_yafeed_settings']);
    }

    $data['feed_yafeed_settings'] = $settings;

    $this->load->model('catalog/category');
    $data['categories'] = $this->model_catalog_category->getCategories();

    $this->load->model('catalog/manufacturer');
    $data['manufacturers'] = $this->model_catalog_manufacturer->getManufacturers();

    $this->load->model('localisation/currency');
    $currencies = $this->model_localisation_currency->getCurrencies();
    $supported_currencies = array_flip(array('RUR', 'RUB', 'USD', 'BYN', 'BYR', 'KZT', 'EUR', 'UAH'));
    $data['currencies'] = array_intersect_key($currencies, $supported_currencies);

    $this->load->model('localisation/stock_status');
    $data['stock_statuses'] = $this->model_localisation_stock_status->getStockStatuses();

    $data['placeholder_shop_name'] = $this->config->get('config_name');
    $data['placeholder_company'] = $this->config->get('config_owner');

    $feed_url = HTTP_CATALOG . 'index.php?route=extension/feed/yafeed';

    if ($settings['access_key'] !== '') {
      $feed_url .= '&token=' . rawurlencode($settings['access_key']);
    }

    $data['feed_url'] = $feed_url;
    $data['cron_url'] = HTTP_CATALOG . 'index.php?route=extension/feed/yafeed/generate&token=' . rawurlencode($data['feed_yafeed_cron_token']);
    $data['help_feed_url'] = sprintf($this->language->get('help_feed_url'), HTTP_CATALOG);

    $data['header'] = $this->load->controller('common/header');
    $data['column_left'] = $this->load->controller('common/column_left');
    $data['footer'] = $this->load->controller('common/footer');

    $this->response->setOutput($this->load->view('extension/feed/yafeed', $data));
  }

  public function clearCache() {
    $this->load->language('extension/feed/yafeed');

    if (!$this->user->hasPermission('modify', 'extension/feed/yafeed')) {
      $this->session->data['error'] = $this->language->get('error_permission');
    } else {
      $this->cache->delete('yafeed.products');
      $this->cache->delete('yafeed.categories');

      $this->session->data['success'] = $this->language->get('text_cache_cleared');
    }

    $this->response->redirect($this->url->link('extension/feed/yafeed', 'user_token=' . $this->session->data['user_token'], true));
  }

  protected function validate() {
    if (!$this->user->hasPermission('modify', 'extension/feed/yafeed')) {
      $this->error['warning'] = $this->language->get('error_permission');
    }

    $settings = isset($this->request->post['feed_yafeed_settings']) && is_array($this->request->post['feed_yafeed_settings']) ? $this->request->post['feed_yafeed_settings'] : array();

    $image_width = isset($settings['image_width']) ? $settings['image_width'] : '';
    $image_height = isset($settings['image_height']) ? $settings['image_height'] : '';

    if ($image_width === '' || !is_numeric($image_width)) {
      $this->error['image_width'] = $this->language->get('error_image_width');
    } elseif ($image_width < 250) {
      $this->error['image_width_min'] = $this->language->get('error_image_width_min');
    } elseif ($image_width > 3500) {
      $this->error['image_width_max'] = $this->language->get('error_image_width_max');
    }

    if ($image_height === '' || !is_numeric($image_height)) {
      $this->error['image_height'] = $this->language->get('error_image_height');
    } elseif ($image_height < 250) {
      $this->error['image_height_min'] = $this->language->get('error_image_height_min');
    } elseif ($image_height > 3500) {
      $this->error['image_height_max'] = $this->language->get('error_image_height_max');
    }

    return !$this->error;
  }
}
