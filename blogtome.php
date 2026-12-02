<?php
/**
 * Plugin Name: Blogtome
 * Description: Creates a print-ready book PDF from the posts of a category.
 * Version: 2.1.1
 * Author: grunewald.one
 * Author URI: https://www.grunewald.one
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Tested up to: 7.1
 * License: GPLv2 or later
 * Text Domain: blogtome
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BLGT_DONATE_URL', 'https://buymeacoffee.com/uwegrunewald' );

// Übersetzungen laden. Für auf WordPress.org gehostete Plugins lädt WordPress
// seit 4.6 automatisch das passende Sprachpaket von translate.wordpress.org
// (sofern eines vorhanden ist) — dieser Aufruf ist zusätzlich die Grundlage
// dafür, dass auch eine lokal im Plugin mitgelieferte .mo-Datei (languages/)
// als Fallback greift.
add_action( 'plugins_loaded', function () {
    load_plugin_textdomain( 'blogtome', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );

// ── Admin-Menü ────────────────────────────────────────────────────────────────
add_action( 'admin_menu', function () {
    add_management_page(
        'Blogtome', 'Blogtome',
        'manage_options', 'blogtome', 'blgt_admin_page'
    );
} );

// Mediathek-Picker (wp.media) nur auf der Plugin-Seite laden
add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( strpos( $hook, 'blogtome' ) !== false ) {
        wp_enqueue_media();
        wp_enqueue_script(
            'blgt-admin',
            plugins_url( 'assets/js/admin.js', __FILE__ ),
            array( 'jquery' ),
            '2.1.1',
            true
        );
        // Strings, die im JS gebraucht werden, lassen sich nicht mit __() übersetzen
        // (WordPress' Übersetzungsfunktionen wirken nur in PHP) — daher hier als
        // übersetzte PHP-Strings ans JS übergeben.
        wp_localize_script( 'blgt-admin', 'blgtL10n', array(
            'chooseCoverImage' => __( 'Choose cover image', 'blogtome' ),
            'useAsCoverImage'  => __( 'Use as cover image', 'blogtome' ),
            // v1.9.5: Strings für die dynamische Post-Liste (Post-Abwahl-Feature)
            'noPosts'          => __( 'No posts in this category.', 'blogtome' ),
            'chooseCategory'   => __( 'Please choose a category first.', 'blogtome' ),
            'loading'          => __( 'Loading…', 'blogtome' ),
            'loadError'        => __( 'Could not load the post list.', 'blogtome' ),
            'postsNonce'       => wp_create_nonce( 'blgt_get_posts' ),
        ) );
    }
} );

// ── v1.9.5: AJAX — Posts einer Kategorie inkl. bisherigem Abwahl-Status ──────
// Wird vom Admin-JS aufgerufen, sobald die Kategorie im Formular gewechselt
// wird, damit die Checkbox-Liste ohne Neuladen der Seite aktualisiert wird.
add_action( 'wp_ajax_blgt_get_posts', 'blgt_ajax_get_posts' );
function blgt_ajax_get_posts() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => __( 'Not allowed.', 'blogtome' ) ), 403 );
    }
    check_ajax_referer( 'blgt_get_posts', 'nonce' );

    $cat_id = isset( $_POST['cat_id'] ) ? (int) $_POST['cat_id'] : 0;
    if ( ! $cat_id ) {
        wp_send_json_error( array( 'message' => __( 'No category selected.', 'blogtome' ) ) );
    }

    $saved = get_option( 'blgt_last_settings', array() );
    $excluded_by_category = ( isset( $saved['excluded_by_category'] ) && is_array( $saved['excluded_by_category'] ) )
        ? $saved['excluded_by_category']
        : array();
    $excluded = isset( $excluded_by_category[ $cat_id ] ) ? array_map( 'intval', (array) $excluded_by_category[ $cat_id ] ) : array();

    wp_send_json_success( array( 'posts' => blgt_get_category_posts_data( $cat_id, $excluded ) ) );
}

// ── v1.9.5: Posts einer Kategorie mit Auswahl-/Abwahl-Status ermitteln ───────
// Gemeinsam genutzt vom Seitenaufbau (erste Anzeige) UND vom AJAX-Handler
// (Kategoriewechsel ohne Neuladen), damit beide garantiert dieselbe Logik
// verwenden (Reihenfolge, welche Posts als "included"/"excluded" gelten).
function blgt_get_category_posts_data( $cat_id, array $excluded_ids = array() ) {
    $excluded_ids = array_map( 'intval', $excluded_ids );
    $post_ids = get_posts( array(
        'category'    => $cat_id,
        'numberposts' => -1,
        'orderby'     => 'date',
        'order'       => 'ASC',
        'post_status' => 'publish',
        'fields'      => 'ids',
    ) );

    $data = array();
    foreach ( $post_ids as $post_id ) {
        $data[] = array(
            'id'       => (int) $post_id,
            'title'    => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
            'excluded' => in_array( (int) $post_id, $excluded_ids, true ),
        );
    }
    return $data;
}

// Aktionslink "Blog to me" in der Plugin-Liste (springt direkt zur Tools-Seite,
// da diese unter "Werkzeuge" sonst leicht uebersehen wird)
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
    $url = admin_url( 'tools.php?page=blogtome' );
    array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Blog to me', 'blogtome' ) . '</a>' );
    // v2.0.0: "Donate" steht jetzt rechts in der Info-Zeile (plugin_row_meta),
    // dort faellt es mit Tassen-Symbol besser auf als links zwischen
    // "Deactivate" & Co.
    return $links;
} );

// "Documentation"-Link in der Meta-Zeile der Plugin-Liste (neben Autor/Version)
add_filter( 'plugin_row_meta', function ( $meta, $plugin_file ) {
    if ( $plugin_file === plugin_basename( __FILE__ ) ) {
        $meta[] = '<a href="https://www.grunewald.one/blogtome" target="_blank">' . esc_html__( 'Documentation', 'blogtome' ) . '</a>';
        // v2.0.0: Spendenlink mit Tassen-Symbol (Dashicon "coffee")
        $meta[] = '<a href="' . esc_url( BLGT_DONATE_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Donate', 'blogtome' ) . ' <span class="dashicons dashicons-coffee" style="font-size:16px; width:16px; height:16px; vertical-align:text-bottom;" aria-hidden="true"></span></a>';
    }
    return $meta;
}, 10, 2 );

// ── Admin-Seite ───────────────────────────────────────────────────────────────
function blgt_admin_page() {
    $result_html = '';
    $upload  = wp_upload_dir();
    $outdir  = $upload['basedir'] . '/gbl-books';

    // ── PDF löschen ──────────────────────────────────────────────────────────
    if ( isset( $_POST['blgt_delete'] ) && check_admin_referer( 'blgt_delete_pdf' ) ) {
        $del = basename( sanitize_file_name( wp_unslash( $_POST['blgt_delete'] ) ) ); // Pfad-Traversal ausschließen
        $target = $outdir . '/' . $del;
        if ( $del !== '' && substr( $del, -4 ) === '.pdf' && file_exists( $target ) ) {
            wp_delete_file( $target );
            $result_html = '<div class="notice notice-success is-dismissible"><p>' . sprintf(
                /* translators: %s: file name of the deleted PDF */
                esc_html__( 'Deleted: %s', 'blogtome' ),
                '<strong>' . esc_html( $del ) . '</strong>'
            ) . '</p></div>';
        } else {
            $result_html = '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'File not found.', 'blogtome' ) . '</p></div>';
        }
    }

    if ( isset( $_POST['blgt_go'] ) && check_admin_referer( 'blgt_generate' ) ) {
        $cat_id   = isset( $_POST['blgt_category'] ) ? (int) $_POST['blgt_category'] : 0;
        $title    = isset( $_POST['blgt_title'] ) ? sanitize_text_field( wp_unslash( $_POST['blgt_title'] ) ) : '';
        $subtitle = isset( $_POST['blgt_subtitle'] ) ? sanitize_text_field( wp_unslash( $_POST['blgt_subtitle'] ) ) : '';
        $bgcolor         = isset( $_POST['blgt_bgcolor'] ) ? sanitize_hex_color( wp_unslash( $_POST['blgt_bgcolor'] ) ) : '';
        $content_bgcolor = isset( $_POST['blgt_content_bgcolor'] ) ? sanitize_hex_color( wp_unslash( $_POST['blgt_content_bgcolor'] ) ) : null;
        $content_bgcolor = $content_bgcolor ?: '#ffffff';
        $content_fgcolor = isset( $_POST['blgt_content_fgcolor'] ) ? sanitize_hex_color( wp_unslash( $_POST['blgt_content_fgcolor'] ) ) : null;
        $content_fgcolor = $content_fgcolor ?: '#222222';
        $cover_id   = isset( $_POST['blgt_cover_id'] ) ? (int) $_POST['blgt_cover_id'] : 0;
        $cover_size = isset( $_POST['blgt_cover_size'] ) ? (int) $_POST['blgt_cover_size'] : 0;
        $profile    = ( isset( $_POST['blgt_profile'] ) && $_POST['blgt_profile'] === 'wmd' ) ? 'wmd' : 'screen';
        $continuous   = ! empty( $_POST['blgt_continuous'] );
        $two_columns  = ! isset( $_POST['blgt_columns'] ) || $_POST['blgt_columns'] === '2';
        $show_header  = ! empty( $_POST['blgt_show_header'] );
        $show_toc     = ! empty( $_POST['blgt_show_toc'] );
        // v2.1.0: Buch nach Unterkategorien gliedern (Trennseite + TOC-Ebene je Unterkategorie)
        $group_sections = ! empty( $_POST['blgt_group_sections'] );
        // v1.9.5-Fix: TOC-Überschrift war hart auf Englisch ("Table of contents")
        // codiert. Jetzt frei editierbares Textfeld, Default Deutsch (wie book_title
        // ein einfaches Freitextfeld, keine .po/.mo-Übersetzung nötig).
        $toc_heading = isset( $_POST['blgt_toc_heading'] ) ? sanitize_text_field( wp_unslash( $_POST['blgt_toc_heading'] ) ) : '';
        if ( $toc_heading === '' ) {
            $toc_heading = __( 'Inhaltsverzeichnis', 'blogtome' );
        }
        $about_text = wp_kses_post( wp_unslash( $_POST['blgt_about'] ?? '' ) );

        // v1.9.5: Post-Abwahl. $all_ids = ALLE veroeffentlichten Posts der
        // gewaehlten Kategorie (unabhaengig davon, was im Formular ankam);
        // $included_ids = die tatsaechlich angehakten Checkboxen. Die Differenz
        // ergibt die auszuschliessenden IDs. Fehlt das Feld komplett im Request
        // (z.B. sehr altes gecachtes Formular ohne JS), wird sicherheitshalber
        // NICHTS ausgeschlossen — sonst wuerde ein leeres Formularfeld versehentlich
        // das ganze Buch leerraeumen.
        $all_ids = $cat_id ? get_posts( array(
            'category'    => $cat_id,
            'numberposts' => -1,
            'post_status' => 'publish',
            'fields'      => 'ids',
        ) ) : array();
        $included_ids = isset( $_POST['blgt_post_ids'] )
            ? array_map( 'intval', (array) wp_unslash( $_POST['blgt_post_ids'] ) )
            : $all_ids;
        $excluded_ids = array_values( array_diff( $all_ids, $included_ids ) );

        $result = blgt_generate( $cat_id, $title, $subtitle, $bgcolor, $cover_id, $profile, $continuous, $cover_size, $content_bgcolor, $content_fgcolor, $about_text, $two_columns, $show_header, $excluded_ids, $show_toc, $toc_heading, $group_sections );

        // Ausgeschlossene IDs PRO Kategorie merken (nicht global), damit die
        // Abwahl einer Kategorie nicht die einer anderen ueberschreibt.
        $prev_settings = get_option( 'blgt_last_settings', array() );
        $excluded_by_category = ( isset( $prev_settings['excluded_by_category'] ) && is_array( $prev_settings['excluded_by_category'] ) )
            ? $prev_settings['excluded_by_category']
            : array();
        $excluded_by_category[ $cat_id ] = $excluded_ids;

        update_option( 'blgt_last_settings', array(
            'category'        => $cat_id,
            'title'           => $title,
            'subtitle'        => $subtitle,
            'bgcolor'         => $bgcolor,
            'content_bgcolor' => $content_bgcolor,
            'content_fgcolor' => $content_fgcolor,
            'cover_id'        => $cover_id,
            'cover_size'      => $cover_size,
            'profile'         => $profile,
            'continuous'      => $continuous,
            'two_columns'     => $two_columns,
            'about_text'      => $about_text,
            'show_header'     => $show_header,
            'show_toc'        => $show_toc,
            'toc_heading'     => $toc_heading,
            'group_sections'  => $group_sections,
            'excluded_by_category' => $excluded_by_category,
        ) );

        if ( is_wp_error( $result ) ) {
            $result_html = '<div class="notice notice-error is-dismissible"><p>' . esc_html( $result->get_error_message() ) . '</p></div>';
        } else {
            $file_link = '<a href="' . esc_url( $result['url'] ) . '" target="_blank"><strong>' . esc_html( $result['file'] ) . '</strong></a>';
            $details = sprintf(
                /* translators: 1: file size (e.g. "2.3 MB"), 2: number of pages, 3: number of chapters */
                _n( '%1$s, %2$d page, %3$d chapter', '%1$s, %2$d pages, %3$d chapters', (int) $result['pages'], 'blogtome' ),
                esc_html( $result['size'] ),
                (int) $result['pages'],
                (int) $result['chapters']
            );
            $result_html = '<div class="notice notice-success is-dismissible"><p>' . sprintf(
                /* translators: 1: link to the generated PDF, 2: file size / page / chapter summary */
                esc_html__( 'PDF created: %1$s (%2$s)', 'blogtome' ),
                $file_link,
                $details
            ) . '</p>';
            // v1.9.5: Temporäre Bild-Debug-Ausgabe (Runde 1+2) wieder entfernt —
            // Diagnose abgeschlossen (siehe Notion: reale Fotos funktionieren
            // einwandfrei, Ursache bei synthetischen API-Testbildern war trotz
            // aller Checks nicht auffindbar, kein Release-Blocker).
            // v2.0.0: Dank-Hinweis im zufriedensten Moment – direkt nach dem
            // erfolgreichen Erzeugen des Buchs
            $result_html .= '<p>' . esc_html__( 'Enjoy your book! If Blogtome saved you time:', 'blogtome' ) .
                ' <a href="' . esc_url( BLGT_DONATE_URL ) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-coffee" style="font-size:16px; width:16px; height:16px; vertical-align:text-bottom;" aria-hidden="true"></span> ' . esc_html__( 'Buy me a coffee', 'blogtome' ) . '</a></p>';
            $result_html .= '</div>';
        }
    }

    $categories = get_categories( array( 'hide_empty' => false, 'orderby' => 'slug' ) );
    $saved = get_option( 'blgt_last_settings', array() );
    $s_cat        = isset( $saved['category'] )   ? (int) $saved['category']          : 0;
    $s_title      = isset( $saved['title'] )       ? $saved['title']       : '';
    $s_subtitle   = isset( $saved['subtitle'] )    ? $saved['subtitle']    : '';
    $s_bgcolor    = isset( $saved['bgcolor'] ) && $saved['bgcolor'] ? $saved['bgcolor'] : '#ffffff';
    $s_cover_id   = isset( $saved['cover_id'] )    ? (int) $saved['cover_id']          : 0;
    $s_cover_size     = isset( $saved['cover_size'] )       ? (int) $saved['cover_size']           : 120;
    $s_content_bgcolor = isset( $saved['content_bgcolor'] ) ? $saved['content_bgcolor']             : '#ffffff';
    $s_content_fgcolor = isset( $saved['content_fgcolor'] ) ? $saved['content_fgcolor']             : '#222222';
    $s_profile        = isset( $saved['profile'] )         ? $saved['profile']                     : 'screen';
    $s_continuous  = isset( $saved['continuous'] )   ? (bool) $saved['continuous']       : true;
    $s_two_columns = isset( $saved['two_columns'] )  ? (bool) $saved['two_columns']       : true;
    $s_show_header = isset( $saved['show_header'] )  ? (bool) $saved['show_header']       : true;
    $s_show_toc    = isset( $saved['show_toc'] )     ? (bool) $saved['show_toc']          : true;
    $s_group_sections = isset( $saved['group_sections'] ) ? (bool) $saved['group_sections'] : false;
    $s_toc_heading = ( isset( $saved['toc_heading'] ) && $saved['toc_heading'] !== '' ) ? $saved['toc_heading'] : __( 'Inhaltsverzeichnis', 'blogtome' );
    $s_about_text  = isset( $saved['about_text'] )   ? $saved['about_text']              : '';
    // v1.9.5: bisherige Post-Abwahl je Kategorie (fuer die Erstanzeige der Checkbox-Liste)
    $s_excluded_by_category = ( isset( $saved['excluded_by_category'] ) && is_array( $saved['excluded_by_category'] ) )
        ? $saved['excluded_by_category']
        : array();
    ?>
    <?php
    // v1.9.5-Fix: Versionsnummer in der Admin-Überschrift war hart codiert
    // ("v1.9.4") statt aus dem Plugin-Header gelesen — bei jedem Versions-
    // sprung bisher manuell zu pflegen und leicht zu vergessen (genau das ist
    // hier passiert). Jetzt wie an der Stelle, die "Created with Blogtome
    // vX.X" ins PDF schreibt, per Regex aus dem eigenen Datei-Header gelesen.
    preg_match( '/Version:\s*([\d.]+)/', file_get_contents( __FILE__ ), $blgt_admin_version_m );
    $blgt_admin_version = $blgt_admin_version_m[1] ?? '';
    ?>
    <div class="wrap">
        <h1>Blogtome <span style="font-size:12px;color:#888;">v<?php echo esc_html( $blgt_admin_version ); ?></span></h1>
        <p><?php esc_html_e( 'Creates a print-ready PDF from all published posts of a category, sorted chronologically.', 'blogtome' ); ?></p>
        <?php echo wp_kses_post( $result_html ); ?>
        <form method="post">
            <?php wp_nonce_field( 'blgt_generate' ); ?>
            <table class="form-table">
                <tr>
                    <th><label for="blgt_category"><?php esc_html_e( 'Category', 'blogtome' ); ?></label></th>
                    <td>
                        <select name="blgt_category" id="blgt_category" required>
                            <option value="">&mdash; <?php esc_html_e( 'please choose', 'blogtome' ); ?> &mdash;</option>
                            <?php foreach ( $categories as $cat ) : ?>
                                <option value="<?php echo (int) $cat->term_id; ?>" <?php selected( $s_cat, $cat->term_id ); ?>>
                                    <?php
                                    printf(
                                        /* translators: 1: category slug, 2: number of posts in the category */
                                        esc_html( _n( '%1$s (%2$d post)', '%1$s (%2$d posts)', $cat->count, 'blogtome' ) ),
                                        esc_html( $cat->slug ),
                                        (int) $cat->count
                                    );
                                    ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Posts in this category', 'blogtome' ); ?></th>
                    <td>
                        <div style="margin-bottom:6px;">
                            <button type="button" class="button button-small" id="blgt_posts_select_all"><?php esc_html_e( 'Select all', 'blogtome' ); ?></button>
                            <button type="button" class="button button-small" id="blgt_posts_select_none"><?php esc_html_e( 'Deselect all', 'blogtome' ); ?></button>
                        </div>
                        <div id="blgt_posts_list" style="max-height:220px; overflow-y:auto; border:1px solid #dcdcde; padding:8px; background:#fff; max-width:500px;">
                            <?php
                            // v1.9.5: Erstanzeige ohne AJAX (funktioniert auch ohne JS).
                            // Der JS-Handler in admin.js ersetzt diese Liste dynamisch,
                            // sobald die Kategorie gewechselt wird.
                            if ( $s_cat > 0 ) {
                                $s_excluded = isset( $s_excluded_by_category[ $s_cat ] ) ? $s_excluded_by_category[ $s_cat ] : array();
                                $s_posts_data = blgt_get_category_posts_data( $s_cat, $s_excluded );
                                if ( empty( $s_posts_data ) ) {
                                    echo '<p class="description" style="margin:0;">' . esc_html__( 'No posts in this category.', 'blogtome' ) . '</p>';
                                } else {
                                    foreach ( $s_posts_data as $p ) {
                                        printf(
                                            '<label style="display:block; margin-bottom:4px;"><input type="checkbox" name="blgt_post_ids[]" value="%1$d"%2$s> %3$s</label>',
                                            (int) $p['id'],
                                            $p['excluded'] ? '' : ' checked',
                                            esc_html( $p['title'] )
                                        );
                                    }
                                }
                            } else {
                                echo '<p class="description" style="margin:0;">' . esc_html__( 'Please choose a category first.', 'blogtome' ) . '</p>';
                            }
                            ?>
                        </div>
                        <p class="description"><?php esc_html_e( 'Uncheck posts to exclude them from this book — e.g. posts already included in a previous volume.', 'blogtome' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="blgt_title"><?php esc_html_e( 'Book title', 'blogtome' ); ?></label></th>
                    <td><input type="text" name="blgt_title" id="blgt_title" class="regular-text" value="<?php echo esc_attr( $s_title ); ?>">
                    <p class="description"><?php esc_html_e( 'Optional — empty = no title page (unless a cover image is set), no running header.', 'blogtome' ); ?></p></td>
                </tr>
                <tr>
                    <th><label for="blgt_subtitle"><?php esc_html_e( 'Subtitle', 'blogtome' ); ?></label></th>
                    <td><input type="text" name="blgt_subtitle" id="blgt_subtitle" class="regular-text" value="<?php echo esc_attr( $s_subtitle ); ?>"></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Title page color scheme', 'blogtome' ); ?></th>
                    <td>
                        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:6px;">
                            <button type="button" class="button blgt-preset" data-bg="#ffffff" data-label="<?php esc_attr_e( 'Light', 'blogtome' ); ?>"
                                style="background:#ffffff; color:#222; border:2px solid #ccc; min-width:80px;">
                                ☀️ <?php esc_html_e( 'Light', 'blogtome' ); ?>
                            </button>
                            <button type="button" class="button blgt-preset" data-bg="#1a1a1a" data-label="<?php esc_attr_e( 'Dark', 'blogtome' ); ?>"
                                style="background:#1a1a1a; color:#f0f0f0; border:2px solid #555; min-width:80px;">
                                🌙 <?php esc_html_e( 'Dark', 'blogtome' ); ?>
                            </button>
                            <button type="button" class="button blgt-preset" data-bg="#1a3a5c" data-label="<?php esc_attr_e( 'Blue', 'blogtome' ); ?>"
                                style="background:#1a3a5c; color:#f0f0f0; border:2px solid #aaa; min-width:80px;">
                                🌊 <?php esc_html_e( 'Blue', 'blogtome' ); ?>
                            </button>
                            <span style="color:#888; font-size:11px;"><?php esc_html_e( 'or', 'blogtome' ); ?></span>
                            <input type="color" name="blgt_bgcolor" id="blgt_bgcolor" value="<?php echo esc_attr( $s_bgcolor ); ?>" title="<?php esc_attr_e( 'Custom color', 'blogtome' ); ?>">
                        </div>
                        <p class="description"><?php esc_html_e( 'Text color adjusts automatically (light/dark).', 'blogtome' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Content page color scheme', 'blogtome' ); ?></th>
                    <td>
                        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:6px;">
                            <button type="button" class="button blgt-content-preset"
                                data-bg="#ffffff" data-fg="#222222"
                                style="background:#ffffff; color:#222; border:2px solid #ccc; min-width:80px;">
                                ☀️ <?php esc_html_e( 'Light', 'blogtome' ); ?>
                            </button>
                            <button type="button" class="button blgt-content-preset"
                                data-bg="#1a1a1a" data-fg="#e8e8e8"
                                style="background:#1a1a1a; color:#e8e8e8; border:2px solid #555; min-width:80px;">
                                🌙 <?php esc_html_e( 'Dark', 'blogtome' ); ?>
                            </button>
                            <span style="color:#888; font-size:11px;"><?php esc_html_e( 'or custom colors:', 'blogtome' ); ?></span>
                            <label style="font-size:11px; color:#555;"><?php esc_html_e( 'Background', 'blogtome' ); ?>
                                <input type="color" name="blgt_content_bgcolor" id="blgt_content_bgcolor" value="<?php echo esc_attr( $s_content_bgcolor ); ?>">
                            </label>
                            <label style="font-size:11px; color:#555;"><?php esc_html_e( 'Text', 'blogtome' ); ?>
                                <input type="color" name="blgt_content_fgcolor" id="blgt_content_fgcolor" value="<?php echo esc_attr( $s_content_fgcolor ); ?>">
                            </label>
                        </div>
                        <p class="description"><?php esc_html_e( 'Applies to all content pages (not the title page). Default: white background, dark text.', 'blogtome' ); ?></p>
                    </td>
                <tr>
                    <th><label for="blgt_cover_id"><?php esc_html_e( 'Cover image', 'blogtome' ); ?></label></th>
                    <td>
                        <input type="hidden" name="blgt_cover_id" id="blgt_cover_id" value="<?php echo (int) $s_cover_id; ?>">
                        <div id="blgt_cover_preview" style="margin-bottom:6px;"><?php
                            if ( $s_cover_id > 0 ) {
                                $thumb = wp_get_attachment_image_url( $s_cover_id, 'thumbnail' );
                                if ( $thumb ) echo '<img src="' . esc_url( $thumb ) . '" style="max-width:120px; height:auto; border:1px solid #ccc;">';
                            }
                        ?></div>
                        <button type="button" class="button" id="blgt_cover_pick"><?php esc_html_e( 'Choose image from media library', 'blogtome' ); ?></button>
                        <button type="button" class="button" id="blgt_cover_clear" <?php echo $s_cover_id > 0 ? '' : 'style="display:none;"'; ?>><?php esc_html_e( 'Remove', 'blogtome' ); ?></button>
                        <p class="description"><?php esc_html_e( 'Optional — placed centered on the title page.', 'blogtome' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="blgt_cover_size"><?php esc_html_e( 'Cover image size', 'blogtome' ); ?></label></th>
                    <td>
                        <input type="range" name="blgt_cover_size" id="blgt_cover_size"
                            min="40" max="170" step="10" value="<?php echo (int) $s_cover_size; ?>"
                            oninput="document.getElementById('blgt_cover_size_val').textContent=this.value">
                        <span id="blgt_cover_size_val"><?php echo (int) $s_cover_size; ?></span> <?php esc_html_e( 'mm', 'blogtome' ); ?>
                        <p class="description"><?php esc_html_e( 'Width of the cover image (40–170 mm). Default: 120 mm.', 'blogtome' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="blgt_profile"><?php esc_html_e( 'Output profile', 'blogtome' ); ?></label></th>
                    <td>
                        <select name="blgt_profile" id="blgt_profile">
                            <option value="screen" <?php selected( $s_profile, 'screen' ); ?>><?php esc_html_e( 'Screen / Standard (A4, display-resolution images)', 'blogtome' ); ?></option>
                            <option value="wmd" <?php selected( $s_profile, 'wmd' ); ?>><?php esc_html_e( 'Print / HighRes (A4, full-resolution images)', 'blogtome' ); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Layout', 'blogtome' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="blgt_continuous" value="1" <?php checked( $s_continuous ); ?>> <?php esc_html_e( 'Continuous posts (no forced page break)', 'blogtome' ); ?></label>
                        <br><br>
                        <label><input type="radio" name="blgt_columns" value="2" <?php checked( $s_two_columns ); ?>> <?php esc_html_e( 'Two columns (default)', 'blogtome' ); ?></label>
                        &nbsp;&nbsp;
                        <label><input type="radio" name="blgt_columns" value="1" <?php checked( ! $s_two_columns ); ?>> <?php esc_html_e( 'One column', 'blogtome' ); ?></label>
                        <p class="description"><?php esc_html_e( 'One column works well for text with many QR codes or large images, for example.', 'blogtome' ); ?></p>
                        <br>
                        <label><input type="checkbox" name="blgt_show_header" value="1" <?php checked( $s_show_header ); ?>> <?php esc_html_e( 'Running header (book title · subtitle)', 'blogtome' ); ?></label>
                        <br>
                        <label><input type="checkbox" name="blgt_show_toc" value="1" <?php checked( $s_show_toc ); ?>> <?php esc_html_e( 'Table of contents', 'blogtome' ); ?></label>
                        &nbsp;&nbsp;
                        <label><?php esc_html_e( 'Heading:', 'blogtome' ); ?> <input type="text" name="blgt_toc_heading" class="regular-text" value="<?php echo esc_attr( $s_toc_heading ); ?>"></label>
                        <p class="description"><?php esc_html_e( 'Inserted after the title/imprint page, before the first chapter. Excluded posts (see above) do not appear here either. Heading text is free to edit (e.g. for a different language) — default: "Inhaltsverzeichnis".', 'blogtome' ); ?></p>
                        <br>
                        <label><input type="checkbox" name="blgt_group_sections" value="1" <?php checked( $s_group_sections ); ?>> <?php esc_html_e( 'Group by subcategories', 'blogtome' ); ?></label>
                        <p class="description"><?php esc_html_e( 'For a parent category: each subcategory becomes its own section with a divider page (name, date range, category description), starting on a right-hand page. The table of contents then lists the sections and, indented, their posts with dates; the running header shows the section name. Posts assigned directly to the parent category come first, without a divider page. Has no effect for categories without subcategories.', 'blogtome' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="blgt_about"><?php esc_html_e( '"About this book"', 'blogtome' ); ?></label></th>
                    <td>
                        <?php
                        wp_editor( $s_about_text, 'blgt_about', array(
                            'textarea_name' => 'blgt_about',
                            'textarea_rows' => 6,
                            'media_buttons' => false,
                            'teeny'         => true,
                            'quicktags'     => array( 'buttons' => 'strong,em,ul,ol,li,link,close' ),
                        ) );
                        ?>
                        <p class="description"><?php
                            printf(
                                /* translators: %s: the fixed phrase "Created with Blogtome" that is printed on the imprint page */
                                esc_html__( 'Appears on the imprint page (page 2) above "%s". Allows bold, italic, links and lists.', 'blogtome' ),
                                esc_html__( 'Created with Blogtome', 'blogtome' )
                            );
                        ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button( __( 'Create PDF', 'blogtome' ), 'primary', 'blgt_go' ); ?>
        </form>
        <hr>
        <h2><?php esc_html_e( 'Generated PDFs', 'blogtome' ); ?></h2>
        <?php
        $pdfs = glob( $outdir . '/*.pdf' );
        if ( empty( $pdfs ) ) {
            echo '<p style="color:#888;">' . esc_html__( 'No PDFs yet.', 'blogtome' ) . '</p>';
        } else {
            usort( $pdfs, function( $a, $b ) { return filemtime( $b ) - filemtime( $a ); } );
            echo '<table class="widefat striped" style="max-width:800px;"><thead><tr><th>' . esc_html__( 'File', 'blogtome' ) . '</th><th>' . esc_html__( 'Size', 'blogtome' ) . '</th><th>' . esc_html__( 'Created', 'blogtome' ) . '</th><th></th></tr></thead><tbody>';
            foreach ( $pdfs as $pdf ) {
                $name = basename( $pdf );
                $url  = esc_url( $upload['baseurl'] . '/gbl-books/' . $name );
                echo '<tr><td><a href="' . esc_url( $url ) . '" target="_blank">' . esc_html( $name ) . '</a></td>';
                echo '<td>' . esc_html( size_format( filesize( $pdf ) ) ) . '</td>';
                echo '<td>' . esc_html( date_i18n( 'd.m.Y H:i', filemtime( $pdf ) ) ) . '</td>';
                echo '<td style="white-space:nowrap;">';
                echo '<a href="' . esc_url( $url ) . '" download class="button button-small" style="margin-right:4px;">&#8595; ' . esc_html__( 'Download', 'blogtome' ) . '</a>';
                echo '<form method="post" style="display:inline;" onsubmit="return confirm(\'' . esc_js( __( 'Really delete?', 'blogtome' ) ) . '\');">';
                wp_nonce_field( 'blgt_delete_pdf' );
                echo '<button type="submit" name="blgt_delete" value="' . esc_attr( $name ) . '" class="button button-small">' . esc_html__( 'Delete', 'blogtome' ) . '</button>';
                echo '</form></td></tr>';
            }
            echo '</tbody></table>';
        }
        ?>
        <?php // v2.0.0: dezenter Spenden-Kasten am Seitenende ?>
        <div style="max-width:800px; margin:30px 0 10px; padding:16px; text-align:center; color:#50575e; border-top:1px solid #dcdcde;">
            <p style="margin:0 0 10px;"><?php esc_html_e( 'If you find Blogtome useful, you can show your appreciation here :-)', 'blogtome' ); ?></p>
            <a href="<?php echo esc_url( BLGT_DONATE_URL ); ?>" target="_blank" rel="noopener" style="display:inline-block; padding:8px 18px; background:#ffdd00; color:#000; border-radius:6px; text-decoration:none; font-weight:600;"><span class="dashicons dashicons-coffee" style="vertical-align:text-bottom;" aria-hidden="true"></span> <?php esc_html_e( 'Buy me a coffee', 'blogtome' ); ?></a>
        </div>
    </div>
    <?php
}

// ── PDF-Generierung ───────────────────────────────────────────────────────────
// v2.1.0: Das PDF wird immer in der Sprache der Website erzeugt (Einstellungen →
// Allgemein → Sprache der Website), nicht in der Profilsprache des angemeldeten
// Benutzers. Vorher stand z. B. "17. July 2003" im Buch einer deutschen Website,
// sobald das eigene Backend auf Englisch eingestellt war (date_i18n() folgt im
// Admin der Benutzersprache).
function blgt_generate( ...$args ) {
    $switched = function_exists( 'switch_to_locale' ) ? switch_to_locale( get_locale() ) : false;
    try {
        return blgt_generate_book( ...$args );
    } finally {
        if ( $switched ) {
            restore_previous_locale();
        }
    }
}

function blgt_generate_book( $cat_id, $book_title, $book_subtitle, $bgcolor = '', $cover_id = 0, $profile = 'screen', $continuous = true, $cover_size = 120, $content_bgcolor = '#ffffff', $content_fgcolor = '#222222', $about_text = '', $two_columns = true, $show_header = true, $excluded_ids = array(), $show_toc = true, $toc_heading = '', $group_sections = false ) {

    if ( ! $cat_id ) return new WP_Error( 'no_cat', __( 'No category selected.', 'blogtome' ) );

    // v1.9.5: $excluded_ids (post__not_in) ermoeglicht die Abwahl einzelner
    // Posts innerhalb der Kategorie, z.B. wenn diese bereits in einem
    // frueheren Band enthalten waren. Leeres Array = keine Einschraenkung,
    // Verhalten bleibt dann identisch zu vor 1.9.5.
    $posts = get_posts( array(
        'category'    => $cat_id,
        'numberposts' => -1,
        'orderby'     => 'date',
        'order'       => 'ASC',
        'post_status' => 'publish',
        'post__not_in' => array_map( 'intval', $excluded_ids ),
    ) );

    if ( empty( $posts ) ) return new WP_Error( 'no_posts', __( 'No published posts in this category (or all posts were excluded).', 'blogtome' ) );

    $upload = wp_upload_dir();
    $outdir = $upload['basedir'] . '/gbl-books';
    $tmpdir = $outdir . '/tmp';
    if ( ! file_exists( $tmpdir ) && ! wp_mkdir_p( $tmpdir ) ) {
        return new WP_Error( 'mkdir', sprintf(
            /* translators: %s: filesystem path of the directory that could not be created */
            __( 'Could not create output directory: %s', 'blogtome' ),
            $outdir
        ) );
    }

    require_once __DIR__ . '/lib/autoload.php';

    try {
        // Font-Setup: DejaVu + Noto Emoji als Ersatzfont für fehlende Glyphen (Emojis)
        $config_defaults = ( new \Blgt\Vendor\Mpdf\Config\ConfigVariables() )->getDefaults();
        $font_defaults   = ( new \Blgt\Vendor\Mpdf\Config\FontVariables() )->getDefaults();

        // v1.9.5-Fix (Runde 7): Der bisherige WMD-Beschnitt (216×303mm mit 3mm
        // umlaufendem Rand + gespiegelten Rändern für die Bindung) war auf die
        // Druckvorgaben EINES bestimmten Print-on-Demand-Anbieters zugeschnitten.
        // Andere/aktuelle Anbieter (z. B. CopyCrea) verlangen laut Uwe keinen
        // Beschnitt — "PDF schicken und gut". Rücksprache mit Uwe: Beschnitt und
        // gespiegelte Ränder komplett entfernt. Print/HighRes unterscheidet sich
        // von Standard jetzt NUR noch in der Bildauflösung (siehe $fullsize),
        // die Seitengeometrie ist für beide Profile identisch (A4).
        $mpdf_geometry = array(
            'format'        => 'A4',
            'margin_left'   => 18,
            'margin_right'  => 18,
            'margin_top'    => 20,
            'margin_bottom' => 22,
        );
        // v2.1.0: Beim Gliedern nach Unterkategorien soll jeder Abschnitt auf einer
        // rechten Seite beginnen. Das Inhaltsverzeichnis fügt mPDF aber erst ganz
        // am Ende ein — seine Seitenzahl ist während der Generierung unbekannt und
        // würde die Seitenparität verschieben. mPDF gleicht das nur im Modus
        // "gespiegelte Ränder" selbst aus (Verzeichnis beginnt rechts und hat eine
        // gerade Seitenzahl). Daher hier mirrorMargins einschalten; links und rechts
        // sind gleich breit, am Satzspiegel ändert sich also nichts.
        if ( $group_sections ) {
            $mpdf_geometry['mirrorMargins'] = true;
        }

        $mpdf = new \Blgt\Vendor\Mpdf\Mpdf( array_merge( $mpdf_geometry, array(
            'mode'           => 'utf-8',
            'tempDir'        => $tmpdir,
            'fontDir'        => array_merge( $config_defaults['fontDir'], array( __DIR__ . '/fonts' ) ),
            'fontdata'       => $font_defaults['fontdata'] + array(
                'notoemoji' => array( 'R' => 'NotoEmoji-Regular.ttf' ),
            ),
            'backupSubsFont' => array( 'dejavusanscondensed', 'notoemoji' ),
        ) ) );
        $mpdf->useSubstitutions = true;

        $mpdf->SetTitle( $book_title !== '' ? $book_title : __( 'Blog Book', 'blogtome' ) );
        $mpdf->SetAuthor( get_bloginfo( 'name' ) );

        // v2.1.0: Inhaltsverzeichnis mit zwei Ebenen beim Gliedern. mPDF setzt die
        // zweite Ebene standardmäßig fett-kursiv; die Posts eines Abschnitts sollen
        // aber normal und eingerückt unter der (fetten) Abschnittszeile stehen.
        if ( $group_sections && $show_toc ) {
            $mpdf->WriteHTML(
                'div.mpdf_toc_level_0 { margin-top: 2.5mm; }'
                . 'div.mpdf_toc_level_1 { margin-left: 7mm; }'
                . 'span.mpdf_toc_t_level_1, span.mpdf_toc_p_level_1 { font-weight: normal; font-style: normal; }',
                \Blgt\Vendor\Mpdf\HTMLParserMode::HEADER_CSS
            );
        }

        // ── Titelseite (nur wenn Titel, Untertitel oder Titelbild vorhanden) ──
        $cover_path = '';
        if ( $cover_id > 0 ) {
            // Erst lokalen Pfad versuchen, dann URL als Fallback
            $file = get_attached_file( $cover_id );
            if ( $file && file_exists( $file ) ) {
                $cover_path = $file;
            } else {
                // Fallback: URL verwenden (mPDF lädt via HTTP)
                $cover_url = wp_get_attachment_image_url( $cover_id, 'large' );
                if ( $cover_url ) $cover_path = $cover_url;
            }
        }

        $has_cover_page = ( $book_title !== '' || $book_subtitle !== '' || $cover_path !== '' );

        // ── Inhaltsseiten-Farbschema ──────────────────────────────────────────
        $cb = $content_bgcolor ?: '#ffffff';
        $cf = $content_fgcolor ?: '#222222';
        // v1.7.6: NICHT mehr @page{...} verwenden (bricht laut mPDF-Doku/Issue #547
        // zuverlässig SetHTMLHeader()/SetHTMLFooter()). Stattdessen SetDefaultBodyCSS(),
        // das laut mPDF-Doku ebenfalls die GANZE Seite (inkl. Rand) einfärbt, aber
        // Header/Footer unangetastet lässt.

        if ( $has_cover_page ) {
            // Kontrastfarbe zur Titelseiten-Hintergrundfarbe bestimmen
            $bg  = ( $bgcolor && preg_match( '/^#[0-9a-fA-F]{6}$/', $bgcolor ) ) ? $bgcolor : '#ffffff';
            $r   = hexdec( substr( $bg, 1, 2 ) );
            $g   = hexdec( substr( $bg, 3, 2 ) );
            $b   = hexdec( substr( $bg, 5, 2 ) );
            $lum = 0.299 * $r + 0.587 * $g + 0.114 * $b;
            $fg  = ( $lum > 150 ) ? '#222222' : '#ffffff';
            $fg2 = ( $lum > 150 ) ? '#555555' : '#e8e8e8';

            // Titelseiten-Hintergrund NUR für Seite 1 (wird direkt danach wieder
            // auf die Inhaltsseiten-Farbe umgestellt, bevor Impressum/Kapitel kommen)
            $mpdf->SetDefaultBodyCSS( 'background-color', $bg );

            $cover_html = '<div style="text-align:center; margin-top:' . ( $cover_path ? '35' : '70' ) . 'mm;">';
            if ( $book_title !== '' ) {
                $cover_html .= '<h1 style="font-size:32pt; margin-bottom:4mm; color:' . $fg . ';">' . esc_html( $book_title ) . '</h1>';
            }
            if ( $book_subtitle !== '' ) {
                $cover_html .= '<p style="font-size:16pt; color:' . $fg2 . '; margin-top:0;">' . esc_html( $book_subtitle ) . '</p>';
            }
            $cover_size_mm = max( 40, (int) $cover_size ) ?: 120;
            if ( $cover_path !== '' ) {
                $cover_html .= '<div style="margin-top:12mm;"><img src="' . $cover_path . '" style="width:' . $cover_size_mm . 'mm;" /></div>';
            }
            $cover_html .= '<p style="font-size:11pt; color:' . $fg2 . '; margin-top:' . ( $cover_path ? '12' : '30' ) . 'mm;">' . esc_html( get_bloginfo( 'name' ) ) . '</p></div>';

            $mpdf->WriteHTML( $cover_html );
        }

        // Ab hier (Impressum + Kapitel): Inhaltsseiten-Hintergrund-/Textfarbe
        $mpdf->SetDefaultBodyCSS( 'background-color', $cb );
        $mpdf->SetDefaultBodyCSS( 'color', $cf );

        // ── Impressum-Seite (nach Titelseite, vor den Kapiteln) ──────────────
        if ( $has_cover_page ) {
            $mpdf->AddPage();
            // Über-dieses-Buch Text (optional)
            if ( $about_text !== '' ) {
                $mpdf->WriteHTML(
                    '<div style="font-size:10.5pt; line-height:1.6; color:' . esc_attr( $cf ) . '; margin-bottom:8mm;">' .
                    // v1.9.5: wpautop() ergänzt. Vorher lief $about_text nur durch
                    // wp_kses_post() — reine Zeilenumbrüche (einfaches Enter im
                    // "Über dieses Buch"-Editor, ohne neuen Absatz) wurden dadurch im
                    // HTML zu simplen Leerzeichen zusammengefasst und waren im PDF
                    // nicht mehr sichtbar. wpautop() ist das WordPress-Standardmuster
                    // dafür: doppelte Zeilenumbrüche werden zu <p>, einzelne zu <br />.
                    wpautop( wp_kses_post( $about_text ) ) .
                    '</div>'
                );
            }
            $mpdf->SetY( -30 );
            $tz  = get_option( 'timezone_string' ) ?: 'Europe/Berlin';
            $now = ( new DateTime( 'now', new DateTimeZone( $tz ) ) )->format( 'd.m.Y H:i' );
            preg_match( '/Version:\s*([\d.]+)/', file_get_contents( __FILE__ ), $vm );
            $plugin_ver = isset( $vm[1] ) ? $vm[1] : '?';
            $imprint_line = sprintf(
                /* translators: 1: plugin version number, 2: date and time the PDF was created */
                __( 'Created with Blogtome v%1$s on %2$s', 'blogtome' ),
                $plugin_ver,
                $now
            );
            $mpdf->WriteHTML( '<div style="text-align:center; font-size:9pt; color:' . esc_attr( $cf ) . ';">' . esc_html( $imprint_line ) . '</div>' );
        }

        // ── v1.9.5: Inhaltsverzeichnis (TOC) ─────────────────────────────────
        // mPDFs eingebaute TOC-Funktion: TOCpagebreak() reserviert an dieser
        // Stelle eine (oder mehrere) Seite(n), die mPDF automatisch füllt,
        // sobald am Ende der Generierung alle <tocentry>-Einträge bekannt sind
        // (kein manueller Zweidurchlauf nötig). Abgewählte Posts stehen hier
        // NICHT drin, weil $posts (siehe get_posts oben) schon per post__not_in
        // gefiltert ist, bevor die Kapitel-Schleife läuft — die TOC-Einträge
        // entstehen erst unten, pro Post in $posts.
        if ( $show_toc ) {
            if ( ! $has_cover_page ) {
                // Ohne Titelseite/Impressum gab es bisher noch keine eigene
                // Seite — die braucht die TOC aber trotzdem.
                $mpdf->AddPage();
            }
            // v1.9.5-Fix: TOCpagebreak() (ohne "ByArray") nimmt seine Parameter
            // POSITIONSBASIERT entgegen (erstes Argument ist $font, ein String) —
            // ein assoziatives Array als einziges Argument landet komplett im
            // ungenutzten $font-Parameter und wird von mPDF stillschweigend
            // ignoriert. Das erklärt zwei Symptome auf einmal: die fehlende
            // Überschrift (toc-preHTML kam nie an) UND die Kopf-/Fusszeile auf der
            // TOC-Seite (die Unterdrückung toc-*-value=-1 kam ebenfalls nie an,
            // daher übernahm mPDF laut eigener Doku die Kopf-/Fusszeile "der
            // zuletzt geschriebenen Seite" beim finalen Output()).
            // Richtige Funktion für ein Array: TOCpagebreakByArray() — und DIESE
            // Funktion nutzt eigene Schlüsselnamen (Unterstrich, kein "toc-"
            // Präfix mit Bindestrich): toc_preHTML, TOCuseLinking, toc_ohvalue
            // usw. (siehe mPDF-Doku TOCpagebreakByArray()).
            // v1.9.5-Fix: Überschrift war hart auf Englisch ("Table of contents")
            // codiert. Jetzt aus dem neuen, frei editierbaren $toc_heading-Textfeld
            // (Default "Inhaltsverzeichnis", analog zu Buchtitel/Untertitel).
            $toc_heading_safe = $toc_heading !== '' ? $toc_heading : __( 'Inhaltsverzeichnis', 'blogtome' );
            // v1.9.5-Fix (Runde 3): TOCpagebreakByArray() erzeugt SELBST schon den
            // Seitenumbruch zur TOC und zurück zum weiterlaufenden Dokument. Der
            // bisherige zusätzliche $mpdf->AddPage('','',1) direkt danach (im
            // ersten Kapitel-Schleifendurchlauf) war deshalb ein ZWEITER,
            // überflüssiger Seitenumbruch — genau das Muster aus einem bekannten
            // mPDF-Bug/Verhalten ("doubled page break" nach tocpagebreak, siehe
            // github.com/mpdf/mpdf/issues/798): die Folge war eine zusätzliche
            // Leerseite zwischen TOC und Kapitel 1 (Uwes gemeldete "3. TOC-Seite,
            // die raus muss"). Fix: den Seitenzahl-Reset (bisher per separatem
            // AddPage('','',1) erledigt) jetzt direkt HIER über den
            // "resetpagenum"-Parameter von TOCpagebreakByArray() setzen — der ist
            // exakt dafür gedacht (gilt für das Dokument, wie es NACH der TOC
            // weiterläuft) und braucht keinen zusätzlichen Seitenumbruch.
            // v1.9.5-Fix (Runde 4): 2. TOC-Seite (die "Reserve"-Seite, falls das
            // Inhaltsverzeichnis mal länger wird) bekam nach dem ODD/EVEN-Fix oben
            // plötzlich Kopf-/Fusszeile UND Seitenzahl "4" — vorher unauffällig leer.
            // Ursache: toc_ohvalue/toc_ofvalue unterdrücken laut mPDF-Doku NUR die
            // ODD-Seite der TOC. Die gerade (EVEN) 2. TOC-Seite hatte dafür nie eine
            // eigene Unterdrückung und erbte deshalb (wie zuvor bei den Kapiteln)
            // beim finalen Output() die zuletzt gesetzte EVEN-Kopf-/Fusszeile — die
            // durch den Kapitel-Fix jetzt aber erstmals überhaupt existiert. Exakt
            // dasselbe Muster wie der Kapitel-Bug, nur auf der TOC-eigenen Seite.
            // Fix: zusätzlich toc_ehvalue/toc_efvalue=-1 setzen (das EVEN-Gegenstück).
            $mpdf->TOCpagebreakByArray( array(
                'TOCusePaging'  => true,
                'TOCuseLinking' => true,
                'toc_preHTML'   => '<h1 style="font-size:19pt; margin-bottom:6mm;">' . esc_html( $toc_heading_safe ) . '</h1>',
                // Kopf-/Fusszeile auf der TOC-Seite bewusst ausschalten (-1 = "off"),
                // statt (wie bisher versehentlich) die der letzten Kapitelseite zu erben.
                // Beide Seitenparitäten (ODD + EVEN), da die TOC bis zu 2 Seiten
                // reserviert (Liste + Reserve-Seite).
                'toc_ohvalue'   => -1,
                'toc_ofvalue'   => -1,
                'toc_ehvalue'   => -1,
                'toc_efvalue'   => -1,
                // Seitenzahl von Kapitel 1 an wieder bei 1 beginnen (ersetzt den
                // bisherigen separaten AddPage('','',1)-Aufruf, siehe oben).
                'resetpagenum'  => 1,
            ) );
        }

        // ── Header/Footer-Vorlagen definieren ────────────────────────────────
        $footer_html = '<div style="text-align:center; font-size:9pt; color:' . esc_attr( $cf ) . ';">&ndash; {PAGENO} &ndash;</div>';
        $header_html = '';
        if ( $show_header && $book_title !== '' ) {
            $header_html = '<div style="text-align:center; font-size:9pt; color:' . esc_attr( $cf ) . '; border-bottom:0.3mm solid ' . esc_attr( $cf ) . '; padding-bottom:2mm;">'
                         . esc_html( $book_title . ( $book_subtitle !== '' ? ' · ' . $book_subtitle : '' ) )
                         . '</div>';
        }

        // v1.7.7: Header/Footer werden ERST NACH der ersten Kapitelseite (statt davor)
        // aktiv gesetzt (mit write=true, wirkt sofort auf die aktuelle Seite). Grund:
        // vorher bekam auch die bereits geschriebene, aber erst durch AddPage()
        // "geschlossene" Impressum-Seite eine Fusszeilen-Seitenzahl, die sie nicht
        // haben soll. So bleibt die Impressum-Seite unnummeriert, Kapitel 1 startet
        // sauber bei "-1-".
        // Titel/Untertitel ändern sich ohnehin nie innerhalb eines Buchs, daher genügt
        // ein einmaliges Setzen (nicht mehr pro Kapitel-Schleifendurchlauf).

        // ── v2.1.0: Gliederung nach Unterkategorien ──────────────────────────
        // $items = Reihenfolge der Kapitel. Ohne Gliederung (oder ohne direkte
        // Unterkategorien) ist das exakt $posts in der bisherigen Reihenfolge —
        // das Buch entsteht dann genau wie vor 2.1.0.
        // Mit Gliederung: zuerst die Posts, die direkt in der gewählten
        // Kategorie liegen (Vorspann, ohne Trennseite), danach je direkter
        // Unterkategorie ein Abschnitt. Posts aus tieferen Ebenen zählen zur
        // jeweiligen direkten Unterkategorie. Die Abschnitte stehen in der
        // Reihenfolge ihres ältesten Posts (weil $posts nach Datum sortiert ist),
        // innerhalb eines Abschnitts bleibt die Datumsreihenfolge erhalten.
        // Liegt ein Post in mehreren Unterkategorien, zählt er nur einmal,
        // nämlich zur ersten, die WordPress für ihn liefert.
        $items = blgt_build_items( $posts, $cat_id, $group_sections );

        // ── Kapitel: fortlaufend, Umbruch nur bei Platzmangel ────────────────
        $first_chapter = true;
        foreach ( $items as $item ) {
            $post    = $item['post'];
            $section = $item['section'];

            // ── v2.1.0: Trennseite am Beginn eines Abschnitts ────────────────
            if ( $section !== null && $item['section_start'] ) {
                // Kopfzeile leeren, damit Trennseite und eine evtl. eingefügte
                // Leerseite nicht den Namen des vorherigen Abschnitts tragen
                // (ohne write-Flag wirkt das ab der nächsten neuen Seite).
                if ( $show_header ) {
                    $mpdf->SetHTMLHeader( '', 'O' );
                    $mpdf->SetHTMLHeader( '', 'E' );
                }
                if ( $first_chapter ) {
                    // Wie beim ersten Kapitel bisher: ohne TOC eigene Seite mit
                    // Seitenzählung ab 1; mit TOC steht mPDF schon auf der
                    // frischen Seite nach dem Verzeichnis.
                    if ( ! $show_toc ) {
                        $mpdf->AddPage( '', '', 1 );
                    }
                    $mpdf->SetHTMLFooter( $footer_html, 'O', true );
                    $mpdf->SetHTMLFooter( $footer_html, 'E', true );
                    $first_chapter = false;
                } else {
                    $mpdf->AddPage();
                }
                // Abschnitt beginnt immer auf einer rechten (ungeraden) Seite —
                // für doppelseitigen Druck (Parität stimmt auch nach dem späteren
                // Einfügen des Inhaltsverzeichnisses, siehe mirrorMargins oben).
                if ( $mpdf->page % 2 === 0 ) {
                    $mpdf->AddPage();
                }

                $sec_name  = html_entity_decode( $section['term']->name, ENT_QUOTES, 'UTF-8' );
                $sec_range = blgt_date_range( $section['first'], $section['last'] );
                $sec_desc  = trim( wp_strip_all_tags( html_entity_decode( $section['term']->description, ENT_QUOTES, 'UTF-8' ) ) );
                $muted     = ( $cf && $cf !== '#222222' ) ? $cf : '#666666';

                if ( $show_toc ) {
                    $mpdf->WriteHTML( '<tocentry content="' . esc_attr( $sec_name . ' · ' . $sec_range ) . '" level="0" />' );
                }
                $divider  = '<div style="text-align:center; margin-top:75mm;">';
                $divider .= '<h1 style="font-size:28pt; margin-bottom:5mm;">' . esc_html( $sec_name ) . '</h1>';
                $divider .= '<p style="font-size:13pt; color:' . esc_attr( $muted ) . '; margin-top:0;">' . esc_html( $sec_range ) . '</p>';
                if ( $sec_desc !== '' ) {
                    $divider .= '<p style="font-size:11pt; color:' . esc_attr( $muted ) . '; margin-top:10mm; margin-left:15mm; margin-right:15mm; line-height:1.5;">' . esc_html( $sec_desc ) . '</p>';
                }
                $divider .= '</div>';
                $mpdf->WriteHTML( $divider );

                // Kopfzeile des Abschnitts ab der ersten Inhaltsseite
                if ( $show_header ) {
                    $sec_header = '<div style="text-align:center; font-size:9pt; color:' . esc_attr( $cf ) . '; border-bottom:0.3mm solid ' . esc_attr( $cf ) . '; padding-bottom:2mm;">'
                                . esc_html( $sec_name )
                                . '</div>';
                    $mpdf->SetHTMLHeader( $sec_header, 'O' );
                    $mpdf->SetHTMLHeader( $sec_header, 'E' );
                }
                $mpdf->AddPage();
            } else {

                if ( $first_chapter ) {
                    // v1.9.5-Fix (Runde 3): Mit aktivem TOC hat TOCpagebreakByArray()
                    // (siehe oben, "resetpagenum") bereits die Seitenzahl zurückgesetzt
                    // UND uns auf die frische Seite nach der TOC gebracht. Ein weiteres
                    // AddPage() hier wäre ein zweiter, unnötiger Seitenumbruch direkt
                    // nach dem der TOC — genau das erzeugte die gemeldete zusätzliche
                    // Leerseite. Ohne TOC bleibt der bisherige, funktionierende Weg
                    // (separates AddPage mit resetpagenum) unverändert.
                    if ( ! $show_toc ) {
                        $mpdf->AddPage( '', '', 1 );  // Neue Seite, Seitenzählung bei 1
                    }
                    // v1.9.5-Fix (Runde 3): SetHTMLHeader()/SetHTMLFooter() setzen ohne
                    // ausdrücklichen $side-Parameter laut mPDF-Doku NUR die ODD-Seiten
                    // (ein leerer String '' zählt dabei genauso wie "nicht angegeben").
                    // Dadurch fehlten Kopf-/Fusszeile auf allen EVEN-Seiten — vorher nie
                    // aufgefallen, weil die Kapitel zufällig meist auf ungeraden
                    // physischen Seiten landeten; durch die TOC-Seitenzahl (variabel je
                    // nach Kapitelanzahl) verschob sich das und machte den Bug sichtbar.
                    // Fix: beide Seiten (O und E) ausdrücklich setzen — Inhalt ist
                    // ohnehin für beide identisch, es gibt kein Seiten-Spiegeln.
                    if ( $header_html !== '' ) {
                        $mpdf->SetHTMLHeader( $header_html, 'O', true );
                        $mpdf->SetHTMLHeader( $header_html, 'E', true );
                    }
                    $mpdf->SetHTMLFooter( $footer_html, 'O', true );
                    $mpdf->SetHTMLFooter( $footer_html, 'E', true );
                    $first_chapter = false;
                } else {
                    if ( $continuous ) {
                        $remaining = $mpdf->h - $mpdf->bMargin - $mpdf->y;
                        if ( $remaining < 60 ) {
                            $mpdf->AddPage();
                        } else {
                            $mpdf->WriteHTML( '<div style="margin-top:8mm; border-top:0.4mm solid #bbb; padding-top:6mm;"></div>' );
                        }
                    } else {
                        $mpdf->AddPage();
                    }
                }

            }

            $datum = date_i18n( 'j. F Y', strtotime( $post->post_date ) );
            $date_color = ( $content_fgcolor && $content_fgcolor !== '#222222' ) ? $content_fgcolor : '#888888';

            // v1.9.5: TOC-Eintrag für dieses Kapitel (nur wenn TOC aktiv).
            // level="0" = oberste Ebene, da Blogtome keine Unterkapitel kennt.
            if ( $show_toc ) {
                // v2.1.0: Posts eines Abschnitts stehen eingerückt (Ebene 1) und mit Datum
                if ( $section !== null ) {
                    $toc_text  = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' ) . ' · ' . $datum;
                    $toc_level = 1;
                } else {
                    $toc_text  = $post->post_title;
                    $toc_level = 0;
                }
                $mpdf->WriteHTML( '<tocentry content="' . esc_attr( $toc_text ) . '" level="' . $toc_level . '" />' );
            }

            // Titel + Datum einspaltig über volle Breite
            $mpdf->WriteHTML( '<h1 style="font-size:19pt; margin-bottom:1mm;">' . esc_html( $post->post_title ) . '</h1>' );
            $mpdf->WriteHTML( '<p style="color:' . esc_attr( $date_color ) . '; font-size:10pt; margin-top:0; margin-bottom:4mm;">' . esc_html( $datum ) . '</p>' );

            // Kompletter Kapitelinhalt — alle Inhalte in einem Spaltenblock
            $html = blgt_render_content( $post->post_content, $profile === 'wmd', $content_fgcolor );

            // Mediathek-URLs → lokale Dateipfade NUR für Bilder (nicht für QR-Code-URLs!)
            $base_url = $upload['baseurl'];
            $base_dir = $upload['basedir'];

            $html = preg_replace_callback(
                '/(<img[^>]+src=["\'])(' . preg_quote( $base_url, '/' ) . ')([^"\']+)(["\'])/i',
                function ( $m ) use ( $base_dir ) {
                    return $m[1] . $base_dir . $m[3] . $m[4];
                },
                $html
            );
            // Query-Parameter entfernen (z.B. ?w=1024) — nur in img src-Attributen
            $html = preg_replace( '/(<img[^>]+src="[^"]*\.(jpe?g|png|gif|webp))\?[^"]+(")/' , '$1$3', $html );

            if ( trim( $html ) !== '' ) {
                // v1.7.5: Kapitel mit Tabelle (wp:table/TablePress) werden unabhängig
                // von der globalen Spalteneinstellung einspaltig gesetzt. Grund: eine
                // Tabelle, die innerhalb von SetColumns(2) über eine Spalten-/Seiten-
                // grenze umbrechen muss, erzeugte reproduzierbar kaputte Zellen (u.a.
                // sichtbarer "</td>"-Text statt einer leeren/verschmolzenen Zelle).
                // Das ist ein Workaround, keine Root-Cause-Behebung (die läge in mPDFs
                // eigener Tabellen-Umbruchlogik).
                // v1.7.9: Galerie-Tabellen (class="blgt-gallery") zählen NICHT als
                // "Kapitel hat Tabelle" — sonst würde jedes Kapitel mit Galerie wieder
                // komplett einspaltig (die v1.7.7-Regression, nur über einen Umweg).
                // v1.9.5-Fix (Runde 5): dieselbe Ausnahme jetzt auch für die neue
                // QR-Code-Box (class="blgt-qrbox", siehe blgt_qr_block) — sonst würde
                // jedes Kapitel mit Video/Link-Platzhalter ungewollt einspaltig.
                $html_ohne_galerien = preg_replace( '/<table class="blgt-(?:gallery|qrbox)".*?<\/table>/s', '', $html );
                $has_table = ( stripos( $html_ohne_galerien, '<table' ) !== false );
                // v1.7.8: Die v1.7.7-Regel "Kapitel mit 3+ Bildern einspaltig" wieder
                // entfernt — falsche Diagnose, hat fast das ganze Buch einspaltig
                // gemacht (vorher 21, danach 54 Seiten). Die echte Ursache für
                // getrennte Bildunterschriften war nicht die Spaltenzahl, sondern zu
                // hohe Bilder (siehe blgt_img_block: max-height).
                $cols = ( $two_columns && ! $has_table ) ? 2 : 1;
                if ( $cols === 2 ) {
                    // Galerie-Tabellen sollen die VOLLE Seitenbreite nutzen, nicht nur
                    // eine schmale Spalte — kurz auf 1 Spalte umschalten (HTML-Control-
                    // Tag <columns>, siehe mPDF-Doku), danach wieder auf 2 Spalten für
                    // den restlichen Kapiteltext.
                    $html = preg_replace(
                        '/(<table class="blgt-gallery".*?<\/table>)/s',
                        '<columns column-count="1" />$1<columns column-count="2" vAlign="" column-gap="6" />',
                        $html
                    );
                    $mpdf->SetColumns( 2, '', 6 );
                }
                $mpdf->WriteHTML( '<div style="font-size:10.5pt; text-align:left; line-height:1.5;">' . $html . '</div>' );
                if ( $cols === 2 ) {
                    $mpdf->SetColumns( 1 );
                }
            }
        }

        // ── Speichern ────────────────────────────────────────────────────────
        $cat      = get_category( $cat_id );
        $slug     = sanitize_title( $book_title !== '' ? $book_title : ( $cat ? $cat->slug : 'buch' ) );
        $tz       = get_option( 'timezone_string' ) ?: 'Europe/Berlin';
        $filename = $slug . '-' . ( new DateTime( 'now', new DateTimeZone( $tz ) ) )->format( 'Ymd-Hi' ) . '.pdf';
        $filepath = $outdir . '/' . $filename;
        $mpdf->Output( $filepath, \Blgt\Vendor\Mpdf\Output\Destination::FILE );

        return array(
            'file'       => $filename,
            'url'        => $upload['baseurl'] . '/gbl-books/' . $filename,
            'size'       => size_format( filesize( $filepath ) ),
            'pages'      => $mpdf->page,
            'chapters'   => count( $posts ),
            'cover_path' => $cover_path,
        );

    } catch ( \Throwable $e ) {
        // v1.7.12: \Exception faengt KEINE PHP \Error-Fatals (TypeError, u.ae.)
        // ab — auf einer anderen WordPress-Installation (andere Plugins/Daten)
        // fuehrte das zu einem unabgefangenen Absturz ("kritischer Fehler",
        // WordPress-Weissbildschirm) statt einer normalen Fehlermeldung hier.
        // \Throwable faengt beides. Nebeneffekt: da update_option() im Aufrufer
        // erst NACH dieser Funktion laeuft, wurden bei einem Absturz auch nie
        // die zuletzt genutzten Einstellungen gespeichert — mit \Throwable
        // kommt die Funktion jetzt immer bis hierher zurueck, also werden die
        // Einstellungen jetzt auch bei einem Fehler gespeichert.
        return new WP_Error(
            'mpdf',
            sprintf(
                /* translators: 1: original error message (usually not translated, comes from a third-party library), 2: PHP exception class, 3: file name, 4: line number */
                __( 'Error: %1$s (%2$s in %3$s:%4$s)', 'blogtome' ),
                $e->getMessage(),
                get_class( $e ),
                basename( $e->getFile() ),
                $e->getLine()
            )
        );
    }
}


// ── v2.1.0: Kapitelreihenfolge, optional nach Unterkategorien gegliedert ─────
// Liefert eine Liste von Einträgen array( 'post', 'section', 'section_start' ).
// 'section' ist null für Posts ohne Abschnitt (kein Gliedern, oder Post liegt
// direkt in der gewählten Kategorie), sonst array( 'term', 'first', 'last' )
// mit dem Datum des ersten und letzten Posts des Abschnitts.
function blgt_build_items( $posts, $cat_id, $group_sections ) {
    $items = array();
    if ( ! $group_sections ) {
        foreach ( $posts as $p ) {
            $items[] = array( 'post' => $p, 'section' => null, 'section_start' => false );
        }
        return $items;
    }

    // Jede Kategorie (auch tiefere Ebenen) auf ihre direkte Unterkategorie abbilden
    $lookup   = array();
    $children = get_categories( array( 'parent' => (int) $cat_id, 'hide_empty' => false ) );
    foreach ( $children as $child ) {
        $lookup[ (int) $child->term_id ] = (int) $child->term_id;
        $descendants = get_term_children( $child->term_id, 'category' );
        if ( ! is_wp_error( $descendants ) ) {
            foreach ( $descendants as $d ) {
                $lookup[ (int) $d ] = (int) $child->term_id;
            }
        }
    }

    $prelude  = array();
    $sections = array(); // Einfügereihenfolge = Datum des ältesten Posts
    foreach ( $posts as $p ) {
        $sec_id = 0;
        foreach ( wp_get_post_categories( $p->ID ) as $c ) {
            if ( isset( $lookup[ (int) $c ] ) ) {
                $sec_id = $lookup[ (int) $c ];
                break;
            }
        }
        if ( $sec_id ) {
            if ( ! isset( $sections[ $sec_id ] ) ) {
                $sections[ $sec_id ] = array( 'term' => get_category( $sec_id ), 'posts' => array() );
            }
            $sections[ $sec_id ]['posts'][] = $p;
        } else {
            $prelude[] = $p;
        }
    }

    foreach ( $prelude as $p ) {
        $items[] = array( 'post' => $p, 'section' => null, 'section_start' => false );
    }
    foreach ( $sections as $sec ) {
        $info  = array(
            'term'  => $sec['term'],
            'first' => reset( $sec['posts'] )->post_date,
            'last'  => end( $sec['posts'] )->post_date,
        );
        $start = true;
        foreach ( $sec['posts'] as $p ) {
            $items[] = array( 'post' => $p, 'section' => $info, 'section_start' => $start );
            $start   = false;
        }
    }
    return $items;
}

// v2.1.0: Zeitraum eines Abschnitts im Datumsformat der Website
// (Einstellungen → Allgemein → Datumsformat), z. B. "17. Juli 2003 – 29. Juli 2003".
function blgt_date_range( $first, $last ) {
    $fmt = get_option( 'date_format' ) ?: 'j. F Y';
    $a   = date_i18n( $fmt, strtotime( $first ) );
    $b   = date_i18n( $fmt, strtotime( $last ) );
    return ( $a === $b ) ? $a : $a . ' – ' . $b;
}


// ── Leere/verschmolzene Tabellenzellen zu echtem rowspan zusammenfassen ──────
// (v1.7.7 — ersetzt die bisherige "&nbsp; einfüllen"-Strategie für den Fall,
// dass eine Zelle direkt unter einer gefüllten Zelle in derselben Spalte leer
// ist. Dadurch verschwindet die für den mPDF-Zellenbug (siehe oben) nötige
// Zutat "leere/&nbsp;-Zelle" komplett aus der Tabelle.)
function blgt_merge_empty_cells( $table_html ) {
    preg_match( '/<table([^>]*)>(.*?)<\/table>/si', $table_html, $tm );
    if ( empty( $tm ) ) return $table_html;
    $table_attrs = $tm[1];
    $table_inner = $tm[2];

    preg_match_all( '/<tr([^>]*)>(.*?)<\/tr>/si', $table_inner, $rows, PREG_SET_ORDER );
    if ( empty( $rows ) ) return $table_html;

    // Tabelle in ein Zeilen/Spalten-Raster parsen
    $grid = array();
    foreach ( $rows as $ri => $row ) {
        preg_match_all( '/<t([dh])([^>]*)>(.*?)<\/t[dh]>/si', $row[2], $cells, PREG_SET_ORDER );
        foreach ( $cells as $col => $cell ) {
            $grid[$ri][$col] = array(
                'tag'     => $cell[1],
                'attrs'   => $cell[2],
                'content' => $cell[3],
                'rowspan' => 1,
                'skip'    => false,
            );
        }
    }

    $col_count = 0;
    foreach ( $grid as $row_cells ) {
        $col_count = max( $col_count, count( $row_cells ) );
    }

    // Spaltenweise von oben nach unten: leere Zelle mit Zelle darüber verschmelzen
    for ( $col = 0; $col < $col_count; $col++ ) {
        $last_ri = null;
        foreach ( $grid as $ri => $row_cells ) {
            if ( ! isset( $row_cells[$col] ) ) {
                $last_ri = null;
                continue;
            }
            $cell = $grid[$ri][$col];
            $plain = trim( wp_strip_all_tags( $cell['content'] ) );
            $is_empty = ( $plain === '' || strtolower( $plain ) === '&nbsp;' || $plain === "\xc2\xa0" );
            // Nur td (keine th) und nur wenn eine Zelle darüber existiert, verschmelzen
            if ( $is_empty && $cell['tag'] === 'd' && $last_ri !== null ) {
                $grid[$last_ri][$col]['rowspan']++;
                $grid[$ri][$col]['skip'] = true;
            } else {
                $last_ri = $ri;
            }
        }
    }

    // Tabelle neu aufbauen
    $out = '<table' . $table_attrs . '>';
    foreach ( $grid as $ri => $row_cells ) {
        $row_attrs = $rows[$ri][1] ?? '';
        $row_html = '';
        ksort( $row_cells );
        foreach ( $row_cells as $cell ) {
            if ( $cell['skip'] ) continue;
            $attrs = $cell['attrs'];
            if ( $cell['rowspan'] > 1 ) {
                $attrs .= ' rowspan="' . $cell['rowspan'] . '"';
            }
            $content = $cell['content'];
            // Falls eine Zelle (ohne Verschmelzungspartner) doch leer bleibt: wie
            // bisher mit &nbsp; auffüllen, damit sie nicht komplett wegfällt.
            if ( trim( wp_strip_all_tags( $content ) ) === '' ) {
                $content = '&nbsp;';
            }
            $row_html .= '<t' . $cell['tag'] . $attrs . '>' . $content . '</t' . $cell['tag'] . '>';
        }
        $out .= '<tr' . $row_attrs . '>' . $row_html . '</tr>';
    }
    $out .= '</table>';
    return $out;
}


// ── rowspan/colspan in Tabellen auflösen ─────────────────────────────────────
function blgt_expand_rowspan( $table_html ) {
    // Tabelle in Zeilen aufteilen
    preg_match( '/<table([^>]*)>(.*?)<\/table>/si', $table_html, $tm );
    if ( empty( $tm ) ) return $table_html;
    $table_attrs = $tm[1];
    $table_inner = $tm[2];

    // Alle Zeilen extrahieren
    preg_match_all( '/<tr([^>]*)>(.*?)<\/tr>/si', $table_inner, $rows, PREG_SET_ORDER );
    if ( empty( $rows ) ) return $table_html;

    // Rowspan-Matrix aufbauen
    $matrix = array();
    $spans  = array(); // $spans[row][col] = verbleibende rowspan + Inhalt

    foreach ( $rows as $ri => $row ) {
        preg_match_all( '/<t([dh])([^>]*)>(.*?)<\/t[dh]>/si', $row[2], $cells, PREG_SET_ORDER );
        $ci = 0;
        $col = 0;
        while ( $ci < count( $cells ) || isset( $spans[$ri][$col] ) ) {
            // Wartende rowspan-Zelle einfügen
            while ( isset( $spans[$ri][$col] ) ) {
                $matrix[$ri][$col] = $spans[$ri][$col];
                // Nächste Zeile vorbereiten
                if ( $spans[$ri][$col]['rows'] > 1 ) {
                    $spans[$ri+1][$col] = array(
                        'tag'     => $spans[$ri][$col]['tag'],
                        'attrs'   => $spans[$ri][$col]['attrs'],
                        'content' => '&nbsp;',
                        'rows'    => $spans[$ri][$col]['rows'] - 1,
                    );
                }
                $col++;
            }
            if ( $ci >= count( $cells ) ) break;
            $cell = $cells[$ci];
            $tag   = $cell[1]; // d or h
            $attrs = $cell[2];
            $content = $cell[3] ?: '&nbsp;';

            // rowspan ermitteln
            $rowspan = 1;
            if ( preg_match( '/rowspan=["\'](\d+)["\']/i', $attrs, $rm ) ) {
                $rowspan = (int) $rm[1];
                $attrs = preg_replace( '/\s*rowspan=["\'"]\d+["\']/i', '', $attrs );
            }
            // colspan entfernen (behalten wir als-is)
            $matrix[$ri][$col] = array( 'tag' => $tag, 'attrs' => $attrs, 'content' => $content, 'rows' => 1 );

            if ( $rowspan > 1 ) {
                for ( $r = 1; $r < $rowspan; $r++ ) {
                    $spans[$ri + $r][$col] = array(
                        'tag'     => $tag,
                        'attrs'   => $attrs,
                        'content' => '&nbsp;',
                        'rows'    => $rowspan - $r,
                    );
                }
            }
            $col++;
            $ci++;
        }
    }

    // Tabelle neu aufbauen
    $out = '<table' . $table_attrs . '>';
    foreach ( $matrix as $ri => $row_cells ) {
        $row_attrs = $rows[$ri][1] ?? '';
        $out .= '<tr' . $row_attrs . '>';
        ksort( $row_cells );
        foreach ( $row_cells as $cell ) {
            $out .= '<t' . $cell['tag'] . $cell['attrs'] . '>' . $cell['content'] . '</t' . $cell['tag'] . '>';
        }
        $out .= '</tr>';
    }
    $out .= '</table>';
    return $out;
}


// ── Content-Renderer: Gutenberg → druckfertiges HTML ─────────────────────────
function blgt_render_content( $content, $fullsize = false, $fgcolor = '#222222' ) {

    // Abgeleitete Farben
    $th_bg  = ( $fgcolor && $fgcolor !== '#222222' ) ? '#444444' : '#2c2c2a';
    $th_fg  = '#ffffff';
    $td_bg  = ( $fgcolor && $fgcolor !== '#222222' ) ? '#f4f4f4' : '#ffffff';
    $td_fg  = '#222222';
    $cap_fg = ( $fgcolor && $fgcolor !== '#222222' ) ? $fgcolor : '#666666';

    // 0a. v2.0.0: Modula-Galerien (Nutzerwunsch). Modula baut seine Galerien
    // erst im Browser per JavaScript auf — das gerenderte HTML taugt nicht fuer
    // das PDF. Deshalb VOR do_shortcode den Block (wp:modula/gallery) und den
    // Shortcode ([modula id="…"], auch [Modula …]) durch die eigene Galerie-
    // Tabelle ersetzen. Die Bilder kommen direkt aus der Galerie-Meta
    // "modula-images" — das funktioniert auch, wenn Modula deaktiviert ist
    // (typisch beim Archivieren eines alten Blogs).
    $content = blgt_replace_modula_galleries( $content, $fullsize, $cap_fg );

    // 0. Shortcodes auflösen (TablePress etc.)
    $content = do_shortcode( $content );

    // 1. Spectra-Galerien (selbstschließend UND Container-Form)
    $content = preg_replace_callback(
        '/<!--\s*wp:uagb\/image-gallery\s+(\{.*?\})\s*\/?-->/s',
        function ( $m ) use ( $fullsize, $cap_fg ) {
            $attrs = json_decode( $m[1], true );
            return "\n" . blgt_render_gallery( $attrs, $fullsize, $cap_fg ) . "\n";
        },
        $content
    );
    // Reste der Container-Form entfernen
    $content = preg_replace( '/<!--\s*\/wp:uagb\/image-gallery\s*-->/', '', $content );

    // 1b. v1.9.2: Native WordPress-Galerien (klassischer [gallery]-Shortcode,
    // ODER Elementors "Bildergalerie"-Widget). WICHTIG (per Analyse des
    // tatsaechlichen post_content, nicht nur der Browser-Ansicht): Im
    // gespeicherten post_content fehlt der umschliessende <div class="gallery
    // ...">-Wrapper komplett — es liegen nur direkt aneinandergereihte
    // <figure class='gallery-item'>...</figure>-Bloecke vor (kein
    // Trennzeichen dazwischen). Der umschliessende .gallery-Div existiert nur
    // in Elementors LIVE-Frontend-Rendering (im Browser sichtbar), nicht in
    // der Datenbank. Erste Fix-Version (die auf den Div-Wrapper geprueft hat)
    // griff deshalb nie. Fix: 2+ direkt aufeinanderfolgende
    // gallery-item-figures ohne Wrapper-Div erkennen und wie Spectra-Galerien
    // als blgt-gallery-Tabelle rendern (bringt ~5mm Zellenabstand mit —
    // Elementor selbst nutzt im Browser 15px, siehe post-CSS).
    // v1.9.4: Bildgroesse an $fullsize koppeln (wie bei Spectra-Galerien) —
    // die erste Version nahm IMMER die Originalgroesse aus dem Lightbox-Link
    // (WPs "-scaled.jpeg", oft mehrere MB), unabhaengig vom gewaehlten Profil.
    // Das trieb Seitenzahl/Dateigroesse unnoetig in die Hoehe. Jetzt: nur bei
    // Print/HighRes die grosse Version, sonst reicht die von WordPress schon
    // gewaehlte <img src>-Anzeigegroesse (typ. 768px, siehe srcset).
    $content = preg_replace_callback(
        '/(?:<figure[^>]+class=[\'"][^\'"]*\bgallery-item\b[^\'"]*[\'"][^>]*>.*?<\/figure>\s*){2,}/s',
        function ( $m ) use ( $fullsize, $cap_fg ) {
            $items = array();
            if ( preg_match_all( '/<figure\b.*?<\/figure>/s', $m[0], $figs ) ) {
                foreach ( $figs[0] as $fig ) {
                    $url = '';
                    if ( $fullsize && preg_match( '/<a[^>]+href=[\'"]([^\'"]+\.(?:jpe?g|png|gif|webp))[\'"]/i', $fig, $am ) ) {
                        // Print/HighRes-Profil: hoechste verfuegbare Aufloesung
                        $url = $am[1];
                    } elseif ( preg_match( '/<img[^>]+src=[\'"]([^\'"]+)[\'"]/i', $fig, $im ) ) {
                        // Standard/Screen-Profil: die von WP bereits gewaehlte
                        // Anzeigegroesse reicht, spart Seitenzahl & Dateigroesse
                        $url = $im[1];
                    }
                    if ( ! $url ) continue;
                    $cap = '';
                    if ( preg_match( '/<figcaption[^>]*>(.*?)<\/figcaption>/s', $fig, $cm ) ) {
                        $cap = trim( wp_strip_all_tags( $cm[1] ) );
                    }
                    $items[] = array( 'url' => $url, 'cap' => $cap );
                }
            }
            if ( empty( $items ) ) return $m[0];
            return "\n" . blgt_img_grid( $items, $cap_fg ) . "\n";
        },
        $content
    );

    // 2. Tabellen stylen (wp:table)
    $content = preg_replace_callback(
        '/<figure class="wp-block-table">(.*?)<\/figure>/s',
        function ( $m ) use ( $th_bg, $th_fg, $fgcolor, $td_bg, $td_fg ) {
            $table = $m[1];
            $table = str_replace( '<table>', '<table style="width:100%; border-collapse:collapse; font-size:7.5pt; margin:2mm 0; background:#f4f4f4;">', $table );
            $table = preg_replace( '/<tr([^>]*)>/', '<tr$1 style="background:#f4f4f4;">', $table );
            $table = str_replace( '<th>', '<th style="background:' . $th_bg . '; color:' . $th_fg . '; padding:1mm; border:0.2mm solid #999; text-align:left; font-size:7.5pt;">', $table );
            $td_style = 'padding:1mm; border:0.2mm solid #bbb; vertical-align:top; color:' . $td_fg . '; background:' . $td_bg . ';';
            // 1. Erst Inline-Farben entfernen
            $table = preg_replace( '/<span[^>]*style=["\'][^"\'>]*color[^"\'>]*["\'][^>]*>(.*?)<\/span>/si', '$1', $table );
            // 2. Dann td stylen
            $table = preg_replace( '/<td([^>]*)>/', '<td style="' . $td_style . '">', $table );
            // 3. Dann leere tds füllen
            $table = preg_replace( '/<td([^>]*)>\s*<\/td>/', '<td style="' . $td_style . '">&nbsp;<\/td>', $table );
            $table = blgt_expand_rowspan( $table );
            $table = blgt_merge_empty_cells( $table );
            return "\n" . $table . "\n";
        },
        $content
    );

    // 2b. TablePress-Tabellen
    $content = preg_replace_callback(
        '/<table[^>]*class="[^"]*tablepress[^"]*"[^>]*>(.*?)<\/table>/s',
        function ( $m ) use ( $th_bg, $th_fg, $fgcolor, $td_bg, $td_fg ) {
            $table = $m[0];
            $table = preg_replace( '/<table([^>]*)>/', '<table$1 style="width:100%; border-collapse:collapse; font-size:7.5pt; margin:2mm 0; background:#f4f4f4;">', $table );
            $table = preg_replace( '/<tr([^>]*)>/', '<tr$1 style="background:#f4f4f4;">', $table );
            $table = preg_replace( '/<th([^>]*)>/', '<th$1 style="background:' . $th_bg . '; color:' . $th_fg . '; padding:1mm; border:0.2mm solid #999; text-align:left; font-size:7.5pt;">', $table );
            $td_style = 'padding:1mm; border:0.2mm solid #bbb; vertical-align:top; color:' . $td_fg . '; background:' . $td_bg . ';';
            // 1. Erst Inline-Farben entfernen
            $table = preg_replace( '/<span[^>]*style=["\'][^"\'>]*color[^"\'>]*["\'][^>]*>(.*?)<\/span>/si', '$1', $table );
            // 2. Dann td stylen
            $table = preg_replace( '/<td([^>]*)>/', '<td style="' . $td_style . '">', $table );
            // 3. Dann leere tds füllen
            $table = preg_replace( '/<td([^>]*)>\s*<\/td>/', '<td style="' . $td_style . '">&nbsp;<\/td>', $table );
            $table = blgt_expand_rowspan( $table );
            $table = blgt_merge_empty_cells( $table );
            return "\n" . $table . "\n";
        },
        $content
    );
    $content = preg_replace( '/<div[^>]*class="[^"]*tablepress-scroll-wrapper[^"]*"[^>]*>/', '', $content );

    // 2c. Spectra-Einzelbilder (wp:uagb/image)
    // Matcht: selbstschließend (/-->) ODER mit <div>...</div> Inhalt (mit/ohne End-Kommentar)
    $content = preg_replace_callback(
        '/<!--\s*wp:uagb\/image\s+(\{.*?\})\s*(?:\/?-->(?:\s*<div[^>]*>.*?<\/div>(?:\s*<!--\s*\/wp:uagb\/image\s*-->)?)?|-->(?:\s*<div[^>]*>.*?<\/div>)?\s*<!--\s*\/wp:uagb\/image\s*-->)/s',
        function ( $m ) use ( $fullsize, $cap_fg ) {
            $attrs = json_decode( $m[1], true );
            if ( empty( $attrs ) ) return '';
            $url = $attrs['url'] ?? '';
            if ( ! $url ) return '';
            // v1.9.5-Fix (Runde 6): HighRes/Print-Profil griff bisher NUR bei
            // Galerie-Bildern (siehe blgt_render_gallery/Galerie-Tabelle oben),
            // Einzelbilder ignorierten das Profil komplett — inkonsistent, wenn
            // HighRes fürs Drucken gedacht ist. Fix: falls das Block-Attribut
            // eine Attachment-ID mitbringt, bei HighRes die Originaldatei (volle
            // Auflösung) statt der gespeicherten Anzeigegröße verwenden.
            if ( $fullsize && ! empty( $attrs['id'] ) ) {
                $full_url = wp_get_attachment_image_url( (int) $attrs['id'], 'full' );
                if ( $full_url ) $url = $full_url;
            }
            $cap = $attrs['caption'] ?? '';
            return blgt_img_block( $url, $cap, $cap_fg );
        },
        $content
    );
    // 2c2. v2.1.1: WordPress-Galerien im alten Format (WordPress bis 5.8, auch
    // typisch fuer Importe von wordpress.com): Die Bilder stehen als Liste
    // <ul class="blocks-gallery-grid"><li class="blocks-gallery-item"><figure><img …>
    // Ohne Sonderbehandlung setzte mPDF die Liste als Aufzaehlung — vor jedem
    // Bild erschien ein Punkt. Jetzt wird daraus dasselbe Zweier-Raster wie bei
    // Spectra-/Modula-Galerien (blgt_img_grid). Bildschirm-Profil: das im Beitrag
    // eingebundene Bild; Druck/HighRes: ueber wp-image-{ID} die Originaldatei.
    // Das neue Galerie-Format (verschachtelte wp:image-Bloecke) wird weiter von
    // "Variante C" unten Bild fuer Bild verarbeitet und ist davon nicht betroffen.
    $content = preg_replace_callback(
        '/<figure[^>]*class="[^"]*wp-block-gallery[^"]*"[^>]*>\s*<ul[^>]*class="[^"]*blocks-gallery-grid[^"]*"[^>]*>(.*?)<\/ul>\s*(?:<figcaption[^>]*>(.*?)<\/figcaption>\s*)?<\/figure>/s',
        function ( $m ) use ( $fullsize, $cap_fg ) {
            preg_match_all( '/<li[^>]*>(.*?)<\/li>/s', $m[1], $lis );
            $items = array();
            foreach ( $lis[1] as $li ) {
                if ( ! preg_match( '/<img\b[^>]*>/i', $li, $img ) ) continue;
                if ( ! preg_match( '/\bsrc=["\']([^"\'?]+)/i', $img[0], $src ) ) continue;
                $url = $src[1];
                if ( $fullsize && preg_match( '/\bwp-image-(\d+)\b/', $img[0], $idm ) ) {
                    $full_url = wp_get_attachment_image_url( (int) $idm[1], 'full' );
                    if ( $full_url ) $url = $full_url;
                }
                $cap = '';
                if ( preg_match( '/<figcaption[^>]*>(.*?)<\/figcaption>/s', $li, $c ) )
                    $cap = trim( wp_strip_all_tags( $c[1] ) );
                $items[] = array( 'url' => $url, 'cap' => $cap );
            }
            if ( empty( $items ) ) return '';
            $html = "\n" . blgt_img_grid( $items, $cap_fg ) . "\n";
            $gcap = isset( $m[2] ) ? trim( wp_strip_all_tags( $m[2] ) ) : '';
            if ( $gcap !== '' ) {
                $html .= '<p style="text-align:center; font-size:9.5pt; font-style:italic; color:' . esc_attr( $cap_fg ) . '; margin-top:0;">' . esc_html( $gcap ) . '</p>' . "\n";
            }
            return $html;
        },
        $content
    );
    // Variante C: Standard wp:image Block
    $content = preg_replace_callback(
        '/<figure[^>]*class="[^"]*wp-block-image[^"]*"[^>]*>(.*?)<\/figure>/s',
        function ( $m ) use ( $fullsize, $cap_fg ) {
            // src aus img-Tag extrahieren (ersten src-Wert, ohne ?w=xxx)
            if ( ! preg_match( '/\bsrc="([^"?]+)/', $m[1], $src ) ) return '';
            $url  = $src[1];
            // v1.9.5-Fix (Runde 6): siehe Kommentar oben bei den Spectra-Einzel-
            // bildern — dieselbe HighRes-Logik, hier über die von WordPress in
            // JEDES <img> automatisch geschriebene Klasse "wp-image-{ID}". Damit
            // ist kein manuell gesetzter Lightbox-Link ("Link zu: Mediendatei")
            // nötig, im Unterschied zum Galerie-Weg — robuster.
            if ( $fullsize && preg_match( '/\bwp-image-(\d+)\b/', $m[1], $idm ) ) {
                $full_url = wp_get_attachment_image_url( (int) $idm[1], 'full' );
                if ( $full_url ) $url = $full_url;
            }
            $cap  = '';
            if ( preg_match( '/<figcaption[^>]*>(.*?)<\/figcaption>/s', $m[1], $cap_m ) )
                $cap = wp_strip_all_tags( $cap_m[1] );
            return blgt_img_block( $url, $cap, $cap_fg );
        },
        $content
    );

    // 2d. Videos in Containern oder direkt → QR-Code
    $content = preg_replace_callback(
        '/<!--\s*wp:uagb\/container[^>]*-->.*?<!--\s*\/wp:uagb\/container\s*-->/s',
        function ( $m ) {
            if ( preg_match( '/<video[^>]*src=["\']([^"\']+)["\']/', $m[0], $src ) )
                return blgt_qr_block( $src[1], __( '▶ Video', 'blogtome' ) );
            return wp_strip_all_tags( $m[0] );
        },
        $content
    );
    $content = preg_replace_callback(
        '/<figure[^>]*class="[^"]*wp-block-video[^"]*"[^>]*>.*?<\/figure>/s',
        function ( $m ) {
            if ( preg_match( '/<video[^>]*src=["\']([^"\']+)["\']/', $m[0], $src ) )
                return blgt_qr_block( $src[1], __( '▶ Video', 'blogtome' ) );
            return '';
        },
        $content
    );

    // 2e. YouTube/Vimeo Embeds → QR-Code
    $content = preg_replace_callback(
        '/<figure[^>]*class="[^"]*wp-block-embed[^"]*"[^>]*>.*?<\/figure>/s',
        function ( $m ) {
            if ( preg_match( '~(https?://(?:www\.)?(?:youtube\.com/watch\?v=|youtu\.be/|vimeo\.com/)\S+)~', $m[0], $url ) )
                return blgt_qr_block( rtrim( $url[1], '"\'>' ), __( '▶ Video', 'blogtome' ) );
            if ( preg_match( '/src=["\']([^"\']+)["\']/', $m[0], $src ) )
                return blgt_qr_block( $src[1], __( '▶ Video', 'blogtome' ) );
            return '';
        },
        $content
    );

    // 2e2. v2.0.0: Nackte Video-Adressen → QR-Code. Elementor speichert ein
    // Video-Widget im post_content nur als Adresse auf einer eigenen Zeile
    // (z. B. ".../IMG_3582.mov", ohne <a>, <video> oder Embed). Bisher landete
    // diese Zeile als Text im PDF. Jetzt: Zeile, die NUR aus einer Adresse
    // besteht (optional in <p>…</p>), wird zum QR-Block, wenn es eine
    // Videodatei oder ein YouTube-/Vimeo-Link ist. Adressen im Fliesstext
    // oder in Links bleiben unberuehrt.
    $content = preg_replace_callback(
        '/^[ \t]*(?:<p[^>]*>)?[ \t]*(https?:\/\/[^\s<>"\']+)[ \t]*(?:<\/p>)?[ \t\r]*$/mi',
        function ( $m ) {
            $url = $m[1];
            $is_video = preg_match( '/\.(mp4|mov|m4v|webm|avi)(\?[^\s]*)?$/i', $url )
                || preg_match( '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch|shorts/)|youtu\.be/|vimeo\.com/)~i', $url );
            if ( ! $is_video ) return $m[0];
            return blgt_qr_block( $url, __( '▶ Video', 'blogtome' ) );
        },
        $content
    );

    // 2f. Code-Blöcke
    $content = preg_replace_callback(
        '/<div[^>]*class="[^"]*wp-block-kevinbatdorf-code-block-pro[^"]*"[^>]*>.*?<\/div>/s',
        function ( $m ) {
            if ( preg_match( '/<textarea[^>]*>(.*?)<\/textarea>/s', $m[0], $ta ) ) {
                $code = html_entity_decode( $ta[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
                return '<div style="background:#f4f4f4; color:#222; border:0.2mm solid #ccc; padding:2mm; margin:2mm 0; font-family:monospace; font-size:7.5pt; white-space:pre-wrap; word-break:break-all;">' . esc_html( $code ) . '</div>';
            }
            return '';
        },
        $content
    );
    $content = preg_replace_callback(
        '/<pre[^>]*class="[^"]*wp-block-code[^"]*"[^>]*><code[^>]*>(.*?)<\/code><\/pre>/s',
        function ( $m ) {
            $code = html_entity_decode( $m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            return '<div style="background:#f4f4f4; color:#222; border:0.2mm solid #ccc; padding:2mm; margin:2mm 0; font-family:monospace; font-size:7.5pt; white-space:pre-wrap; word-break:break-all;">' . esc_html( $code ) . '</div>';
        },
        $content
    );

    // 3. Aufräumen
    $content = preg_replace( '/<!--\s*wp:spacer.*?\/wp:spacer\s*-->/s', '', $content );
    $content = preg_replace( '/<div[^>]*class="wp-block-spacer"[^>]*>.*?<\/div>/s', '', $content );
    $content = preg_replace( '/<p>[^<]*<a[^>]*google\.com\/maps[^>]*>.*?<\/a>[^<]*<\/p>/s', '', $content );
    $content = preg_replace( '/<!--\s*\/?wp:[^>]*-->/s', '', $content );

    // 4. Standalone-Links → QR-Code (außer tel:, mailto:, intern, Bilder)
    // Nur <p> die NICHT innerhalb einer Tabelle stehen
    // Dafür: zuerst Tabellen schützen, dann ersetzen
    $content = preg_replace_callback(
        '/<p[^>]*>\s*(?:[^\x00-\x7F]{0,3}\s*)?<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>\s*<\/p>/su',
        function ( $m ) {
            $url  = $m[1];
            $text = wp_strip_all_tags( $m[2] );
            if ( preg_match( '/^(tel|mailto|sms):/i', $url ) ) return $m[0];
            if ( strpos( $url, home_url() ) === 0 && ! preg_match( '/\.(mp4|mov|avi|webm)$/i', $url ) ) return $m[0];
            if ( preg_match( '/\.(jpe?g|png|gif|webp|pdf)$/i', $url ) ) return $m[0];
            return blgt_qr_block( $url, $text );
        },
        // Tabellen vorher raus, danach wieder rein
        preg_replace_callback(
            '/<table[\s\S]*?<\/table>/i',
            function( $t ) { return '___TABLE___' . base64_encode( $t[0] ) . '___ENDTABLE___'; },
            $content
        )
    );
    // Tabellen wiederherstellen
    $content = preg_replace_callback(
        '/___TABLE___([A-Za-z0-9+\/=]+)___ENDTABLE___/',
        function( $m ) { return base64_decode( $m[1] ); },
        $content
    );

    // 5. Leere Absätze entfernen
    $content = preg_replace( '/<p[^>]*>\s*<\/p>/', '', $content );

    return trim( $content );
}


// ── Bild + Caption in einem <p>-Block (mPDF trennt p nicht auf) ──────────────
function blgt_img_block( $url, $cap, $cap_fg, $width = '100%' ) {
    // v1.7.6: page-break-inside:avoid, damit Bild + Bildunterschrift nicht mehr
    // über einen Seiten-/Spaltenumbruch getrennt werden (Bildunterschrift landete
    // sonst vereinzelt oben auf der nächsten Seite/Spalte).
    // v1.7.8: Eigentliche Ursache gefunden — bei Hochformat-Fotos mit width:100%
    // konnte allein das Bild schon die komplette Seitenhöhe ausfüllen. Dann blieb
    // rechnerisch KEIN Platz mehr für die Unterschrift, egal wie page-break-inside
    // gesetzt ist (das Bild passt ja bereits genau eine Seite). Fix: max-height
    // begrenzt das Bild so, dass auf einer vollen frischen Seite immer Platz für
    // die Caption übrig bleibt. max-height funktioniert bei mPDF nur inline am
    // <img>-Tag selbst (bestätigt in mPDF-Issue #366), nicht über eine CSS-Klasse.
    $html = '<div style="page-break-inside:avoid; text-align:center; margin:2mm 0;">';
    $html .= '<img src="' . esc_url( $url ) . '" style="width:' . $width . '; height:auto; max-height:200mm;" />';
    if ( $cap !== '' ) {
        $html .= '<br/><span style="font-size:9.5pt; font-style:italic; color:' . esc_attr( $cap_fg ) . ';">' . esc_html( $cap ) . '</span>';
    }
    $html .= '</div>';
    return $html;
}

// ── QR-Code-Block erzeugen ────────────────────────────────────────────────────
function blgt_qr_block( $url, $label = '' ) {
    // v1.9.5-Fix (Runde 4, 1. Versuch): page-break-inside:avoid auf dem DIV
    // ergänzt — hat den Split laut Uwes Testlauf NICHT behoben.
    // v1.9.5-Fix (Runde 5): Root Cause gefunden — dieser Block wird innerhalb
    // von $mpdf->SetColumns(2, ...) gerendert (Standard-Kapitel-Layout, siehe
    // $cols in blgt_generate). Genau für diesen Fall gibt es in dieser Datei
    // bereits eine dokumentierte, bewährte Erkenntnis aus v1.7.9 (siehe
    // blgt_img_grid()/$has_table weiter unten): mPDFs eigene Doku sagt
    // ausdrücklich, dass SetColumns() NICHT dafür ausgelegt ist, Blöcke
    // zuverlässig an einem Spalten-/Seitenumbruch zusammenzuhalten — "avoid"
    // auf einem simplen <div> wird dort schlicht ignoriert. Nur mPDFs eigene
    // TABELLEN-Logik hält Zeilen zuverlässig zusammen (dieselbe Begründung, die
    // schon dazu führte, Galerien 1.7.9 als Tabelle statt gestapelter Divs zu
    // rendern). Fix: Box jetzt als 1-Zeilen/1-Zellen-Tabelle statt als <div>,
    // Klasse "blgt-qrbox" analog zu "blgt-gallery", damit sie NICHT den
    // Tabellen-Einspaltig-Workaround auslöst (siehe $has_table).
    // Kürzen für Anzeige (max. 55 Zeichen)
    $display = strlen( $url ) > 55 ? substr( $url, 0, 52 ) . '…' : $url;
    $label   = $label ? esc_html( $label ) . ': ' : '';
    return '<table class="blgt-qrbox" style="border-collapse:collapse; margin:2mm 0; width:100%;"><tr style="page-break-inside:avoid;"><td style="padding:2mm; border:0.2mm solid #ccc;">' .
           '<barcode code="' . esc_attr( $url ) . '" type="QR" class="barcode" size="0.6" error="M" />' .
           '<span style="font-size:7.5pt; color:#666; vertical-align:top; margin-left:2mm;">' .
           $label . '<br/>' . esc_html( $display ) . '</span>' .
           '</td></tr></table>';
}

// ── Galerie → 2-spaltige Tabelle mit Captions ─────────────────────────────────
// v1.7.9: Galerien werden nicht mehr als gestapelte page-break-inside:avoid-
// Divs innerhalb von SetColumns() gerendert. Grund (siehe Rücksprache): mPDFs
// eigene Doku sagt explizit "To create columns that span more than one page,
// use Floating blocks" — SetColumns() ist nicht dafür ausgelegt, Blöcke beim
// Umbruch zuverlässig zusammenzuhalten. mPDFs TABELLEN haben dagegen eine
// eigene, dokumentierte Seitenumbruch-Logik, die page-break-inside:avoid pro
// Zeile respektiert (siehe mPDF "Auto-layout algorithm"). Galerien werden
// deshalb jetzt als schmucklose 2-spaltige Tabelle gerendert — ein Bildpaar
// pro Zeile, Zeile bleibt zusammen. Die Tabelle bekommt die Marker-Klasse
// "blgt-gallery", damit sie NICHT den Tabellen-Einspaltig-Workaround auslöst
// (siehe $has_table in blgt_generate).
function blgt_render_gallery( $attrs, $fullsize = false, $cap_fg = '#666666' ) {
    if ( empty( $attrs['mediaGallery'] ) ) return '';

    $items = array();
    foreach ( $attrs['mediaGallery'] as $img ) {
        // Large-Größe bevorzugen (schneller als full)
        $url = ( $fullsize && isset( $img['url'] ) ) ? $img['url'] : ( isset( $img['sizes']['large']['url'] ) ? $img['sizes']['large']['url'] : ( isset( $img['url'] ) ? $img['url'] : '' ) );
        if ( ! $url ) continue;

        // Caption mit Fallback-Kette: caption → alt → leer
        $cap = '';
        if ( ! empty( $img['caption'] ) ) {
            $cap = $img['caption'];
        } elseif ( ! empty( $img['alt'] ) ) {
            $cap = $img['alt'];
        }

        $items[] = array( 'url' => $url, 'cap' => $cap );
    }
    if ( empty( $items ) ) return '';

    return blgt_img_grid( $items, $cap_fg );
}

// ── v2.0.0: Modula-Galerien ───────────────────────────────────────────────────
// Ersetzt Modula-Block und -Shortcode durch die Galerie-Tabelle (blgt_img_grid).
// Modula (getestet mit 3.0.22) speichert eine Galerie als Beitrag vom Typ
// "modula-gallery"; die Bilder stehen als Liste in der Meta "modula-images",
// je Eintrag mindestens 'id' (Anhang-ID). Bildunterschriften pflegt Modula 3
// in der Mediathek (Beschriftung des Anhangs); aeltere Versionen hatten sie
// zusaetzlich als 'description' im Eintrag — beides wird beruecksichtigt.
function blgt_replace_modula_galleries( $content, $fullsize = false, $cap_fg = '#666666' ) {
    if ( stripos( $content, 'modula' ) === false ) return $content;

    // Block-Editor: <!-- wp:modula/gallery {"id":123,...} /--> (dynamischer Block)
    $content = preg_replace_callback(
        '/<!--\s*wp:modula\/gallery\s+(\{.*?\})\s*\/?-->/s',
        function ( $m ) use ( $fullsize, $cap_fg ) {
            $attrs = json_decode( $m[1], true );
            $id    = isset( $attrs['id'] ) ? absint( $attrs['id'] ) : 0;
            return "\n" . blgt_render_modula_gallery( $id, $fullsize, $cap_fg ) . "\n";
        },
        $content
    );
    $content = preg_replace( '/<!--\s*\/wp:modula\/gallery\s*-->/', '', $content );

    // Shortcode: [modula id="123"], [modula id=123], [Modula id='123' align="…"]
    $content = preg_replace_callback(
        '/\[modula\b([^\]]*)\]/i',
        function ( $m ) use ( $fullsize, $cap_fg ) {
            if ( ! preg_match( '/\bid\s*=\s*["\']?(\d+)/i', $m[1], $im ) ) return $m[0];
            return "\n" . blgt_render_modula_gallery( absint( $im[1] ), $fullsize, $cap_fg ) . "\n";
        },
        $content
    );

    return $content;
}

function blgt_render_modula_gallery( $gallery_id, $fullsize = false, $cap_fg = '#666666' ) {
    if ( ! $gallery_id || get_post_type( $gallery_id ) !== 'modula-gallery' ) return '';

    $rows = get_post_meta( $gallery_id, 'modula-images', true );
    if ( is_string( $rows ) ) {
        // Sicherheitshalber: manche Importe speichern die Liste als JSON-Text
        $decoded = json_decode( $rows, true );
        $rows    = is_array( $decoded ) ? $decoded : array();
    }
    if ( empty( $rows ) || ! is_array( $rows ) ) return '';

    $items = array();
    foreach ( $rows as $row ) {
        $att_id = isset( $row['id'] ) ? absint( $row['id'] ) : 0;
        if ( ! $att_id || ! wp_attachment_is_image( $att_id ) ) continue;

        // Bildgroesse wie bei den anderen Galerien: Print/HighRes = Original,
        // sonst "large" (spart Seitenzahl & Dateigroesse)
        $url = wp_get_attachment_image_url( $att_id, $fullsize ? 'full' : 'large' );
        if ( ! $url ) continue;

        // Bildunterschrift: Mediathek-Beschriftung → alte Modula-Beschreibung
        // → Alternativtext (gleiche Fallback-Logik wie bei Spectra-Galerien)
        $cap = trim( (string) wp_get_attachment_caption( $att_id ) );
        if ( $cap === '' && ! empty( $row['description'] ) ) {
            $cap = trim( wp_strip_all_tags( (string) $row['description'] ) );
        }
        if ( $cap === '' ) {
            $cap = trim( (string) get_post_meta( $att_id, '_wp_attachment_image_alt', true ) );
        }
        if ( $cap === '' && ! empty( $row['alt'] ) ) {
            $cap = trim( (string) $row['alt'] );
        }

        $items[] = array( 'url' => $url, 'cap' => $cap );
    }
    if ( empty( $items ) ) return '';

    return blgt_img_grid( $items, $cap_fg );
}

// ── Bildpaare als 2-spaltige Tabelle, zeilenweise page-break-inside:avoid ────
function blgt_img_grid( $items, $cap_fg ) {
    // v1.7.11: Root-Cause fuer "Bilder/Captions winzig" gefunden (per PyMuPDF
    // nachgemessen, nicht nur Screenshots angeschaut): Bei width:100%/50%
    // INNERHALB von Tabellenzellen berechnet mPDF die noetige Mindestbreite
    // anhand der tatsaechlichen Bild-Pixelgroesse (nicht der CSS-Prozentangabe)
    // und schrumpft dann bei Bedarf die GESAMTE Tabelle inkl. Schriftgroesse,
    // wenn diese Mindestbreite die Seite sprengt — mPDF behandelt Prozentwerte
    // in Tabellen "nach bestem Ermessen", nicht zuverlaessig (siehe mPDF-Doku
    // "Table layout" + "Auto-layout algorithm"). Gemessen: 9.5pt Caption kam
    // nur mit 4.61pt an (~49%), UND die zwei <td> einer Zeile hatten trotz
    // gleicher width:50%-Angabe unterschiedliche tatsaechliche Breiten.
    // Fix: feste mm-Werte statt Prozent — damit hat mPDF nichts mehr zu raten.
    // Inhaltsbreite 174mm (kleinster Wert der beiden Seitenprofile) / 2 Bilder
    // je Zeile, minus Zell-Innenabstand.
    $html = '<table class="blgt-gallery" style="width:174mm; border-collapse:collapse; margin:2mm 0;">';
    $n = count( $items );
    for ( $i = 0; $i < $n; $i += 2 ) {
        $html .= '<tr style="page-break-inside:avoid;">';
        for ( $j = $i; $j < $i + 2; $j++ ) {
            if ( isset( $items[$j] ) ) {
                $it = $items[$j];
                $html .= '<td style="width:87mm; border:none; padding:2.5mm; text-align:center; vertical-align:top;">';
                $html .= '<img src="' . esc_url( $it['url'] ) . '" style="width:82mm; height:auto; max-height:155mm;" />';
                if ( $it['cap'] !== '' ) {
                    $html .= '<br/><span style="font-size:9.5pt; font-style:italic; color:' . esc_attr( $cap_fg ) . ';">' . esc_html( $it['cap'] ) . '</span>';
                }
                $html .= '</td>';
            } else {
                $html .= '<td style="width:87mm; border:none;"></td>';
            }
        }
        $html .= '</tr>';
    }
    $html .= '</table>';
    return $html;
}
