<?php
if (!defined('ABSPATH')) {
    exit;
}

class MPEC_Email_Sender {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('mpec_process_email_queue', array($this, 'process_queue'));
    }
    
    public function send_campaign($campaign_id, $member_ids = array()) {
        $campaign = MPEC_Database::get_campaign($campaign_id);
        
        if (!$campaign) {
            return new WP_Error('invalid_campaign', __('Campaign not found', 'mp-email-campaign'));
        }
        
        if (empty($member_ids)) {
            $filters = !empty($campaign->filters) ? json_decode($campaign->filters, true) : array();
            $members = MPEC_MemberPress::get_members($filters);
        } else {
            $members = MPEC_MemberPress::get_members_by_ids($member_ids);
        }
        
        if (empty($members)) {
            return new WP_Error('no_members', __('No members found for this campaign', 'mp-email-campaign'));
        }
        
        $template = null;
        if (!empty($campaign->template_id)) {
            $template = MPEC_Database::get_template($campaign->template_id);
        }
        
        $queued = 0;
        foreach ($members as $member) {
            $merge_tags = MPEC_MemberPress::prepare_merge_tags($member);
            
            $content = $campaign->content;
            $subject = $campaign->subject;
            
            if ($template) {
                $content = str_replace('{{content}}', $content, $template->content);
            }
            
            foreach ($merge_tags as $tag => $value) {
                $subject = str_replace($tag, $value, $subject);
                $content = str_replace($tag, $value, $content);
            }
            
            MPEC_Database::add_to_queue(
                $campaign_id,
                $member['id'],
                $member['email'],
                $subject,
                $content
            );
            
            $queued++;
        }
        
        MPEC_Database::save_campaign(array(
            'id' => $campaign_id,
            'total_recipients' => $queued,
            'status' => 'sending'
        ));
        
        if (!wp_next_scheduled('mpec_process_email_queue')) {
            wp_schedule_event(time(), 'mpec_every_minute', 'mpec_process_email_queue');
        }
        
        return $queued;
    }
    
    public function process_queue() {
        $queue_items = MPEC_Database::get_pending_queue(20);
        
        if (empty($queue_items)) {
            wp_clear_scheduled_hook('mpec_process_email_queue');
            return;
        }
        
        foreach ($queue_items as $item) {
            $result = $this->send_single_email(
                $item->email,
                $item->subject,
                $item->content
            );
            
            if ($result) {
                MPEC_Database::update_queue_status($item->id, 'sent');
                MPEC_Database::log_email(
                    $item->campaign_id,
                    $item->user_id,
                    $item->email,
                    'sent'
                );
                
                $this->update_campaign_sent_count($item->campaign_id);
            } else {
                MPEC_Database::update_queue_status($item->id, 'failed');
                MPEC_Database::log_email(
                    $item->campaign_id,
                    $item->user_id,
                    $item->email,
                    'failed',
                    'Failed to send email'
                );
            }
        }
        
        $this->check_campaign_completion();
    }
    
    private function send_single_email($to, $subject, $content) {
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
        );
        
        $headers = apply_filters('mpec_email_headers', $headers);
        
        $content = $this->wrap_email_content($content);
        
        $content = apply_filters('mpec_email_content', $content);
        
        return wp_mail($to, $subject, $content, $headers);
    }
    
    private function wrap_email_content($content) {
        $wrapper = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
        .email-wrapper { max-width: 600px; margin: 0 auto; padding: 20px; }
        img { max-width: 100%; height: auto; }
        a { color: #0073aa; }
    </style>
</head>
<body>
    <div class="email-wrapper">
        ' . $content . '
    </div>
</body>
</html>';
        
        return $wrapper;
    }
    
    private function update_campaign_sent_count($campaign_id) {
        global $wpdb;
        $campaigns_table = $wpdb->prefix . 'mpec_campaigns';
        
        $wpdb->query($wpdb->prepare(
            "UPDATE $campaigns_table SET sent_count = sent_count + 1 WHERE id = %d",
            $campaign_id
        ));
    }
    
    private function check_campaign_completion() {
        global $wpdb;
        $campaigns_table = $wpdb->prefix . 'mpec_campaigns';
        $queue_table = $wpdb->prefix . 'mpec_email_queue';
        
        $sending_campaigns = $wpdb->get_col(
            "SELECT id FROM $campaigns_table WHERE status = 'sending'"
        );
        
        foreach ($sending_campaigns as $campaign_id) {
            $pending = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $queue_table WHERE campaign_id = %d AND status = 'pending'",
                $campaign_id
            ));
            
            if ($pending == 0) {
                $wpdb->update(
                    $campaigns_table,
                    array('status' => 'completed'),
                    array('id' => $campaign_id)
                );
            }
        }
    }
    
    public function send_test_email($to, $subject, $content, $template_id = 0) {
        if ($template_id) {
            $template = MPEC_Database::get_template($template_id);
            if ($template) {
                $content = str_replace('{{content}}', $content, $template->content);
            }
        }
        
        $current_user = wp_get_current_user();
        $test_member = array(
            'id' => $current_user->ID,
            'email' => $to,
            'username' => $current_user->user_login,
            'display_name' => $current_user->display_name,
            'first_name' => $current_user->first_name ?: 'Test',
            'last_name' => $current_user->last_name ?: 'User',
            'memberships' => array(array('name' => 'Test Membership'))
        );
        
        $merge_tags = MPEC_MemberPress::prepare_merge_tags($test_member);
        
        foreach ($merge_tags as $tag => $value) {
            $subject = str_replace($tag, $value, $subject);
            $content = str_replace($tag, $value, $content);
        }
        
        return $this->send_single_email($to, $subject, $content);
    }
}

add_filter('cron_schedules', function($schedules) {
    $schedules['mpec_every_minute'] = array(
        'interval' => 60,
        'display' => __('Every Minute', 'mp-email-campaign')
    );
    return $schedules;
});

MPEC_Email_Sender::get_instance();
