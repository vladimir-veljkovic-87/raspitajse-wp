<?php
if (!is_file('/.dockerenv') || !is_file('/tmp/rs27154/disposable')) { exit(1); }
$db = new mysqli('localhost', 'root', '', 'rs27154', 0, '/tmp/rs27154/db.sock');
$options = ['active_plugins' => serialize(['wpforms-lite/wpforms.php']), 'active_sitewide_plugins' => serialize([]),
    'stylesheet' => 'superio-child', 'template' => 'superio', 'woocommerce_custom_orders_table_enabled' => 'no',
    'home' => 'https://example.invalid', 'siteurl' => 'https://example.invalid', 'db_version' => '61833'];
$id = 1;
foreach ($options as $name => $value) {
    $stmt = $db->prepare('INSERT INTO rs27154_options (option_id,option_name,option_value) VALUES (?,?,?)');
    $stmt->bind_param('iss', $id, $name, $value); $stmt->execute(); $id++;
}
echo "PASS: PRIVATE_CONFIGURATION_FIXTURE\n";
