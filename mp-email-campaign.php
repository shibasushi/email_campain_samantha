<?php
/**
 * Plugin Name: MemberPress Email Campaign
 * Plugin URI: https://yourwebsite.com
 * Description: Send bulk customized emails to MemberPress members with advanced filtering options.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * Text Domain: mp-email-campaign
 */

if (!defined('ABSPATH')) {
    exit;
}

define('MPEC_VERSION', '1.0.0');
define('MPEC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('MPEC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MPEC_PLUGIN_BASENAME', plugin_basename(__FILE__));

class MP_Email_Campaign {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->includes();
        $this->init_hooks();
    }
    
    private function includes() {
        require_once MPEC_PLUGIN_DIR . 'includes/class-mpec-database.php';
        require_once MPEC_PLUGIN_DIR . 'includes/class-mpec-memberpress.php';
        require_once MPEC_PLUGIN_DIR . 'includes/class-mpec-email-sender.php';
        require_once MPEC_PLUGIN_DIR . 'includes/class-mpec-admin.php';
        require_once MPEC_PLUGIN_DIR . 'includes/class-mpec-ajax.php';
        require_once MPEC_PLUGIN_DIR . 'includes/class-mpec-visual-editor.php';
    }
    
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('plugins_loaded', array($this, 'init'));
    }
    
    public function init() {
        if (!$this->check_memberpress()) {
            add_action('admin_notices', array($this, 'memberpress_missing_notice'));
            return;
        }
        
        MPEC_Admin::get_instance();
        MPEC_Ajax::get_instance();
        MPEC_Visual_Editor::get_instance();
    }
    
    private function check_memberpress() {
        return class_exists('MeprUser') || class_exists('MeprTransaction');
    }
    
    public function memberpress_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p><?php _e('MemberPress Email Campaign requires MemberPress to be installed and activated.', 'mp-email-campaign'); ?></p>
        </div>
        <?php
    }
    
    public function activate() {
        MPEC_Database::create_tables();
        flush_rewrite_rules();
    }
    
    public function deactivate() {
        wp_clear_scheduled_hook('mpec_process_email_queue');
        flush_rewrite_rules();
    }
}

function mpec_init() {
    return MP_Email_Campaign::get_instance();
}

add_action('plugins_loaded', 'mpec_init', 5);
