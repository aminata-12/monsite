<?php
/**
 * Plugin Name: PIIP Matching Offres/Candidats
 * Description: CPT Offre + matching compétences + candidature 1 clic + e-mail.
 * Version: 1.0.0
 * Author: PIIP
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PIIP_Matching {
    public function __construct() {
        add_action( 'init', array( $this, 'register_offer_cpt' ) );
        add_action( 'add_meta_boxes', array( $this, 'offer_meta_boxes' ) );
        add_action( 'save_post_offer', array( $this, 'save_offer_skills' ), 10, 3 );

        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'wp_ajax_piip_apply_offer', array( $this, 'ajax_apply_offer' ) );
        add_action( 'wp_ajax_nopriv_piip_apply_offer', array( $this, 'ajax_apply_offer' ) );

        add_action( 'admin_init', array( $this, 'check_dependencies' ) );
    }

    public function register_offer_cpt() {
        $labels = array(
            'name' => __( 'Offres', 'piip' ),
            'singular_name' => __( 'Offre', 'piip' ),
            'add_new_item' => __( 'Ajouter une offre', 'piip' ),
            'edit_item' => __( 'Modifier une offre', 'piip' ),
        );
        register_post_type( 'offer', array(
            'labels' => $labels,
            'public' => true,
            'supports' => array( 'title', 'editor', 'excerpt', 'custom-fields' ),
            'has_archive' => true,
            'rewrite' => array( 'slug' => 'offres' ),
        ) );
    }

    public function offer_meta_boxes() {
        add_meta_box( 'offer_skills_box', 'Compétences requises', array( $this, 'offer_skills_box_html' ), 'offer', 'normal', 'default' );
    }

    public function offer_skills_box_html( $post ) {
        wp_nonce_field( 'piip_offer_skills_nonce', 'piip_offer_skills_nonce_field' );
        $skills = get_post_meta( $post->ID, '_offer_skills', true );
        ?>
        <p>
            <label for="offer_skills"><?php esc_html_e('Liste de compétences séparées par virgules', 'piip'); ?></label><br>
            <input type="text" id="offer_skills" name="offer_skills" value="<?php echo esc_attr( implode( ', ', (array) $skills ) ); ?>" style="width:100%" />
        </p>
        <?php
    }

    public function save_offer_skills( $post_ID, $post, $update ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! isset( $_POST['piip_offer_skills_nonce_field'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['piip_offer_skills_nonce_field'] ) ), 'piip_offer_skills_nonce' ) ) {
            return;
        }
        if ( $post->post_type !== 'offer' ) {
            return;
        }

        $raw = isset( $_POST['offer_skills'] ) ? sanitize_text_field( wp_unslash( $_POST['offer_skills'] ) ) : '';
        $skills = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
        update_post_meta( $post_ID, '_offer_skills', $skills );
    }

    public function enqueue_scripts() {
        wp_enqueue_script( 'piip-matching', plugin_dir_url( __FILE__ ) . 'assets/js/piip-matching.js', array( 'jquery' ), '1.0.0', true );
        wp_localize_script( 'piip-matching', 'piipMatching', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'piip_apply_nonce' ),
        ) );
    }

    public function ajax_apply_offer() {
        check_ajax_referer( 'piip_apply_nonce', 'nonce' );
        $offer_id = isset( $_POST['offer_id'] ) ? intval( $_POST['offer_id'] ) : 0;
        $user_id = get_current_user_id();

        if ( ! $offer_id || ! $user_id ) {
            wp_send_json_error( __( 'Identifiants manquants', 'piip' ), 400 );
        }

        $applied = $this->single_click_apply( $offer_id, $user_id );
        if ( $applied ) {
            wp_send_json_success( __( 'Candidature envoyée', 'piip' ), 200 );
        } else {
            wp_send_json_error( __( 'Erreur candidature', 'piip' ), 500 );
        }
    }

    public function single_click_apply( $offer_id, $user_id ) {
        $applied = get_user_meta( $user_id, '_piip_applied_offers', true );
        if ( ! is_array( $applied ) ) {
            $applied = array();
        }

        if ( in_array( $offer_id, $applied, true ) ) {
            return true;
        }

        $applied[] = $offer_id;
        update_user_meta( $user_id, '_piip_applied_offers', $applied );

        $this->notify_recruiter( $offer_id, $user_id );

        return true;
    }

    protected function notify_recruiter( $offer_id, $user_id ) {
        $offer = get_post( $offer_id );
        $user = get_userdata( $user_id );

        if ( ! $offer || ! $user ) {
            return;
        }

        $to      = get_option( 'admin_email' );
        $subject = sprintf( '[Candidature] %s', $offer->post_title );
        $message = sprintf(
            "Candidat: %s <%s>\nOffre: %s\nLien: %s\nScore match: %s%%\n",
            $user->display_name,
            $user->user_email,
            $offer->post_title,
            get_permalink( $offer_id ),
            self::piip_calculate_match( $offer_id, $user_id )
        );

        wp_mail( $to, $subject, $message );
    }

    public static function piip_calculate_match( $offer_id, $user_id ) {
        $offer_skills = get_post_meta( $offer_id, '_offer_skills', true );
        if ( ! is_array( $offer_skills ) || empty( $offer_skills ) ) {
            return 0;
        }

        $user_skills = get_user_meta( $user_id, 'candidate_skills', true );
        if ( ! is_array( $user_skills ) ) {
            $user_skills = array();
        }

        $normalize = function( $x ) {
            return mb_strtolower( trim( $x ) );
        };

        $offer_skills = array_map( $normalize, array_filter( $offer_skills ) );
        $user_skills  = array_map( $normalize, array_filter( $user_skills ) );

        if ( empty( $user_skills ) ) {
            return 0;
        }

        $matched = array_intersect( $offer_skills, $user_skills );
        $matches = count( $matched );
        $total   = count( $offer_skills );

        if ( $total === 0 ) {
            return 0;
        }

        $score = round( ( $matches / $total ) * 100 );
        return max( 0, min( 100, intval( $score ) ) );
    }

    public static function list_offers_by_match( $user_id, $limit = 20 ) {
        $offers = get_posts( array(
            'post_type'      => 'offer',
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
        ) );

        $items = array();
        foreach ( $offers as $offer ) {
            $items[] = (object) array(
                'post'  => $offer,
                'score' => self::piip_calculate_match( $offer->ID, $user_id ),
            );
        }

        usort( $items, function( $a, $b ) {
            return $b->score <=> $a->score;
        } );

        return $items;
    }

    public function check_dependencies() {
        if ( ! is_plugin_active( 'wp-job-manager/wp-job-manager.php' ) || ! is_plugin_active( 'wp-mail-smtp/wp-mail-smtp.php' ) ) {
            add_action( 'admin_notices', array( $this, 'dependency_notice' ) );
            deactivate_plugins( plugin_basename( __FILE__ ) );
        }
    }

    public function dependency_notice() {
        echo '<div class="error"><p>' . esc_html__( 'Le plugin PIIP Matching nécessite WP Job Manager et WP Mail SMTP pour fonctionner.', 'piip' ) . '</p></div>';
    }
}

new PIIP_Matching();

add_shortcode( 'piip_offer_match_list', function( $atts ) {
    $user_id = get_current_user_id();
    if ( ! $user_id ) {
        return '<p>' . esc_html__( 'Connectez-vous pour voir les offres.', 'piip' ) . '</p>';
    }

    $offers = PIIP_Matching::list_offers_by_match( $user_id, 50 );
    if ( empty( $offers ) ) {
        return '<p>' . esc_html__( 'Aucune offre disponible.', 'piip' ) . '</p>';
    }

    ob_start();
    echo '<ul class="piip-match-list">';
    foreach ( $offers as $item ) {
        $offer = $item->post;
        $score = intval( $item->score );
        echo '<li class="piip-match-item">';
        echo '<h3>' . esc_html( get_the_title( $offer ) ) . ' <small>(' . $score . '%)</small></h3>';
        echo '<div>' . wp_trim_words( wp_kses_post( $offer->post_content ), 20 ) . '</div>';
        echo '<button class="piip-apply-offer button" data-offer-id="' . esc_attr( $offer->ID ) . '">' . esc_html__( 'Postuler 1-clic', 'piip' ) . '</button>';
        echo '</li>';
    }
    echo '</ul>';
    return ob_get_clean();
} );
