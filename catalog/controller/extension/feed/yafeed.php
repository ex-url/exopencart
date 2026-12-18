<?php
class ControllerExtensionFeedYafeed extends Controller {
  public function index() {
    if (!$this->config->get('feed_yafeed_status')) {
      return;
    }

    $settings = $this->config->get('feed_yafeed_settings');

    if (!is_array($settings)) {
      $settings = array();
    }

    $access_key = isset($settings['access_key']) ? trim($settings['access_key']) : '';

    if ($access_key !== '') {
      if (!isset($this->request->get['token']) || !hash_equals($access_key, (string)$this->request->get['token'])) {
        $this->response->addHeader('HTTP/1.1 403 Forbidden');
        $this->response->addHeader('Content-Type: text/plain; charset=utf-8');
        $this->response->setOutput('Forbidden');

        return;
      }
    }

    $this->response->addHeader('Content-Type: application/xml');
    $this->response->setOutput($this->getXML($settings));
  }

  public function generate() {
    $json = array();

    $token = $this->config->get('feed_yafeed_cron_token');

    if (isset($this->request->get['token']) && $token && hash_equals((string)$token, (string)$this->request->get['token']) && $this->config->get('feed_yafeed_status')) {
      $settings = $this->config->get('feed_yafeed_settings');

      if (!is_array($settings)) {
        $settings = array();
      }

      $output = $this->getXML($settings);

      $file = DIR_APPLICATION . '../yafeed.xml';

      if (file_put_contents($file, $output, LOCK_EX) === false) {
        $json['error'] = 'Could not write yafeed.xml!';
      } else {
        $json['success'] = 'Yafeed generated successfully!';
      }
    } else {
      $this->response->addHeader('HTTP/1.1 403 Forbidden');
      $json['error'] = 'Invalid token or yafeed feed is disabled!';
    }

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }

