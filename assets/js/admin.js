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

});
