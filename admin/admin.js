jQuery(function($) {
    // Prefill edit form when "Bearbeiten" is clicked
    $(document).on('click', '.tb-edit-court', function() {
        const d = $(this).data();
        $('input[name="court_id"]').val(d.id);
        $('input[name="name"]').val(d.name);
        $('select[name="type"]').val(d.type);
        $('input[name="price_per_hour"]').val(d.price);
        $('textarea[name="description"]').val(d.desc);
        $('input[name="sort_order"]').val(d.order);
        $('input[name="is_active"]').prop('checked', d.active == 1);
        $('html, body').animate({ scrollTop: 0 }, 400);
        $('input[name="name"]').focus();
    });
});
