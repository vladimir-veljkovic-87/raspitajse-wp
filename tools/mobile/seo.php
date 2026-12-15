<?php
if (PHP_SAPI!=='cli' || !defined('ABSPATH') || !is_file('/tmp/rs2715-disposable')
    || glob('/sys/class/net/*')!==['/sys/class/net/lo']) exit(1);
$id=(int)file_get_contents('/tmp/seo-job');
if (!$id || get_post_type($id)!=='job_listing') exit(2);
$op=$argv[2]??'';
if ($op==='enable') {
    touch('/tmp/seo-mode');
    echo wp_json_encode([$id,get_permalink($id),get_the_title($id),current_datetime()->format('Y-m-d')]);
    exit;
}
if ($op==='disable') {
    unlink('/tmp/seo-mode');
    exit;
}
if (!in_array($op,['active','expired','filled','draft','private','incomplete'],true)) exit(3);
$status=in_array($op,['draft','private'],true)?$op:'publish';
if (get_post_status($id)!==$status && !wp_update_post(['ID'=>$id,'post_status'=>$status])) exit(4);
update_post_meta($id,'_job_expiry_date',current_datetime()->modify($op==='expired'?'-1 day':'+0 days')->format('Y-m-d'));
update_post_meta($id,'_job_filled',$op==='filled'?'1':'0');
update_post_meta($id,'_job_map_location_properties',$op==='incomplete'?[]:['city'=>'Beograd','country_code'=>'rs']);
exit;
