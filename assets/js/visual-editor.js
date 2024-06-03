(function($) {
    'use strict';

    var MPEC_VisualEditor = {
        editor: null,
        
        starterTemplates: {
            blank: '',
            
            newsletter: `
<div style="background-color: #f4f4f4; padding: 40px 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px 30px; text-align: center;">
            <h1 style="color: #ffffff; margin: 0; font-size: 28px;">{{site_name}}</h1>
            <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0;">Monthly Newsletter</p>
        </div>
        <div style="padding: 40px 30px;">
            <h2 style="color: #333; margin: 0 0 20px;">Hello {{first_name}},</h2>
            <p style="color: #666; line-height: 1.6;">Welcome to our monthly newsletter! We're excited to share the latest updates and news with you.</p>
            
            <div style="background: #f8f9fa; padding: 25px; border-radius: 8px; margin: 30px 0;">
                <h3 style="color: #333; margin: 0 0 15px;">📰 This Month's Highlights</h3>
                <ul style="color: #666; margin: 0; padding-left: 20px; line-height: 1.8;">
                    <li>Feature update announcement</li>
                    <li>New content available</li>
                    <li>Upcoming events</li>
                </ul>
            </div>
            
            <div style="text-align: center; margin: 30px 0;">
                <a href="{{site_url}}" style="display: inline-block; background: #667eea; color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 5px; font-weight: bold;">Read More</a>
            </div>
        </div>
        <div style="background: #1d2327; padding: 30px; text-align: center;">
            <p style="color: rgba(255,255,255,0.7); margin: 0 0 10px; font-size: 14px;">© {{year}} {{site_name}}. All rights reserved.</p>
            <p style="margin: 0;"><a href="#" style="color: rgba(255,255,255,0.5); font-size: 12px;">Unsubscribe</a></p>
        </div>
    </div>
</div>`,

            promotional: `
<div style="background-color: #f4f4f4; padding: 40px 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden;">
        <div style="background: #dc3545; padding: 15px; text-align: center;">
            <span style="color: #ffffff; font-weight: bold; font-size: 14px;">🔥 LIMITED TIME OFFER - DON'T MISS OUT! 🔥</span>
        </div>
        <div style="padding: 40px 30px; text-align: center;">
            <h1 style="color: #333; margin: 0 0 10px; font-size: 32px;">Special Deal for You!</h1>
            <p style="color: #666; font-size: 18px; margin: 0 0 30px;">Exclusive offer for {{first_name}}</p>
            
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; padding: 30px; border-radius: 10px; margin: 20px 0;">
                <span style="font-size: 18px;">SAVE</span>
                <div style="font-size: 60px; font-weight: bold; margin: 10px 0;">50%</div>
                <span style="font-size: 16px;">on your next purchase</span>
            </div>
            
            <p style="color: #666; line-height: 1.6; margin: 30px 0;">As a valued member of {{site_name}}, we're offering you an exclusive discount. Use the code below at checkout.</p>
            
            <div style="background: #f8f9fa; padding: 20px; border-radius: 5px; margin: 20px 0;">
                <span style="color: #666; font-size: 14px;">Your exclusive code:</span>
                <div style="font-size: 28px; font-weight: bold; color: #333; letter-spacing: 3px; margin-top: 10px;">SAVE50NOW</div>
            </div>
            
            <a href="{{site_url}}" style="display: inline-block; background: #28a745; color: #ffffff; padding: 18px 50px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 18px; margin: 20px 0;">Shop Now</a>
            
            <p style="color: #999; font-size: 12px; margin: 30px 0 0;">Offer expires in 48 hours. Terms and conditions apply.</p>
        </div>
        <div style="background: #f5f5f5; padding: 20px; text-align: center;">
            <p style="color: #666; margin: 0; font-size: 12px;">© {{year}} {{site_name}} | <a href="#" style="color: #666;">Unsubscribe</a></p>
        </div>
    </div>
</div>`,

            welcome: `
<div style="background-color: #f4f4f4; padding: 40px 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden;">
        <div style="background: #2271b1; padding: 50px 30px; text-align: center;">
            <h1 style="color: #ffffff; margin: 0; font-size: 32px;">Welcome to {{site_name}}! 🎉</h1>
        </div>
        <div style="padding: 40px 30px;">
            <h2 style="color: #333; margin: 0 0 20px;">Hi {{first_name}},</h2>
            <p style="color: #666; line-height: 1.8; font-size: 16px;">Thank you for joining {{site_name}}! We're thrilled to have you as part of our community.</p>
            
            <div style="margin: 30px 0;">
                <h3 style="color: #333; margin: 0 0 20px;">Here's what you can do next:</h3>
                
                <div style="display: flex; margin-bottom: 20px;">
                    <div style="background: #e8f4fd; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0;">1</div>
                    <div style="margin-left: 20px;">
                        <h4 style="color: #333; margin: 0 0 5px;">Complete Your Profile</h4>
                        <p style="color: #666; margin: 0; font-size: 14px;">Add your details to personalize your experience.</p>
                    </div>
                </div>
                
                <div style="display: flex; margin-bottom: 20px;">
                    <div style="background: #e8f4fd; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0;">2</div>
                    <div style="margin-left: 20px;">
                        <h4 style="color: #333; margin: 0 0 5px;">Explore Your Benefits</h4>
                        <p style="color: #666; margin: 0; font-size: 14px;">Discover all the features available to you.</p>
                    </div>
                </div>
                
                <div style="display: flex;">
                    <div style="background: #e8f4fd; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0;">3</div>
                    <div style="margin-left: 20px;">
                        <h4 style="color: #333; margin: 0 0 5px;">Connect With Us</h4>
                        <p style="color: #666; margin: 0; font-size: 14px;">Follow us on social media for updates.</p>
                    </div>
                </div>
            </div>
            
            <div style="text-align: center; margin: 40px 0 20px;">
                <a href="{{login_url}}" style="display: inline-block; background: #2271b1; color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 5px; font-weight: bold;">Access Your Account</a>
            </div>
        </div>
        <div style="background: #f5f5f5; padding: 30px; text-align: center;">
            <p style="color: #666; margin: 0 0 10px;">Need help? Reply to this email or visit our support center.</p>
            <p style="color: #999; margin: 0; font-size: 12px;">© {{year}} {{site_name}}</p>
        </div>
    </div>
</div>`,

            announcement: `
<div style="background-color: #1d2327; padding: 40px 20px;">
    <div style="max-width: 600px; margin: 0 auto;">
        <div style="text-align: center; padding: 30px 0;">
            <h1 style="color: #ffffff; margin: 0; font-size: 24px;">{{site_name}}</h1>
        </div>
        <div style="background: #ffffff; border-radius: 8px; padding: 50px 40px; text-align: center;">
            <div style="font-size: 60px; margin-bottom: 20px;">📢</div>
            <h1 style="color: #333; margin: 0 0 20px; font-size: 28px;">Big Announcement!</h1>
            <p style="color: #666; font-size: 18px; line-height: 1.6; margin: 0 0 30px;">Hey {{first_name}}, we have some exciting news to share with you!</p>
            
            <div style="background: #f8f9fa; padding: 30px; border-radius: 8px; margin: 30px 0;">
                <p style="color: #333; font-size: 16px; line-height: 1.8; margin: 0;">Your announcement content goes here. Share the exciting news, update, or information you want your members to know about.</p>
            </div>
            
            <a href="{{site_url}}" style="display: inline-block; background: #333; color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 5px; font-weight: bold; margin-top: 20px;">Learn More</a>
        </div>
        <div style="text-align: center; padding: 30px;">
            <p style="color: rgba(255,255,255,0.6); margin: 0; font-size: 12px;">© {{year}} {{site_name}} | <a href="#" style="color: rgba(255,255,255,0.6);">Unsubscribe</a></p>
        </div>
    </div>
</div>`,

            'membership-renewal': `
<div style="background-color: #f4f4f4; padding: 40px 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden;">
        <div style="background: #ffc107; padding: 20px; text-align: center;">
            <span style="color: #333; font-weight: bold; font-size: 16px;">⚠️ Action Required</span>
        </div>
        <div style="padding: 40px 30px;">
            <h1 style="color: #333; margin: 0 0 20px; font-size: 26px;">Your Membership is Expiring Soon</h1>
            <p style="color: #666; line-height: 1.6;">Hi {{first_name}},</p>
            <p style="color: #666; line-height: 1.6;">We wanted to remind you that your <strong>{{membership_name}}</strong> membership at {{site_name}} is expiring soon.</p>
            
            <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 25px; border-radius: 8px; margin: 30px 0;">
                <h3 style="color: #856404; margin: 0 0 10px;">Don't lose access to:</h3>
                <ul style="color: #856404; margin: 0; padding-left: 20px; line-height: 1.8;">
                    <li>Exclusive member content</li>
                    <li>Premium features</li>
                    <li>Member-only discounts</li>
                    <li>Priority support</li>
                </ul>
            </div>
            
            <div style="text-align: center; margin: 30px 0;">
                <a href="{{site_url}}" style="display: inline-block; background: #28a745; color: #ffffff; padding: 18px 50px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 18px;">Renew Now</a>
            </div>
            
            <p style="color: #666; line-height: 1.6;">If you have any questions about your membership, feel free to reply to this email.</p>
            <p style="color: #666; line-height: 1.6; margin-top: 20px;">Best regards,<br><strong>{{site_name}} Team</strong></p>
        </div>
        <div style="background: #f5f5f5; padding: 20px; text-align: center;">
            <p style="color: #999; margin: 0; font-size: 12px;">© {{year}} {{site_name}}</p>
        </div>
    </div>
</div>`,

            'thank-you': `
<div style="background-color: #f4f4f4; padding: 40px 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden;">
        <div style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); padding: 50px 30px; text-align: center;">
            <div style="font-size: 60px; margin-bottom: 15px;">🙏</div>
            <h1 style="color: #ffffff; margin: 0; font-size: 32px;">Thank You!</h1>
        </div>
        <div style="padding: 40px 30px; text-align: center;">
            <h2 style="color: #333; margin: 0 0 20px;">Dear {{first_name}},</h2>
            <p style="color: #666; font-size: 18px; line-height: 1.8;">We sincerely appreciate your support and trust in {{site_name}}.</p>
            
            <div style="background: #f8f9fa; padding: 30px; border-radius: 8px; margin: 30px 0;">
                <p style="color: #333; font-size: 16px; line-height: 1.8; margin: 0;">Your contribution means the world to us. We're committed to providing you with the best experience possible.</p>
            </div>
            
            <p style="color: #666; line-height: 1.6;">If there's anything we can do to make your experience even better, please don't hesitate to reach out.</p>
            
            <div style="margin: 40px 0 20px;">
                <a href="{{site_url}}" style="display: inline-block; background: #11998e; color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 5px; font-weight: bold;">Visit {{site_name}}</a>
            </div>
        </div>
        <div style="background: #f5f5f5; padding: 30px; text-align: center;">
            <p style="color: #666; margin: 0 0 5px;">With gratitude,</p>
            <p style="color: #333; margin: 0; font-weight: bold;">The {{site_name}} Team</p>
        </div>
    </div>
</div>`,

            'event-invitation': `
<div style="background-color: #f4f4f4; padding: 40px 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden;">
        <div style="background: linear-gradient(135deg, #8e2de2 0%, #4a00e0 100%); padding: 50px 30px; text-align: center;">
            <span style="color: rgba(255,255,255,0.8); font-size: 14px; text-transform: uppercase; letter-spacing: 2px;">You're Invited</span>
            <h1 style="color: #ffffff; margin: 20px 0 0; font-size: 32px;">Special Event</h1>
        </div>
        <div style="padding: 40px 30px;">
            <p style="color: #666; line-height: 1.6;">Hello {{first_name}},</p>
            <p style="color: #666; line-height: 1.6;">We're excited to invite you to an exclusive event!</p>
            
            <div style="background: #f8f9fa; padding: 30px; border-radius: 8px; margin: 30px 0; border-left: 4px solid #8e2de2;">
                <h3 style="color: #333; margin: 0 0 15px;">📅 Event Details</h3>
                <p style="color: #666; margin: 0 0 10px;"><strong>Date:</strong> [Event Date]</p>
                <p style="color: #666; margin: 0 0 10px;"><strong>Time:</strong> [Event Time]</p>
                <p style="color: #666; margin: 0 0 10px;"><strong>Location:</strong> [Event Location]</p>
                <p style="color: #666; margin: 0;"><strong>Host:</strong> {{site_name}}</p>
            </div>
            
            <p style="color: #666; line-height: 1.6;">This is a great opportunity to connect, learn, and grow with fellow members of our community.</p>
            
            <div style="text-align: center; margin: 40px 0 20px;">
                <a href="{{site_url}}" style="display: inline-block; background: #8e2de2; color: #ffffff; padding: 18px 50px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 16px;">RSVP Now</a>
            </div>
            
            <p style="color: #999; font-size: 14px; text-align: center;">Space is limited. Reserve your spot today!</p>
        </div>
        <div style="background: #1d2327; padding: 25px; text-align: center;">
            <p style="color: rgba(255,255,255,0.7); margin: 0; font-size: 12px;">© {{year}} {{site_name}}</p>
        </div>
    </div>
</div>`,

            minimal: `
<div style="padding: 40px 20px; max-width: 600px; margin: 0 auto; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
    <div style="border-bottom: 1px solid #eee; padding-bottom: 20px; margin-bottom: 30px;">
        <h1 style="color: #333; margin: 0; font-size: 20px; font-weight: 600;">{{site_name}}</h1>
    </div>
    
    <div style="color: #333; line-height: 1.8;">
        <p>Hi {{first_name}},</p>
        
        <p>Your email content goes here. This is a clean, minimal template that focuses on readability and simplicity.</p>
        
        <p>Sometimes less is more. This template works great for personal communications, updates, and simple announcements.</p>
        
        <p style="margin-top: 30px;">Best,<br>{{site_name}} Team</p>
    </div>
    
    <div style="border-top: 1px solid #eee; padding-top: 20px; margin-top: 40px;">
        <p style="color: #999; font-size: 12px; margin: 0;">
            © {{year}} {{site_name}}<br>
            <a href="#" style="color: #999;">Unsubscribe</a>
        </p>
    </div>
</div>`
        },
        
        init: function() {
            this.initEditor();
            this.bindEvents();
        },
        
        initEditor: function() {
            var self = this;
            
            this.editor = grapesjs.init({
                container: '#gjs',
                height: 'calc(100vh - 120px)',
                width: 'auto',
                storageManager: false,
                plugins: ['grapesjs-preset-newsletter'],
                pluginsOpts: {
                    'grapesjs-preset-newsletter': {
                        modalTitleImport: 'Import HTML',
                        modalBtnImport: 'Import',
                    }
                },
                deviceManager: {
                    devices: [
                        { name: 'Desktop', width: '' },
                        { name: 'Tablet', width: '768px', widthMedia: '768px' },
                        { name: 'Mobile', width: '375px', widthMedia: '375px' }
                    ]
                },
                assetManager: {
                    upload: false,
                    uploadText: 'Drop images here or click to upload',
                },
                canvas: {
                    styles: [
                        'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap'
                    ]
                }
            });
            
            this.addCustomBlocks();
            
            var templateId = $('#mpec-template-select').val();
            if (templateId) {
                this.loadTemplate(templateId);
            }
        },
        
        addCustomBlocks: function() {
            var blockManager = this.editor.BlockManager;
            var blocks = mpecVisualEditor.blocks;
            
            blocks.forEach(function(block) {
                blockManager.add(block.id, {
                    label: block.label,
                    category: block.category,
                    content: block.content,
                    attributes: { class: 'gjs-block-' + block.id }
                });
            });
        },
        
        bindEvents: function() {
            var self = this;
            
            $('#mpec-load-template').on('click', function() {
                var templateId = $('#mpec-template-select').val();
                if (templateId) {
                    self.loadTemplate(templateId);
                }
            });
            
            $('#mpec-apply-starter').on('click', function() {
                var templateKey = $('#mpec-starter-template').val();
                if (templateKey && self.starterTemplates[templateKey] !== undefined) {
                    self.editor.setComponents(self.starterTemplates[templateKey]);
                }
            });
            
            $('#mpec-save-template').on('click', function() {
                $('#mpec-save-modal').show();
            });
            
            $('#mpec-save-overwrite').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#mpec-save-overwrite-select').show();
                } else {
                    $('#mpec-save-overwrite-select').hide();
                }
            });
            
            $('#mpec-save-template-confirm').on('click', function() {
                self.saveTemplate();
            });
            
            $('#mpec-preview-email').on('click', function() {
                self.previewEmail();
            });
            
            $('#mpec-clear-canvas').on('click', function() {
                if (confirm(mpecVisualEditor.strings.confirmClear)) {
                    self.editor.setComponents('');
                }
            });
            
            $('#mpec-use-in-campaign').on('click', function() {
                self.useInCampaign();
            });
            
            $('.mpec-preview-device').on('click', function() {
                var device = $(this).data('device');
                $('.mpec-preview-device').removeClass('active');
                $(this).addClass('active');
                self.setPreviewDevice(device);
            });
            
            $(document).on('click', '.mpec-modal-close', function() {
                $(this).closest('.mpec-modal').hide();
            });
            
            $(window).on('click', function(e) {
                if ($(e.target).hasClass('mpec-modal')) {
                    $(e.target).hide();
                }
            });
            
            $('.mpec-merge-tag-item').on('click', function() {
                var tag = $(this).data('tag');
                self.copyToClipboard(tag);
                $(this).addClass('copied');
                setTimeout(function() {
                    $('.mpec-merge-tag-item').removeClass('copied');
                }, 1000);
            });
        },
        
        loadTemplate: function(templateId) {
            var self = this;
            
            $.post(mpecVisualEditor.ajaxUrl, {
                action: 'mpec_load_visual_template',
                template_id: templateId,
                nonce: mpecVisualEditor.nonce
            }, function(response) {
                if (response.success) {
                    self.editor.setComponents(response.data.content);
                    $('#mpec-save-template-name').val(response.data.name);
                    $('#mpec-save-template-subject').val(response.data.subject);
                } else {
                    alert(response.data.message);
                }
            });
        },
        
        saveTemplate: function() {
            var self = this;
            var html = this.editor.runCommand('gjs-get-inlined-html');
            var name, templateId = null;
            
            if ($('#mpec-save-overwrite').is(':checked')) {
                templateId = $('#mpec-save-overwrite-select').val();
                name = $('#mpec-save-overwrite-select option:selected').text();
            } else {
                name = $('#mpec-save-template-name').val();
            }
            
            if (!name) {
                alert(mpecVisualEditor.strings.templateName);
                return;
            }
            
            var subject = $('#mpec-save-template-subject').val();
            
            $.post(mpecVisualEditor.ajaxUrl, {
                action: 'mpec_save_visual_template',
                template_id: templateId,
                name: name,
                subject: subject,
                content: html,
                nonce: mpecVisualEditor.nonce
            }, function(response) {
                if (response.success) {
                    alert(response.data.message);
                    $('#mpec-save-modal').hide();
                    if (!templateId) {
                        location.reload();
                    }
                } else {
                    alert(response.data.message);
                }
            });
        },
        
        previewEmail: function() {
            var html = this.editor.runCommand('gjs-get-inlined-html');
            
            var fullHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head><body style="margin:0;padding:0;">' + html + '</body></html>';
            
            var tags = {
                '{{first_name}}': 'John',
                '{{last_name}}': 'Doe',
                '{{display_name}}': 'John Doe',
                '{{email}}': 'john@example.com',
                '{{username}}': 'johndoe',
                '{{membership_name}}': 'Premium Membership',
                '{{site_name}}': mpecVisualEditor.siteName,
                '{{site_url}}': mpecVisualEditor.siteUrl,
                '{{login_url}}': mpecVisualEditor.siteUrl + '/wp-login.php',
                '{{date}}': new Date().toLocaleDateString(),
                '{{year}}': new Date().getFullYear(),
                '{{content}}': '<p>Your campaign content here.</p>'
            };
            
            for (var tag in tags) {
                fullHtml = fullHtml.split(tag).join(tags[tag]);
            }
            
            $('#mpec-preview-modal').show();
            
            var iframe = document.getElementById('mpec-preview-frame');
            iframe.contentWindow.document.open();
            iframe.contentWindow.document.write(fullHtml);
            iframe.contentWindow.document.close();
        },
        
        setPreviewDevice: function(device) {
            var container = $('#mpec-preview-frame-container');
            var iframe = $('#mpec-preview-frame');
            
            container.removeClass('desktop tablet mobile');
            container.addClass(device);
            
            switch(device) {
                case 'mobile':
                    iframe.css('width', '375px');
                    break;
                case 'tablet':
                    iframe.css('width', '768px');
                    break;
                default:
                    iframe.css('width', '100%');
            }
        },
        
        useInCampaign: function() {
            var html = this.editor.runCommand('gjs-get-inlined-html');
            
            localStorage.setItem('mpec_visual_template', html);
            
            window.location.href = 'admin.php?page=mpec-new-campaign&use_visual=1';
        },
        
        copyToClipboard: function(text) {
            var $temp = $('<input>');
            $('body').append($temp);
            $temp.val(text).select();
            document.execCommand('copy');
            $temp.remove();
        }
    };

    $(document).ready(function() {
        if ($('#gjs').length) {
            MPEC_VisualEditor.init();
        }
    });

})(jQuery);
