<?php
/**
 * Plugin Name: PIIP Score d'Employabilité
 * Description: Calcul et affichage du score d'employabilité pour les candidats.
 * Version: 1.0.0
 * Author: PIIP
 * Requires Plugins: advanced-custom-fields-pro
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PIIP_Score {
    public function __construct() {
        add_action( 'init', array( $this, 'init' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'acf/save_post', array( $this, 'recalculate_score_on_update' ), 20 );
        add_shortcode( 'piip_score_dashboard', array( $this, 'score_dashboard_shortcode' ) );
    }

    public function init() {
        // Vérifier dépendances
        if ( ! is_plugin_active( 'advanced-custom-fields-pro/acf.php' ) ) {
            add_action( 'admin_notices', array( $this, 'acf_dependency_notice' ) );
            return;
        }
    }

    public function acf_dependency_notice() {
        echo '<div class="error"><p>' . esc_html__( 'Le plugin PIIP Score nécessite ACF PRO.', 'piip' ) . '</p></div>';
    }

    public function enqueue_scripts() {
        wp_enqueue_script( 'chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '3.9.1', true );
        wp_enqueue_script( 'piip-score-js', plugin_dir_url( __FILE__ ) . 'assets/js/piip-score.js', array( 'jquery', 'chart-js' ), '1.0.0', true );
        wp_enqueue_style( 'piip-score-css', plugin_dir_url( __FILE__ ) . 'assets/css/piip-score.css', array(), '1.0.0' );

        // Localize for history
        $user_id = get_current_user_id();
        $history = $user_id ? $this->get_score_history( $user_id ) : array();
        wp_localize_script( 'piip-score-js', 'piipScoreData', array(
            'history' => $history
        ) );
    }

    public function calcul_score( $user_id ) {
        if ( ! $user_id ) return 0;

        // Récupérer les champs ACF (supposés pour le profil candidat)
        $skills = get_field( 'candidate_skills', 'user_' . $user_id ); // ACF field, array
        $experience_years = get_field( 'experience_years', 'user_' . $user_id ); // number
        $test_scores = get_field( 'test_scores', 'user_' . $user_id ); // array of scores
        $profile_complete = get_field( 'profile_complete', 'user_' . $user_id ); // true/false

        // Pondération
        $score = 0;

        // Compétences : 30% - basé sur nombre de compétences (max 10)
        $skills_count = is_array( $skills ) ? count( $skills ) : 0;
        $score += min( $skills_count / 10, 1 ) * 30;

        // Expérience : 20% - années * 5%, max 20
        $exp_score = min( (int)$experience_years * 5, 20 );
        $score += $exp_score;

        // Tests : 30% - moyenne des scores
        if ( is_array( $test_scores ) && !empty( $test_scores ) ) {
            $avg_test = array_sum( $test_scores ) / count( $test_scores );
            $score += ($avg_test / 100) * 30;
        }

        // Profil complet : 20%
        if ( $profile_complete ) {
            $score += 20;
        }

        return round( max( 0, min( 100, $score ) ) );
    }

    public function recalculate_score_on_update( $post_id ) {
        if ( strpos( $post_id, 'user_' ) === 0 ) {
            $user_id = str_replace( 'user_', '', $post_id );
            $score = $this->calcul_score( $user_id );
            $this->save_score_history( $user_id, $score );
            update_user_meta( $user_id, 'piip_employability_score', $score );
        }
    }

    public function save_score_history( $user_id, $score ) {
        $history = get_user_meta( $user_id, 'piip_score_history', true );
        if ( ! is_array( $history ) ) {
            $history = array();
        }
        $history[] = array(
            'score' => $score,
            'date' => current_time( 'timestamp' )
        );
        // Garder seulement les 50 dernières entrées
        $history = array_slice( $history, -50 );
        update_user_meta( $user_id, 'piip_score_history', $history );
    }

    public function get_score_history( $user_id ) {
        return get_user_meta( $user_id, 'piip_score_history', true ) ?: array();
    }

    public function get_advice( $score ) {
        if ( $score < 40 ) {
            return __( 'Votre score est faible. Concentrez-vous sur l\'amélioration de vos compétences et l\'achèvement de votre profil.', 'piip' );
        } elseif ( $score < 70 ) {
            return __( 'Votre score est moyen. Ajoutez plus d\'expérience et passez des tests pour améliorer.', 'piip' );
        } else {
            return __( 'Excellent score ! Continuez ainsi pour maximiser vos opportunités.', 'piip' );
        }
    }

    public function score_dashboard_shortcode() {
        $user_id = get_current_user_id();
        if ( ! $user_id ) {
            return '<p>' . esc_html__( 'Connectez-vous pour voir votre score.', 'piip' ) . '</p>';
        }

        $score = get_user_meta( $user_id, 'piip_employability_score', true ) ?: 0;
        $history = $this->get_score_history( $user_id );
        $advice = $this->get_advice( $score );

        ob_start();
        ?>
        <div class="piip-score-dashboard">
            <h2><?php esc_html_e( 'Votre Score d\'Employabilité', 'piip' ); ?></h2>
            <div class="score-gauge" data-score="<?php echo esc_attr( $score ); ?>">
                <canvas width="200" height="200"></canvas>
                <div class="score-text"><?php echo esc_html( $score ); ?>/100</div>
            </div>
            <p class="score-advice"><?php echo esc_html( $advice ); ?></p>

            <h3><?php esc_html_e( 'Historique d\'Évolution', 'piip' ); ?></h3>
            <div class="score-history">
                <?php if ( ! empty( $history ) ) : ?>
                    <canvas id="historyChart" width="400" height="200"></canvas>
                <?php else : ?>
                    <p><?php esc_html_e( 'Aucun historique disponible.', 'piip' ); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

new PIIP_Score();