=== MemberPress Email Campaign ===
Contributors: yourname
Tags: memberpress, email, campaign, newsletter, bulk email
Requires at least: 5.0
Tested up to: 6.4
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send bulk customized emails to MemberPress members with advanced filtering options.

== Description ==

MemberPress Email Campaign is a powerful plugin that allows you to send bulk emails to your MemberPress members with advanced filtering and customization options.

**Features:**

* **Member Filtering** - Filter members by membership level, subscription status, registration date, or search by email/name
* **Email Templates** - Create and save reusable email templates with HTML support
* **Merge Tags** - Personalize emails with dynamic content like member name, membership details, etc.
* **Visual Editor** - Compose emails using the WordPress visual editor with media support
* **Test Emails** - Send test emails before launching your campaign
* **Queue System** - Emails are sent in batches to prevent server overload
* **Campaign Statistics** - Track sent emails, failures, and campaign performance
* **Email History** - View detailed logs of all sent emails

**Available Merge Tags:**

* `{{first_name}}` - Member's first name
* `{{last_name}}` - Member's last name
* `{{display_name}}` - Member's display name
* `{{email}}` - Member's email address
* `{{username}}` - Member's username
* `{{membership_name}}` - Name of member's membership(s)
* `{{site_name}}` - Your site name
* `{{site_url}}` - Your site URL
* `{{login_url}}` - WordPress login URL
* `{{date}}` - Current date
* `{{year}}` - Current year

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/mp-email-campaign` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Make sure MemberPress is installed and activated.
4. Navigate to 'Email Campaigns' in the admin menu to start creating campaigns.

== Frequently Asked Questions ==

= Does this plugin require MemberPress? =

Yes, this plugin requires MemberPress to be installed and activated to function properly.

= How many emails can I send at once? =

The plugin uses a queue system that processes emails in batches (20 at a time by default) to prevent server overload. There's no limit to the total number of emails you can queue.

= Can I customize the email templates? =

Yes, you can create custom email templates with HTML and CSS. Templates support merge tags for personalization.

= Does this plugin support scheduling? =

The current version focuses on immediate sending. Scheduled campaigns may be added in a future update.

== Changelog ==

= 1.0.0 =
* Initial release
* Campaign management system
* Member filtering by membership, status, and date
* Email templates with merge tags
* Queue-based email sending
* Campaign statistics and logging

== Upgrade Notice ==

= 1.0.0 =
Initial release of MemberPress Email Campaign plugin.
