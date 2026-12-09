<script>
$(document).ready(function () {
    let packageRowIndex = $('#package-rows-body .package-row').length;

    function buildPackageRow(idx) {
        return `
            <tr class="package-row">
                <td>
                    <input type="text" class="form-control form-control-sm"
                           name="packages[${idx}][package_name]"
                           placeholder="e.g. Pack of 2" required>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm"
                           name="packages[${idx}][discount_text]"
                           placeholder="e.g. Save 10%">
                </td>
                <td>
                    <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                           name="packages[${idx}][pkg_regular_price]"
                           placeholder="0.00">
                </td>
                <td>
                    <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                           name="packages[${idx}][pkg_sale_price]"
                           placeholder="0.00" required>
                </td>
                <td>
                    <input type="number" min="1" class="form-control form-control-sm"
                           name="packages[${idx}][pkg_stock_out]"
                           value="1" placeholder="1">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-sm remove-package-row-btn" title="Remove">
                        <i class="ri-delete-bin-line"></i>
                    </button>
                </td>
            </tr>
        `;
    }

    function syncVariantPackageState() {
        const isPackage = $('#enable_package').is(':checked');
        const hasCheckedAttrs = $('.attr-checkbox:checked').length > 0;

        if (isPackage) {
            $('#attributes-section-body').addClass('d-none');
            $('#attributes-section-body').find('input, select, button').prop('disabled', true);

            $('#product-packages-section').removeClass('d-none');
            $('#product-packages-section').find('input, select, button').prop('disabled', false);

            if ($('#package-rows-body .package-row').length === 0) {
                $('#package-rows-body').append(buildPackageRow(packageRowIndex++));
            }
            $('#mode-badge-label').text('Package Active').removeClass('bg-primary bg-secondary').addClass('bg-success');
            $('#variant-package-lock-note').addClass('d-none');
        } else {
            $('#product-packages-section').addClass('d-none');
            $('#product-packages-section').find('input, select, button').prop('disabled', true);

            $('#attributes-section-body').removeClass('d-none');
            $('#attributes-section-body').find('input[type="hidden"], .attr-checkbox, .add-attr-item-btn').prop('disabled', false);
            $('.attr-checkbox').each(function () {
                const attrId = $(this).data('attr-id');
                $(`#attr_select_${attrId}`).prop('disabled', !$(this).is(':checked'));
            });
            $('#attribute-table-put, #attribute-images-container').find('input, select, button').prop('disabled', false);

            if (hasCheckedAttrs) {
                $('#enable_package').prop('disabled', true);
                $('#variant-package-lock-note').removeClass('d-none');
                $('#mode-badge-label').text('Variant Active').removeClass('bg-success bg-secondary').addClass('bg-primary');
            } else {
                $('#enable_package').prop('disabled', false);
                $('#variant-package-lock-note').addClass('d-none');
                $('#mode-badge-label').text('Single / Optional').removeClass('bg-primary bg-success').addClass('bg-secondary');
            }
        }
    }

    // Package switch toggle
    $(document).on('change', '#enable_package', function () {
        if ($(this).is(':checked') && $('.attr-checkbox:checked').length > 0) {
            $(this).prop('checked', false);
            alert('Variant is active. Please uncheck all attributes before activating Package mode.');
            return;
        }
        syncVariantPackageState();
    });

    // Guard against checking an attribute while Package mode is active
    $(document).on('change', '.attr-checkbox', function () {
        if ($('#enable_package').is(':checked') && $(this).is(':checked')) {
            $(this).prop('checked', false);
            alert('Package mode is active. Please turn off Switch Package before activating Variants.');
            return;
        }
        syncVariantPackageState();
    });

    // Add package row
    $(document).on('click', '#add-package-row-btn', function () {
        $('#package-rows-body').append(buildPackageRow(packageRowIndex++));
    });

    // Remove package row
    $(document).on('click', '.remove-package-row-btn', function () {
        const $rows = $('#package-rows-body .package-row');
        if ($rows.length <= 1) {
            alert('At least one package row is required while Package mode is active.');
            return;
        }
        $(this).closest('.package-row').remove();
    });

    // Initial sync on load
    syncVariantPackageState();
});
</script>
