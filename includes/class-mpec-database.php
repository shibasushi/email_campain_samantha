<?php
if (!defined('ABSPATH')) {
    exit;
}

class MPEC_Database {
    
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $campaigns_table = $wpdb->prefix . 'mpec_campaigns';
        $emails_log_table = $wpdb->prefix . 'mpec_email_log';
        $templates_table = $wpdb->prefix . 'mpec_templates';
        $queue_table = $wpdb->prefix . 'mpec_email_queue';
        
        $sql = "CREATE TABLE IF NOT EXISTS $campaigns_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            subject varchar(255) NOT NULL,
            content longtext NOT NULL,
            template_id bigint(20) DEFAULT 0,
            filters longtext,
            total_recipients int(11) DEFAULT 0,
            sent_count int(11) DEFAULT 0,
            status varchar(50) DEFAULT 'draft',
            scheduled_at datetime DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;
        
        CREATE TABLE IF NOT EXISTS $emails_log_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            campaign_id bigint(20) NOT NULL,
            user_id bigint(20) NOT NULL,
            email varchar(255) NOT NULL,
            status varchar(50) DEFAULT 'sent',
            sent_at datetime DEFAULT CURRENT_TIMESTAMP,
            error_message text,
            PRIMARY KEY (id),
            KEY campaign_id (campaign_id),
            KEY user_id (user_id)
        ) $charset_collate;
        
        CREATE TABLE IF NOT EXISTS $templates_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            subject varchar(255) NOT NULL,
            content longtext NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;
        
        CREATE TABLE IF NOT EXISTS $queue_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            campaign_id bigint(20) NOT NULL,
            user_id bigint(20) NOT NULL,
            email varchar(255) NOT NULL,
            subject varchar(255) NOT NULL,
            content longtext NOT NULL,
            status varchar(50) DEFAULT 'pending',
            attempts int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            processed_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            KEY campaign_id (campaign_id),
            KEY status (status)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        self::insert_default_templates();
    }
    
    private static function insert_default_templates() {
        global $wpdb;
        $templates_table = $wpdb->prefix . 'mpec_templates';
        
        $count = $wpdb->get_var("SELECT COUNT(*) FROM $templates_table");
        
        if ($count == 0) {
            $default_templates = array(
                array(
                    'name' => 'Simple Newsletter',
                    'subject' => 'Newsletter from {{site_name}}',
                    'content' => '<div style="max-width: 600px; margin: 0 auto; font-family: Arial, sans-serif;">
<h1 style="color: #333;">Hello {{first_name}},</h1>
<p>{{content}}</p>
<p>Best regards,<br>{{site_name}}</p>
</div>'
                ),
                array(
                    'name' => 'Promotional Email',
                    'subject' => 'Special Offer for {{first_name}}!',
                    'content' => '<div style="max-width: 600px; margin: 0 auto; font-family: Arial, sans-serif; background: #f9f9f9; padding: 20px;">
<div style="background: #fff; padding: 30px; border-radius: 10px;">
<h1 style="color: #e74c3c; text-align: center;">Special Offer!</h1>
<p>Dear {{first_name}},</p>
<p>{{content}}</p>
<div style="text-align: center; margin: 30px 0;">
<a href="{{site_url}}" style="background: #e74c3c; color: #fff; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;">Learn More</a>
</div>
<p>Best regards,<br>{{site_name}}</p>
</div>
</div>'
                ),
                array(
                    'name' => 'Membership Update',
                    'subject' => 'Important Update About Your Membership',
                    'content' => '<div style="max-width: 600px; margin: 0 auto; font-family: Arial, sans-serif;">
<h1 style="color: #2c3e50;">Membership Update</h1>
<p>Hello {{first_name}} {{last_name}},</p>
<p>{{content}}</p>
<p>Your membership: <strong>{{membership_name}}</strong></p>
<p>If you have any questions, please contact us.</p>
<p>Best regards,<br>{{site_name}}</p>
</div>'
                ),
                array(
                    'name' => 'Welcome Email',
                    'subject' => 'Welcome to {{site_name}}, {{first_name}}!',
                    'content' => '<div style="background-color: #f4f4f4; padding: 40px 20px;">
<div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden;">
<div style="background: #2271b1; padding: 50px 30px; text-align: center;">
<h1 style="color: #ffffff; margin: 0; font-size: 32px;">Welcome to {{site_name}}!</h1>
</div>
<div style="padding: 40px 30px;">
<h2 style="color: #333; margin: 0 0 20px;">Hi {{first_name}},</h2>
<p style="color: #666; line-height: 1.8;">Thank you for joining us! We are thrilled to have you as part of our community.</p>
<p>{{content}}</p>
<div style="text-align: center; margin: 40px 0 20px;">
<a href="{{login_url}}" style="display: inline-block; background: #2271b1; color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 5px; font-weight: bold;">Access Your Account</a>
</div>
</div>
<div style="background: #f5f5f5; padding: 30px; text-align: center;">
<p style="color: #666; margin: 0 0 10px;">Need help? Reply to this email or visit our support center.</p>
<p style="color: #999; margin: 0; font-size: 12px;">&copy; {{year}} {{site_name}}</p>
</div>
</div>
</div>'
                ),
                array(
                    'name' => 'Announcement',
                    'subject' => 'Important Announcement from {{site_name}}',
                    'content' => '<div style="background-color: #1d2327; padding: 40px 20px;">
<div style="max-width: 600px; margin: 0 auto;">
<div style="text-align: center; padding: 30px 0;">
<h1 style="color: #ffffff; margin: 0; font-size: 24px;">{{site_name}}</h1>
</div>
<div style="background: #ffffff; border-radius: 8px; padding: 50px 40px; text-align: center;">
<h1 style="color: #333; margin: 0 0 20px; font-size: 28px;">Important Announcement</h1>
<p style="color: #666; font-size: 18px; line-height: 1.6;">Hey {{first_name}}, we have some news to share!</p>
<div style="background: #f8f9fa; padding: 30px; border-radius: 8px; margin: 30px 0;">
<p style="color: #333; font-size: 16px; line-height: 1.8; margin: 0;">{{content}}</p>
</div>
<a href="{{site_url}}" style="display: inline-block; background: #333; color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 5px; font-weight: bold; margin-top: 20px;">Learn More</a>
</div>
<div style="text-align: center; padding: 30px;">
<p style="color: rgba(255,255,255,0.6); margin: 0; font-size: 12px;">&copy; {{year}} {{site_name}}</p>
</div>
</div>
</div>'
                ),
                array(
                    'name' => 'Renewal Reminder',
                    'subject' => 'Your {{membership_name}} Membership is Expiring Soon',
                    'content' => '<div style="background-color: #f4f4f4; padding: 40px 20px;">
<div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden;">
<div style="background: #ffc107; padding: 20px; text-align: center;">
<span style="color: #333; font-weight: bold; font-size: 16px;">Action Required</span>
</div>
<div style="padding: 40px 30px;">
<h1 style="color: #333; margin: 0 0 20px; font-size: 26px;">Your Membership is Expiring Soon</h1>
<p style="color: #666; line-height: 1.6;">Hi {{first_name}},</p>
<p style="color: #666; line-height: 1.6;">Your <strong>{{membership_name}}</strong> membership is expiring soon.</p>
<p>{{content}}</p>
<div style="text-align: center; margin: 30px 0;">
<a href="{{site_url}}" style="display: inline-block; background: #28a745; color: #ffffff; padding: 18px 50px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 18px;">Renew Now</a>
</div>
<p style="color: #666; line-height: 1.6;">Best regards,<br><strong>{{site_name}} Team</strong></p>
</div>
<div style="background: #f5f5f5; padding: 20px; text-align: center;">
<p style="color: #999; margin: 0; font-size: 12px;">&copy; {{year}} {{site_name}}</p>
</div>
</div>
</div>'
                ),
                array(
                    'name' => 'Thank You Email',
                    'subject' => 'Thank You, {{first_name}}!',
                    'content' => '<div style="background-color: #f4f4f4; padding: 40px 20px;">
<div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden;">
<div style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); padding: 50px 30px; text-align: center;">
<h1 style="color: #ffffff; margin: 0; font-size: 32px;">Thank You!</h1>
</div>
<div style="padding: 40px 30px; text-align: center;">
<h2 style="color: #333; margin: 0 0 20px;">Dear {{first_name}},</h2>
<p style="color: #666; font-size: 18px; line-height: 1.8;">We sincerely appreciate your support and trust in {{site_name}}.</p>
<p>{{content}}</p>
<div style="margin: 40px 0 20px;">
<a href="{{site_url}}" style="display: inline-block; background: #11998e; color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 5px; font-weight: bold;">Visit {{site_name}}</a>
</div>
</div>
<div style="background: #f5f5f5; padding: 30px; text-align: center;">
<p style="color: #666; margin: 0 0 5px;">With gratitude,</p>
<p style="color: #333; margin: 0; font-weight: bold;">The {{site_name}} Team</p>
</div>
</div>
</div>'
                ),
                array(
                    'name' => 'Event Invitation',
                    'subject' => 'You are Invited! Special Event from {{site_name}}',
                    'content' => '<div style="background-color: #f4f4f4; padding: 40px 20px;">
<div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden;">
<div style="background: linear-gradient(135deg, #8e2de2 0%, #4a00e0 100%); padding: 50px 30px; text-align: center;">
<span style="color: rgba(255,255,255,0.8); font-size: 14px; text-transform: uppercase; letter-spacing: 2px;">You are Invited</span>
<h1 style="color: #ffffff; margin: 20px 0 0; font-size: 32px;">Special Event</h1>
</div>
<div style="padding: 40px 30px;">
<p style="color: #666; line-height: 1.6;">Hello {{first_name}},</p>
<p style="color: #666; line-height: 1.6;">We are excited to invite you to an exclusive event!</p>
<p>{{content}}</p>
<div style="text-align: center; margin: 40px 0 20px;">
<a href="{{site_url}}" style="display: inline-block; background: #8e2de2; color: #ffffff; padding: 18px 50px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 16px;">RSVP Now</a>
</div>
<p style="color: #999; font-size: 14px; text-align: center;">Space is limited. Reserve your spot today!</p>
</div>
<div style="background: #1d2327; padding: 25px; text-align: center;">
<p style="color: rgba(255,255,255,0.7); margin: 0; font-size: 12px;">&copy; {{year}} {{site_name}}</p>
</div>
</div>
</div>'
                ),
                array(
                    'name' => 'Minimal Clean',
                    'subject' => 'A Message from {{site_name}}',
                    'content' => '<div style="padding: 40px 20px; max-width: 600px; margin: 0 auto; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif;">
<div style="border-bottom: 1px solid #eee; padding-bottom: 20px; margin-bottom: 30px;">
<h1 style="color: #333; margin: 0; font-size: 20px; font-weight: 600;">{{site_name}}</h1>
</div>
<div style="color: #333; line-height: 1.8;">
<p>Hi {{first_name}},</p>
<p>{{content}}</p>
<p style="margin-top: 30px;">Best,<br>{{site_name}} Team</p>
</div>
<div style="border-top: 1px solid #eee; padding-top: 20px; margin-top: 40px;">
<p style="color: #999; font-size: 12px; margin: 0;">&copy; {{year}} {{site_name}}</p>
</div>
</div>'
                ),
                array(
                    'name' => 'Modern Gradient',
                    'subject' => '{{first_name}}, Check This Out!',
                    'content' => '<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px 20px;">
<div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
<div style="padding: 50px 40px; text-align: center;">
<h1 style="color: #333; margin: 0 0 15px; font-size: 28px;">Hello {{first_name}}!</h1>
<p style="color: #666; font-size: 16px; line-height: 1.6; margin: 0 0 30px;">We have something special for you.</p>
<div style="background: #f8f9fa; padding: 30px; border-radius: 12px; margin: 20px 0;">
<p style="color: #333; margin: 0;">{{content}}</p>
</div>
<a href="{{site_url}}" style="display: inline-block; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #ffffff; padding: 16px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; margin-top: 20px;">Get Started</a>
</div>
<div style="background: #f5f5f5; padding: 25px; text-align: center;">
<p style="color: #999; margin: 0; font-size: 12px;">&copy; {{year}} {{site_name}} | All rights reserved</p>
</div>
</div>
</div>'
                )
            );
            
            foreach ($default_templates as $template) {
                $wpdb->insert($templates_table, $template);
            }
        }
    }
    
    public static function get_campaigns($args = array()) {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_campaigns';
        
        $defaults = array(
            'orderby' => 'created_at',
            'order' => 'DESC',
            'limit' => 20,
            'offset' => 0,
            'status' => ''
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = '1=1';
        if (!empty($args['status'])) {
            $where .= $wpdb->prepare(" AND status = %s", $args['status']);
        }
        
        $sql = $wpdb->prepare(
            "SELECT * FROM $table WHERE $where ORDER BY {$args['orderby']} {$args['order']} LIMIT %d OFFSET %d",
            $args['limit'],
            $args['offset']
        );
        
        return $wpdb->get_results($sql);
    }
    
    public static function get_campaign($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_campaigns';
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id));
    }
    
    public static function save_campaign($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_campaigns';
        
        if (!empty($data['id'])) {
            $id = $data['id'];
            unset($data['id']);
            $wpdb->update($table, $data, array('id' => $id));
            return $id;
        } else {
            $wpdb->insert($table, $data);
            return $wpdb->insert_id;
        }
    }
    
    public static function delete_campaign($id) {
        global $wpdb;
        $campaigns_table = $wpdb->prefix . 'mpec_campaigns';
        $log_table = $wpdb->prefix . 'mpec_email_log';
        $queue_table = $wpdb->prefix . 'mpec_email_queue';
        
        $wpdb->delete($queue_table, array('campaign_id' => $id));
        $wpdb->delete($log_table, array('campaign_id' => $id));
        $wpdb->delete($campaigns_table, array('id' => $id));
    }
    
    public static function get_templates() {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_templates';
        return $wpdb->get_results("SELECT * FROM $table ORDER BY name ASC");
    }
    
    public static function get_template($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_templates';
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id));
    }
    
    public static function save_template($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_templates';
        
        if (!empty($data['id'])) {
            $id = $data['id'];
            unset($data['id']);
            $wpdb->update($table, $data, array('id' => $id));
            return $id;
        } else {
            $wpdb->insert($table, $data);
            return $wpdb->insert_id;
        }
    }
    
    public static function delete_template($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_templates';
        $wpdb->delete($table, array('id' => $id));
    }
    
    public static function add_to_queue($campaign_id, $user_id, $email, $subject, $content) {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_email_queue';
        
        $wpdb->insert($table, array(
            'campaign_id' => $campaign_id,
            'user_id' => $user_id,
            'email' => $email,
            'subject' => $subject,
            'content' => $content,
            'status' => 'pending'
        ));
        
        return $wpdb->insert_id;
    }
    
    public static function get_pending_queue($limit = 50) {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_email_queue';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE status = 'pending' AND attempts < 3 ORDER BY id ASC LIMIT %d",
            $limit
        ));
    }
    
    public static function update_queue_status($id, $status, $error = '') {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_email_queue';
        
        $data = array(
            'status' => $status,
            'processed_at' => current_time('mysql')
        );
        
        if ($status === 'failed') {
            $wpdb->query($wpdb->prepare(
                "UPDATE $table SET status = %s, attempts = attempts + 1, processed_at = %s WHERE id = %d",
                $status,
                current_time('mysql'),
                $id
            ));
        } else {
            $wpdb->update($table, $data, array('id' => $id));
        }
    }
    
    public static function log_email($campaign_id, $user_id, $email, $status = 'sent', $error = '') {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_email_log';
        
        $wpdb->insert($table, array(
            'campaign_id' => $campaign_id,
            'user_id' => $user_id,
            'email' => $email,
            'status' => $status,
            'error_message' => $error
        ));
    }
    
    public static function get_campaign_stats($campaign_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_email_log';
        
        $stats = array(
            'total' => 0,
            'sent' => 0,
            'failed' => 0
        );
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT status, COUNT(*) as count FROM $table WHERE campaign_id = %d GROUP BY status",
            $campaign_id
        ));
        
        foreach ($results as $row) {
            $stats[$row->status] = (int) $row->count;
            $stats['total'] += (int) $row->count;
        }
        
        return $stats;
    }
    
    public static function get_email_log($campaign_id, $limit = 100, $offset = 0) {
        global $wpdb;
        $table = $wpdb->prefix . 'mpec_email_log';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE campaign_id = %d ORDER BY sent_at DESC LIMIT %d OFFSET %d",
            $campaign_id,
            $limit,
            $offset
        ));
    }
}
