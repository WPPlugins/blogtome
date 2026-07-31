jQuery(function ($) {

	// -- Block 1 --
                        jQuery(function($){
                            $('.blgt-preset').on('click', function(){
                                document.getElementById('blgt_bgcolor').value = $(this).data('bg');
                                $('.blgt-preset').css('outline','none');
                                $(this).css('outline','3px solid #2271b1');
                            });
                            // Aktiven Preset beim Laden markieren
                            var cur = $('#blgt_bgcolor').val();
                            $('.blgt-preset').each(function(){
                                if ($(this).data('bg') === cur) $(this).css('outline','3px solid #2271b1');
                            });
                        });

	// -- Block 2 --
                        jQuery(function($){
                            $('.blgt-content-preset').on('click', function(){
                                document.getElementById('blgt_content_bgcolor').value = $(this).data('bg');
                                document.getElementById('blgt_content_fgcolor').value = $(this).data('fg');
                                $('.blgt-content-preset').css('outline','none');
                                $(this).css('outline','3px solid #2271b1');
                            });
                            var cbg = $('#blgt_content_bgcolor').val();
                            var cfg = $('#blgt_content_fgcolor').val();
                            $('.blgt-content-preset').each(function(){
                                if ($(this).data('bg') === cbg && $(this).data('fg') === cfg)
                                    $(this).css('outline','3px solid #2271b1');
                            });
                        });

	// -- Block 3 --
        jQuery(function($){
            var frame;
            $('#blgt_cover_pick').on('click', function(e){
                e.preventDefault();
                if (frame) { frame.open(); return; }
                var l10n = (typeof blgtL10n !== 'undefined') ? blgtL10n : {};
                frame = wp.media({
                    title: l10n.chooseCoverImage || 'Choose cover image',
                    button: { text: l10n.useAsCoverImage || 'Use as cover image' },
                    library: { type: 'image' },
                    multiple: false
                });
                frame.on('select', function(){
                    var att = frame.state().get('selection').first().toJSON();
                    $('#blgt_cover_id').val(att.id);
                    var thumb = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;
                    $('#blgt_cover_preview').html('<img src="' + thumb + '" style="max-width:120px; height:auto; border:1px solid #ccc;">');
                    $('#blgt_cover_clear').show();
                });
                frame.open();
            });
            $('#blgt_cover_clear').on('click', function(){
                $('#blgt_cover_id').val('');
                $('#blgt_cover_preview').empty();
                $(this).hide();
            });
        });

	// -- Block 4 (neu, v1.9.5): Post-Abwahl — Checkbox-Liste bei Kategoriewechsel
	// per AJAX neu aufbauen, plus "Select all"/"Deselect all". Die Erstanzeige
	// beim Laden der Seite kommt server-seitig aus PHP (funktioniert ohne JS);
	// dieser Block ersetzt die Liste nur, wenn der Nutzer die Kategorie wechselt.
        jQuery(function($){
            var l10n = (typeof blgtL10n !== 'undefined') ? blgtL10n : {};
            var $select = $('#blgt_category');
            var $list = $('#blgt_posts_list');

            function escapeHtml(text) {
                return $('<div>').text(text).html();
            }

            function renderPosts(posts) {
                if (!posts || !posts.length) {
                    $list.html('<p class="description" style="margin:0;">' + (l10n.noPosts || 'No posts in this category.') + '</p>');
                    return;
                }
                var html = '';
                $.each(posts, function (i, p) {
                    html += '<label style="display:block; margin-bottom:4px;">' +
                        '<input type="checkbox" name="blgt_post_ids[]" value="' + parseInt(p.id, 10) + '"' +
                        (p.excluded ? '' : ' checked') + '> ' +
                        escapeHtml(p.title) +
                        '</label>';
                });
                $list.html(html);
            }

            $select.on('change', function () {
                var catId = parseInt($(this).val(), 10);
                if (!catId) {
                    $list.html('<p class="description" style="margin:0;">' + (l10n.chooseCategory || 'Please choose a category first.') + '</p>');
                    return;
                }
                $list.html('<p class="description" style="margin:0;">' + (l10n.loading || 'Loading…') + '</p>');
                $.post(ajaxurl, {
                    action: 'blgt_get_posts',
                    cat_id: catId,
                    nonce: l10n.postsNonce || ''
                }).done(function (resp) {
                    if (resp && resp.success) {
                        renderPosts(resp.data.posts);
                    } else {
                        $list.html('<p class="description" style="margin:0;">' + (l10n.loadError || 'Could not load the post list.') + '</p>');
                    }
                }).fail(function () {
                    $list.html('<p class="description" style="margin:0;">' + (l10n.loadError || 'Could not load the post list.') + '</p>');
                });
            });

            $('#blgt_posts_select_all').on('click', function (e) {
                e.preventDefault();
                $list.find('input[type="checkbox"]').prop('checked', true);
            });
            $('#blgt_posts_select_none').on('click', function (e) {
                e.preventDefault();
                $list.find('input[type="checkbox"]').prop('checked', false);
            });
        });

});
