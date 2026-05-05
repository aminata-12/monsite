<?php
/**
 * PIIP Score d'Employabilité - Exemples d'utilisation
 * 
 * Exemples de code pour utiliser le plugin dans votre site WordPress
 */

if (!defined('ABSPATH')) {
    exit;
}

// ========================================
// EXEMPLE 1 : Page Dashboard Candidat
// ========================================

/**
 * Template pour page candidat
 * À ajouter dans votre thème (page-candidat-dashboard.php)
 */
?>
<div class="piip-dashboard">
    
    <h1>Mon Profil d'Employabilité</h1>
    
    <?php if (is_user_logged_in()) {
        $current_user_id = get_current_user_id();
        ?>
        
        <!-- 1. Afficher la jauge principal -->
        <section class="piip-score-main">
            <h2>Mon Score</h2>
            <?php echo do_shortcode('[piip_score_jauge user_id="' . $current_user_id . '" width="400" height="400"]'); ?>
        </section>
        
        <!-- 2. Conseils personnalisés -->
        <section class="piip-conseils-main">
            <h2>Recommandations pour vous</h2>
            <?php echo do_shortcode('[piip_conseils user_id="' . $current_user_id . '"]'); ?>
        </section>
        
        <!-- 3. Historique d'évolution -->
        <section class="piip-history-main">
            <h2>Votre progression</h2>
            <?php echo do_shortcode('[piip_score_history user_id="' . $current_user_id . '" limit="12"]'); ?>
        </section>
        
        <!-- 4. Lien pour modifier le profil -->
        <section class="piip-edit-profile">
            <a href="<?php echo admin_url('profile.php'); ?>" class="btn btn-primary">
                Mettre à jour mon profil
            </a>
        </section>
        
    <?php } else { ?>
        <p>Veuillez vous connecter pour voir votre score d'employabilité.</p>
        <a href="<?php echo wp_login_url(get_permalink()); ?>" class="btn btn-primary">
            Se connecter
        </a>
    <?php } ?>
    
</div>

<?php

// ========================================
// EXEMPLE 2 : Affichage dans un widget
// ========================================

/**
 * Widget de score pour la barre latérale
 * À utiliser dans functions.php du thème
 */

class PIIP_Score_Widget extends WP_Widget {
    
    public function __construct() {
        parent::__construct(
            'piip_score_widget',
            'PIIP - Score d\'Employabilité'
        );
    }
    
    public function widget($args, $instance) {
        if (!is_user_logged_in()) {
            return;
        }
        
        $user_id = get_current_user_id();
        $score = get_user_meta($user_id, '_piip_current_score', true) ?: 0;
        
        echo $args['before_widget'];
        echo $args['before_title'] . 'Mon Score' . $args['after_title'];
        echo do_shortcode('[piip_score_jauge user_id="' . $user_id . '" width="250" height="250"]');
        echo $args['after_widget'];
    }
    
    public function form($instance) {
        echo '<p>Ce widget affiche automatiquement le score de l\'utilisateur connecté.</p>';
    }
}

// Enregistrer le widget
add_action('widgets_init', function() {
    register_widget('PIIP_Score_Widget');
});


// ========================================
// EXEMPLE 3 : Affichage dans les listes
// ========================================

/**
 * Ajouter une colonne de score dans la liste des utilisateurs admin
 */
add_filter('manage_users_columns', function($columns) {
    $columns['piip_score'] = 'Score d\'Employabilité';
    return $columns;
});

add_action('manage_users_custom_column', function($output, $column_name, $user_id) {
    if ($column_name === 'piip_score') {
        $score = get_user_meta($user_id, '_piip_current_score', true);
        $score = $score ?: 'Non calculé';
        $badge_class = '';
        
        if (is_numeric($score)) {
            if ($score >= 80) {
                $badge_class = 'score-excellent';
            } elseif ($score >= 60) {
                $badge_class = 'score-bon';
            } elseif ($score >= 40) {
                $badge_class = 'score-moyen';
            } else {
                $badge_class = 'score-faible';
            }
        }
        
        return '<span class="' . $badge_class . '">' . $score . '/100</span>';
    }
    return $output;
}, 10, 3);


// ========================================
// EXEMPLE 4 : Filtrer les utilisateurs par score
// ========================================

/**
 * Requête personnalisée pour trouver les meilleurs candidats
 */
function piip_get_candidates_by_score($min_score = 60, $limit = 10) {
    global $wpdb;
    
    $results = $wpdb->get_results($wpdb->prepare(
        "SELECT u.ID, u.user_login, um.meta_value as score
         FROM {$wpdb->users} u
         JOIN {$wpdb->usermeta} um ON u.ID = um.user_id
         WHERE um.meta_key = '_piip_current_score'
         AND CAST(um.meta_value AS UNSIGNED) >= %d
         ORDER BY CAST(um.meta_value AS UNSIGNED) DESC
         LIMIT %d",
        $min_score,
        $limit
    ));
    
    return $results;
}

// Utilisation
// $top_candidates = piip_get_candidates_by_score(70, 20);


