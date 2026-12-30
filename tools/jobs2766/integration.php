<?php
use Raspitajse\Search\Criteria;
use Raspitajse\Search\WordPressReader;

if (PHP_SAPI !== 'cli' || !is_file('/tmp/trial764')) exit(11);
$reader = new WordPressReader($wpdb);
$day = current_datetime()->format('Y-m-d');
$catalog = array_keys($reader->catalog());
function comparePages($term,$location,$expected) {
    global $reader,$day,$catalog;
    foreach (array_chunk($expected,10) ?: [[]] as $i=>$ids) {
        $p = $reader->find(new Criteria($term,$location,(string)($i+1),$catalog),$day);
        if ($p->total !== count($expected) || array_column($p->items,'id') !== $ids) {
            throw new Exception("Mismatch ".count($expected)." vs ".$p->total);
        }
    }
    echo 'PASS '.count($expected)." rows\n";
}
$all = get_posts(['post_type'=>'job_listing','numberposts'=>-1,'orderby'=>['date'=>'DESC','ID'=>'DESC']]);
$split = $title = $ids = [];
foreach ($all as $job) {
    if (!Raspitajse_Public_Jobs::active($job)) continue;
    $ids[] = $job->ID;
    if (has_term('rs764-split','job_listing_location',$job)) $split[] = $job->ID;
    if (str_contains(mb_strtolower($job->post_title),'recepcioner')) $title[] = $job->ID;
}
comparePages('','',$ids);
comparePages('Recepcioner','',$title);
comparePages('','rs764-split',$split);
comparePages('Recepcioner','rs764-split',array_values(array_intersect($title,$split)));
$expected = [];
foreach (range(1,18) as $i) {
    $new = wp_insert_post(['post_type'=>'job_listing','post_title'=>"ZZ2766 Čačak ПОСАО %_ $i",
        'post_status'=>$i===12?'draft':'publish','post_password'=>$i===13?'locked':'',
        'post_date'=>'2026-12-01 12:00:00']);
    if (!$new) exit(12);
    // A publish hook may force drafts. Set exact storage fixtures only in the restored copy.
    $wpdb->update($wpdb->posts, ['post_status'=>$i===12?'draft':'publish',
        'post_password'=>$i===13?'locked':'','post_date'=>'2026-12-01 12:00:00'], ['ID'=>$new]);
    clean_post_cache($new);
    delete_post_meta($new,'_job_expiry_date');
    update_post_meta($new,'_job_filled',$i===14?'1':'0');
    update_post_meta($new,'_job_address','OnlyAddress2766');
    update_post_meta($new,'_job_application_deadline_date','2020-01-01');
    foreach (([1=>[$day],15=>['2020-01-01'],16=>['2030-02-30'],17=>['2030-01-01','2030-02-01'],18=>['bad']][$i]??[]) as $date) {
        add_post_meta($new,'_job_expiry_date',$date);
    }
    if ($i<=11) array_unshift($expected,$new);
    if (in_array($i,[1,10,11,18])) comparePages('zz2766 čačak посао %_','',$expected);
}
foreach (['zz2766 cacak','OnlyAddress2766','zz2766 Čačak ПОСАО x_'] as $term) comparePages($term,'',[]);
