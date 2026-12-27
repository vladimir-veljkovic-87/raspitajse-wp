<?php
if (PHP_SAPI!=='cli' || getenv('PHASE')!=='capture' || ($argv[1]??'')!=='install') exit(2);
require __DIR__.'/../data-readiness/bootstrap.php';
// Persist on the empty source only. Restore must derive the mode from its dump.
add_option('woocommerce_custom_orders_table_enabled',getenv('ORDER_MODE')==='hpos'?'yes':'no');
add_option('woocommerce_custom_orders_table_data_sync_enabled','no');
add_option('woocommerce_custom_orders_table_background_sync_mode','off');
