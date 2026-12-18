<?php
class ModelExtensionFeedYafeed extends Model {
  public function getCategories() {
    $categories = $this->cache->get('yafeed.categories');

    if ($categories !== false) {
      return $categories;
    }

    $query = $this->db->query("SELECT c.category_id, c.parent_id, cd.name FROM " . DB_PREFIX . "category c LEFT JOIN " . DB_PREFIX . "category_description cd ON (c.category_id = cd.category_id) LEFT JOIN " . DB_PREFIX . "category_to_store c2s ON (c.category_id = c2s.category_id) WHERE cd.language_id = '" . (int)$this->config->get('config_language_id') . "' AND c2s.store_id = '" . (int)$this->config->get('config_store_id') . "' AND c.status = '1' ORDER BY c.sort_order ASC, c.category_id ASC");

    $categories = $query->rows;

    $this->cache->set('yafeed.categories', $categories);

    return $categories;
  }

  public function getProducts($settings = array()) {
    $products = $this->cache->get('yafeed.products');

    if ($products !== false) {
      return $products;
    }

    $allowed_categories = array();

    if (!empty($settings['categories']) && is_array($settings['categories'])) {
      foreach ($settings['categories'] as $category_id) {
        $category_id = (int)$category_id;

        if ($category_id > 0) {
          $allowed_categories[] = $category_id;
        }
      }
    }

    $allowed_manufacturers = array();

    if (!empty($settings['manufacturers']) && is_array($settings['manufacturers'])) {
      foreach ($settings['manufacturers'] as $manufacturer_id) {
        $manufacturer_id = (int)$manufacturer_id;

        if ($manufacturer_id > 0) {
          $allowed_manufacturers[] = $manufacturer_id;
        }
      }
    }

    $main_category = !empty($settings['main_category']);
    $out_of_stock_id = isset($settings['out_of_stock']) ? (int)$settings['out_of_stock'] : 5;
    $quantity_status = !empty($settings['quantity_status']);

    $category_conditions = array();

    if ($allowed_categories) {
      $category_conditions[] = "p2c.category_id IN (" . implode(',', $allowed_categories) . ")";
    }

    if ($main_category) {
      $category_conditions[] = "p2c.main_category = '1'";
    }

    $sql  = "SELECT p.product_id, p.model, p.sku, p.upc, p.ean, p.jan, p.isbn, p.mpn, p.location, p.quantity, p.stock_status_id, p.image, p.tax_class_id, p.price, pd.name, pd.description, pd.meta_title, pd.meta_description, pd.meta_keyword, pd.meta_h1, m.name AS manufacturer,";
    $sql .= " (SELECT ps.price FROM " . DB_PREFIX . "product_special ps WHERE ps.product_id = p.product_id AND ps.customer_group_id = '" . (int)$this->config->get('config_customer_group_id') . "' AND ((ps.date_start = '0000-00-00' OR ps.date_start < NOW()) AND (ps.date_end = '0000-00-00' OR ps.date_end > NOW())) ORDER BY ps.priority ASC, ps.price ASC LIMIT 1) AS special";
    $sql .= " FROM " . DB_PREFIX . "product p";
    $sql .= " LEFT JOIN " . DB_PREFIX . "product_description pd ON (p.product_id = pd.product_id)";
    $sql .= " LEFT JOIN " . DB_PREFIX . "product_to_store p2s ON (p.product_id = p2s.product_id)";
    $sql .= " LEFT JOIN " . DB_PREFIX . "manufacturer m ON (p.manufacturer_id = m.manufacturer_id)";
    $sql .= " WHERE pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";
    $sql .= " AND p2s.store_id = '" . (int)$this->config->get('config_store_id') . "'";
    $sql .= " AND p.status = '1'";
    $sql .= " AND p.date_available <= NOW()";

    $exists_sql = "SELECT 1 FROM " . DB_PREFIX . "product_to_category p2c WHERE p2c.product_id = p.product_id";

    if ($category_conditions) {
      $exists_sql .= " AND " . implode(" AND ", $category_conditions);
    }

    $sql .= " AND EXISTS (" . $exists_sql . ")";

    if ($allowed_manufacturers) {
      $sql .= " AND p.manufacturer_id IN (" . implode(',', $allowed_manufacturers) . ")";
    }

    if (!empty($settings['image'])) {
      $sql .= " AND p.image != ''";
    }

    if ($quantity_status) {
      $sql .= " AND (p.quantity >= 0 OR p.stock_status_id != '" . (int)$out_of_stock_id . "')";
    } else {
      $sql .= " AND (p.quantity > 0 OR p.stock_status_id != '" . (int)$out_of_stock_id . "')";
    }

    $sql .= " ORDER BY p.product_id ASC";

    $query = $this->db->query($sql);

    $products = array();

    if (!$query->rows) {
      $this->cache->set('yafeed.products', $products);

      return $products;
    }

    $product_ids = array();

    foreach ($query->rows as $row) {
      $products[$row['product_id']] = $row;
      $product_ids[] = (int)$row['product_id'];
    }

    $category_sql = "SELECT product_id, category_id FROM " . DB_PREFIX . "product_to_category WHERE product_id IN (" . implode(',', $product_ids) . ")";

    if ($allowed_categories) {
      $category_sql .= " AND category_id IN (" . implode(',', $allowed_categories) . ")";
    }

    if ($main_category) {
      $category_sql .= " AND main_category = '1'";
    }

    $category_sql .= " ORDER BY product_id ASC, main_category DESC, category_id ASC";

    $category_query = $this->db->query($category_sql);

    $product_categories = array();

    foreach ($category_query->rows as $row) {
      if (!isset($product_categories[$row['product_id']])) {
        $product_categories[$row['product_id']] = (int)$row['category_id'];
      }
    }

    foreach ($products as $product_id => $product) {
      if (isset($product_categories[$product_id])) {
        $products[$product_id]['category_id'] = $product_categories[$product_id];
      } else {
        unset($products[$product_id]);
      }
    }

    $product_ids = array_keys($products);

    $images = array();

    if ($product_ids) {
      $image_query = $this->db->query("SELECT product_id, image FROM " . DB_PREFIX . "product_image WHERE product_id IN (" . implode(',', array_map('intval', $product_ids)) . ") ORDER BY product_id ASC, sort_order ASC");

      foreach ($image_query->rows as $row) {
        $images[$row['product_id']][] = $row['image'];
      }
    }

    foreach ($products as $product_id => $product) {
      if (isset($images[$product_id])) {
        $products[$product_id]['images'] = $images[$product_id];
      } else {
        $products[$product_id]['images'] = array();
      }
    }

    $products = array_values($products);

    $this->cache->set('yafeed.products', $products);

    return $products;
  }
}