// ========================================
// EXEMPLE 5 : Créer un rapport PDF
// ========================================

/**
 * Générer un rapport PDF du score
 * (Nécessite wPDF ou mpdf)
 */
function piip_generate_score_report($user_id) {
    $user = get_user_by('ID', $user_id);
    $score = get_user_meta($user_id, '_piip_current_score', true);
    $details = get_user_meta($user_id, '_piip_score_details', true);
    
    $report = array(
        'user' => $user->display_name,
        'email' => $user->user_email,
        'score' => $score,
        'details' => $details,
        'date' => date('d/m/Y'),
        'url' => home_url()
    );
    
    return $report;
}


// ========================================
// EXEMPLE 6 : Envoyer un email au recalcul
// ========================================

/**
 * Notifier l'utilisateur quand son score change
 */
add_action('piip_score_updated', function($user_id, $new_score, $old_score) {
    
    // Si le score a augmenté de plus de 5 points
    if ($new_score - $old_score >= 5) {
        
        $user = get_user_by('ID', $user_id);
        $subject = 'Bravo ! Votre score d\'employabilité a augmenté';
        $message = sprintf(
            'Bonjour %s,<br><br>' .
            'Votre score d\'employabilité est passé de %d à %d points ! 🎉<br><br>' .
            'Consultez votre profil pour voir les détails et continuer à progresser.<br><br>' .
            'Cordialement,<br>L\'équipe PIIP',
            $user->display_name,
            $old_score,
            $new_score
        );
        
        wp_mail($user->user_email, $subject, $message);
        
    }
    
}, 10, 3);


// ========================================
// EXEMPLE 7 : API REST personnalisée
// ========================================

/**
 * Endpoint REST pour récupérer le score
 * GET /wp-json/piip/v1/score/123
 */
add_action('rest_api_init', function() {
    register_rest_route('piip/v1', '/score/(?P<user_id>\d+)', array(
        'methods' => 'GET',
        'callback' => function($request) {
            $user_id = $request['user_id'];
            
            // Vérifier les permissions
            if (get_current_user_id() !== (int)$user_id && !current_user_can('edit_users')) {
                return new WP_Error('access_denied', 'Accès refusé');
            }
            
            $score = get_user_meta($user_id, '_piip_current_score', true);
            $details = get_user_meta($user_id, '_piip_score_details', true);
            
            return array(
                'score' => (int)$score,
                'details' => $details,
                'last_update' => get_user_meta($user_id, '_piip_last_calcul', true)
            );
        }
    ));
});


// ========================================
// EXEMPLE 8 : Affichage personnalisé en HTML
// ========================================

/**
 * Fonction helper pour obtenir le badge de score
 */
function piip_get_score_badge($user_id, $size = 'medium') {
    $score = (int)get_user_meta($user_id, '_piip_current_score', true);
    
    $colors = array(
        'excellent' => array('bg' => '#4caf50', 'text' => 'Excellent'),
        'bon'       => array('bg' => '#21ba45', 'text' => 'Bon'),
        'moyen'     => array('bg' => '#f5a623', 'text' => 'Moyen'),
        'faible'    => array('bg' => '#e74c3c', 'text' => 'Faible')
    );
    
    if ($score >= 80) $level = 'excellent';
    elseif ($score >= 60) $level = 'bon';
    elseif ($score >= 40) $level = 'moyen';
    else $level = 'faible';
    
    $sizes = array(
        'small'  => array('width' => '80px', 'font' => '12px'),
        'medium' => array('width' => '120px', 'font' => '16px'),
        'large'  => array('width' => '150px', 'font' => '20px')
    );
    
    $size_info = $sizes[$size] ?? $sizes['medium'];
    $color_info = $colors[$level];
    
    ob_start(); ?>
    <div style="
        width: <?php echo $size_info['width']; ?>;
        height: <?php echo $size_info['width']; ?>;
        border-radius: 50%;
        background: <?php echo $color_info['bg']; ?>;
        color: white;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: <?php echo $size_info['font']; ?>;
    ">
        <div><?php echo $score; ?></div>
        <small>/100</small>
    </div>
    <?php
    return ob_get_clean();
}

// Utilisation
// echo piip_get_score_badge(123, 'large');


// ========================================
// EXEMPLE 9 : Intégration avec WP User Meta
// ========================================

/**
 * Vous pouvez aussi afficher le score dans les champs de profil
 */
add_filter('user_contactmethods', function($contactmethods) {
    // Ajouter le score comme info optionnel
    return $contactmethods;
});


// ========================================
// EXEMPLE 10 : Hook personnalisé
// ========================================

/**
 * Créer des actions personnalisées après le calcul du score
 */
add_action('piip_after_score_calculated', function($user_id, $score) {
    
    // Vous pouvez ajouter ici :
    // - Logs personnalisés
    // - Webhooks
    // - Notifications Slack
    // - Synchro avec autres systèmes
    
    error_log('Score calculé pour utilisateur ' . $user_id . ': ' . $score);
    
}, 10, 2);

?>
