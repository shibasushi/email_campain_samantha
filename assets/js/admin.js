(function($) {
    'use strict';

    var MPEC = {
        init: function() {
            this.bindEvents();
            this.initModals();
        },

        bindEvents: function() {
            $(document).on('submit', '#mpec-campaign-form', this.saveCampaign);
            $(document).on('click', '#mpec-send-campaign', this.sendCampaign);
            $(document).on('click', '#mpec-send-test', this.showTestEmailModal);
            $(document).on('click', '#mpec-send-test-confirm', this.sendTestEmail);
            $(document).on('click', '#mpec-preview-recipients', this.previewRecipients);
            $(document).on('click', '.mpec-send-campaign', this.sendCampaignFromList);
            $(document).on('click', '.mpec-delete-campaign', this.deleteCampaign);
            $(document).on('click', '.mpec-view-stats', this.viewStats);
            
            $(document).on('submit', '#mpec-template-form', this.saveTemplate);
            $(document).on('click', '.mpec-delete-template', this.deleteTemplate);
            $(document).on('click', '.mpec-preview-template', this.previewTemplate);
            
            $(document).on('submit', '#mpec-members-filter-form', this.filterMembers);
            
            $(document).on('click', '.mpec-merge-tag', this.insertMergeTag);
        },

        initModals: function() {
            $(document).on('click', '.mpec-modal-close', function() {
                $(this).closest('.mpec-modal').hide();
            });

            $(window).on('click', function(e) {
                if ($(e.target).hasClass('mpec-modal')) {
                    $(e.target).hide();
                }
            });
        },

        getEditorContent: function() {
            if (typeof tinyMCE !== 'undefined' && tinyMCE.get('campaign_content')) {
                return tinyMCE.get('campaign_content').getContent();
            }
            return $('#campaign_content').val();
        },

        setEditorContent: function(content) {
            if (typeof tinyMCE !== 'undefined' && tinyMCE.get('campaign_content')) {
                tinyMCE.get('campaign_content').setContent(content);
            }
            $('#campaign_content').val(content);
        },

        getFormData: function($form) {
            var formData = {};
            var arrayData = $form.serializeArray();
            
            $.each(arrayData, function(i, field) {
                var name = field.name;
                var value = field.value;
                
                if (name.indexOf('[') > -1) {
                    var parts = name.replace(/\]/g, '').split('[');
                    var obj = formData;
                    
                    for (var j = 0; j < parts.length - 1; j++) {
                        if (!obj[parts[j]]) {
                            obj[parts[j]] = parts[j + 1] === '' ? [] : {};
                        }
                        obj = obj[parts[j]];
                    }
                    
                    var lastPart = parts[parts.length - 1];
                    if (lastPart === '') {
                        obj.push(value);
                    } else {
                        obj[lastPart] = value;
                    }
                } else {
                    formData[name] = value;
                }
            });
            
            return formData;
        },

        saveCampaign: function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var $button = $form.find('button[type="submit"]');
            var originalText = $button.text();
            
            $button.prop('disabled', true).text('Saving...');
            
            var formData = MPEC.getFormData($form);
            formData.content = MPEC.getEditorContent();
            formData.action = 'mpec_save_campaign';
            formData.nonce = mpecAdmin.nonce;
            
            $.post(mpecAdmin.ajaxUrl, formData, function(response) {
                $button.prop('disabled', false).text(originalText);
                
                if (response.success) {
                    MPEC.showNotice(response.data.message, 'success');
                    if (response.data.redirect && !formData.campaign_id) {
                        window.location.href = response.data.redirect;
                    }
                } else {
                    MPEC.showNotice(response.data.message, 'error');
                }
            }).fail(function() {
                $button.prop('disabled', false).text(originalText);
                MPEC.showNotice(mpecAdmin.strings.error, 'error');
            });
        },

        sendCampaign: function(e) {
            e.preventDefault();
            
            if (!confirm(mpecAdmin.strings.confirmSend)) {
                return;
            }
            
            var $button = $(this);
            var originalText = $button.text();
            var $form = $('#mpec-campaign-form');
            var formData = MPEC.getFormData($form);
            
            formData.content = MPEC.getEditorContent();
            formData.action = 'mpec_save_campaign';
            formData.nonce = mpecAdmin.nonce;
            
            $button.prop('disabled', true).text('Saving...');
            
            $.post(mpecAdmin.ajaxUrl, formData, function(response) {
                if (response.success) {
                    var campaignId = response.data.campaign_id;
                    
                    $button.text(mpecAdmin.strings.sending);
                    
                    $.post(mpecAdmin.ajaxUrl, {
                        action: 'mpec_send_campaign',
                        campaign_id: campaignId,
                        nonce: mpecAdmin.nonce
                    }, function(sendResponse) {
                        $button.prop('disabled', false).text(originalText);
                        
                        if (sendResponse.success) {
                            MPEC.showNotice(sendResponse.data.message, 'success');
                            setTimeout(function() {
                                window.location.href = 'admin.php?page=mpec-campaigns';
                            }, 1500);
                        } else {
                            MPEC.showNotice(sendResponse.data.message, 'error');
                        }
                    });
                } else {
                    $button.prop('disabled', false).text(originalText);
                    MPEC.showNotice(response.data.message, 'error');
                }
            });
        },

        sendCampaignFromList: function(e) {
            e.preventDefault();
            
            if (!confirm(mpecAdmin.strings.confirmSend)) {
                return;
            }
            
            var $button = $(this);
            var campaignId = $button.data('id');
            var originalText = $button.text();
            
            $button.prop('disabled', true).text(mpecAdmin.strings.sending);
            
            $.post(mpecAdmin.ajaxUrl, {
                action: 'mpec_send_campaign',
                campaign_id: campaignId,
                nonce: mpecAdmin.nonce
            }, function(response) {
                $button.prop('disabled', false).text(originalText);
                
                if (response.success) {
                    MPEC.showNotice(response.data.message, 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    MPEC.showNotice(response.data.message, 'error');
                }
            });
        },

        showTestEmailModal: function(e) {
            e.preventDefault();
            $('#mpec-test-email-modal').show();
        },

        sendTestEmail: function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var originalText = $button.text();
            var $form = $('#mpec-campaign-form');
            
            $button.prop('disabled', true).text('Sending...');
            
            $.post(mpecAdmin.ajaxUrl, {
                action: 'mpec_send_test_email',
                email: $('#test_email').val(),
                subject: $('#campaign_subject').val(),
                content: MPEC.getEditorContent(),
                template_id: $('#template_id').val(),
                nonce: mpecAdmin.nonce
            }, function(response) {
                $button.prop('disabled', false).text(originalText);
                
                if (response.success) {
                    MPEC.showNotice(response.data.message, 'success');
                    $('#mpec-test-email-modal').hide();
                } else {
                    MPEC.showNotice(response.data.message, 'error');
                }
            });
        },

        previewRecipients: function(e) {
            e.preventDefault();
            
            var $form = $('#mpec-campaign-form');
            var formData = MPEC.getFormData($form);
            
            $('#mpec-recipients-list').html('<div class="mpec-loading"></div>');
            $('#mpec-recipients-modal').show();
            
            $.post(mpecAdmin.ajaxUrl, {
                action: 'mpec_preview_recipients',
                filters: formData.filters || {},
                nonce: mpecAdmin.nonce
            }, function(response) {
                if (response.success) {
                    $('#mpec-recipients-list').html(response.data.html);
                    $('#mpec-recipient-count').text('(' + response.data.count + ' members)');
                } else {
                    $('#mpec-recipients-list').html('<p>' + response.data.message + '</p>');
                }
            });
        },

        deleteCampaign: function(e) {
            e.preventDefault();
            
            if (!confirm(mpecAdmin.strings.confirmDelete)) {
                return;
            }
            
            var $button = $(this);
            var campaignId = $button.data('id');
            
            $.post(mpecAdmin.ajaxUrl, {
                action: 'mpec_delete_campaign',
                campaign_id: campaignId,
                nonce: mpecAdmin.nonce
            }, function(response) {
                if (response.success) {
                    $button.closest('tr').fadeOut(function() {
                        $(this).remove();
                    });
                } else {
                    MPEC.showNotice(response.data.message, 'error');
                }
            });
        },

        viewStats: function(e) {
            e.preventDefault();
            
            var campaignId = $(this).data('id');
            
            $('#mpec-stats-content').html('<div class="mpec-loading"></div>');
            $('#mpec-stats-modal').show();
            
            $.post(mpecAdmin.ajaxUrl, {
                action: 'mpec_get_campaign_stats',
                campaign_id: campaignId,
                nonce: mpecAdmin.nonce
            }, function(response) {
                if (response.success) {
                    $('#mpec-stats-content').html(response.data.html);
                } else {
                    $('#mpec-stats-content').html('<p>' + response.data.message + '</p>');
                }
            });
        },

        saveTemplate: function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var $button = $form.find('button[type="submit"]');
            var originalText = $button.text();
            
            $button.prop('disabled', true).text('Saving...');
            
            var formData = $form.serialize();
            formData += '&action=mpec_save_template&nonce=' + mpecAdmin.nonce;
            
            $.post(mpecAdmin.ajaxUrl, formData, function(response) {
                $button.prop('disabled', false).text(originalText);
                
                if (response.success) {
                    MPEC.showNotice(response.data.message, 'success');
                    if (response.data.redirect) {
                        window.location.href = response.data.redirect;
                    }
                } else {
                    MPEC.showNotice(response.data.message, 'error');
                }
            });
        },

        deleteTemplate: function(e) {
            e.preventDefault();
            
            if (!confirm(mpecAdmin.strings.confirmDelete)) {
                return;
            }
            
            var $button = $(this);
            var templateId = $button.data('id');
            
            $.post(mpecAdmin.ajaxUrl, {
                action: 'mpec_delete_template',
                template_id: templateId,
                nonce: mpecAdmin.nonce
            }, function(response) {
                if (response.success) {
                    $button.closest('tr').fadeOut(function() {
                        $(this).remove();
                    });
                } else {
                    MPEC.showNotice(response.data.message, 'error');
                }
            });
        },

        previewTemplate: function(e) {
            e.preventDefault();
            
            var templateId = $(this).data('id');
            
            $('#mpec-template-preview').html('<div class="mpec-loading"></div>');
            $('#mpec-template-preview-modal').show();
            
            $.post(mpecAdmin.ajaxUrl, {
                action: 'mpec_preview_template',
                template_id: templateId,
                nonce: mpecAdmin.nonce
            }, function(response) {
                if (response.success) {
                    $('#mpec-template-preview').html(response.data.html);
                } else {
                    $('#mpec-template-preview').html('<p>' + response.data.message + '</p>');
                }
            });
        },

        filterMembers: function(e) {
            e.preventDefault();
            
            var $form = $(this);
            
            $('#mpec-members-list').html('<div class="mpec-loading"></div>');
            
            $.post(mpecAdmin.ajaxUrl, {
                action: 'mpec_get_members',
                membership_id: $form.find('[name="membership_id"]').val(),
                status: $form.find('[name="status"]').val(),
                search: $form.find('[name="search"]').val(),
                nonce: mpecAdmin.nonce
            }, function(response) {
                if (response.success) {
                    $('#mpec-members-list').html(response.data.html);
                    $('#mpec-members-count').text('(' + response.data.count + ' total)');
                } else {
                    $('#mpec-members-list').html('<p>' + response.data.message + '</p>');
                }
            });
        },

        insertMergeTag: function() {
            var tag = $(this).data('tag');
            
            if (typeof tinyMCE !== 'undefined' && tinyMCE.activeEditor && !tinyMCE.activeEditor.isHidden()) {
                tinyMCE.activeEditor.execCommand('mceInsertContent', false, tag);
            } else if ($('#campaign_content').length) {
                var textarea = document.getElementById('campaign_content');
                var start = textarea.selectionStart;
                var end = textarea.selectionEnd;
                var text = textarea.value;
                textarea.value = text.substring(0, start) + tag + text.substring(end);
                textarea.selectionStart = textarea.selectionEnd = start + tag.length;
                textarea.focus();
            } else if ($('#template_content').length) {
                var textarea = document.getElementById('template_content');
                var start = textarea.selectionStart;
                var end = textarea.selectionEnd;
                var text = textarea.value;
                textarea.value = text.substring(0, start) + tag + text.substring(end);
                textarea.selectionStart = textarea.selectionEnd = start + tag.length;
                textarea.focus();
            }
        },

        showNotice: function(message, type) {
            var $notice = $('<div class="mpec-notice mpec-notice-' + type + '">' + message + '</div>');
            
            $('.mpec-notice').remove();
            
            $('.mpec-wrap h1').first().after($notice);
            
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
            
            $('html, body').animate({
                scrollTop: 0
            }, 300);
        }
    };

    $(document).ready(function() {
        MPEC.init();
    });

})(jQuery);
