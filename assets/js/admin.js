// assets/admin/admin.js

(function($) {
    'use strict';

    // Initialize on document ready
    $(document).ready(function() {
        initCheckboxCards();
        initAnimations();
        initConfirmations();
        initTooltips();
    });

    /**
     * Enhanced checkbox card interactions
     */
    function initCheckboxCards() {
        $('.coco-mg-checkbox-card').on('click', function() {
            const $card = $(this);
            const $checkbox = $card.find('input[type="checkbox"]');
            
            // Toggle checked state
            $checkbox.prop('checked', !$checkbox.prop('checked'));
            
            // Update visual state
            if ($checkbox.is(':checked')) {
                $card.addClass('coco-mg-checkbox-card-checked');
            } else {
                $card.removeClass('coco-mg-checkbox-card-checked');
            }
        });

        // Prevent double toggle when clicking directly on checkbox
        $('.coco-mg-checkbox-card input[type="checkbox"]').on('click', function(e) {
            e.stopPropagation();
        });
    }

    /**
     * Smooth entrance animations
     */
    function initAnimations() {
        // Fade in cards with stagger effect
        $('.coco-mg-card, .coco-mg-stat-card').each(function(index) {
            const $element = $(this);
            setTimeout(function() {
                $element.css({
                    'opacity': '0',
                    'transform': 'translateY(20px)'
                }).animate({
                    'opacity': '1'
                }, 400);
                
                $element.css('transform', 'translateY(0)');
            }, index * 100);
        });

        // Animate table rows on hover
        $('.coco-mg-table tbody tr').hover(
            function() {
                $(this).find('.coco-mg-post-card, .coco-mg-missing-card').css({
                    'transform': 'scale(1.02)',
                    'transition': 'transform 0.2s ease'
                });
            },
            function() {
                $(this).find('.coco-mg-post-card, .coco-mg-missing-card').css({
                    'transform': 'scale(1)',
                });
            }
        );
    }

    /**
     * Confirmation dialogs for destructive actions
     */
    function initConfirmations() {
        // Confirm delete empty groups
        $('button[name="coco_mg_delete_empty"]').on('click', function(e) {
            if (!confirm(cocoMgAdmin.strings.confirm + '\n\n' + 'This will permanently delete all empty translation groups.')) {
                e.preventDefault();
                return false;
            }
        });

        // Confirm scan action
        $('form[action*="coco_mg_scan"] button[type="submit"]').on('click', function(e) {
            const locale = $('#coco_mg_primary_locale option:selected').text();
            if (!confirm(cocoMgAdmin.strings.confirm + '\n\n' + 'Scan all existing content and assign to groups using primary locale: ' + locale + '?')) {
                e.preventDefault();
                return false;
            }
        });

        // Confirm home group changes
        $('a[href*="coco_mg_home_action"]').on('click', function(e) {
            const action = $(this).attr('href').includes('action=set') ? 'set as homepage group' : 'unset homepage group';
            if (!confirm(cocoMgAdmin.strings.confirm + '\n\n' + 'This will ' + action + '.')) {
                e.preventDefault();
                return false;
            }
        });
    }

    /**
     * Enhanced tooltips and help text
     */
    function initTooltips() {
        // Add interactive help to locale badges
        $('.coco-mg-locale-badge').attr('title', 'Locale code');
        
        // Add loading states to buttons
        $('button[type="submit"], .coco-mg-btn').on('click', function() {
            const $btn = $(this);
            if ($btn.closest('form').length && !$btn.data('no-loading')) {
                $btn.prop('disabled', true);
                
                const originalText = $btn.html();
                $btn.data('original-text', originalText);
                $btn.html('<span class="coco-mg-btn-icon">⏳</span> Processing...');
                
                // Re-enable after form submission (in case of validation errors)
                setTimeout(function() {
                    $btn.prop('disabled', false);
                    $btn.html(originalText);
                }, 5000);
            }
        });

        // Enhanced focus states
        $('input, textarea, select').on('focus', function() {
            $(this).parent().addClass('coco-mg-focused');
        }).on('blur', function() {
            $(this).parent().removeClass('coco-mg-focused');
        });
    }

    /**
     * Auto-save indication for settings
     */
    function showSaveSuccess() {
        const $notice = $('<div class="coco-mg-notice coco-mg-notice-success coco-mg-auto-dismiss">')
            .html('<span class="coco-mg-notice-icon">✓</span><p>' + cocoMgAdmin.strings.success + '</p>')
            .hide()
            .prependTo('.coco-mg-modern')
            .fadeIn(300);

        setTimeout(function() {
            $notice.fadeOut(300, function() {
                $(this).remove();
            });
        }, 3000);
    }

    /**
     * Enhanced search/filter for large tables
     */
    function initTableSearch() {
        if ($('.coco-mg-table tbody tr').length > 10) {
            const $toolbar = $('.coco-mg-toolbar');
            const $searchInput = $('<input type="text" placeholder="Search groups..." class="coco-mg-search-input" />');
            
            $toolbar.append($searchInput);

            $searchInput.on('keyup', function() {
                const searchTerm = $(this).val().toLowerCase();
                
                $('.coco-mg-table tbody tr').each(function() {
                    const rowText = $(this).text().toLowerCase();
                    if (rowText.includes(searchTerm)) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
            });
        }
    }

    /**
     * Sticky table header for long tables
     */
    function initStickyHeader() {
        const $table = $('.coco-mg-table');
        if ($table.length && $('.coco-mg-table tbody tr').length > 5) {
            let $stickyHeader = null;

            $(window).on('scroll', function() {
                const scrollTop = $(window).scrollTop();
                const tableTop = $table.offset().top;
                const tableBottom = tableTop + $table.outerHeight();

                if (scrollTop > tableTop && scrollTop < tableBottom) {
                    if (!$stickyHeader) {
                        $stickyHeader = $table.find('thead').clone()
                            .addClass('coco-mg-sticky-header')
                            .css({
                                'position': 'fixed',
                                'top': '32px',
                                'left': $table.offset().left,
                                'width': $table.outerWidth(),
                                'z-index': '1000',
                                'box-shadow': '0 4px 6px -1px rgb(0 0 0 / 0.1)'
                            })
                            .insertAfter($table);
                    }
                } else if ($stickyHeader) {
                    $stickyHeader.remove();
                    $stickyHeader = null;
                }
            });
        }
    }

    /**
     * Keyboard shortcuts
     */
    function initKeyboardShortcuts() {
        $(document).on('keydown', function(e) {
            // Ctrl/Cmd + S to save settings
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                const $form = $('.coco-mg-form');
                if ($form.length) {
                    e.preventDefault();
                    $form.find('button[name="coco_mg_settings_submit"]').click();
                }
            }

            // Escape to close any open dialogs or cancel current action
            if (e.key === 'Escape') {
                $('.coco-mg-modal, .coco-mg-overlay').fadeOut(300);
            }
        });
    }

    /**
     * Initialize advanced features
     */
    $(window).on('load', function() {
        initTableSearch();
        initStickyHeader();
        initKeyboardShortcuts();
    });

    /**
     * Export functions for external use
     */
    window.cocoMgAdmin = window.cocoMgAdmin || {};
    window.cocoMgAdmin.showSuccess = showSaveSuccess;

})(jQuery);