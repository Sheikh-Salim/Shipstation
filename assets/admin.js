// assets/admin.js
jQuery(document).ready(function($) {
    
    // Test API connection
    $('#test-connection').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var $results = $('#test-results');
        
        $button.prop('disabled', true).text('Testing...');
        $results.html('<div class="shipstation-loading">Testing connection...</div>');
        
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'shipstation_test_connection',
                nonce: shipstation_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    $results.html('<div class="shipstation-success">' + response.data.message + '</div>');
                } else {
                    $results.html('<div class="shipstation-error">' + response.data.message + '</div>');
                }
            },
            error: function() {
                $results.html('<div class="shipstation-error">Connection failed. Please check your credentials.</div>');
            },
            complete: function() {
                $button.prop('disabled', false).text('Test Connection');
            }
        });
    });
    
    // Auto-save settings
    $('.shipstation-settings input').on('blur', function() {
        var $input = $(this);
        var name = $input.attr('name');
        var value = $input.val();
        
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'shipstation_save_setting',
                name: name,
                value: value,
                nonce: shipstation_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    $input.addClass('saved').removeClass('error');
                    setTimeout(function() {
                        $input.removeClass('saved');
                    }, 2000);
                } else {
                    $input.addClass('error').removeClass('saved');
                }
            }
        });
    });
    
    // Refresh data tables
    $('.refresh-data').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var $table = $button.closest('.shipstation-section').find('table');
        var dataType = $button.data('type');
        
        $button.prop('disabled', true).text('Refreshing...');
        $table.find('tbody').html('<tr><td colspan="100%" class="shipstation-loading">Loading data...</td></tr>');
        
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'shipstation_refresh_data',
                type: dataType,
                nonce: shipstation_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    $table.find('tbody').html(response.data.html);
                } else {
                    $table.find('tbody').html('<tr><td colspan="100%" class="shipstation-error">' + response.data.message + '</td></tr>');
                }
            },
            error: function() {
                $table.find('tbody').html('<tr><td colspan="100%" class="shipstation-error">Failed to load data</td></tr>');
            },
            complete: function() {
                $button.prop('disabled', false).text('Refresh');
            }
        });
    });
    
    // Setup webhook
    $('#setup-webhook').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var $results = $('#webhook-results');
        
        $button.prop('disabled', true).text('Setting up...');
        $results.html('<div class="shipstation-loading">Setting up webhook...</div>');
        
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'shipstation_setup_webhook',
                nonce: shipstation_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    $results.html('<div class="shipstation-success">' + response.data.message + '</div>');
                } else {
                    $results.html('<div class="shipstation-error">' + response.data.message + '</div>');
                }
            },
            error: function() {
                $results.html('<div class="shipstation-error">Failed to setup webhook</div>');
            },
            complete: function() {
                $button.prop('disabled', false).text('Setup Webhook');
            }
        });
    });
    
    // Data table sorting
    $('.shipstation-data-table th').on('click', function() {
        var $th = $(this);
        var $table = $th.closest('table');
        var column = $th.index();
        var $tbody = $table.find('tbody');
        var rows = $tbody.find('tr').get();
        
        rows.sort(function(a, b) {
            var aValue = $(a).find('td').eq(column).text();
            var bValue = $(b).find('td').eq(column).text();
            
            if ($.isNumeric(aValue) && $.isNumeric(bValue)) {
                return parseFloat(aValue) - parseFloat(bValue);
            } else {
                return aValue.localeCompare(bValue);
            }
        });
        
        if ($th.hasClass('sorted-asc')) {
            rows.reverse();
            $th.removeClass('sorted-asc').addClass('sorted-desc');
        } else {
            $th.removeClass('sorted-desc').addClass('sorted-asc');
        }
        
        $table.find('th').not($th).removeClass('sorted-asc sorted-desc');
        
        $.each(rows, function(index, row) {
            $tbody.append(row);
        });
    });
    
    // Form validation
    $('.shipstation-form').on('submit', function(e) {
        var $form = $(this);
        var isValid = true;
        
        $form.find('input[required], select[required]').each(function() {
            var $input = $(this);
            if (!$input.val()) {
                $input.addClass('error');
                isValid = false;
            } else {
                $input.removeClass('error');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields');
        }
    });
    
    // Tooltips
    $('.shipstation-tooltip').on('mouseenter', function() {
        var $tooltip = $(this);
        var text = $tooltip.data('tooltip');
        
        $('<div class="shipstation-tooltip-content">' + text + '</div>')
            .appendTo('body')
            .fadeIn('fast');
    }).on('mouseleave', function() {
        $('.shipstation-tooltip-content').remove();
    });
    
    // Auto-refresh data every 5 minutes
    setInterval(function() {
        $('.auto-refresh').each(function() {
            $(this).trigger('click');
        });
    }, 300000); // 5 minutes
    
});
