<?php
if (!defined('ABSPATH')) {
    exit;
}

class MPEC_Ajax {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('wp_ajax_mpec_save_campaign', array($this, 'save_campaign'));
        add_action('wp_ajax_mpec_delete_campaign', array($this, 'delete_campaign'));
        add_action('wp_ajax_mpec_send_campaign', array($this, 'send_campaign'));
        add_action('wp_ajax_mpec_send_test_email', array($this, 'send_test_email'));
        add_action('wp_ajax_mpec_get_campaign_stats', array($this, 'get_campaign_stats'));
        add_action('wp_ajax_mpec_preview_recipients', array($this, 'preview_recipients'));
        add_action('wp_ajax_mpec_get_members', array($this, 'get_members'));
        add_action('wp_ajax_mpec_save_template', array($this, 'save_template'));
        add_action('wp_ajax_mpec_delete_template', array($this, 'delete_template'));
        add_action('wp_ajax_mpec_preview_template', array($this, 'preview_template'));
    }
    
    private function verify_nonce() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'mpec_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed', 'mp-email-campaign')));
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied', 'mp-email-campaign')));
        }
    }
    
    public function save_campaign() {
        $this->verify_nonce();
        
        $campaign_id = isset($_POST['campaign_id']) ? intval($_POST['campaign_id']) : 0;
        
        $data = array(
            'name' => sanitize_text_field($_POST['name']),
            'subject' => sanitize_text_field($_POST['subject']),
            'content' => wp_kses_post($_POST['content']),
            'template_id' => intval($_POST['template_id']),
            'filters' => json_encode($this->sanitize_filters($_POST['filters'])),
            'status' => 'draft'
        );
        
        if ($campaign_id) {
            $data['id'] = $campaign_id;
        }
        
        $id = MPEC_Database::save_campaign($data);
        
        if ($id) {
            wp_send_json_success(array(
                'message' => __('Campaign saved successfully', 'mp-email-campaign'),
                'campaign_id' => $id,
                'redirect' => admin_url('admin.php?page=mpec-new-campaign&id=' . $id)
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to save campaign', 'mp-email-campaign')));
        }
    }
    
    private function sanitize_filters($filters) {
        if (!is_array($filters)) {
            return array();
        }
        
        $sanitized = array();
        
        if (!empty($filters['membership_ids'])) {
            $sanitized['membership_ids'] = array_map('intval', $filters['membership_ids']);
        }
        
        if (!empty($filters['statuses'])) {
            $sanitized['statuses'] = array_map('sanitize_text_field', $filters['statuses']);
        }
        
        if (!empty($filters['registered_from'])) {
            $sanitized['registered_from'] = sanitize_text_field($filters['registered_from']);
        }
        
        if (!empty($filters['registered_to'])) {
            $sanitized['registered_to'] = sanitize_text_field($filters['registered_to']);
        }
        
        if (!empty($filters['search'])) {
            $sanitized['search'] = sanitize_text_field($filters['search']);
        }
        
        return $sanitized;
    }
    
    public function delete_campaign() {
        $this->verify_nonce();
        
        $campaign_id = isset($_POST['campaign_id']) ? intval($_POST['campaign_id']) : 0;
        
        if (!$campaign_id) {
            wp_send_json_error(array('message' => __('Invalid campaign ID', 'mp-email-campaign')));
        }
        
        MPEC_Database::delete_campaign($campaign_id);
        
        wp_send_json_success(array('message' => __('Campaign deleted successfully', 'mp-email-campaign')));
    }
    
    public function send_campaign() {
        $this->verify_nonce();
        
        $campaign_id = isset($_POST['campaign_id']) ? intval($_POST['campaign_id']) : 0;
        
        if (!$campaign_id) {
            wp_send_json_error(array('message' => __('Invalid campaign ID', 'mp-email-campaign')));
        }
        
        $sender = MPEC_Email_Sender::get_instance();
        $result = $sender->send_campaign($campaign_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array(
            'message' => sprintf(__('Campaign queued! %d emails will be sent.', 'mp-email-campaign'), $result),
            'count' => $result
        ));
    }
    
    public function send_test_email() {
        $this->verify_nonce();
        
        $to = sanitize_email($_POST['email']);
        $subject = sanitize_text_field($_POST['subject']);
        $content = wp_kses_post($_POST['content']);
        $template_id = intval($_POST['template_id']);
        
        if (!is_email($to)) {
            wp_send_json_error(array('message' => __('Invalid email address', 'mp-email-campaign')));
        }
        
        $sender = MPEC_Email_Sender::get_instance();
        $result = $sender->send_test_email($to, $subject, $content, $template_id);
        
        if ($result) {
            wp_send_json_success(array('message' => __('Test email sent successfully!', 'mp-email-campaign')));
        } else {
            wp_send_json_error(array('message' => __('Failed to send test email', 'mp-email-campaign')));
        }
    }
    
    public function get_campaign_stats() {
        $this->verify_nonce();
        
        $campaign_id = isset($_POST['campaign_id']) ? intval($_POST['campaign_id']) : 0;
        
        if (!$campaign_id) {
            wp_send_json_error(array('message' => __('Invalid campaign ID', 'mp-email-campaign')));
        }
        
        $campaign = MPEC_Database::get_campaign($campaign_id);
        $stats = MPEC_Database::get_campaign_stats($campaign_id);
        $log = MPEC_Database::get_email_log($campaign_id, 50);
        
        ob_start();
        ?>
        <div class="mpec-stats-overview">
            <div class="mpec-stat-box">
                <span class="mpec-stat-number"><?php echo esc_html($campaign->total_recipients); ?></span>
                <span class="mpec-stat-label"><?php _e('Total Recipients', 'mp-email-campaign'); ?></span>
            </div>
            <div class="mpec-stat-box mpec-stat-sent">
                <span class="mpec-stat-number"><?php echo esc_html($stats['sent']); ?></span>
                <span class="mpec-stat-label"><?php _e('Sent', 'mp-email-campaign'); ?></span>
            </div>
            <div class="mpec-stat-box mpec-stat-failed">
                <span class="mpec-stat-number"><?php echo esc_html($stats['failed']); ?></span>
                <span class="mpec-stat-label"><?php _e('Failed', 'mp-email-campaign'); ?></span>
            </div>
        </div>
        
        <?php if (!empty($log)) : ?>
            <h3><?php _e('Recent Activity', 'mp-email-campaign'); ?></h3>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Email', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Status', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Sent At', 'mp-email-campaign'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($log as $entry) : ?>
                        <tr>
                            <td><?php echo esc_html($entry->email); ?></td>
                            <td>
                                <span class="mpec-status mpec-status-<?php echo esc_attr($entry->status); ?>">
                                    <?php echo esc_html(ucfirst($entry->status)); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($entry->sent_at))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <?php
        $html = ob_get_clean();
        
        wp_send_json_success(array('html' => $html));
    }
    
    public function preview_recipients() {
        $this->verify_nonce();
        
        $filters = isset($_POST['filters']) ? $this->sanitize_filters($_POST['filters']) : array();
        $filters['limit'] = 100;
        
        $members = MPEC_MemberPress::get_members($filters);
        $total = MPEC_MemberPress::get_members(array_merge($filters, array('count_only' => true, 'limit' => 10000)));
        
        ob_start();
        ?>
        <p><?php printf(__('Found %d members matching your filters.', 'mp-email-campaign'), $total); ?></p>
        
        <?php if (!empty($members)) : ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Name', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Email', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Memberships', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Registered', 'mp-email-campaign'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $member) : ?>
                        <tr>
                            <td><?php echo esc_html($member['first_name'] . ' ' . $member['last_name']); ?></td>
                            <td><?php echo esc_html($member['email']); ?></td>
                            <td>
                                <?php 
                                $membership_names = array();
                                foreach ($member['memberships'] as $m) {
                                    $membership_names[] = $m['name'] . ' (' . $m['status'] . ')';
                                }
                                echo esc_html(implode(', ', $membership_names));
                                ?>
                            </td>
                            <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($member['registered']))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if ($total > 100) : ?>
                <p><em><?php printf(__('Showing first 100 of %d members', 'mp-email-campaign'), $total); ?></em></p>
            <?php endif; ?>
        <?php else : ?>
            <p><?php _e('No members found with the selected filters.', 'mp-email-campaign'); ?></p>
        <?php endif; ?>
        <?php
        $html = ob_get_clean();
        
        wp_send_json_success(array(
            'html' => $html,
            'count' => $total
        ));
    }
    
    public function get_members() {
        $this->verify_nonce();
        
        $filters = array();
        
        if (!empty($_POST['membership_id'])) {
            $filters['membership_ids'] = array(intval($_POST['membership_id']));
        }
        
        if (!empty($_POST['status'])) {
            $filters['statuses'] = array(sanitize_text_field($_POST['status']));
        }
        
        if (!empty($_POST['search'])) {
            $filters['search'] = sanitize_text_field($_POST['search']);
        }
        
        $filters['limit'] = 100;
        
        $members = MPEC_MemberPress::get_members($filters);
        $total = MPEC_MemberPress::get_members(array_merge($filters, array('count_only' => true, 'limit' => 10000)));
        
        ob_start();
        
        if (!empty($members)) : ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('ID', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Name', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Email', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Username', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Memberships', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Registered', 'mp-email-campaign'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $member) : ?>
                        <tr>
                            <td><?php echo esc_html($member['id']); ?></td>
                            <td><?php echo esc_html($member['first_name'] . ' ' . $member['last_name']); ?></td>
                            <td><?php echo esc_html($member['email']); ?></td>
                            <td><?php echo esc_html($member['username']); ?></td>
                            <td>
                                <?php 
                                if (!empty($member['memberships'])) {
                                    foreach ($member['memberships'] as $m) {
                                        echo '<span class="mpec-member-badge mpec-status-' . esc_attr($m['status']) . '">';
                                        echo esc_html($m['name']);
                                        echo '</span> ';
                                    }
                                }
                                ?>
                            </td>
                            <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($member['registered']))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else : ?>
            <p><?php _e('No members found.', 'mp-email-campaign'); ?></p>
        <?php endif;
        
        $html = ob_get_clean();
        
        wp_send_json_success(array(
            'html' => $html,
            'count' => $total
        ));
    }
    
    public function save_template() {
        $this->verify_nonce();
        
        $template_id = isset($_POST['template_id']) ? intval($_POST['template_id']) : 0;
        
        $data = array(
            'name' => sanitize_text_field($_POST['name']),
            'subject' => sanitize_text_field($_POST['subject']),
            'content' => wp_kses_post($_POST['content'])
        );
        
        if ($template_id) {
            $data['id'] = $template_id;
        }
        
        $id = MPEC_Database::save_template($data);
        
        if ($id) {
            wp_send_json_success(array(
                'message' => __('Template saved successfully', 'mp-email-campaign'),
                'template_id' => $id,
                'redirect' => admin_url('admin.php?page=mpec-templates&edit=' . $id)
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to save template', 'mp-email-campaign')));
        }
    }
    
    public function delete_template() {
        $this->verify_nonce();
        
        $template_id = isset($_POST['template_id']) ? intval($_POST['template_id']) : 0;
        
        if (!$template_id) {
            wp_send_json_error(array('message' => __('Invalid template ID', 'mp-email-campaign')));
        }
        
        MPEC_Database::delete_template($template_id);
        
        wp_send_json_success(array('message' => __('Template deleted successfully', 'mp-email-campaign')));
    }
    
    public function preview_template() {
        $this->verify_nonce();
        
        $template_id = isset($_POST['template_id']) ? intval($_POST['template_id']) : 0;
        
        if (!$template_id) {
            wp_send_json_error(array('message' => __('Invalid template ID', 'mp-email-campaign')));
        }
        
        $template = MPEC_Database::get_template($template_id);
        
        if (!$template) {
            wp_send_json_error(array('message' => __('Template not found', 'mp-email-campaign')));
        }
        
        $current_user = wp_get_current_user();
        $test_member = array(
            'id' => $current_user->ID,
            'email' => $current_user->user_email,
            'username' => $current_user->user_login,
            'display_name' => $current_user->display_name,
            'first_name' => $current_user->first_name ?: 'John',
            'last_name' => $current_user->last_name ?: 'Doe',
            'memberships' => array(array('name' => 'Premium Membership'))
        );
        
        $merge_tags = MPEC_MemberPress::prepare_merge_tags($test_member);
        
        $content = str_replace('{{content}}', '<p>This is sample content that would appear in your email campaign.</p>', $template->content);
        
        foreach ($merge_tags as $tag => $value) {
            $content = str_replace($tag, $value, $content);
        }
        
        wp_send_json_success(array(
            'html' => '<div class="mpec-template-preview-frame">' . $content . '</div>'
        ));
    }
}
