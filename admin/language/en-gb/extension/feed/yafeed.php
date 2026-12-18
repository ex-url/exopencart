<?php
// Heading
$_['heading_title']          = 'Yandex Market (yafeed)';

// Text
$_['text_extension']         = 'Extensions';
$_['text_success']           = 'Success: You have modified Yandex Market feed!';
$_['text_edit']              = 'Edit Yandex Market feed';
$_['text_cache_cleared']     = 'Yandex Market feed cache cleared!';
$_['text_width']             = 'Width';
$_['text_height']            = 'Height';
$_['text_name']              = 'Product name - name';
$_['text_meta_h1']           = 'HTML tag H1 - meta_h1';
$_['text_meta_title']        = 'HTML tag Title - meta_title';
$_['text_model']             = 'Product code - model';
$_['text_sku']               = 'SKU - sku';
$_['text_upc']               = 'UPC - upc';
$_['text_ean']               = 'EAN - ean';
$_['text_jan']               = 'JAN - jan';
$_['text_isbn']              = 'ISBN - isbn';
$_['text_mpn']               = 'MPN - mpn';
$_['text_select_all']        = 'Select All';
$_['text_unselect_all']      = 'Unselect All';

// Entry
$_['entry_status']           = 'Status';
$_['entry_access_key']       = 'Access key';
$_['entry_shop_name']        = 'Store name';
$_['entry_company']          = 'Company';
$_['entry_name']             = 'Take the name tag from the field';
$_['entry_vendorcode']       = 'Take the vendorCode tag from the field';
$_['entry_image']            = 'Goods with images';
$_['entry_image_resize']     = 'Image resolution';
$_['entry_image_quantity']   = 'Quantity of product pictures';
$_['entry_main_category']    = 'Product with main category';
$_['entry_category']         = 'Categories';
$_['entry_manufacturer']     = 'Manufacturers';
$_['entry_currency']         = 'Offer currency';
$_['entry_in_stock']         = 'Status &quot;Available&quot;';
$_['entry_out_of_stock']     = 'Status &quot;Out of Stock&quot;';
$_['entry_quantity_status']  = 'Unload when quantity is 0';
$_['entry_feed_url']         = 'Feed URL';
$_['entry_cron_url']         = 'Cron URL';

// Button
$_['button_clear_cache']     = 'Clear cache';

// Help
$_['help_access_key']        = 'If empty, the feed is public. If set, add the token GET parameter with this value to the feed URL.';
$_['help_shop_name']         = 'If empty, the store name from the main settings is used.';
$_['help_company']           = 'If empty, the company name from the main settings is used.';
$_['help_name']              = 'By default, the product name.';
$_['help_vendorcode']        = 'By default, SKU.';
$_['help_image']             = 'If yes, products without a main image are not exported.';
$_['help_image_resize']      = 'Yandex requires an image resolution of at least 250x250px. Recommended 600x600px. Maximum 3500x3500px.';
$_['help_image_quantity']    = 'Total number of product images, including the main one. Maximum 10.';
$_['help_main_category']     = 'If yes, only products with a main category are exported. If no, a product is exported if it is shown in at least one selected category.';
$_['help_category']          = 'Check the categories from which to export offers. If none are checked, all products are exported.';
$_['help_manufacturer']      = 'Check the manufacturers from which to export offers. If none are checked, all products are exported.';
$_['help_currency']          = 'Yandex.Market accepts offers in RUR, RUB, USD, BYN, BYR, KZT, EUR, UAH.';
$_['help_in_stock']          = 'Used to set the available attribute.';
$_['help_out_of_stock']      = 'Status for a product with zero stock.';
$_['help_quantity_status']   = 'If yes, products with zero quantity are exported.';
$_['help_feed_url']          = 'Link to the dynamic feed. The static feed is available at: %syafeed.xml after generation.';
$_['help_cron_url']          = 'Link to the cron task for generating the static feed on a schedule.';

// Error
$_['error_image_width']      = 'Specify the width!';
$_['error_image_height']     = 'Specify the height!';
$_['error_image_width_min']  = 'Image width should not be less than 250 pixels!';
$_['error_image_height_min'] = 'Image height should not be less than 250 pixels!';
$_['error_image_width_max']  = 'Image width should not be more than 3500 pixels!';
$_['error_image_height_max'] = 'Image height should not be more than 3500 pixels!';
$_['error_permission']       = 'Warning: You do not have permission to modify Yandex Market feed!';
