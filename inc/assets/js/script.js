jQuery(document).ready(function($) {
    const wpcNonce           = wpsqsicl_ajax_object.security;
    const $deleteButton      = $('.wpsqsicl_delete__btn');
    const $deletePostButton  = $('.wpsqsicl_delete--post');
    const $wpcNotification   = $('.wpsqsicl_notification');
    const $postSection       = $('.wpsqsicl_posts__wrapper');
    const tableWrapper       = $('.wpsqsicl_table__wrapper');
    const $tableWrapperPosts = $('.wpsqsicl_table__wrapper_list_table.wpsqsicl_posts_list_table');
    const $menu              = $('.wpsqsicl_main__sidebar__nav');
    var isSettingsSaved      = false;
    var settings;


    // Handles menu button clicks, toggling submenus or navigating between sections
    const handleMenuClick = (e) => {
        const clickedButton       = $(e.currentTarget);
        const contentSectionClass = '.' + clickedButton.data('target');

        // If the button is expandable, toggle its aria-expanded attribute and show/hide the submenu
        if (clickedButton.hasClass('wpsqsicl_btn--expandable')) {
            clickedButton.attr('aria-expanded', (_, attr) => attr === 'true' ? 'false' : 'true');
            $('.wpsqsicl_submenu').toggle();
        } else if (clickedButton.hasClass('wpsqsicl_menu_post') && isSettingsSaved ) { 
            location.reload();
        } 
        else {
            navigateToSelectedPage(clickedButton, contentSectionClass);
            // remove class in mobile view
            if($menu.hasClass('wpsqsicl_menu--visible')){
                $menu.removeClass('wpsqsicl_menu--visible');
            }
        }
    };
    
    // Navigates to the selected content section and triggers related data loading
    const navigateToSelectedPage = (menuClass, contentClass) => {
        $('.wpsqsicl_menu__btn').removeClass('wpsqsicl_btn--active');
        // if rendering settings page from post page
        if( menuClass.hasClass('wpsqsicl_render_settings') ) { 
            $('.wpsqsicl_menu__btn.wpsqsicl_menu_settings').addClass('wpsqsicl_btn--active');
        } 
        // Getting latest logs on clicking logs
        else if(menuClass.hasClass('wpsqsicl_menu_logs')){
            gettingLogs(menuClass);
        } else if(menuClass.hasClass('wpsqsicl_menu_redirects')) {
            gettingRedirects(menuClass);
        }
        menuClass.addClass('wpsqsicl_btn--active');
        
        $('.wpsqsicl_content ').removeClass('wpsqsicl_d__block');
        $(contentClass).addClass('wpsqsicl_d__block');
        handleDismissNotification();
    };

    // Callback to handle successful log retrieval and update the logs table
    const GettingLogsSuccessCallback = (response) => {
        if (response?.success) {
            var $tableBody = $('.wpsqsicl_table__wrapper--logs .wpsqsicl_table--logs tbody');
            $tableBody.find('tr.wpsqsicl_logs__table__row').remove();
            $tableBody.html(response.data);
        }
        $('.wpsqsicl_menu_logs').prop('disabled', false);
    }

    // Hides the notification banner and removes its styling classes
    const handleDismissNotification = () => {
        $wpcNotification.addClass('wpsqsicl_d__none').removeClass('updated error');
    };

    // Toggles visibility of the meta comparison field based on selected method
    const handleComparisonMethodChange = () => {
        const selectedValue = $('#wpsqsicl_comparison_method').val();
        const compareByMeta = $('.wpsqsicl_comparison_meta').val();
        $('.wpsqsicl_comparison_by_meta').toggle(selectedValue === compareByMeta);
    };

    // Handles settings save button click: disables button, hides notification, and triggers save
    const handleSettingsSaveClick = (e) => {
        e.preventDefault();
        handleDismissNotification();
        saveSettings();
    };

    // Method to save settings
    const saveSettings = () => {
        // Selected Post Types
        let flag=false;
        let selectedPostTypesArray = [];
        const selectedPostTypes = $('#wpsqsicl_selected_post_types');
        if (selectedPostTypes.val() === null || selectedPostTypes.val().length === 0) {
            alert(wpsqsicl_ajax_object.selectPostTypeMsg);
            flag=true;
            $('.wpsqsicl_multiselect option').each(function() {
                selectedPostTypesArray.push($(this).val());
            });
        } else {
            selectedPostTypesArray = selectedPostTypes.val();
        }

        // Selected Post Status
        const selectedPostStatusArray = [];
        $('.wpsqsicl_checkbox_status:checked').each(function() {
            selectedPostStatusArray.push($(this).val());
        });

        if( selectedPostStatusArray.length === 0 && !flag ){
            alert(wpsqsicl_ajax_object.selectPostStatusMsg);
            flag=true;
        }

        // Comparison Method
        const comparisonMethod = $('.wpsqsicl_select_comparison').val();
        const selectedComparisonMethod = comparisonMethod === 'title' ? comparisonMethod : $('.wpsqsicl_comparison_by_meta').val();
        
        // if By Meta option is selected but no meta key is selected from list 
        if( selectedComparisonMethod == '' ){
            const emptyMetaKeyMessage = wpsqsicl_ajax_object.selectMetaKeyMsg;
            $wpcNotification.addClass('error');
            $('.wpsqsicl_notification p').text(emptyMetaKeyMessage);
            $wpcNotification.removeClass('wpsqsicl_d__none');
            $('.wpsqsicl_settings_save').prop('disabled', false);
            return;
        }

        // Selected Delete Post Method
        const selectedDeletePostMethod = $('#wpsqsicl_delete_post').val();
        const redirectionEnabled = $('.wpsqsicl_checkbox_redirection').prop('checked') ? 'on' : 'off';

        // AJAX request to save settings
        const data = {
            action: 'wpsqsicl_save_settings_options',
            security: wpcNonce,
            selectedPostTypesArray,
            selectedPostStatusArray,
            selectedComparisonMethod,
            selectedDeletePostMethod,
            redirectionEnabled
        };

        if(!flag){
            $.ajax({
                type: 'POST',
                url: ajaxurl,
                data,
                success: SettingsSaveSuccessCallback,
                error(xhr) {
                    handleAjaxError(xhr, $('.wpsqsicl_settings_save'))
                }
            });
        }
    };

    // Handles the success callback after saving settings: updates UI and stores settings
    const SettingsSaveSuccessCallback = (response) => {
        $('.wpsqsicl_settings_save').prop('disabled', false);
        if (response?.data) {
            $('.wpsqsicl_notification p').text(response.data.message);
            $wpcNotification.removeClass('wpsqsicl_d__none');
            settings = response.data.settings;
            if(settings.redirection_enabled == "on"){
                $('.wpsqsicl_menu_redirects').closest('.wpsqsicl_sidebar__menu--item').removeClass("wpsqsicl_d__none");
            } else {
                $('.wpsqsicl_menu_redirects').closest('.wpsqsicl_sidebar__menu--item').addClass("wpsqsicl_d__none");
            }
        }
    
        $wpcNotification.toggleClass('updated', response?.success).toggleClass('error', !response?.success);
        isSettingsSaved = true;
    };

    // Handles successful retrieval of duplicate posts
    const GettingDuplicatesSuccessCallback = (response) => {
        if (response.success) {
            tableWrapper.find('.wpsqsicl_post_list_buttons').addClass('wpsqsicl_d__none');
            $tableWrapperPosts.html(response.data.post_results);
            if (tableWrapper.hasClass('wpsqsicl_d__flex--center--center wpsqsicl_border--dashed--2')) {
                tableWrapper.removeClass('wpsqsicl_d__flex--center--center wpsqsicl_border--dashed--2');
            }
    
            if ($('.wpsqsicl_table__action__buttons').hasClass('wpsqsicl_d__none')) {
                $('.wpsqsicl_table__action__buttons').removeClass('wpsqsicl_d__none');
            }

            tableWrapper.find('.wpsqsicl_table__wrapper_list_table.wpsqsicl_posts_list_table').removeClass('wpsqsicl_d__none');
            $('.wpsqsicl_refresh__btn, .wpsqsicl_fetch_post_duplicates').prop('disabled', false);
            
        } else {
            $('.wpsqsicl_notification p').text(response.data);
            $wpcNotification.removeClass('wpsqsicl_d__none').addClass('error');
            $('.wpsqsicl_fetch_post_duplicates').prop('disabled', false);
            tableWrapper.find('.wpsqsicl_table__wrapper_list_table.wpsqsicl_posts_list_table').addClass('wpsqsicl_d__none');
            $postSection.find('.wpsqsicl_table__action__buttons').addClass('wpsqsicl_d__none');
            tableWrapper.addClass('wpsqsicl_d__flex--center--center wpsqsicl_border--dashed--2');
            tableWrapper.find('.wpsqsicl_post_list_buttons').removeClass('wpsqsicl_d__none');
        }
        tableWrapper.removeClass('wpsqsicl_loader_before');
    }

    // Handles post deletion
    const DeletePostsSuccessCallback = (response) => {
        if (response?.data) {
            $('.wpsqsicl_notification p').text(response.data);
            $wpcNotification.removeClass('wpsqsicl_d__none');
            // Remove selected rows
            const $checkedRows = $('.wpsqsicl_posts__wrapper .wpsqsicl_table__wrapper #the-list input[type=checkbox]:checked');
            $checkedRows.closest('tr').remove();
            $('.wpsqsicl_posts__wrapper .wpsqsicl_table__wrapper .manage-column input[type=checkbox]:checked').prop('checked', false);

            // Update displaying-num count
            let removedCount = $checkedRows.length || 1; // Default to 1 if no checked rows found
            updateDisplayingNum('.wpsqsicl_posts_list_table', -removedCount);

            if($tableWrapperPosts.find('#the-list tr').length == 0){
                var nextPostsDisplay = $tableWrapperPosts.find('.tablenav.top .next-page');

                if ( nextPostsDisplay.parents('.one-page').length > 0) {
                    $('.wpsqsicl_posts__wrapper .wpsqsicl_table__action__buttons').addClass('wpsqsicl_d__none');
                    $tableWrapperPosts.addClass('wpsqsicl_d__none');
                    $tableWrapperPosts.siblings('.wpsqsicl_post_list_buttons').removeClass('wpsqsicl_d__none');
                    $postSection.find(tableWrapper).addClass('wpsqsicl_d__flex--center--center wpsqsicl_border--dashed--2');
                } else if( nextPostsDisplay && nextPostsDisplay.length > 0 ){
                    if (nextPostsDisplay.siblings().filter('.last-page').length > 0 &&
                    nextPostsDisplay.siblings().filter('.tablenav-pages-navspan.button.disabled').length === 0) {
                        $('.wpsqsicl_refresh__btn').trigger('click');
                    } else {
                        $('.wpsqsicl_refresh__btn').trigger('click');
                    }
                }
            }
        }
    
        $wpcNotification.toggleClass('updated', response?.success).toggleClass('error', !response?.success);
    }

    // Initializes the module (e.g., SlimSelect plugin setup)
    const init = () => {
        initSlimSelect();
    };
    
    // Selected post types initialization using SlimSelect
    const initSlimSelect = () => {
        new SlimSelect({
            select: '#wpsqsicl_selected_post_types',
            placeholder: 'Select post types'
        });
    };

    // Fetches duplicate posts
    const gettingDuplicatePosts = (e) => {

        var findDuplicateBtn = $(e.target);
        findDuplicateBtn = findDuplicateBtn ? findDuplicateBtn: $('.wpsqsicl_fetch_post_duplicates');
        $tableWrapperPosts.find('.wpsqsicl_table__wrapper_list_table').addClass('wpsqsicl_d__none');
        tableWrapper.addClass('wpsqsicl_loader_before');
        var selectedPostTypes      = $('#wpsqsicl_selected_post_types').val();
        var emptyselectedPostTypes = wpsqsicl_ajax_object.selectPostTypeMsg;
        if ( selectedPostTypes.length === 0 ) {
            $('.wpsqsicl_notification p').text(emptyselectedPostTypes);
            $wpcNotification.addClass('error');
            $wpcNotification.removeClass('wpsqsicl_d__none');
        }
        handleDismissNotification();
        
        findDuplicateBtn.prop('disabled', true)
        // AJAX request to get duplicate posts
        $.ajax({
            type: 'POST',
            url: ajaxurl,
            data: {
                action: 'wpsqsicl_get_duplicates',
                security: wpcNonce
            },
            success:GettingDuplicatesSuccessCallback,
            error(xhr) {
                handleAjaxError(xhr, findDuplicateBtn)
            }
        });
    }
    
    // Handles errors and re-enables the button if needed
    const handleAjaxError = (xhr , $button) => { 
        if(xhr.status !== 200){
            $wpcNotification.addClass('error');
            $('.wpsqsicl_notification p').text(xhr.statusText);
            $wpcNotification.removeClass('wpsqsicl_d__none');
        }
        if ($button?.prop('disabled')) {
            $button.prop('disabled', false);
        }
        tableWrapper.removeClass('wpsqsicl_loader_before');
    };

    // Enables or disables the delete button based on checkbox selection
    const enablingDeleteButton = () => {
        const $checkboxes = $('.wpsqsicl_table__wrapper #the-list input[type=checkbox]');

        // Check if all checkboxes are unchecked
        const allUnchecked = $checkboxes.length > 0 && $checkboxes.filter(':checked').length === 0;

        if (allUnchecked) {
            $('.manage-column input[type=checkbox]').prop('checked', false);
        }
        $deleteButton.prop('disabled', allUnchecked);
    }

    // Delete selected duplicate posts
    const handleDeleteingPosts = (e) => {
        
        if ( confirm( wpsqsicl_ajax_object.confirmDeletePosts ) ) {
            $deleteButton.prop('disabled', true);
            let selectedPostsFromTable = [];
            let postPairs = [];
            $('.wpsqsicl_table__wrapper #the-list input[type=checkbox]').each(function() {
                if(this.checked){
                    selectedPostsFromTable.push($(this).val());
                    let deletedPostID = $(this).siblings('.wpsqsicl_deleted_post').val();
                    let existingPostID = $(this).siblings('.wpsqsicl_existing_post').val();
                    postPairs.push([deletedPostID, existingPostID]);
                }
            });

            // AJAX request to get duplicate posts
            $.ajax({
                type: 'POST',
                url: ajaxurl,
                data: {
                    action: 'wpsqsicl_delete_duplicates',
                    security: wpcNonce,
                    selectedPosts: selectedPostsFromTable,
                    postPairs: postPairs,
                },
                success:DeletePostsSuccessCallback,
                error(xhr) {
                    handleAjaxError(xhr, $deleteButton)
                }
            });
        }
        
    }

    // Handles pagination clicks for duplicates or redirects table and fetches respective data
    const handleTablePagination = (e) => {
        e.preventDefault();

        var clickedButton = $(e.currentTarget);
        clickedButton.prop('disabled', true);
        var href         = clickedButton.attr('href');
        var pageNumber = new URLSearchParams(href.split('?')[1]).get('paged') || 1;
        if ( clickedButton.closest( '.wpsqsicl_posts_list_table' ).length ) {
            const totalPostsPages = $('.wpsqsicl_posts_list_table .paging-input .tablenav-paging-text .total-pages').eq(0).text();
            pageNumber = totalPostsPages > 1 ? pageNumber : 1;
            $.ajax({
                type: 'POST',
                url: ajaxurl,
                data: {
                    action: 'wpsqsicl_get_duplicates',
                    security: wpcNonce,
                    paged: pageNumber
                },
                success:GettingDuplicatesSuccessCallback,
                error(xhr) {
                    handleAjaxError(xhr, findDuplicateBtn)
                }
            });
        } else if ( clickedButton.closest( '.wpsqsicl_redirects_list_table' ).length ) {
            const totalRedirectsPages = $('.wpsqsicl_redirects_list_table .paging-input .tablenav-paging-text .total-pages').eq(0).text();
            pageNumber = totalRedirectsPages > 1 ? pageNumber : 1;
            $.ajax({
                type: 'POST',
                url: ajaxurl,
                data: {
                    action: 'wpsqsicl_get_redirects',
                    security: wpcNonce,
                    paged: pageNumber
                },
                success:GettingRedirectssSuccessCallback,
                error(xhr) {
                    handleAjaxError(xhr, menuClass)
                }
            });
        }
        $deleteButton.prop('disabled', true);
    }
    
    // Retrieve logs via AJAX and updates the logs table
    const gettingLogs = (menuClass) => {
        menuClass.prop('disabled', true);
        $.ajax({
            type: 'POST',
            url: ajaxurl,
            data: {
                action: 'wpsqsicl_get_logs',
                security: wpcNonce
            },
            success:GettingLogsSuccessCallback,
            error(xhr) {
                handleAjaxError(xhr, menuClass)
            }
        });
    }

    // Callback for successfully fetching redirects: updates redirect table or shows message
    const GettingRedirectssSuccessCallback = (response) => {
        $('.wpsqsicl_menu_redirects').prop('disabled', false);
        tableWrapper.removeClass('wpsqsicl_loader_before');
        if ( response.data.count ) {
            $('.wpsqsicl_redirects_list_table').html(response.data.redircts_list);
        } else {
            $('.wpsqsicl_notification p').text(response.data.redircts_list);
            $wpcNotification.removeClass('wpsqsicl_d__none');
        }
        $wpcNotification.toggleClass('updated', response?.success).toggleClass('error', !response?.success);
    }

    // Fetches redirects and shows loading indicator
    const gettingRedirects = (menuClass) => {
        menuClass.prop('disabled', true);
        $('.wpsqsicl_redirects_list_table').html('');
        tableWrapper.addClass('wpsqsicl_loader_before');
        $.ajax({
            type: 'POST',
            url: ajaxurl,
            data: {
                action: 'wpsqsicl_get_redirects',
                security: wpcNonce
            },
            success:GettingRedirectssSuccessCallback,
            error(xhr) {
                handleAjaxError(xhr, menuClass)
            }
        });
    }

    // Callback after resetting logs: updates notification and reloads logs
    const resetLogsSuccess = (response) => {
        $('.wpsqsicl_btn__reset').prop('disabled', false);
        if (response?.data) {
            $('.wpsqsicl_notification p').text(response.data);
            $wpcNotification.removeClass('wpsqsicl_d__none');
        }
    
        $wpcNotification.toggleClass('updated', response?.success).toggleClass('error', !response?.success);
        $('.wpsqsicl_table--logs tbody .wpsqsicl_logs__table__row').remove();
        gettingLogs($('.wpsqsicl_menu_logs'));
    }

    // Resets all logs after confirmation and triggers log reload
    const resetAllLogs = (e) => {
        var resetButton = $(e.currentTarget);
        if ( confirm( wpsqsicl_ajax_object.confirmClearLogs ) ) {
            resetButton.prop('disabled', true);
            $.ajax({
                type: 'POST',
                url: ajaxurl,
                data: {
                    action: 'wpsqsicl_reset_logs',
                    security: wpcNonce,
                },
                success: resetLogsSuccess,
                error(xhr) {
                    handleAjaxError(xhr, resetButton)
                }
            });
        }
    }

    // Opening Menus in mobile view
    const openCloseMenus = (e) => {
        var clickedButton = $(e.currentTarget);
        if(clickedButton.hasClass('wpsqsicl_button__mobile-nav--open')){
            $menu.addClass('wpsqsicl_menu--visible');
        } else {
            $menu.removeClass('wpsqsicl_menu--visible');
        }
    }

    // Toggles expansion for a row in mobile view to show additional details
    const handleDuplicateColumnInMobileView = (e) => {
        var clickedRow = $(e.currentTarget);
        clickedRow.closest('tr').toggleClass('is-expanded');
    }

    // Opens the redirects form overlay and hides any active notifications
    const openRedirectsForm = () => {
        $('#wpsqsicl_redirectForm').trigger('reset');
        $('#wpsqsicl_offcavas__redirects__wrapper').fadeIn();
        handleDismissNotification();
    };
    
    // Closes the redirects form overlay and resets the form state
    const closeRedirectsForm = () => {
        $('#wpsqsicl_offcavas__redirects__wrapper').fadeOut();
        setTimeout(() => {
            $('.wpsqsicl_redirect_submit').removeClass('wpsqsicl_redirect_update').text(wpsqsicl_ajax_object.addRedirect);
        }, 500);
    };

    // Callback after successful redirect addition: updates UI with new row or message
    const addRedirectionSuccess = (response) => {
        $('.wpsqsicl_redirect_submit').prop('disabled', false);
        closeRedirectsForm();
        if (response?.data) {
            if(response.data?.message ){
                $('.wpsqsicl_notification p').text(response.data.message);
                $wpcNotification.removeClass('wpsqsicl_d__none');
            } else if (!response.success){
                alert(response.data);
                location.reload();
            }
            if(response.data.old_url && response.data.source_url && response.data.redirect_to){
                $('table.redirects tbody').prepend(`
                    <tr>
                        <th scope="row" class="check-column">
                            <input type="checkbox" name="post[]" value="${response.data.id}">
                        </th>
                        <td class="source_url column-source_url has-row-actions column-primary" data-colname=${wpsqsicl_ajax_object.url}
                            <span class="wpsqsicl_source_url">${response.data.source_url}</span>
                            <div class="row-actions">
                                <span class="edit">
                                    <a href="" class="wpsqsicl_edit--redirect" data-id="${response.data.id}">${wpsqsicl_ajax_object.edit}</a> |
                                </span>
                                <span class="view">
                                    <a href="${response.data.redirect_to}" target="_blank">${wpsqsicl_ajax_object.view}</a> |
                                </span>
                                <span class="delete">
                                    <a href="" data-target="${response.data.id}" class="wpsqsicl_delete--redirect wpsqsicl_delete--single_redirect">${wpsqsicl_ajax_object.delete}</a>
                                </span>
                            </div>
                            <button type="button" class="toggle-row">
                                <span class="screen-reader-text">${wpsqsicl_ajax_object.showDetails}</span>
                            </button>
                        </td>
                        <td class="redirect_to column-redirect_to" data-colname=${wpsqsicl_ajax_object.redirectedTo}>
                            <a href="${response.data.redirect_to}">${response.data.redirect_to}</a>
                        </td>
                    </tr>
                `);

                updateDisplayingNum('.wpsqsicl_redirects_list_table', 1);
            }
            $wpcNotification.toggleClass('updated', response?.success).toggleClass('error', !response?.success);
        }
    }

    // Submits a new redirect 
    const submitNewRedirects = (e) => {
        const redirectSubmitButton = $('.wpsqsicl_redirect_submit');
        const sourceUrl            = $('#sourceUrl').val();
        const targetUrl            = $('#targetUrl').val();
        handleDismissNotification();
        
        if (sourceUrl && targetUrl) {
            e.preventDefault();
            redirectSubmitButton.prop('disabled', true);
            $('#wpsqsicl_redirectForm')[0].reset();
            $('.wpsqsicl_redirects_list_table').removeClass('wpsqsicl_d__none');

            $.ajax({
                type: 'POST',
                url: ajaxurl,
                data: {
                    action: 'wpsqsicl_add_redirection',
                    security: wpcNonce,
                    sourceUrl: sourceUrl,
                    targetUrl: targetUrl
                },
                success: addRedirectionSuccess,
                error(xhr) {
                    handleAjaxError(xhr, redirectSubmitButton)
                }
            });
        }
    };

    // Callback after successfully deleting redirects: removes rows and updates pagination/UI
    const DeleteRedirectsSuccessCallback = (response) => {
        $('.wpsqsicl_delete--redirect').prop('disabled', false);
        if (response?.data) {
            $('.wpsqsicl_notification p').text(response.data);
            $wpcNotification.removeClass('wpsqsicl_d__none');
            // Remove rows based on selection
            const $checkedRows = $('.wpsqsicl_redirects_list_table #the-list input[type=checkbox]:checked');
            if ($checkedRows.length > 0) {
                $checkedRows.closest('tr').remove();
                $('.wpsqsicl_table__wrapper .redirects .manage-column input[type=checkbox]:checked').prop('checked', false);
            } else {
                $('.wpsqsicl_delete--single_redirect.wpsqsicl_checked').closest('tr').remove();
            }

            // Update displaying-num count
            let removedCount = $checkedRows.length || 1; // Default to 1 if single delete
            updateDisplayingNum('.wpsqsicl_redirects_list_table', -removedCount);

            if ( $('table.redirects tbody tr').length == 0 ) {
                // change paginations
                var nextPostsDisplay = $('.wpsqsicl_redirects_list_table').find('.tablenav.top .next-page');
                var prevPostsDisplay = $('.wpsqsicl_redirects_list_table').find('.pagination-links .prev-page');

                if ( nextPostsDisplay.parents('.one-page').length > 0) {
                    $('.wpsqsicl_redirects_list_table').addClass('wpsqsicl_d__none');
                } else if( nextPostsDisplay && nextPostsDisplay.length > 0 ){
                    if (nextPostsDisplay.siblings().filter('.last-page').length > 0 &&
                    nextPostsDisplay.siblings().filter('.tablenav-pages-navspan.button.disabled').length === 0) {
                        $('.wpsqsicl_menu_redirects').trigger('click');
                    } else {
                        $('.wpsqsicl_menu_redirects').trigger('click');
                    }
                } 
            }
        }
        $wpcNotification.toggleClass('updated', response?.success).toggleClass('error', !response?.success);
        enablingDeleteButton();
    }

    // Deletes selected or single redirect entries after user confirmation
    const deleteRedirects = (e) => {
        handleDismissNotification();
        if ( confirm( wpsqsicl_ajax_object.confirmDeletePosts ) ) {
            $('.wpsqsicl_delete--redirect').prop('disabled', true);
            let clickedButton = $(e.currentTarget);
            let selectedRedirectsFromTable = [];
            // if clicked on single delete
            if ( clickedButton.hasClass('wpsqsicl_delete--single_redirect') ) {
                e.preventDefault();
                selectedRedirectsFromTable.push($('.wpsqsicl_delete--single_redirect').attr('data-target'));
                clickedButton.addClass('wpsqsicl_checked');
            } else {
                // if multiple deletion
                $('.wpsqsicl_table__wrapper .wpsqsicl_redirects_list_table #the-list input[type=checkbox]').each(function() {
                    if(this.checked ){
                        selectedRedirectsFromTable.push($(this).val());
                    }
                });
            }
            // AJAX request to delete redirects
            $.ajax({
                type: 'POST',
                url: ajaxurl,
                data: {
                    action: 'wpsqsicl_delete_redirects',
                    security: wpcNonce,
                    selectedPosts: selectedRedirectsFromTable,
                },
                success:DeleteRedirectsSuccessCallback,
                error(xhr) {
                    handleAjaxError(xhr, $('.wpsqsicl_delete--redirect'))
                }
            });
        }   
    }

    // Opens the redirect form pre-filled with selected row's data for editing
    const editRedirects = (e) => {
        e.preventDefault();
        handleDismissNotification();
        openRedirectsForm();
        let clickedButton = $(e.currentTarget);
        var row = clickedButton.closest('tr');
        var currentUrl = row.find('.source_url .wpsqsicl_source_url').text();
        var redirectToHref = row.find('.redirect_to a').attr('href');
        $('#sourceUrl').val(currentUrl);
        $('#targetUrl').val(redirectToHref);
        $('.wpsqsicl_redirect_submit').addClass('wpsqsicl_redirect_update').text(wpsqsicl_ajax_object.updateRedirect);
    }

    // Update an existing redirect and updates the UI on success
    const UpdateRedirects = (e) => {
        e.preventDefault();
        var currentUrl = $('#sourceUrl').val();
        var redirectTo =  $('#targetUrl').val();
        // AJAX request to update redirects
        $.ajax({
            type: 'POST',
            url: ajaxurl,
            data: {
                action: 'wpsqsicl_update_redirects',
                security: wpcNonce,
                currentUrl: currentUrl,
                redirectTo: redirectTo,
            },
            success:(response) => {
                if (response?.data) {
                    $('.wpsqsicl_notification p').text(response.data.message);
                    $wpcNotification.removeClass('wpsqsicl_d__none');
                    if(response.success){
                        $('.wp-list-table.redirects tbody tr').each(function() {
                            var rowCurrentUrl = $(this).find('.wpsqsicl_source_url').text().trim();
                            if (rowCurrentUrl === currentUrl) {
                                $(this).find('.redirect_to a').attr('href', redirectTo).text(redirectTo);
                                return false; //existing loop
                            }
                        });
                    }
                }
                $('#wpsqsicl_redirectForm')[0].reset();
                $wpcNotification.toggleClass('updated', response?.success).toggleClass('error', !response?.success);
                closeRedirectsForm();
            },
            error(xhr) {
                $('#wpsqsicl_redirectForm')[0].reset();
                handleAjaxError(xhr, $('.wpsqsicl_delete--redirect'))
            }
        });
    }

    // Updates the .displaying-num text by adjusting the count dynamically
    const updateDisplayingNum = (tableSelector, changeCount) => {
        $(tableSelector).find('.displaying-num').each(function () {
            let text = $(this).text();

            // Extract the first numeric value
            let currentCountStr = text.match(/\d+/)?.[0] || '0';
            let currentCount = Number(currentCountStr);

            // Adjust count (can be positive or negative)
            let newCount = currentCount + changeCount;
            if (newCount < 0) newCount = 0;

            // Replace only the first numeric occurrence
            let updatedText = text.replace(currentCountStr, newCount);
            $(this).text(updatedText);
        });
    };


    // Immediately invoked function to bind all event handlers for the UI interactions
    (function bindEvents() {
        // Menu button click event
        $('.wpsqsicl_menu__btn, .wpsqsicl_render_settings').on('click', handleMenuClick);

        // Comparison method change event
        $('#wpsqsicl_comparison_method').on('change', handleComparisonMethodChange);

        init();

        // Save Settings
        $('.wpsqsicl_settings_save').on('click', handleSettingsSaveClick);

        // Dismiss Notification
        $('.wpsqsicl_dismiss_notification ').on('click', handleDismissNotification);

        // Fetching Duplicate Posts
        $('.wpsqsicl_fetch_post_duplicates, .wpsqsicl_refresh__btn').on('click', gettingDuplicatePosts);

        // Enabling Delete Button by selecting post 
        $( document ).on('change', '.wpsqsicl_table__wrapper #the-list input[type=checkbox], .manage-column input[type=checkbox]', enablingDeleteButton);

        // Deleting Selected Posts  
        $( $deletePostButton ).on('click', handleDeleteingPosts);

        // Handling pagination
        $( document ).on( 'click', '.pagination-links .button:not(.disabled)' , handleTablePagination);
        
        // Reseting Logs History 
        $('.wpsqsicl_btn__reset').on('click', resetAllLogs);

        // Open and close menu when clicking the button in mobile view
        $('.wpsqsicl_button__mobile-nav--open, .wpsqsicl_mobile__menu-button--close').on('click', openCloseMenus);

        // Handling duplicate column in mobile view
        $( document ).on('click', '.toggle-row', handleDuplicateColumnInMobileView);

        // Open PopUp of Add Redirects
        $( document ).on('click', '#wpsqsicl_add__redirect', openRedirectsForm);

        // Close PopUp of Add Redirects
        $( document ).on('click', '#closePopup', closeRedirectsForm);

        // Submit new Redirects
        $( document ).on('click', '.wpsqsicl_redirect_submit:not(.wpsqsicl_redirect_update)', submitNewRedirects);
        
        // Delete Redirects
        $( document ).on('click', '.wpsqsicl_delete--redirect', deleteRedirects);
        
        // Edit Redirects
        $( document ).on('click', '.wpsqsicl_edit--redirect', editRedirects);
        
        // Update Redirects
        $( document ).on('click', '.wpsqsicl_redirect_submit.wpsqsicl_redirect_update', UpdateRedirects);
    })();
});