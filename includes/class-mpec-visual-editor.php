<?php
if (!defined('ABSPATH')) {
    exit;
}

class MPEC_Visual_Editor {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_editor_menu'), 20);
        add_action('admin_enqueue_scripts', array($this, 'enqueue_editor_assets'));
        add_action('wp_ajax_mpec_save_visual_template', array($this, 'save_visual_template'));
        add_action('wp_ajax_mpec_load_visual_template', array($this, 'load_visual_template'));
    }
    
    public function add_editor_menu() {
        add_submenu_page(
            'mpec-campaigns',
            __('Visual Editor', 'mp-email-campaign'),
            __('Visual Editor', 'mp-email-campaign'),
            'manage_options',
            'mpec-visual-editor',
            array($this, 'render_editor_page')
        );
    }
    
    public function enqueue_editor_assets($hook) {
        if (strpos($hook, 'mpec-visual-editor') === false) {
            return;
        }
        
        wp_enqueue_style(
            'grapesjs',
            'https://unpkg.com/grapesjs@0.21.7/dist/css/grapes.min.css',
            array(),
            '0.21.7'
        );
        
        wp_enqueue_style(
            'grapesjs-newsletter',
            'https://unpkg.com/grapesjs-preset-newsletter@1.0.1/dist/grapesjs-preset-newsletter.css',
            array('grapesjs'),
            '1.0.1'
        );
        
        wp_enqueue_style(
            'mpec-visual-editor-css',
            MPEC_PLUGIN_URL . 'assets/css/visual-editor.css',
            array('grapesjs'),
            MPEC_VERSION
        );
        
        wp_enqueue_script(
            'grapesjs',
            'https://unpkg.com/grapesjs@0.21.7/dist/grapes.min.js',
            array(),
            '0.21.7',
            true
        );
        
        wp_enqueue_script(
            'grapesjs-newsletter',
            'https://unpkg.com/grapesjs-preset-newsletter@1.0.1/dist/grapesjs-preset-newsletter.min.js',
            array('grapesjs'),
            '1.0.1',
            true
        );
        
        wp_enqueue_script(
            'mpec-visual-editor-js',
            MPEC_PLUGIN_URL . 'assets/js/visual-editor.js',
            array('jquery', 'grapesjs', 'grapesjs-newsletter'),
            MPEC_VERSION,
            true
        );
        
        wp_localize_script('mpec-visual-editor-js', 'mpecVisualEditor', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('mpec_nonce'),
            'siteName' => get_bloginfo('name'),
            'siteUrl' => home_url(),
            'mergeTags' => MPEC_MemberPress::get_available_merge_tags(),
            'strings' => array(
                'saved' => __('Template saved successfully!', 'mp-email-campaign'),
                'error' => __('Error saving template', 'mp-email-campaign'),
                'confirmClear' => __('Are you sure you want to clear the canvas?', 'mp-email-campaign'),
                'templateName' => __('Enter template name:', 'mp-email-campaign'),
                'loading' => __('Loading...', 'mp-email-campaign')
            ),
            'blocks' => $this->get_custom_blocks()
        ));
    }
    
    private function get_custom_blocks() {
        return array(
            array(
                'id' => 'member-greeting',
                'label' => 'Member Greeting',
                'category' => 'MemberPress',
                'content' => '<div style="padding: 20px;"><h2 style="margin: 0 0 10px;">Hello {{first_name}},</h2><p style="margin: 0;">Welcome to {{site_name}}!</p></div>'
            ),
            array(
                'id' => 'membership-info',
                'label' => 'Membership Info',
                'category' => 'MemberPress',
                'content' => '<div style="background: #f5f5f5; padding: 20px; border-radius: 5px;"><h3 style="margin: 0 0 10px;">Your Membership</h3><p style="margin: 0;"><strong>Plan:</strong> {{membership_name}}</p></div>'
            ),
            array(
                'id' => 'cta-button',
                'label' => 'CTA Button',
                'category' => 'MemberPress',
                'content' => '<div style="text-align: center; padding: 20px;"><a href="{{site_url}}" style="display: inline-block; background: #2271b1; color: #ffffff; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;">Click Here</a></div>'
            ),
            array(
                'id' => 'login-button',
                'label' => 'Login Button',
                'category' => 'MemberPress',
                'content' => '<div style="text-align: center; padding: 20px;"><a href="{{login_url}}" style="display: inline-block; background: #1d2327; color: #ffffff; padding: 12px 25px; text-decoration: none; border-radius: 5px;">Login to Your Account</a></div>'
            ),
            array(
                'id' => 'footer-signature',
                'label' => 'Footer Signature',
                'category' => 'MemberPress',
                'content' => '<div style="padding: 20px; border-top: 1px solid #eee;"><p style="margin: 0 0 10px;">Best regards,<br><strong>{{site_name}} Team</strong></p><p style="margin: 0; font-size: 12px; color: #666;"><a href="{{site_url}}">{{site_url}}</a></p></div>'
            ),
            array(
                'id' => 'social-links',
                'label' => 'Social Links',
                'category' => 'Layout',
                'content' => '<div style="text-align: center; padding: 20px;"><a href="#" style="display: inline-block; margin: 0 10px; color: #666;">Facebook</a><a href="#" style="display: inline-block; margin: 0 10px; color: #666;">Twitter</a><a href="#" style="display: inline-block; margin: 0 10px; color: #666;">Instagram</a><a href="#" style="display: inline-block; margin: 0 10px; color: #666;">LinkedIn</a></div>'
            ),
            array(
                'id' => 'divider',
                'label' => 'Divider',
                'category' => 'Layout',
                'content' => '<div style="padding: 10px 0;"><hr style="border: none; border-top: 1px solid #ddd; margin: 0;"></div>'
            ),
            array(
                'id' => 'spacer',
                'label' => 'Spacer',
                'category' => 'Layout',
                'content' => '<div style="height: 30px;"></div>'
            ),
            array(
                'id' => 'two-column',
                'label' => 'Two Columns',
                'category' => 'Layout',
                'content' => '<table width="100%" cellpadding="0" cellspacing="0"><tr><td width="50%" style="padding: 10px; vertical-align: top;"><p>Left column content</p></td><td width="50%" style="padding: 10px; vertical-align: top;"><p>Right column content</p></td></tr></table>'
            ),
            array(
                'id' => 'three-column',
                'label' => 'Three Columns',
                'category' => 'Layout',
                'content' => '<table width="100%" cellpadding="0" cellspacing="0"><tr><td width="33%" style="padding: 10px; vertical-align: top;"><p>Column 1</p></td><td width="33%" style="padding: 10px; vertical-align: top;"><p>Column 2</p></td><td width="33%" style="padding: 10px; vertical-align: top;"><p>Column 3</p></td></tr></table>'
            ),
            array(
                'id' => 'image-text',
                'label' => 'Image + Text',
                'category' => 'Layout',
                'content' => '<table width="100%" cellpadding="0" cellspacing="0"><tr><td width="40%" style="padding: 10px; vertical-align: top;"><img src="https://via.placeholder.com/200x150" alt="Image" style="max-width: 100%;"></td><td width="60%" style="padding: 10px; vertical-align: top;"><h3 style="margin: 0 0 10px;">Heading</h3><p style="margin: 0;">Your text content goes here.</p></td></tr></table>'
            ),
            array(
                'id' => 'feature-box',
                'label' => 'Feature Box',
                'category' => 'Content',
                'content' => '<div style="background: #f8f9fa; padding: 25px; border-radius: 8px; text-align: center;"><div style="font-size: 40px; margin-bottom: 15px;">⭐</div><h3 style="margin: 0 0 10px;">Feature Title</h3><p style="margin: 0; color: #666;">Describe this feature here.</p></div>'
            ),
            array(
                'id' => 'testimonial',
                'label' => 'Testimonial',
                'category' => 'Content',
                'content' => '<div style="background: #f5f5f5; padding: 25px; border-left: 4px solid #2271b1;"><p style="margin: 0 0 15px; font-style: italic;">"This is an amazing product! I highly recommend it to everyone."</p><p style="margin: 0; font-weight: bold;">- John Doe</p></div>'
            ),
            array(
                'id' => 'pricing-box',
                'label' => 'Pricing Box',
                'category' => 'Content',
                'content' => '<div style="background: #fff; border: 2px solid #2271b1; border-radius: 8px; padding: 25px; text-align: center;"><h3 style="margin: 0 0 5px;">Premium Plan</h3><div style="font-size: 36px; font-weight: bold; color: #2271b1; margin: 15px 0;">$99<span style="font-size: 16px; color: #666;">/month</span></div><ul style="list-style: none; padding: 0; margin: 0 0 20px;"><li style="padding: 5px 0;">✓ Feature One</li><li style="padding: 5px 0;">✓ Feature Two</li><li style="padding: 5px 0;">✓ Feature Three</li></ul><a href="#" style="display: inline-block; background: #2271b1; color: #fff; padding: 12px 30px; text-decoration: none; border-radius: 5px;">Get Started</a></div>'
            ),
            array(
                'id' => 'countdown',
                'label' => 'Urgency Banner',
                'category' => 'Content',
                'content' => '<div style="background: #dc3545; color: #fff; padding: 20px; text-align: center;"><h3 style="margin: 0 0 5px;">⏰ Limited Time Offer!</h3><p style="margin: 0;">This offer expires soon. Don\'t miss out!</p></div>'
            ),
            array(
                'id' => 'header-banner',
                'label' => 'Header Banner',
                'category' => 'Headers',
                'content' => '<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px 20px; text-align: center;"><h1 style="color: #fff; margin: 0 0 10px; font-size: 28px;">Welcome to {{site_name}}</h1><p style="color: rgba(255,255,255,0.9); margin: 0;">Your tagline or message here</p></div>'
            ),
            array(
                'id' => 'simple-header',
                'label' => 'Simple Header',
                'category' => 'Headers',
                'content' => '<div style="background: #1d2327; padding: 25px; text-align: center;"><h1 style="color: #fff; margin: 0; font-size: 24px;">{{site_name}}</h1></div>'
            ),
            array(
                'id' => 'logo-header',
                'label' => 'Logo Header',
                'category' => 'Headers',
                'content' => '<div style="padding: 20px; text-align: center; border-bottom: 1px solid #eee;"><img src="https://via.placeholder.com/200x60" alt="{{site_name}}" style="max-width: 200px;"></div>'
            ),
            array(
                'id' => 'footer-basic',
                'label' => 'Basic Footer',
                'category' => 'Footers',
                'content' => '<div style="background: #f5f5f5; padding: 30px; text-align: center;"><p style="margin: 0 0 10px; color: #666;">© {{year}} {{site_name}}. All rights reserved.</p><p style="margin: 0; font-size: 12px; color: #999;"><a href="#" style="color: #666;">Unsubscribe</a> | <a href="{{site_url}}" style="color: #666;">Visit Website</a></p></div>'
            ),
            array(
                'id' => 'footer-full',
                'label' => 'Full Footer',
                'category' => 'Footers',
                'content' => '<div style="background: #1d2327; padding: 40px 20px; text-align: center;"><h3 style="color: #fff; margin: 0 0 15px;">{{site_name}}</h3><p style="color: rgba(255,255,255,0.7); margin: 0 0 20px;">Your company tagline or address here</p><div style="margin-bottom: 20px;"><a href="#" style="color: #fff; margin: 0 10px;">Facebook</a><a href="#" style="color: #fff; margin: 0 10px;">Twitter</a><a href="#" style="color: #fff; margin: 0 10px;">Instagram</a></div><p style="color: rgba(255,255,255,0.5); margin: 0; font-size: 12px;">© {{year}} {{site_name}}. All rights reserved.</p></div>'
            )
        );
    }
    
    public function render_editor_page() {
        $templates = MPEC_Database::get_templates();
        $template_id = isset($_GET['template_id']) ? intval($_GET['template_id']) : 0;
        ?>
        <div class="mpec-visual-editor-wrap">
            <div class="mpec-editor-header">
                <div class="mpec-editor-header-left">
                    <h1><?php _e('Visual Email Editor', 'mp-email-campaign'); ?></h1>
                </div>
                <div class="mpec-editor-header-center">
                    <select id="mpec-template-select">
                        <option value=""><?php _e('-- Load Template --', 'mp-email-campaign'); ?></option>
                        <?php foreach ($templates as $template) : ?>
                            <option value="<?php echo esc_attr($template->id); ?>" <?php selected($template_id, $template->id); ?>>
                                <?php echo esc_html($template->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" id="mpec-load-template" class="button"><?php _e('Load', 'mp-email-campaign'); ?></button>
                    <span class="mpec-separator">|</span>
                    <select id="mpec-starter-template">
                        <option value=""><?php _e('-- Starter Templates --', 'mp-email-campaign'); ?></option>
                        <option value="blank"><?php _e('Blank Template', 'mp-email-campaign'); ?></option>
                        <option value="newsletter"><?php _e('Newsletter', 'mp-email-campaign'); ?></option>
                        <option value="promotional"><?php _e('Promotional', 'mp-email-campaign'); ?></option>
                        <option value="welcome"><?php _e('Welcome Email', 'mp-email-campaign'); ?></option>
                        <option value="announcement"><?php _e('Announcement', 'mp-email-campaign'); ?></option>
                        <option value="membership-renewal"><?php _e('Membership Renewal', 'mp-email-campaign'); ?></option>
                        <option value="thank-you"><?php _e('Thank You', 'mp-email-campaign'); ?></option>
                        <option value="event-invitation"><?php _e('Event Invitation', 'mp-email-campaign'); ?></option>
                        <option value="minimal"><?php _e('Minimal Clean', 'mp-email-campaign'); ?></option>
                    </select>
                    <button type="button" id="mpec-apply-starter" class="button"><?php _e('Apply', 'mp-email-campaign'); ?></button>
                </div>
                <div class="mpec-editor-header-right">
                    <button type="button" id="mpec-preview-email" class="button"><?php _e('Preview', 'mp-email-campaign'); ?></button>
                    <button type="button" id="mpec-clear-canvas" class="button"><?php _e('Clear', 'mp-email-campaign'); ?></button>
                    <button type="button" id="mpec-save-template" class="button button-primary"><?php _e('Save Template', 'mp-email-campaign'); ?></button>
                    <button type="button" id="mpec-use-in-campaign" class="button button-primary"><?php _e('Use in Campaign', 'mp-email-campaign'); ?></button>
                </div>
            </div>
            
            <div class="mpec-editor-container">
                <div id="gjs"></div>
            </div>
            
            <div id="mpec-merge-tags-panel" class="mpec-side-panel">
                <h3><?php _e('Merge Tags', 'mp-email-campaign'); ?></h3>
                <p class="description"><?php _e('Click to copy, then paste in editor', 'mp-email-campaign'); ?></p>
                <div class="mpec-merge-tags-list">
                    <?php foreach (MPEC_MemberPress::get_available_merge_tags() as $tag => $desc) : ?>
                        <div class="mpec-merge-tag-item" data-tag="<?php echo esc_attr($tag); ?>">
                            <code><?php echo esc_html($tag); ?></code>
                            <span><?php echo esc_html($desc); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div id="mpec-preview-modal" class="mpec-modal" style="display:none;">
            <div class="mpec-modal-content mpec-modal-large">
                <span class="mpec-modal-close">&times;</span>
                <h2><?php _e('Email Preview', 'mp-email-campaign'); ?></h2>
                <div class="mpec-preview-devices">
                    <button type="button" class="mpec-preview-device active" data-device="desktop"><?php _e('Desktop', 'mp-email-campaign'); ?></button>
                    <button type="button" class="mpec-preview-device" data-device="tablet"><?php _e('Tablet', 'mp-email-campaign'); ?></button>
                    <button type="button" class="mpec-preview-device" data-device="mobile"><?php _e('Mobile', 'mp-email-campaign'); ?></button>
                </div>
                <div id="mpec-preview-frame-container">
                    <iframe id="mpec-preview-frame"></iframe>
                </div>
            </div>
        </div>
        
        <div id="mpec-save-modal" class="mpec-modal" style="display:none;">
            <div class="mpec-modal-content">
                <span class="mpec-modal-close">&times;</span>
                <h2><?php _e('Save Template', 'mp-email-campaign'); ?></h2>
                <p>
                    <label for="mpec-save-template-name"><?php _e('Template Name', 'mp-email-campaign'); ?></label>
                    <input type="text" id="mpec-save-template-name" class="widefat" placeholder="<?php _e('Enter template name', 'mp-email-campaign'); ?>">
                </p>
                <p>
                    <label for="mpec-save-template-subject"><?php _e('Default Subject', 'mp-email-campaign'); ?></label>
                    <input type="text" id="mpec-save-template-subject" class="widefat" placeholder="<?php _e('Enter default email subject', 'mp-email-campaign'); ?>">
                </p>
                <p>
                    <label>
                        <input type="checkbox" id="mpec-save-overwrite">
                        <?php _e('Overwrite existing template', 'mp-email-campaign'); ?>
                    </label>
                    <select id="mpec-save-overwrite-select" class="widefat" style="display:none; margin-top:10px;">
                        <?php foreach ($templates as $template) : ?>
                            <option value="<?php echo esc_attr($template->id); ?>"><?php echo esc_html($template->name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <button type="button" id="mpec-save-template-confirm" class="button button-primary"><?php _e('Save', 'mp-email-campaign'); ?></button>
                </p>
            </div>
        </div>
        <?php
    }
    
    public function save_visual_template() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'mpec_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed', 'mp-email-campaign')));
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied', 'mp-email-campaign')));
        }
        
        $data = array(
            'name' => sanitize_text_field($_POST['name']),
            'subject' => sanitize_text_field($_POST['subject']),
            'content' => wp_kses_post($_POST['content'])
        );
        
        if (!empty($_POST['template_id'])) {
            $data['id'] = intval($_POST['template_id']);
        }
        
        $id = MPEC_Database::save_template($data);
        
        if ($id) {
            wp_send_json_success(array(
                'message' => __('Template saved successfully!', 'mp-email-campaign'),
                'template_id' => $id
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to save template', 'mp-email-campaign')));
        }
    }
    
    public function load_visual_template() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'mpec_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed', 'mp-email-campaign')));
        }
        
        $template_id = intval($_POST['template_id']);
        $template = MPEC_Database::get_template($template_id);
        
        if (!$template) {
            wp_send_json_error(array('message' => __('Template not found', 'mp-email-campaign')));
        }
        
        wp_send_json_success(array(
            'name' => $template->name,
            'subject' => $template->subject,
            'content' => $template->content
        ));
    }
}
