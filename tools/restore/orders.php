<?php
use Automattic\WooCommerce\Utilities\OrderUtil;
use Automattic\WooCommerce\Internal\DataStores\Orders\DataSynchronizer;
use Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore;
if (!defined('ABSPATH') || !is_file('/tmp/rs2715-disposable')) exit(2);
function actual_store($hpos){
    $class=$hpos?OrdersTableDataStore::class:WC_Order_Data_Store_CPT::class;
    return OrderUtil::custom_orders_table_usage_is_enabled()===$hpos
        && WC_Data_Store::load('order')->get_current_class_name()===$class;
}
function check_storage(){
    $hpos=getenv('ORDER_MODE')==='hpos';
    $sync=wc_get_container()->get(DataSynchronizer::class);
    if($hpos && getenv('PHASE')==='capture') proof($sync->create_database_tables());
    proof(!$sync->data_sync_is_enabled() && !$sync->background_sync_is_enabled());
    proof(actual_store($hpos) && !actual_store(!$hpos));
    if($hpos) proof($sync->check_orders_table_exists());
}
function samples(){
    return [
        [0,'pending','EUR','12.50','Test A','RS',1],
        [3,'on-hold','USD','37.25','Test B','US',2],
    ];
}
function make_orders($users,$product){
    $records=[];
    foreach(samples() as $i=>[$actor,$status,$currency,$amount,$city,$country,$qty]){
        $pid=$product;
        if($i){
            $other=new WC_Product_Simple();
            $other->set_name('Example item');
            $other->set_regular_price('18.625');
            $pid=$other->save();
        }
        $o=wc_create_order(['customer_id'=>$users[$actor][0],'status'=>$status]);
        proof($o instanceof WC_Order);
        $o->set_currency($currency);
        $o->set_billing_city($city);
        $o->set_billing_country($country);
        $o->set_shipping_city($city);
        $o->set_shipping_country($country);
        $o->update_meta_data('_drill_variant','variant-'.$i);
        $line=$o->add_product(wc_get_product($pid),$qty,['subtotal'=>$amount,'total'=>$amount]);
        $o->set_total($amount);
        proof($line && $o->save());
        $records[]=[$o->get_id(),$pid,$line];
    }
    return $records;
}
function inspect_orders($records,$users){
    global $wpdb;
    $hpos=getenv('ORDER_MODE')==='hpos';
    proof(count($records)===2 && $records[0][0]!==$records[1][0] && $records[0][1]!==$records[1][1]);
    foreach(samples() as $i=>[$actor,$status,$currency,$amount,$city,$country,$qty]){
        [$id,$pid,$line]=$records[$i];
        $o=wc_get_order($id);
        proof($o && !$o->is_paid() && !$o->get_transaction_id() && $o->get_customer_id()===$users[$actor][0]);
        proof($o->get_status()===$status && $o->get_currency()===$currency && (float)$o->get_total()===(float)$amount);
        proof($o->get_billing_city()===$city && $o->get_billing_country()===$country
            && $o->get_shipping_city()===$city && $o->get_shipping_country()===$country);
        proof($o->get_meta('_drill_variant')==='variant-'.$i);
        $items=$o->get_items();
        proof(count($items)===1 && isset($items[$line]) && $items[$line]->get_product_id()===$pid
            && $items[$line]->get_quantity()===$qty && (float)$items[$line]->get_total()===(float)$amount);
        $type=$wpdb->get_var($wpdb->prepare("SELECT post_type FROM $wpdb->posts WHERE ID=%d",$id));
        proof($type===($hpos?'shop_order_placehold':'shop_order'));
        if($hpos){
            proof(!$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $wpdb->postmeta WHERE post_id=%d AND meta_key IN ('_order_total','_drill_variant','_customer_user')",$id)));
            foreach(['wc_orders'=>'id','wc_order_addresses'=>'order_id','wc_order_operational_data'=>'order_id','wc_orders_meta'=>'order_id'] as $table=>$field){
                proof((int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}{$table} WHERE {$field}=%d",$id))>=1);
            }
        }
    }
}
if(PHP_SAPI==='cli') check_storage();
