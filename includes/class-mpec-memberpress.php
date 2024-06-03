<?php
if (!defined('ABSPATH')) {
    exit;
}

class MPEC_MemberPress {
    
    public static function get_memberships() {
        $memberships = array();
        
        if (class_exists('MeprProduct')) {
            $products = MeprProduct::get_all();
            foreach ($products as $product) {
                $memberships[] = array(
                    'id' => $product->ID,
                    'name' => $product->post_title
                );
            }
        } else {
            $args = array(
                'post_type' => 'memberpressproduct',
                'posts_per_page' => -1,
                'post_status' => 'publish'
            );
            $posts = get_posts($args);
            foreach ($posts as $post) {
                $memberships[] = array(
                    'id' => $post->ID,
                    'name' => $post->post_title
                );
            }
        }
        
        return $memberships;
    }
    
    public static function get_subscription_statuses() {
        return array(
            'active' => __('Active', 'mp-email-campaign'),
            'pending' => __('Pending', 'mp-email-campaign'),
            'suspended' => __('Suspended', 'mp-email-campaign'),
            'cancelled' => __('Cancelled', 'mp-email-campaign'),
            'expired' => __('Expired', 'mp-email-campaign')
        );
    }
    
    public static function get_members($filters = array()) {
        global $wpdb;
        
        $defaults = array(
            'membership_ids' => array(),
            'statuses' => array(),
            'registered_from' => '',
            'registered_to' => '',
            'search' => '',
            'limit' => 1000,
            'offset' => 0,
            'count_only' => false
        );
        
        $filters = wp_parse_args($filters, $defaults);
        
        $transactions_table = $wpdb->prefix . 'mepr_transactions';
        $users_table = $wpdb->users;
        
        $select = $filters['count_only'] ? 'COUNT(DISTINCT u.ID)' : 'DISTINCT u.ID, u.user_email, u.user_login, u.user_registered, u.display_name';
        
        $sql = "SELECT $select FROM $users_table u";
        
        $has_membership_filter = !empty($filters['membership_ids']) || !empty($filters['statuses']);
        
        if ($has_membership_filter) {
            $sql .= " INNER JOIN $transactions_table t ON u.ID = t.user_id";
        }
        
        $where = array('1=1');
        
        if (!empty($filters['membership_ids'])) {
            $membership_ids = array_map('intval', $filters['membership_ids']);
            $placeholders = implode(',', array_fill(0, count($membership_ids), '%d'));
            $where[] = $wpdb->prepare("t.product_id IN ($placeholders)", $membership_ids);
        }
        
        if (!empty($filters['statuses'])) {
            $statuses = array_map('sanitize_text_field', $filters['statuses']);
            $placeholders = implode(',', array_fill(0, count($statuses), '%s'));
            $where[] = $wpdb->prepare("t.status IN ($placeholders)", $statuses);
        }
        
        if (!empty($filters['registered_from'])) {
            $where[] = $wpdb->prepare("u.user_registered >= %s", $filters['registered_from'] . ' 00:00:00');
        }
        
        if (!empty($filters['registered_to'])) {
            $where[] = $wpdb->prepare("u.user_registered <= %s", $filters['registered_to'] . ' 23:59:59');
        }
        
        if (!empty($filters['search'])) {
            $search = '%' . $wpdb->esc_like($filters['search']) . '%';
            $where[] = $wpdb->prepare(
                "(u.user_email LIKE %s OR u.display_name LIKE %s OR u.user_login LIKE %s)",
                $search, $search, $search
            );
        }
        
        $sql .= ' WHERE ' . implode(' AND ', $where);
        
        if ($filters['count_only']) {
            return (int) $wpdb->get_var($sql);
        }
        
        $sql .= ' ORDER BY u.user_registered DESC';
        $sql .= $wpdb->prepare(' LIMIT %d OFFSET %d', $filters['limit'], $filters['offset']);
        
        $users = $wpdb->get_results($sql);
        
        $members = array();
        foreach ($users as $user) {
            $members[] = self::get_member_data($user);
        }
        
        return $members;
    }
    