  private function getXML($settings) {
    $this->load->model('extension/feed/yafeed');
    $this->load->model('tool/image');

    $products = $this->model_extension_feed_yafeed->getProducts($settings);

    $name_field = !empty($settings['name']) ? $settings['name'] : 'name';
    $vendorcode_field = !empty($settings['vendorcode']) ? $settings['vendorcode'] : 'sku';

    $offers_currency = isset($settings['currency']) ? $settings['currency'] : $this->config->get('config_currency');

    if (!$offers_currency || !$this->currency->has($offers_currency)) {
      $offers_currency = $this->config->get('config_currency');
    }

    if (!$offers_currency || !$this->currency->has($offers_currency)) {
      return '';
    }

    $decimal_place = $this->currency->getDecimalPlace($offers_currency);
    $shop_currency = $this->config->get('config_currency');

    $in_stock_id = isset($settings['in_stock']) ? (int)$settings['in_stock'] : 7;

    $image_width = isset($settings['image_width']) ? (int)$settings['image_width'] : 600;
    $image_height = isset($settings['image_height']) ? (int)$settings['image_height'] : 600;
    $image_quantity = isset($settings['image_quantity']) ? (int)$settings['image_quantity'] : 10;
    $image_quantity = max(1, min(10, $image_quantity));

    $shop_name = !empty($settings['shop_name']) ? $settings['shop_name'] : $this->config->get('config_name');
    $company = !empty($settings['company']) ? $settings['company'] : $this->config->get('config_owner');

    $output  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $output .= '<yml_catalog date="' . date('c') . '">' . "\n";
    $output .= '<shop>' . "\n";
    $output .= '  <name>' . htmlspecialchars($shop_name, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</name>' . "\n";
    $output .= '  <company>' . htmlspecialchars($company, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</company>' . "\n";
    $output .= '  <url>' . HTTP_SERVER . '</url>' . "\n";
    $output .= '  <categories>' . "\n";
    $output .= $this->getCategoriesXML($products);
    $output .= '  </categories>' . "\n";
    $output .= '  <offers>' . "\n";

    foreach ($products as $product) {
      $name = isset($product[$name_field]) ? trim((string)$product[$name_field]) : '';
      $vendorcode = isset($product[$vendorcode_field]) ? trim((string)$product[$vendorcode_field]) : '';
      $price = ($product['special'] !== null && $product['special'] !== '') ? $product['special'] : $product['price'];

      if ($name === '' || $vendorcode === '' || $price === null || $price === '') {
        continue;
      }

      $category_id = (int)$product['category_id'];
      $url = $this->url->link('product/product', 'product_id=' . $product['product_id']);

      $price = number_format($this->currency->convert($this->tax->calculate($price, $product['tax_class_id']), $shop_currency, $offers_currency), $decimal_place, '.', '');
      $available = ((int)$product['quantity'] > 0 || (int)$product['stock_status_id'] == $in_stock_id) ? 'true' : 'false';

      $pictures = array();

      if (!empty($product['image'])) {
        $image = $this->model_tool_image->resize($product['image'], $image_width, $image_height);

        if ($image) {
          $pictures[] = $image;
        }
      }

      if ($image_quantity > 1 && !empty($product['images'])) {
        foreach ($product['images'] as $product_image) {
          if (count($pictures) >= $image_quantity) {
            break;
          }

          $image = $this->model_tool_image->resize($product_image, $image_width, $image_height);

          if ($image) {
            $pictures[] = $image;
          }
        }
      }

      $output .= '    <offer id="' . (int)$product['product_id'] . '" available="' . $available . '">' . "\n";
      $output .= '      <name>' . htmlspecialchars($name, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</name>' . "\n";

      if (!empty($product['manufacturer'])) {
        $output .= '      <vendor>' . htmlspecialchars($product['manufacturer'], ENT_QUOTES | ENT_XML1, 'UTF-8') . '</vendor>' . "\n";
      }

      $output .= '      <vendorCode>' . htmlspecialchars($vendorcode, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</vendorCode>' . "\n";
      $output .= '      <categoryId>' . $category_id . '</categoryId>' . "\n";
      $output .= '      <price>' . $price . '</price>' . "\n";
      $output .= '      <currencyId>' . htmlspecialchars($offers_currency, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</currencyId>' . "\n";
      $output .= '      <url>' . $url . '</url>' . "\n";

      foreach ($pictures as $picture) {
        $output .= '      <picture>' . $picture . '</picture>' . "\n";
      }

      if (!empty($product['description'])) {
        $output .= '      <description><![CDATA[' . $product['description'] . ']]></description>' . "\n";
      }

      $output .= '    </offer>' . "\n";
    }

    $output .= '  </offers>' . "\n";
    $output .= '</shop>' . "\n";
    $output .= '</yml_catalog>';

    return $output;
  }

  private function getCategoriesXML($products) {
    $categories = $this->model_extension_feed_yafeed->getCategories();

    $category_map = array();

    foreach ($categories as $category) {
      $category_map[$category['category_id']] = $category;
    }

    $used_categories = array();

    foreach ($products as $product) {
      $category_id = (int)$product['category_id'];

      while ($category_id && isset($category_map[$category_id]) && !isset($used_categories[$category_id])) {
        $used_categories[$category_id] = true;
        $category_id = (int)$category_map[$category_id]['parent_id'];
      }
    }

    $children = array();

    foreach ($categories as $category) {
      if (isset($used_categories[$category['category_id']])) {
        $children[(int)$category['parent_id']][] = $category;
      }
    }

    $output = '';
    $stack = isset($children[0]) ? array_reverse($children[0]) : array();

    while ($stack) {
      $category = array_pop($stack);

      $output .= '    <category id="' . (int)$category['category_id'] . '"';

      if ((int)$category['parent_id'] > 0) {
        $output .= ' parentId="' . (int)$category['parent_id'] . '"';
      }

      $output .= '>' . htmlspecialchars($category['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') . '</category>' . "\n";

      if (!empty($children[$category['category_id']])) {
        $stack = array_merge($stack, array_reverse($children[$category['category_id']]));
      }
    }

    return $output;
  }
}
