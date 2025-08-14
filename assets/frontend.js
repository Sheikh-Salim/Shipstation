
jQuery(document).ready(function($) {
    
    // Enhanced rates form
    // $('.shipstation-rates form').on('submit', function(e) {
    //     e.preventDefault(); // Prevent default form submission
    //     e.stopPropagation();
    //     e.stopImmediatePropagation();
        
    //     var $form = $(this);
    //     var $button = $form.find('input[type="submit"]');
    //     var $results = $('.rate-results'); // This element will display the results
        
    //     $button.prop('disabled', true).val('Getting Rates...'); // Disable button and show loading text
        
    //     // Create the results div if it doesn't exist
    //     if ($results.length === 0) {
    //         $results = $('<div class="rate-results"></div>').insertAfter($form);
    //     }
        
    //     $results.html('<div class="shipstation-loading">Calculating rates...</div>'); // Show loading message
        
    //     // Serialize form data
    //     var formData = $form.serializeArray();
    //     // Add action and nonce for the AJAX call
    //     formData.push({ name: 'action', value: 'shipstation_get_rates' }); // Specify the AJAX action
    //     formData.push({ name: 'nonce', value: shipstation_frontend_ajax.get_rates_nonce }); // Use the rates nonce

    //     // Perform AJAX request
    //     $.ajax({
    //         url: shipstation_frontend_ajax.ajax_url, // Target admin-ajax.php
    //         method: 'POST',
    //         data: formData, // Send serialized form data with action and nonce
    //         success: function(response) {
    //             if (response.success) {
    //                 // If successful, update the results div with the HTML returned from PHP
    //                 $results.html(response.data.rates_html);
    //             } else {
    //                 // If there's an error in the JSON response
    //                 $results.html('<div class="shipstation-error">' + (response.data.message || 'An unknown error occurred.') + '</div>');
    //             }
    //         },
    //         error: function(jqXHR, textStatus, errorThrown) {
    //             // Handle AJAX errors (e.g., network issues, server errors)
    //             var errorMessage = 'Failed to get rates. ';
    //             if (jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message) {
    //                 errorMessage += jqXHR.responseJSON.data.message;
    //             } else {
    //                 errorMessage += 'Server error: ' + textStatus + ' - ' + errorThrown;
    //             }
    //             $results.html('<div class="shipstation-error">' + errorMessage + '</div>');
    //         },
    //         complete: function() {
    //             // Re-enable button after request completes
    //             $button.prop('disabled', false).val('Get Rates');
    //         }
    //     });
    // });

    // Instead of listening for form submit, listen for button click
$(document).ready(function() {
    // Method 1: Using name attribute (recommended)
    $('button[name="get_rates"], input[name="get_rates"]').on('click', function(e) {
        e.preventDefault();
        handleRatesRequest($(this));
    });
    
    // Method 2: Using class (add class="get-rates-btn" to your button)
    $('.get-rates-btn').on('click', function(e) {
        e.preventDefault();
        handleRatesRequest($(this));
    });
    
    // Method 3: Event delegation (most reliable)
    $(document).on('click', 'button[name="get_rates"], input[name="get_rates"]', function(e) {
        e.preventDefault();
        handleRatesRequest($(this));
    });
    
    
    function handleRatesRequest($button) {
    console.log('Button clicked!');

    var $form = $button.closest('form'); // still needed for data
    var $results = $button.next('.rate-results'); // look for existing results right after the button

    // Disable button and show loading text
    $button.prop('disabled', true);
    if ($button.is('button')) {
        $button.text('Getting Rates...');
    } else {
        $button.val('Getting Rates...');
    }

    // Create the results div if it doesn't exist
    if ($results.length === 0) {
        $results = $('<div class="rate-results"></div>').insertAfter($button);
    }

    $results.html('<div class="shipstation-loading">Calculating rates...</div>');

    // Serialize form data
    var formData = $form.serializeArray();
    formData.push({ name: 'action', value: 'shipstation_get_rates' });
    formData.push({ name: 'nonce', value: shipstation_frontend_ajax.get_rates_nonce });
    console.log('Payload being sent:', formData);
    $.ajax({
        url: shipstation_frontend_ajax.ajax_url,
        method: 'POST',
        data: formData,
        success: function(response) {
            console.log('AJAX Success:', response);
            if (response.success) {
                $results.html(response.data.rates_html);
            } else {
                $results.html('<div class="shipstation-error">' + (response.data.message || 'An unknown error occurred.') + '</div>');
            }
        },
        error: function(jqXHR, textStatus, errorThrown) {
            console.log('AJAX Error:', textStatus, errorThrown);
            var errorMessage = 'Failed to get rates. ';
            if (jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message) {
                errorMessage += jqXHR.responseJSON.data.message;
            } else {
                errorMessage += 'Server error: ' + textStatus + ' - ' + errorThrown;
            }
            $results.html('<div class="shipstation-error">' + errorMessage + '</div>');
        },
        complete: function() {
            // Re-enable button
            $button.prop('disabled', false);
            if ($button.is('button')) {
                $button.text('Get Rates');
            } else {
                $button.val('Get Rates');
            }
        }
    });
}

});
    
    // Add new item row to the create order form
    $('#add-item').on('click', function() {
        var itemHtml = `
            <div class="order-item-row" style="margin-bottom: 10px; padding: 10px; border: 1px solid #eee; border-radius: 5px;">
                <p><label>SKU: <input type="text" name="item_sku[]" required /></label></p>
                <p><label>Name: <input type="text" name="item_name[]" required /></label></p>
                <p><label>Quantity: <input type="number" name="item_quantity[]" value="1" min="1" required /></label></p>
                <p><label>Unit Price: <input type="number" name="item_price[]" value="0.00" step="0.01" required /></label></p>
                <button type="button" class="remove-item button button-secondary">Remove Item</button>
            </div>
        `;
        $('#order-items-container').append(itemHtml);
    });
   function populateCarriers() {
        var $carrierSelect = $('#carrier-select');
        var nonce = shipstation_frontend_ajax.get_carriers_nonce;

        if (!$carrierSelect.length) return;

        $.ajax({
            url: shipstation_frontend_ajax.ajax_url,
            method: 'POST',
            data: {
                action: 'shipstation_get_carriers',
                nonce: nonce
            },
            success: function(response) {
                if (response.success && response.data) {
                    $carrierSelect.find('option:not(:first)').remove(); // Clear previous options
                    $.each(response.data, function(index, carrier) {
                        $carrierSelect.append($('<option>', {
                            value: carrier.code,
                            text: carrier.name
                        }));
                    });
                } else {
                    console.error('Failed to load carriers:', response.data.message);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('AJAX error fetching carriers:', textStatus, errorThrown);
            }
        });
    }

    function populateServices(carrierCode) {
        var $serviceSelect = $('#service-select');
        var nonce = shipstation_frontend_ajax.get_services_nonce;

        if (!$serviceSelect.length) return;

        $serviceSelect.prop('disabled', true).html('<option value="">Loading services...</option>');

        $.ajax({
            url: shipstation_frontend_ajax.ajax_url,
            method: 'POST',
            data: {
                action: 'shipstation_get_services',
                nonce: nonce,
                carrier_code: carrierCode
            },
            success: function(response) {
                $serviceSelect.prop('disabled', false).html('<option value="">Select Service...</option>');
                if (response.success && response.data) {
                    $.each(response.data, function(index, service) {
                        $serviceSelect.append($('<option>', {
                            value: service.code,
                            text: service.name
                        }));
                    });
                } else {
                    console.error('Failed to load services:', response.data.message);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                $serviceSelect.prop('disabled', false).html('<option value="">Error loading services.</option>');
                console.error('AJAX error fetching services:', textStatus, errorThrown);
            }
        });
    }

    // Call populateCarriers on page load
    populateCarriers();

    // Event handler for when a carrier is selected
    $('#carrier-select').on('change', function() {
        var selectedCarrier = $(this).val();
        if (selectedCarrier) {
            populateServices(selectedCarrier);
        } else {
            $('#service-select').html('<option value="">Select Service...</option>').prop('disabled', true);
        }
    });
    // Remove item row from the create order form
    $(document).on('click', '.remove-item', function() {
        $(this).closest('.order-item-row').remove();
    });

    // Handle create order form submission via AJAX
    $('#shipstation-create-order-form').on('submit', function(e) {
        e.preventDefault(); // Prevent default form submission

        var $form = $(this);
        var $submitButton = $form.find('input[type="submit"]');
        var $resultsDiv = $('#create-order-results');

        // Disable button and show loading message
        $submitButton.prop('disabled', true).val('Creating Order...');
        $resultsDiv.html('<div class="shipstation-loading">Creating order in ShipStation...</div>');

        // Serialize form data
        var formData = $form.serializeArray();
        // Add nonce to form data
        formData.push({ name: 'action', value: 'shipstation_create_order' });
        formData.push({ name: 'nonce', value: shipstation_frontend_ajax.create_order_nonce });
      

        $.ajax({
            url: shipstation_frontend_ajax.ajax_url, // WordPress AJAX URL
            method: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $resultsDiv.html('<div class="shipstation-success">' + response.data.message + '</div>');
                    // Optionally clear the form after successful submission
                    $form[0].reset();
                    // Keep only one item row
                    $('#order-items-container').html(`
                        <div class="order-item-row" style="margin-bottom: 10px; padding: 10px; border: 1px solid #eee; border-radius: 5px;">
                            <p><label>SKU: <input type="text" name="item_sku[]" required /></label></p>
                            <p><label>Name: <input type="text" name="item_name[]" required /></label></p>
                            <p><label>Quantity: <input type="number" name="item_quantity[]" value="1" min="1" required /></label></p>
                            <p><label>Unit Price: <input type="number" name="item_price[]" value="0.00" step="0.01" required /></label></p>
                            <button type="button" class="remove-item button button-secondary">Remove Item</button>
                        </div>
                    `);
                } else {
                    $resultsDiv.html('<div class="shipstation-error">' + (response.data.message || 'An unknown error occurred.') + '</div>');
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                var errorMessage = 'Failed to create order. ';
                if (jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message) {
                    errorMessage += jqXHR.responseJSON.data.message;
                } else {
                    errorMessage += 'Server error: ' + textStatus + ' - ' + errorThrown;
                }
                $resultsDiv.html('<div class="shipstation-error">' + errorMessage + '</div>');
            },
            complete: function() {
                // Re-enable button
                $submitButton.prop('disabled', false).val('Create Order');
            }
        });
    });

    // Handle create label form submission via AJAX
$('#shipstation-create-label-form').on('submit', function(e) {
    console.log('Create Label form submitted! Preventing default refresh.');
    e.preventDefault();

    const $form = $(this);
    const $submitButton = $form.find('input[type="submit"]');
    const $resultsDiv = $('#create-label-results');

    // Disable submit button
    $submitButton.prop('disabled', true).val('Creating Label...');
    $resultsDiv.html('<div class="shipstation-loading">Creating label in ShipStation...</div>');

    // Serialize form data
    let formData = $form.serializeArray();

    // Remove any accidental "orderId" from payload
    formData = formData.filter(field => field.name !== 'orderId');

    // Add AJAX action and nonce
    formData.push({ name: 'action', value: 'shipstation_create_label' });
    formData.push({ name: 'nonce', value: shipstation_frontend_ajax.create_label_nonce });

    // Send AJAX request
    $.ajax({
        url: shipstation_frontend_ajax.ajax_url,
        method: 'POST',
        data: formData,
        success: function(response) {
            if (response.success) {
                let successMessage = response.data.message;
                
                // Handle direct label data (preferred method)
                if (response.data.label_data && response.data.label_type) {
                    const byteCharacters = atob(response.data.label_data);
                    const byteNumbers = new Array(byteCharacters.length);
                    for (let i = 0; i < byteCharacters.length; i++) {
                        byteNumbers[i] = byteCharacters.charCodeAt(i);
                    }
                    const byteArray = new Uint8Array(byteNumbers);

                    // Construct Blob correctly
                    const blob = new Blob([byteArray], { type: response.data.label_type });
                    const blobUrl = URL.createObjectURL(blob);

                    // Determine file extension
                    let extension = 'pdf';
                    if (response.data.label_type === 'application/zpl') extension = 'zpl';
                    else if (response.data.label_type === 'image/png') extension = 'png';

                    const fileName = `shipping-label.${extension}`;

                    // Inject button into DOM
                    successMessage += `<br><button id="downloadLabel" class="button button-primary" style="margin-top: 10px;">Download Label</button>`;
                    $resultsDiv.html(`<div class="shipstation-success">${successMessage}</div>`);

                    // Handle download on click
                    $('#downloadLabel').on('click', function () {
                        const a = document.createElement('a');
                        a.style.display = 'none';
                        a.href = blobUrl;
                        a.setAttribute('download', fileName);
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);

                        // Clean up blob URL after download
                        URL.revokeObjectURL(blobUrl);
                    });
                }
                // Handle URL-based label access (direct download)
                else if (response.data.label_url) {
                    successMessage += '<br><button id="downloadLabel" class="button button-primary" style="margin-top: 10px;">Download Label</button>';
                    $resultsDiv.html('<div class="shipstation-success">' + successMessage + '</div>');

                    $('#downloadLabel').on('click', function() {
                        const $button = $(this);
                        const labelUrl = response.data.label_url;
                        
                        // Disable button and show loading state
                        $button.prop('disabled', true).text('Downloading...');
                        
                        // Function to attempt downloading the label
                        function attemptLabelDownload(url, attempt = 1, maxAttempts = 5) {
                            fetch(url, { 
                                method: 'GET',
                                cache: 'no-cache',
                                headers: {
                                    'Cache-Control': 'no-cache'
                                }
                            })
                            .then(response => {
                                if (response.ok && response.status === 200) {
                                    // Get the content type to determine file extension
                                    const contentType = response.headers.get('content-type') || 'application/pdf';
                                    
                                    // Convert response to blob
                                    return response.blob().then(blob => {
                                        // Determine file extension based on content type
                                        let extension = 'pdf';
                                        if (contentType.includes('zpl') || contentType.includes('text/plain')) {
                                            extension = 'zpl';
                                        } else if (contentType.includes('png')) {
                                            extension = 'png';
                                        } else if (contentType.includes('gif')) {
                                            extension = 'gif';
                                        } else if (contentType.includes('jpeg') || contentType.includes('jpg')) {
                                            extension = 'jpg';
                                        }
                                        
                                        const fileName = `shipping-label-${Date.now()}.${extension}`;
                                        
                                        // Create download link
                                        const blobUrl = URL.createObjectURL(blob);
                                        const a = document.createElement('a');
                                        a.style.display = 'none';
                                        a.href = blobUrl;
                                        a.setAttribute('download', fileName);
                                        document.body.appendChild(a);
                                        a.click();
                                        document.body.removeChild(a);
                                        
                                        // Clean up blob URL
                                        URL.revokeObjectURL(blobUrl);
                                        
                                        $button.prop('disabled', false).text('Download Label');
                                    });
                                } else if (attempt < maxAttempts) {
                                    // Not ready yet, try again after delay
                                    console.log(`Label not ready, attempt ${attempt}/${maxAttempts}. Retrying...`);
                                    setTimeout(() => {
                                        attemptLabelDownload(url, attempt + 1, maxAttempts);
                                    }, 1500 * attempt); // Increasing delay: 1.5s, 3s, 4.5s, 6s
                                } else {
                                    // Max attempts reached, show error
                                    $resultsDiv.html('<div class="shipstation-error">Label download failed after multiple attempts. Please try again later.</div>');
                                    $button.prop('disabled', false).text('Download Label');
                                }
                            })
                            .catch(error => {
                                console.log(`Download error on attempt ${attempt}:`, error);
                                if (attempt < maxAttempts) {
                                    // Network error, try again
                                    setTimeout(() => {
                                        attemptLabelDownload(url, attempt + 1, maxAttempts);
                                    }, 2000 * attempt); // Increasing delay for network issues
                                } else {
                                    // Final attempt failed, fallback to direct link
                                    console.log('All download attempts failed, falling back to direct link...');
                                    const a = document.createElement('a');
                                    a.href = url;
                                    a.setAttribute('download', `shipping-label-${Date.now()}.pdf`);
                                    a.setAttribute('target', '_blank');
                                    a.click();
                                    $button.prop('disabled', false).text('Download Label');
                                }
                            });
                        }
                        
                        // Start the download attempt process
                        attemptLabelDownload(labelUrl);
                    });
                }
                $form[0].reset();
            } else {
                $resultsDiv.html('<div class="shipstation-error">' + (response.data.message || 'An unknown error occurred.') + '</div>');
            }
        },
        error: function(jqXHR, textStatus, errorThrown) {
            let errorMessage = 'Failed to create label. ';
            if (jqXHR.responseJSON?.data?.message) {
                errorMessage += jqXHR.responseJSON.data.message;
            } else {
                errorMessage += 'Server error: ' + textStatus + ' - ' + errorThrown;
            }
            $resultsDiv.html('<div class="shipstation-error">' + errorMessage + '</div>');
        },
        complete: function() {
            $submitButton.prop('disabled', false).val('Create Label');
        }
    });
});

    // Handle create order label form submission via AJAX
$('#shipstation-create-order-label-form').on('submit', function(e) {
    console.log('Create Order Label form submitted! Preventing default refresh.');
    e.preventDefault();

    const $form = $(this);
    const $submitButton = $form.find('input[type="submit"]');
    const $resultsDiv = $('#create-order-label-results');

    // Disable submit button
    $submitButton.prop('disabled', true).val('Creating Label...');
    $resultsDiv.html('<div class="shipstation-loading">Creating label for order in ShipStation...</div>');

    // Serialize form data
    let formData = $form.serializeArray();

    // Add AJAX action and nonce
    formData.push({ name: 'action', value: 'shipstation_create_order_label' });
    formData.push({ name: 'nonce', value: shipstation_frontend_ajax.create_order_label_nonce });

    // Send AJAX request
    $.ajax({
        url: shipstation_frontend_ajax.ajax_url,
        method: 'POST',
        data: formData,
        success: function(response) {
            if (response.success) {
                let successMessage = response.data.message;
                
                // Handle direct label data (preferred method)
                if (response.data.label_data && response.data.label_type) {
                    const byteCharacters = atob(response.data.label_data);
                    const byteNumbers = new Array(byteCharacters.length);
                    for (let i = 0; i < byteCharacters.length; i++) {
                        byteNumbers[i] = byteCharacters.charCodeAt(i);
                    }
                    const byteArray = new Uint8Array(byteNumbers);

                    // Construct Blob correctly
                    const blob = new Blob([byteArray], { type: response.data.label_type });
                    const blobUrl = URL.createObjectURL(blob);

                    // Determine file extension
                    let extension = 'pdf';
                    if (response.data.label_type === 'application/zpl') extension = 'zpl';
                    else if (response.data.label_type === 'image/png') extension = 'png';

                    const fileName = `order-${response.data.order_id}-shipping-label.${extension}`;

                    // Inject button into DOM
                    successMessage += `<br><button id="downloadOrderLabel" class="button button-primary" style="margin-top: 10px;">Download Label</button>`;
                    $resultsDiv.html(`<div class="shipstation-success">${successMessage}</div>`);

                    // Handle download on click
                    $('#downloadOrderLabel').on('click', function () {
                        const a = document.createElement('a');
                        a.style.display = 'none';
                        a.href = blobUrl;
                        a.setAttribute('download', fileName);
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);

                        // Clean up blob URL after download
                        URL.revokeObjectURL(blobUrl);
                    });
                }
                $form[0].reset();
            } else {
                $resultsDiv.html('<div class="shipstation-error">' + (response.data.message || 'An unknown error occurred.') + '</div>');
            }
        },
        error: function(jqXHR, textStatus, errorThrown) {
            let errorMessage = 'Failed to create label for order. ';
            if (jqXHR.responseJSON?.data?.message) {
                errorMessage += jqXHR.responseJSON.data.message;
            } else {
                errorMessage += 'Server error: ' + textStatus + ' - ' + errorThrown;
            }
            $resultsDiv.html('<div class="shipstation-error">' + errorMessage + '</div>');
        },
        complete: function() {
            $submitButton.prop('disabled', false).val('Create Label for Order');
        }
    });
});
// Handle create shipment form submission via AJAX
   // Handler for the create shipment form
    $('#shipstation-create-shipment-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $submitButton = $form.find('input[type="submit"]');
        var $resultsDiv = $('#create-shipment-results');
        
        $submitButton.prop('disabled', true).val('Creating Shipment...');
        $resultsDiv.html('<div class="shipstation-loading">Creating shipment...</div>');

        // Serialize all form data. This will automatically include the nonce field.
        var formData = $form.serialize();
        // Append the action to the serialized data
        formData += '&action=shipstation_create_shipment';

        $.ajax({
            url: shipstation_frontend_ajax.ajax_url,
            method: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    const shipmentId = response.data.response.shipments[0].shipment_id || 'N/A';
                    $resultsDiv.html('<div class="shipstation-success">Shipment created successfully! Shipment ID: ' + shipmentId + '</div>');
                } else {
                    $resultsDiv.html('<div class="shipstation-error">' + (response.data.message || 'An unknown error occurred.') + '</div>');
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                var errorMessage = 'Failed to create shipment. ';
                if (jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message) {
                    errorMessage += jqXHR.responseJSON.data.message;
                } else {
                    errorMessage += 'Server error: ' + textStatus + ' - ' + errorThrown;
                }
                $resultsDiv.html('<div class="shipstation-error">' + errorMessage + '</div>');
            },
            complete: function() {
                // Re-enable button after request completes
                $submitButton.prop('disabled', false).val('Create Shipment');
            }
        });
    });

    
});
