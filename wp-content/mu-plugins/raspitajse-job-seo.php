<?php
/** Plugin Name: Raspitajse public job listings */
defined('ABSPATH') || exit;

final class Raspitajse_Public_Jobs {
    public static function active($job) {
        if (!$job instanceof WP_Post || $job->post_type!=='job_listing' || $job->post_status!=='publish'
            || $job->post_password!=='' || get_post_meta($job->ID,'_job_filled',true)) return false;
        $dates=array_unique(get_post_meta($job->ID,'_job_expiry_date',false));
        if (count($dates)>1) return false;
        $raw=get_post_meta($job->ID,'_job_expiry_date',true);
        if ($raw==='') return true;
        if (!is_string($raw)) return false;
        $day=DateTimeImmutable::createFromFormat('!Y-m-d',$raw,wp_timezone());
        return $day && $day->format('Y-m-d')===$raw && $raw>=current_datetime()->format('Y-m-d');
    }

    // Filter before pagination. Never constrain the employer's application history query.
    public static function where($where,$query) {
        global $wpdb;
        if (!$query->get('rs_public_jobs') && !($query->is_main_query() && !is_admin()
            && ($query->is_search() || $query->is_post_type_archive('job_listing')))) return $where;
        $p=$wpdb->posts;
        return $where.$wpdb->prepare(" AND ($p.post_type <> 'job_listing' OR
            ($p.post_status='publish' AND $p.post_password='' AND NOT EXISTS (
                SELECT 1 FROM $wpdb->postmeta j WHERE j.post_id=$p.ID AND
                ((j.meta_key='_job_filled' AND j.meta_value NOT IN ('','0')) OR
                 (j.meta_key='_job_expiry_date' AND j.meta_value<>'' AND
                   (j.meta_value < %s OR j.meta_value NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
                    OR LAST_DAY(j.meta_value) IS NULL OR DAY(j.meta_value) NOT BETWEEN 1 AND DAY(LAST_DAY(j.meta_value)))))
            )))",current_datetime()->format('Y-m-d'));
    }

    public static function schema($data,$job) {
        if (!$data || !self::active($job) || get_queried_object_id()!==$job->ID) return [];
        $geo=get_post_meta($job->ID,'_job_map_location_properties',true);
        $city=trim((string)($geo['city']??''));
        $country=strtoupper((string)($geo['country_code']??''));
        $places=wp_get_post_terms($job->ID,'job_listing_location',['fields'=>'names']);
        $date=get_post_datetime($job);
        $company=WP_Job_Board_Pro_Structured_Data::get_company_name($job);
        $title=wp_strip_all_tags($job->post_title);
        $description=trim(wp_strip_all_tags(strip_shortcodes(str_replace('</p>',' ', $job->post_content)),true));
        if (!$date || !$company || !$title || !$description || !$city || !preg_match('/^[A-Z]{2}$/D',$country)
            || is_wp_error($places) || !in_array($city,$places,true)
            || preg_match('~@|https?://|(?:token|nonce)=|\+?[0-9][0-9 ()-]{8,}~i',"$title $company $description $city")) return [];
        $schema=['@context'=>'https://schema.org','@type'=>'JobPosting','url'=>get_permalink($job),
            'title'=>$title,'description'=>$description,'datePosted'=>$date->format(DATE_ATOM),
            'hiringOrganization'=>['@type'=>'Organization','name'=>$company],
            'jobLocation'=>['@type'=>'Place','address'=>['@type'=>'PostalAddress',
                'addressLocality'=>$city,'addressCountry'=>$country]]];
        $expiry=get_post_meta($job->ID,'_job_expiry_date',true);
        if ($expiry!=='') $schema['validThrough']=(new DateTimeImmutable($expiry.' 23:59:59',wp_timezone()))->format(DATE_ATOM);
        return $schema;
    }
}
add_filter('posts_where',[Raspitajse_Public_Jobs::class,'where'],99,2);
add_action('wp_job_board_pro_before_job_content',static function($id) {
    if (!is_singular('job_listing') || !Raspitajse_Public_Jobs::active(get_post($id))) return;
    $company=WP_Job_Board_Pro_Structured_Data::get_company_name(get_post($id));
    $expiry=get_post_meta($id,'_job_expiry_date',true);
    $parts=[$company,sprintf(__('Objavljeno %s','raspitajse'),get_the_date('d.m.Y.',$id))];
    if ($expiry) $parts[]=sprintf(__('Rok za prijavu %s','raspitajse'),(new DateTimeImmutable($expiry,wp_timezone()))->format('d.m.Y.'));
    echo '<p class="rs-job-dates">'.esc_html(implode(' · ',array_filter($parts))).'</p>';
});
add_filter('wp-job-board-pro-job_listing-query-args',static function($args) {
    if (!is_admin() && (is_post_type_archive('job_listing') || is_search() || is_tax(get_object_taxonomies('job_listing')))) {
        $args['rs_public_jobs']=true;
    }
    return $args;
});
add_filter('wp_sitemaps_posts_query_args',static function($args,$type) {
    if ($type==='job_listing') {
        $args['rs_public_jobs']=true;
        $args['suppress_filters']=false;
    }
    return $args;
},10,2);
add_filter('aioseo_sitemap_post',static function($entry,$id,$type) {
    return $type==='job_listing' && !Raspitajse_Public_Jobs::active(get_post($id)) ? [] : $entry;
},99,3);
add_filter('aioseo_sitemap_posts',static fn($entries)=>array_values(array_filter($entries)),100);
add_filter('wp_job_board_pro_get_job_listing_structured_data',[Raspitajse_Public_Jobs::class,'schema'],99,2);
add_filter('aioseo_schema_output',static function($graph) {
    if (!is_singular('job_listing') && !is_post_type_archive('job_listing')) return $graph;
    return array_values(array_filter($graph,static fn($node)=>!in_array('JobPosting',(array)($node['@type']??[]),true)));
},99);
add_action('template_redirect',static function() {
    if (!is_singular('job_listing') || is_preview()) return;
    $job=get_queried_object();
    if ($job->post_status!=='publish' || $job->post_password!=='' || Raspitajse_Public_Jobs::active($job)) return;
    status_header(410);
    nocache_headers();
    header('X-Robots-Tag: noindex');
    wp_die(esc_html__('Oglas više nije aktivan.','raspitajse'),'', ['response'=>410]);
},1);
foreach (['internal','email'] as $method) {
    add_action('wjbp_ajax_wp_job_board_pro_ajax_apply_'.$method,static function(){
        $id=$_POST['job_id']??'';
        if (!is_string($id) || !ctype_digit($id) || !(int)$id || !Raspitajse_Public_Jobs::active(get_post((int)$id))) {
            wp_send_json(['status'=>false,'msg'=>__('Oglas više nije aktivan.','raspitajse')],403);
        }
    },-200);
}
