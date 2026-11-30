<?php
/** Deterministic synthetic graph. No runtime values are copied into this file. */
function rs2715_dataset(): array {
    $nodes = [];
    $add = static function ($key, $kind, $fields = [], $meta = []) use (&$nodes) {
        $nodes['rs2715-' . $key] = compact('kind', 'fields', 'meta');
    };
    $add('position-root', 'term', ['taxonomy' => 'job_listing_category', 'parent' => 0]);
    for ($i = 1; $i <= 4; $i++) {
        $add("position-$i", 'term', ['taxonomy' => 'job_listing_category', 'parent' => '@rs2715-position-root']);
    }
    foreach (['candidate' => 8, 'employer' => 3] as $role => $count) {
        for ($i = 1; $i <= $count; $i++) {
            $add("$role-user-$i", 'user', ['role' => $role], ["{$role}_id" => "@rs2715-$role-$i"]);
            $meta = ["_{$role}_user_id" => "@rs2715-$role-user-$i"];
            if ($role === 'candidate') {
                $meta['_raspitajse_candidate_desired_position_ids'] = array_map(
                    static fn($n) => "@rs2715-position-$n", range(1, ($i % 3) + 1)
                );
            }
            $add("$role-$i", 'post', ['post_type' => $role, 'post_status' => 'publish', 'post_author' => "@rs2715-$role-user-$i"], $meta);
        }
    }
    $add('product-1', 'post', ['post_type' => 'product', 'post_status' => 'publish'], ['_price' => '0', '_virtual' => 'yes']);
    for ($i = 1; $i <= 3; $i++) {
        $add("package-$i", 'post', ['post_type' => 'job_package', 'post_status' => 'publish', 'post_author' => "@rs2715-employer-user-$i"], [
            '_job_package_user_id' => "@rs2715-employer-user-$i", '_job_package_product_id' => '@rs2715-product-1',
            '_job_package_order_id' => '0', '_job_package_package_type' => 'job_package',
            '_job_package_package_count' => '0', '_job_package_job_limit' => '4', '_job_package_job_duration' => '30',
        ]);
        foreach (['draft', 'pending', 'publish', 'expired'] as $status) {
            $add("job-$i-$status", 'post', ['post_type' => 'job_listing', 'post_status' => $status, 'post_author' => "@rs2715-employer-user-$i"], [
                '_job_user_package_id' => "@rs2715-package-$i", '_job_package_id' => '@rs2715-product-1',
            ]);
        }
    }
    foreach (['submitted', 'under_review', 'shortlisted', 'interview', 'hired', 'rejected'] as $n => $status) {
        $e = ($n % 3) + 1;
        $add("job-status-$status", 'post', ['post_type' => 'job_listing', 'post_status' => 'publish', 'post_author' => "@rs2715-employer-user-$e"], ['_job_user_package_id' => "@rs2715-package-$e", '_job_package_id' => '@rs2715-product-1']);
    }
    for ($i = 1; $i <= 8; $i++) {
        foreach (['submitted', 'under_review', 'shortlisted', 'interview', 'hired', 'rejected'] as $name) {
            $e = (($i - 1) % 3) + 1;
            $add("application-$i-$name", 'post', ['post_type' => 'job_applicant', 'post_status' => 'publish', 'post_author' => "@rs2715-candidate-user-$i"], [
                '_applicant_candidate_id' => "@rs2715-candidate-$i", '_applicant_job_id' => "@rs2715-job-status-$name", '_raspitajse_application_status' => $name,
            ]);
        }
        $e = (($i - 1) % 3) + 1;
        $add("thread-$i", 'post', ['post_type' => 'private_message', 'post_status' => 'publish', 'post_author' => "@rs2715-candidate-user-$i"], [
            '_sender' => "@rs2715-candidate-user-$i", '_recipient' => "@rs2715-employer-user-$e",
        ]);
        for ($r = 1; $r <= 3; $r++) {
            $author = $r % 2 ? "@rs2715-employer-user-$e" : "@rs2715-candidate-user-$i";
            $add("reply-$i-$r", 'post', ['post_type' => 'private_message', 'post_status' => 'publish', 'post_author' => $author, 'post_parent' => "@rs2715-thread-$i"]);
        }
    }
    $add('attachment-1', 'post', ['post_type' => 'attachment', 'post_status' => 'inherit', 'post_author' => '@rs2715-candidate-user-1', 'post_parent' => '@rs2715-candidate-1'], ['_rs2715_file_mode' => 'no-file']);
    return $nodes;
}