    public static function get_member_data($user) {
        $user_id = is_object($user) ? $user->ID : $user;
        
        if (!is_object($user)) {
            $user = get_userdata($user_id);
        }
        
        if (!$user) {
            return null;
        }
        
        $member_data = array(
            'id' => $user->ID,
            'email' => $user->user_email,
            'username' => $user->user_login,
            'display_name' => $user->display_name,
            'first_name' => get_user_meta($user->ID, 'first_name', true),
            'last_name' => get_user_meta($user->ID, 'last_name', true),
            'registered' => $user->user_registered,
            'memberships' => self::get_user_memberships($user->ID)
        );
        
        return $member_data;
    }
    
    public static function get_user_memberships($user_id) {
        global $wpdb;
        
        $memberships = array();
        $transactions_table = $wpdb->prefix . 'mepr_transactions';
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT DISTINCT t.product_id, t.status, p.post_title as name 
             FROM $transactions_table t 
             INNER JOIN {$wpdb->posts} p ON t.product_id = p.ID 
             WHERE t.user_id = %d 
             ORDER BY t.created_at DESC",
            $user_id
        ));
        
        foreach ($results as $row) {
            $memberships[] = array(
                'id' => $row->product_id,
                'name' => $row->name,
                'status' => $row->status
            );
        }
        
        return $memberships;
    }
    
    public static function get_members_by_ids($user_ids) {
        if (empty($user_ids)) {
            return array();
        }
        
        $members = array();
        foreach ($user_ids as $user_id) {
            $member = self::get_member_data($user_id);
            if ($member) {
                $members[] = $member;
            }
        }
        
        return $members;
    }
    
    public static function get_total_members_count() {
        global $wpdb;
        $transactions_table = $wpdb->prefix . 'mepr_transactions';
        
        return (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT user_id) FROM $transactions_table"
        );
    }
    
    public static function prepare_merge_tags($member) {
        $site_name = get_bloginfo('name');
        $site_url = home_url();
        
        $membership_names = array();
        if (!empty($member['memberships'])) {
            foreach ($member['memberships'] as $membership) {
                $membership_names[] = $membership['name'];
            }
        }
        
        return array(
            '{{first_name}}' => !empty($member['first_name']) ? $member['first_name'] : $member['display_name'],
            '{{last_name}}' => $member['last_name'],
            '{{display_name}}' => $member['display_name'],
            '{{email}}' => $member['email'],
            '{{username}}' => $member['username'],
            '{{membership_name}}' => implode(', ', $membership_names),
            '{{site_name}}' => $site_name,
            '{{site_url}}' => $site_url,
            '{{login_url}}' => wp_login_url(),
            '{{date}}' => date_i18n(get_option('date_format')),
            '{{year}}' => date('Y')
        );
    }
    
    public static function get_available_merge_tags() {
        return array(
            '{{first_name}}' => __('Member first name', 'mp-email-campaign'),
            '{{last_name}}' => __('Member last name', 'mp-email-campaign'),
            '{{display_name}}' => __('Member display name', 'mp-email-campaign'),
            '{{email}}' => __('Member email', 'mp-email-campaign'),
            '{{username}}' => __('Member username', 'mp-email-campaign'),
            '{{membership_name}}' => __('Membership name(s)', 'mp-email-campaign'),
            '{{site_name}}' => __('Site name', 'mp-email-campaign'),
            '{{site_url}}' => __('Site URL', 'mp-email-campaign'),
            '{{login_url}}' => __('Login URL', 'mp-email-campaign'),
            '{{date}}' => __('Current date', 'mp-email-campaign'),
            '{{year}}' => __('Current year', 'mp-email-campaign'),
            '{{content}}' => __('Email content placeholder (for templates)', 'mp-email-campaign')
        );
    }
}
