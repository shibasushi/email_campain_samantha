<?php
if (!defined('ABSPATH')) {
    exit;
}

class MPEC_Admin {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
    }
    
    public function add_admin_menu() {
        add_menu_page(
            __('Email Campaigns', 'mp-email-campaign'),
            __('Email Campaigns', 'mp-email-campaign'),
            'manage_options',
            'mpec-campaigns',
            array($this, 'render_campaigns_page'),
            'dashicons-email-alt',
            30
        );
        
        add_submenu_page(
            'mpec-campaigns',
            __('All Campaigns', 'mp-email-campaign'),
            __('All Campaigns', 'mp-email-campaign'),
            'manage_options',
            'mpec-campaigns',
            array($this, 'render_campaigns_page')
        );
        
        add_submenu_page(
            'mpec-campaigns',
            __('New Campaign', 'mp-email-campaign'),
            __('New Campaign', 'mp-email-campaign'),
            'manage_options',
            'mpec-new-campaign',
            array($this, 'render_new_campaign_page')
        );
        
        add_submenu_page(
            'mpec-campaigns',
            __('Templates', 'mp-email-campaign'),
            __('Templates', 'mp-email-campaign'),
            'manage_options',
            'mpec-templates',
            array($this, 'render_templates_page')
        );
        
        add_submenu_page(
            'mpec-campaigns',
            __('Members', 'mp-email-campaign'),
            __('Members', 'mp-email-campaign'),
            'manage_options',
            'mpec-members',
            array($this, 'render_members_page')
        );
    }
    
    public function enqueue_assets($hook) {
        if (strpos($hook, 'mpec') === false) {
            return;
        }
        
        wp_enqueue_style(
            'mpec-admin-css',
            MPEC_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            MPEC_VERSION
        );
        
        wp_enqueue_script(
            'mpec-admin-js',
            MPEC_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'wp-editor'),
            MPEC_VERSION,
            true
        );
        
        wp_enqueue_editor();
        
        wp_localize_script('mpec-admin-js', 'mpecAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('mpec_nonce'),
            'strings' => array(
                'confirmDelete' => __('Are you sure you want to delete this?', 'mp-email-campaign'),
                'confirmSend' => __('Are you sure you want to send this campaign?', 'mp-email-campaign'),
                'sending' => __('Sending...', 'mp-email-campaign'),
                'sent' => __('Email sent successfully!', 'mp-email-campaign'),
                'error' => __('An error occurred. Please try again.', 'mp-email-campaign'),
                'noMembers' => __('No members found with the selected filters.', 'mp-email-campaign'),
                'selectMembers' => __('Please select at least one filter or member.', 'mp-email-campaign')
            )
        ));
    }
    
    public function render_campaigns_page() {
        $campaigns = MPEC_Database::get_campaigns();
        ?>
        <div class="wrap mpec-wrap">
            <h1 class="wp-heading-inline"><?php _e('Email Campaigns', 'mp-email-campaign'); ?></h1>
            <a href="<?php echo admin_url('admin.php?page=mpec-new-campaign'); ?>" class="page-title-action"><?php _e('Add New', 'mp-email-campaign'); ?></a>
            <hr class="wp-header-end">
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Campaign Name', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Subject', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Status', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Recipients', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Sent', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Created', 'mp-email-campaign'); ?></th>
                        <th><?php _e('Actions', 'mp-email-campaign'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($campaigns)) : ?>
                        <tr>
                            <td colspan="7"><?php _e('No campaigns found. Create your first campaign!', 'mp-email-campaign'); ?></td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($campaigns as $campaign) : ?>
                            <tr>
                                <td>
                                    <strong>
                                        <a href="<?php echo admin_url('admin.php?page=mpec-new-campaign&id=' . $campaign->id); ?>">
                                            <?php echo esc_html($campaign->name); ?>
                                        </a>
                                    </strong>
                                </td>
                                <td><?php echo esc_html($campaign->subject); ?></td>
                                <td>
                                    <span class="mpec-status mpec-status-<?php echo esc_attr($campaign->status); ?>">
                                        <?php echo esc_html(ucfirst($campaign->status)); ?>
                                    </span>
                                </td>
                                <td><?php echo esc_html($campaign->total_recipients); ?></td>
                                <td><?php echo esc_html($campaign->sent_count); ?></td>
                                <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($campaign->created_at))); ?></td>
                                <td>
                                    <a href="<?php echo admin_url('admin.php?page=mpec-new-campaign&id=' . $campaign->id); ?>" class="button button-small"><?php _e('Edit', 'mp-email-campaign'); ?></a>
                                    <?php if ($campaign->status === 'draft') : ?>
                                        <button type="button" class="button button-small button-primary mpec-send-campaign" data-id="<?php echo $campaign->id; ?>"><?php _e('Send', 'mp-email-campaign'); ?></button>
                                    <?php endif; ?>
                                    <button type="button" class="button button-small mpec-view-stats" data-id="<?php echo $campaign->id; ?>"><?php _e('Stats', 'mp-email-campaign'); ?></button>
                                    <button type="button" class="button button-small mpec-delete-campaign" data-id="<?php echo $campaign->id; ?>"><?php _e('Delete', 'mp-email-campaign'); ?></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div id="mpec-stats-modal" class="mpec-modal" style="display:none;">
            <div class="mpec-modal-content">
                <span class="mpec-modal-close">&times;</span>
                <h2><?php _e('Campaign Statistics', 'mp-email-campaign'); ?></h2>
                <div id="mpec-stats-content"></div>
            </div>
        </div>
        <?php
    }
    
    public function render_new_campaign_page() {
        $campaign_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $campaign = $campaign_id ? MPEC_Database::get_campaign($campaign_id) : null;
        $templates = MPEC_Database::get_templates();
        $memberships = MPEC_MemberPress::get_memberships();
        $statuses = MPEC_MemberPress::get_subscription_statuses();
        $merge_tags = MPEC_MemberPress::get_available_merge_tags();
        $use_visual = isset($_GET['use_visual']) ? true : false;
        
        $filters = $campaign && !empty($campaign->filters) ? json_decode($campaign->filters, true) : array();
        ?>
        <div class="wrap mpec-wrap">
            <h1>
                <?php echo $campaign ? __('Edit Campaign', 'mp-email-campaign') : __('New Campaign', 'mp-email-campaign'); ?>
                <a href="<?php echo admin_url('admin.php?page=mpec-visual-editor'); ?>" class="page-title-action"><?php _e('Open Visual Editor', 'mp-email-campaign'); ?></a>
            </h1>
            
            <?php if ($use_visual) : ?>
            <div class="notice notice-info">
                <p><?php _e('Your visual editor template has been loaded. You can edit it below or save your campaign.', 'mp-email-campaign'); ?></p>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                var visualContent = localStorage.getItem('mpec_visual_template');
                if (visualContent && typeof tinyMCE !== 'undefined') {
                    setTimeout(function() {
                        if (tinyMCE.get('campaign_content')) {
                            tinyMCE.get('campaign_content').setContent(visualContent);
                        } else {
                            document.getElementById('campaign_content').value = visualContent;
                        }
                        localStorage.removeItem('mpec_visual_template');
                    }, 500);
                }
            });
            </script>
            <?php endif; ?>
            
            <form id="mpec-campaign-form" class="mpec-campaign-form">
                <input type="hidden" name="campaign_id" value="<?php echo esc_attr($campaign_id); ?>">
                
                <div class="mpec-form-row">
                    <div class="mpec-form-col mpec-form-col-main">
                        <div class="mpec-card">
                            <h2><?php _e('Campaign Details', 'mp-email-campaign'); ?></h2>
                            
                            <p>
                                <label for="campaign_name"><?php _e('Campaign Name', 'mp-email-campaign'); ?></label>
                                <input type="text" id="campaign_name" name="name" class="widefat" value="<?php echo esc_attr($campaign ? $campaign->name : ''); ?>" required>
                            </p>
                            
                            <p>
                                <label for="campaign_subject"><?php _e('Email Subject', 'mp-email-campaign'); ?></label>
                                <input type="text" id="campaign_subject" name="subject" class="widefat" value="<?php echo esc_attr($campaign ? $campaign->subject : ''); ?>" required>
                            </p>
                            
                            <p>
                                <label for="template_id"><?php _e('Email Template', 'mp-email-campaign'); ?></label>
                                <select id="template_id" name="template_id" class="widefat">
                                    <option value="0"><?php _e('No Template (Plain HTML)', 'mp-email-campaign'); ?></option>
                                    <?php foreach ($templates as $template) : ?>
                                        <option value="<?php echo esc_attr($template->id); ?>" <?php selected($campaign && $campaign->template_id == $template->id); ?>>
                                            <?php echo esc_html($template->name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </p>
                            
                            <p>
                                <label for="campaign_content"><?php _e('Email Content', 'mp-email-campaign'); ?></label>
                            </p>
                            <?php
                            wp_editor(
                                $campaign ? $campaign->content : '',
                                'campaign_content',
                                array(
                                    'textarea_name' => 'content',
                                    'textarea_rows' => 15,
                                    'media_buttons' => true,
                                    'teeny' => false,
                                    'quicktags' => true
                                )
                            );
                            ?>
                        </div>
                        
                        <div class="mpec-card">
                            <h2><?php _e('Filter Recipients', 'mp-email-campaign'); ?></h2>
                            
                            <p>
                                <label><?php _e('Memberships', 'mp-email-campaign'); ?></label>
                                <div class="mpec-checkbox-group">
                                    <?php foreach ($memberships as $membership) : ?>
                                        <label class="mpec-checkbox-label">
                                            <input type="checkbox" name="filters[membership_ids][]" value="<?php echo esc_attr($membership['id']); ?>" <?php checked(!empty($filters['membership_ids']) && in_array($membership['id'], $filters['membership_ids'])); ?>>
                                            <?php echo esc_html($membership['name']); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <span class="description"><?php _e('Leave empty to include all memberships', 'mp-email-campaign'); ?></span>
                            </p>
                            
                            <p>
                                <label><?php _e('Subscription Status', 'mp-email-campaign'); ?></label>
                                <div class="mpec-checkbox-group">
                                    <?php foreach ($statuses as $status_key => $status_label) : ?>
                                        <label class="mpec-checkbox-label">
                                            <input type="checkbox" name="filters[statuses][]" value="<?php echo esc_attr($status_key); ?>" <?php checked(!empty($filters['statuses']) && in_array($status_key, $filters['statuses'])); ?>>
                                            <?php echo esc_html($status_label); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </p>
                            
                            <p>
                                <label><?php _e('Registration Date Range', 'mp-email-campaign'); ?></label>
                                <div class="mpec-date-range">
                                    <input type="date" name="filters[registered_from]" value="<?php echo esc_attr(!empty($filters['registered_from']) ? $filters['registered_from'] : ''); ?>" placeholder="<?php _e('From', 'mp-email-campaign'); ?>">
                                    <span><?php _e('to', 'mp-email-campaign'); ?></span>
                                    <input type="date" name="filters[registered_to]" value="<?php echo esc_attr(!empty($filters['registered_to']) ? $filters['registered_to'] : ''); ?>" placeholder="<?php _e('To', 'mp-email-campaign'); ?>">
                                </div>
                            </p>
                            
                            <p>
                                <label for="filter_search"><?php _e('Search Members', 'mp-email-campaign'); ?></label>
                                <input type="text" id="filter_search" name="filters[search]" class="widefat" value="<?php echo esc_attr(!empty($filters['search']) ? $filters['search'] : ''); ?>" placeholder="<?php _e('Search by email, name, or username', 'mp-email-campaign'); ?>">
                            </p>
                            
                            <p>
                                <button type="button" id="mpec-preview-recipients" class="button"><?php _e('Preview Recipients', 'mp-email-campaign'); ?></button>
                                <span id="mpec-recipient-count"></span>
                            </p>
                        </div>
                    </div>
                    
                    <div class="mpec-form-col mpec-form-col-side">
                        <div class="mpec-card">
                            <h2><?php _e('Actions', 'mp-email-campaign'); ?></h2>
                            <p>
                                <button type="submit" name="action" value="save" class="button button-large widefat"><?php _e('Save Draft', 'mp-email-campaign'); ?></button>
                            </p>
                            <p>
                                <button type="button" id="mpec-send-test" class="button button-large widefat"><?php _e('Send Test Email', 'mp-email-campaign'); ?></button>
                            </p>
                            <p>
                                <button type="button" id="mpec-send-campaign" class="button button-primary button-large widefat"><?php _e('Send Campaign', 'mp-email-campaign'); ?></button>
                            </p>
                        </div>
                        
                        <div class="mpec-card">
                            <h2><?php _e('Available Merge Tags', 'mp-email-campaign'); ?></h2>
                            <p class="description"><?php _e('Click to insert into content', 'mp-email-campaign'); ?></p>
                            <div class="mpec-merge-tags">
                                <?php foreach ($merge_tags as $tag => $description) : ?>
                                    <div class="mpec-merge-tag" data-tag="<?php echo esc_attr($tag); ?>">
                                        <code><?php echo esc_html($tag); ?></code>
                                        <span><?php echo esc_html($description); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        
        <div id="mpec-test-email-modal" class="mpec-modal" style="display:none;">
            <div class="mpec-modal-content">
                <span class="mpec-modal-close">&times;</span>
                <h2><?php _e('Send Test Email', 'mp-email-campaign'); ?></h2>
                <p>
                    <label for="test_email"><?php _e('Send To', 'mp-email-campaign'); ?></label>
                    <input type="email" id="test_email" class="widefat" value="<?php echo esc_attr(wp_get_current_user()->user_email); ?>">
                </p>
                <p>
                    <button type="button" id="mpec-send-test-confirm" class="button button-primary"><?php _e('Send Test', 'mp-email-campaign'); ?></button>
                </p>
            </div>
        </div>
        
        <div id="mpec-recipients-modal" class="mpec-modal" style="display:none;">
            <div class="mpec-modal-content mpec-modal-large">
                <span class="mpec-modal-close">&times;</span>
                <h2><?php _e('Preview Recipients', 'mp-email-campaign'); ?></h2>
                <div id="mpec-recipients-list"></div>
            </div>
        </div>
        <?php
    }
    
    public function render_templates_page() {
        $template_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
        $template = $template_id ? MPEC_Database::get_template($template_id) : null;
        $templates = MPEC_Database::get_templates();
        $merge_tags = MPEC_MemberPress::get_available_merge_tags();
        ?>
        <div class="wrap mpec-wrap">
            <h1><?php _e('Email Templates', 'mp-email-campaign'); ?></h1>
            
            <div class="mpec-form-row">
                <div class="mpec-form-col mpec-form-col-main">
                    <div class="mpec-card">
                        <h2><?php echo $template ? __('Edit Template', 'mp-email-campaign') : __('New Template', 'mp-email-campaign'); ?></h2>
                        
                        <form id="mpec-template-form">
                            <input type="hidden" name="template_id" value="<?php echo esc_attr($template_id); ?>">
                            
                            <p>
                                <label for="template_name"><?php _e('Template Name', 'mp-email-campaign'); ?></label>
                                <input type="text" id="template_name" name="name" class="widefat" value="<?php echo esc_attr($template ? $template->name : ''); ?>" required>
                            </p>
                            
                            <p>
                                <label for="template_subject"><?php _e('Default Subject', 'mp-email-campaign'); ?></label>
                                <input type="text" id="template_subject" name="subject" class="widefat" value="<?php echo esc_attr($template ? $template->subject : ''); ?>">
                            </p>
                            
                            <p>
                                <label for="template_content"><?php _e('Template Content (HTML)', 'mp-email-campaign'); ?></label>
                                <textarea id="template_content" name="content" class="widefat code" rows="20"><?php echo esc_textarea($template ? $template->content : ''); ?></textarea>
                                <span class="description"><?php _e('Use {{content}} where you want the campaign content to appear.', 'mp-email-campaign'); ?></span>
                            </p>
                            
                            <p>
                                <button type="submit" class="button button-primary"><?php _e('Save Template', 'mp-email-campaign'); ?></button>
                                <?php if ($template) : ?>
                                    <a href="<?php echo admin_url('admin.php?page=mpec-templates'); ?>" class="button"><?php _e('Create New', 'mp-email-campaign'); ?></a>
                                <?php endif; ?>
                            </p>
                        </form>
                    </div>
                    
                    <div class="mpec-card">
                        <h2><?php _e('All Templates', 'mp-email-campaign'); ?></h2>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th><?php _e('Name', 'mp-email-campaign'); ?></th>
                                    <th><?php _e('Subject', 'mp-email-campaign'); ?></th>
                                    <th><?php _e('Actions', 'mp-email-campaign'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($templates as $tpl) : ?>
                                    <tr>
                                        <td><?php echo esc_html($tpl->name); ?></td>
                                        <td><?php echo esc_html($tpl->subject); ?></td>
                                        <td>
                                            <a href="<?php echo admin_url('admin.php?page=mpec-templates&edit=' . $tpl->id); ?>" class="button button-small"><?php _e('Edit', 'mp-email-campaign'); ?></a>
                                            <button type="button" class="button button-small mpec-preview-template" data-id="<?php echo $tpl->id; ?>"><?php _e('Preview', 'mp-email-campaign'); ?></button>
                                            <button type="button" class="button button-small mpec-delete-template" data-id="<?php echo $tpl->id; ?>"><?php _e('Delete', 'mp-email-campaign'); ?></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="mpec-form-col mpec-form-col-side">
                    <div class="mpec-card">
                        <h2><?php _e('Available Merge Tags', 'mp-email-campaign'); ?></h2>
                        <div class="mpec-merge-tags">
                            <?php foreach ($merge_tags as $tag => $description) : ?>
                                <div class="mpec-merge-tag" data-tag="<?php echo esc_attr($tag); ?>">
                                    <code><?php echo esc_html($tag); ?></code>
                                    <span><?php echo esc_html($description); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div id="mpec-template-preview-modal" class="mpec-modal" style="display:none;">
            <div class="mpec-modal-content mpec-modal-large">
                <span class="mpec-modal-close">&times;</span>
                <h2><?php _e('Template Preview', 'mp-email-campaign'); ?></h2>
                <div id="mpec-template-preview"></div>
            </div>
        </div>
        <?php
    }
    
    public function render_members_page() {
        $memberships = MPEC_MemberPress::get_memberships();
        $statuses = MPEC_MemberPress::get_subscription_statuses();
        ?>
        <div class="wrap mpec-wrap">
            <h1><?php _e('MemberPress Members', 'mp-email-campaign'); ?></h1>
            
            <div class="mpec-card">
                <h2><?php _e('Filter Members', 'mp-email-campaign'); ?></h2>
                <form id="mpec-members-filter-form">
                    <div class="mpec-filter-row">
                        <div class="mpec-filter-col">
                            <label><?php _e('Membership', 'mp-email-campaign'); ?></label>
                            <select name="membership_id" class="widefat">
                                <option value=""><?php _e('All Memberships', 'mp-email-campaign'); ?></option>
                                <?php foreach ($memberships as $membership) : ?>
                                    <option value="<?php echo esc_attr($membership['id']); ?>"><?php echo esc_html($membership['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mpec-filter-col">
                            <label><?php _e('Status', 'mp-email-campaign'); ?></label>
                            <select name="status" class="widefat">
                                <option value=""><?php _e('All Statuses', 'mp-email-campaign'); ?></option>
                                <?php foreach ($statuses as $status_key => $status_label) : ?>
                                    <option value="<?php echo esc_attr($status_key); ?>"><?php echo esc_html($status_label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mpec-filter-col">
                            <label><?php _e('Search', 'mp-email-campaign'); ?></label>
                            <input type="text" name="search" class="widefat" placeholder="<?php _e('Email, name, or username', 'mp-email-campaign'); ?>">
                        </div>
                        <div class="mpec-filter-col">
                            <label>&nbsp;</label>
                            <button type="submit" class="button button-primary"><?php _e('Filter', 'mp-email-campaign'); ?></button>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="mpec-card">
                <h2><?php _e('Members', 'mp-email-campaign'); ?> <span id="mpec-members-count"></span></h2>
                <div id="mpec-members-list">
                    <p><?php _e('Use the filter above to search for members.', 'mp-email-campaign'); ?></p>
                </div>
            </div>
        </div>
        <?php
    }
}
