<?php
/** Physical storage contract; optional storage never implies plugin activation. */
function rs_schema_tables(): array {
    return [
        'users' => ['ID', 'user_login', 'user_email'],
        'usermeta' => ['umeta_id', 'user_id', 'meta_key', 'meta_value'],
        'posts' => ['ID', 'post_author', 'post_parent', 'post_type', 'post_status'],
        'postmeta' => ['meta_id', 'post_id', 'meta_key', 'meta_value'],
        'terms' => ['term_id', 'name', 'slug'],
        'term_taxonomy' => ['term_taxonomy_id', 'term_id', 'taxonomy', 'parent'],
        'term_relationships' => ['object_id', 'term_taxonomy_id'],
        'termmeta' => ['meta_id', 'term_id', 'meta_key', 'meta_value'],
        'options' => ['option_id', 'option_name', 'option_value'],
        'actionscheduler_actions' => ['action_id', 'hook', 'status', 'group_id', 'claim_id'],
        'actionscheduler_claims' => ['claim_id'],
        'actionscheduler_groups' => ['group_id', 'slug'],
        'actionscheduler_logs' => ['log_id', 'action_id'],
        'woocommerce_order_items' => ['order_item_id', 'order_id', 'order_item_type'],
        'woocommerce_order_itemmeta' => ['meta_id', 'order_item_id', 'meta_key', 'meta_value'],
        'wc_orders' => ['id', 'type', 'status', 'customer_id', 'parent_order_id'],
        'wc_order_addresses' => ['id', 'order_id', 'address_type'],
        'wc_order_operational_data' => ['id', 'order_id'],
        'wc_orders_meta' => ['id', 'order_id', 'meta_key', 'meta_value'],
        'woocommerce_sessions' => ['session_id', 'session_key'],
        'woocommerce_payment_tokens' => ['token_id', 'user_id'],
        'woocommerce_payment_tokenmeta' => ['meta_id', 'payment_token_id'],
        'wc_product_meta_lookup' => ['product_id'],
        'wc_order_stats' => ['order_id'],
        'wc_customer_lookup' => ['customer_id'],
        'wc_reserved_stock' => ['order_id', 'product_id'],
        'wc_webhooks' => ['webhook_id'],
        'wpforms_payments' => ['id', 'form_id'],
        'wpforms_payment_meta' => ['id', 'payment_id'],
        'wpforms_analytics_snapshots' => ['id'],
        'wpforms_analytics_forms' => ['form_id', 'period_date'],
        'wpforms_entries' => ['entry_id', 'form_id'],
    ];
}
function rs_schema_unique(): array {
    return ['options' => [['option_name']], 'term_taxonomy' => [['term_id', 'taxonomy']],
        'woocommerce_sessions' => [['session_key']], 'wc_order_addresses' => [['address_type', 'order_id']],
        'wc_order_operational_data' => [['order_id']]];
}
function rs_schema_models(): array {
    $post = ['posts', 'postmeta'];
    $identity = ['users', 'usermeta', 'posts', 'postmeta'];
    return [
        'action_scheduler' => ['actionscheduler_actions', 'actionscheduler_claims', 'actionscheduler_groups', 'actionscheduler_logs'],
        'applications' => $identity,
        'attachments' => $post,
        'candidate_profiles' => $identity,
        'desired_positions' => ['posts', 'postmeta', 'terms', 'term_taxonomy'],
        'employer_profiles' => $identity,
        'jobs' => array_merge($identity, ['terms', 'term_taxonomy', 'term_relationships']),
        'messages' => $identity,
        'notifications_scheduler' => ['posts', 'postmeta', 'options'],
        'options' => ['options'],
        'packages_entitlements' => $identity,
        'posts_meta' => $post,
        'terms' => ['terms', 'term_taxonomy', 'term_relationships', 'termmeta'],
        'users_meta' => ['users', 'usermeta'],
        'woocommerce_operational' => ['woocommerce_sessions', 'woocommerce_payment_tokens', 'woocommerce_payment_tokenmeta', 'wc_product_meta_lookup', 'wc_order_stats', 'wc_customer_lookup', 'wc_reserved_stock', 'wc_webhooks'],
        'woocommerce_orders' => ['posts', 'postmeta', 'woocommerce_order_items', 'woocommerce_order_itemmeta'],
        'wpforms_contact_spam' => ['posts', 'postmeta'],
    ];
}
function rs_schema_optional(): array {
    return ['woocommerce_orders' => ['wc_orders', 'wc_order_addresses', 'wc_order_operational_data', 'wc_orders_meta'],
        'wpforms_contact_spam' => ['wpforms_payments', 'wpforms_payment_meta', 'wpforms_analytics_snapshots', 'wpforms_analytics_forms', 'wpforms_entries']];
}
function rs_schema_relations(): array {
    return ['applications' => ['applicant_candidate_to_profile', 'applicant_job_to_listing', 'listing_author_to_employer_user'],
        'messages' => ['reply_parent_to_thread', 'thread_sender_to_user', 'thread_recipient_to_user'],
        'candidate_profiles' => ['candidate_user_meta_reverse_link'], 'employer_profiles' => ['employer_user_meta_reverse_link'],
        'desired_positions' => ['candidate_preference_to_child_term', 'child_term_to_parent'],
        'packages_entitlements' => ['package_user_to_user', 'package_product_to_product', 'package_order_to_order', 'job_to_user_package'],
        'attachments' => ['attachment_parent_to_post', 'attachment_meta_to_file_reference'],
        'woocommerce_orders' => ['item_to_order', 'itemmeta_to_item', 'hpos_meta_address_to_order']];
}
