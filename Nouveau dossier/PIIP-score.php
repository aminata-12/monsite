<?php
/**
 * Plugin Name: PIIP Score d'Employabilité
 * Description: Calcule et affiche un score d'employabilité avec jauge visuelle et historique
 * Version: 1.0
 * Author: Membre 4
 * Requires: ACF PRO
 */

// Empêcher l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

class PIIP_Score_Employabilite {
    
    private $table_history;
    
    public function __construct() {
        global $wpdb;
        $this->table_history = $wpdb->prefix . 'piip_score_history';
        
        // Hooks d'initialisation
        register_activation_hook(__FILE__, array($this, 'create_history_table'));
        add_action('init', array($this, 'init'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        
        // Hooks de mise à jour
        add_action('acf/save_post', array($this, 'on_profile_update'), 20);
        add_action('profile_update', array($this, 'on_user_update'), 10, 2);
        
        // Shortcodes pour l'affichage
        add_shortcode('piip_score_jauge', array($this, 'render_score_jauge'));
        add_shortcode('piip_score_history', array($this, 'render_score_history'));
        add_shortcode('piip_conseils', array($this, 'render_conseils'));
        
        // Ajax pour mise à jour manuelle
        add_action('wp_ajax_recalc_score', array($this, 'ajax_recalc_score'));
        add_action('wp_ajax_nopriv_recalc_score', array($this, 'ajax_recalc_score'));
    }
    
    /**
     * Création de la table d'historique
     */
    public function create_history_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table_history} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            score int(3) NOT NULL,
            score_details longtext,
            date_calcul datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY date_calcul (date_calcul)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Initialisation
     */
    public function init() {
        // Enregistrement des endpoints API si nécessaire
    }
    
    /**
     * Chargement des scripts
     */
    public function enqueue_scripts() {
        // Chart.js pour la jauge
        wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js', array(), '4.4.0', true);
        
        // Scripts personnalisés
        wp_enqueue_script('piip-score-js', plugin_dir_url(__FILE__) . 'assets/piip-score.js', array('jquery', 'chart-js'), '1.0', true);
        wp_localize_script('piip-score-js', 'piip_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('piip_score_nonce')
        ));
        
        // Styles
        wp_enqueue_style('piip-score-css', plugin_dir_url(__FILE__) . 'assets/piip-score.css', array(), '1.0');
    }
    
    /**
     * Algorithme principal de calcul du score
     */
    public function calcul_score($user_id) {
        if (!$user_id) {
            return 0;
        }
        
        $user = get_user_by('ID', $user_id);
        if (!$user) {
            return 0;
        }
        
        // Récupération des données via ACF
        $competences = get_field('competences', 'user_' . $user_id) ?: array();
        $experience = get_field('experience', 'user_' . $user_id) ?: array();
        $tests = get_field('tests_certifications', 'user_' . $user_id) ?: array();
        $formations = get_field('formations', 'user_' . $user_id) ?: array();
        $langues = get_field('langues', 'user_' . $user_id) ?: array();
        $projets = get_field('projets', 'user_' . $user_id) ?: array();
        
        // PONDÉRATION DES CRITÈRES (total 100 points)
        $weights = array(
            'competences_techniques' => 25,
            'experience' => 30,
            'formations' => 15,
            'tests_certifications' => 15,
            'langues' => 10,
            'projets' => 5
        );
        
        $scores = array();
        $details = array();
        
        // 1. Évaluation des compétences techniques
        $score_competences = $this->evaluate_competences($competences);
        $scores['competences_techniques'] = $score_competences * $weights['competences_techniques'] / 100;
        $details['competences_techniques'] = array(
            'raw' => $score_competences,
            'weighted' => $scores['competences_techniques']
        );
        
        // 2. Évaluation de l'expérience
        $score_experience = $this->evaluate_experience($experience);
        $scores['experience'] = $score_experience * $weights['experience'] / 100;
        $details['experience'] = array(
            'raw' => $score_experience,
            'weighted' => $scores['experience']
        );
        
        // 3. Évaluation des formations
        $score_formations = $this->evaluate_formations($formations);
        $scores['formations'] = $score_formations * $weights['formations'] / 100;
        $details['formations'] = array(
            'raw' => $score_formations,
            'weighted' => $scores['formations']
        );
        
        // 4. Évaluation des tests/certifications
        $score_tests = $this->evaluate_tests($tests);
        $scores['tests_certifications'] = $score_tests * $weights['tests_certifications'] / 100;
        $details['tests_certifications'] = array(
            'raw' => $score_tests,
            'weighted' => $scores['tests_certifications']
        );
        
        // 5. Évaluation des langues
        $score_langues = $this->evaluate_langues($langues);
        $scores['langues'] = $score_langues * $weights['langues'] / 100;
        $details['langues'] = array(
            'raw' => $score_langues,
            'weighted' => $scores['langues']
        );
        
        // 6. Évaluation des projets
        $score_projets = $this->evaluate_projets($projets);
        $scores['projets'] = $score_projets * $weights['projets'] / 100;
        $details['projets'] = array(
            'raw' => $score_projets,
            'weighted' => $scores['projets']
        );
        
        // Calcul du score final (arrondi à l'entier)
        $score_final = round(array_sum($scores));
        
        // Sauvegarde du score
        update_user_meta($user_id, '_piip_current_score', $score_final);
        update_user_meta($user_id, '_piip_score_details', $details);
        update_user_meta($user_id, '_piip_last_calcul', current_time('mysql'));
        
        // Historisation
        $this->save_score_history($user_id, $score_final, $details);
        
        return $score_final;
    }
    
    /**
     * Évaluation des compétences
     */
    private function evaluate_competences($competences) {
        if (empty($competences)) return 0;
        
        $total = 0;
        $count = 0;
        
        foreach ($competences as $competence) {
            $niveau = isset($competence['niveau']) ? intval($competence['niveau']) : 0;
            $total += $niveau;
            $count++;
        }
        
        return $count > 0 ? min(100, $total / $count * 20) : 0; // Sur 100
    }
    
    /**
     * Évaluation de l'expérience
     */
    private function evaluate_experience($experiences) {
        if (empty($experiences)) return 0;
        
        $total_annees = 0;
        $pertinence = 0;
        
        foreach ($experiences as $exp) {
            $date_debut = strtotime($exp['date_debut']);
            $date_fin = isset($exp['date_fin']) ? strtotime($exp['date_fin']) : current_time('timestamp');
            $duree = ceil(($date_fin - $date_debut) / (365 * 24 * 3600)); // Années
            
            $total_annees += $duree;
            
            // Bonus pour expérience pertinente (si niveau sénior)
            if (isset($exp['niveau']) && $exp['niveau'] == 'senior') {
                $pertinence += $duree * 1.5;
            } else {
                $pertinence += $duree;
            }
        }
        
        // Calcul du score (max 100)
        if ($total_annees >= 10) {
            return 100;
        } elseif ($total_annees >= 5) {
            return 70 + ($total_annees - 5) * 6;
        } elseif ($total_annees >= 2) {
            return 50 + ($total_annees - 2) * 6.67;
        } elseif ($total_annees > 0) {
            return 25 + $total_annees * 12.5;
        }
        
        return 0;
    }
    
    /**
     * Évaluation des formations
     */
    private function evaluate_formations($formations) {
        if (empty($formations)) return 20; // Score minimum
        
        $scores_niveau = array(
            'bac' => 30,
            'bac+2' => 50,
            'bac+3' => 70,
            'bac+5' => 90,
            'doctorat' => 100
        );
        
        $max_score = 0;
        
        foreach ($formations as $formation) {
            $niveau = isset($formation['niveau']) ? $formation['niveau'] : '';
            if (isset($scores_niveau[$niveau]) && $scores_niveau[$niveau] > $max_score) {
                $max_score = $scores_niveau[$niveau];
            }
        }
        
        return $max_score > 0 ? $max_score : 20;
    }
    
    /**
     * Évaluation des tests/certifications
     */
    private function evaluate_tests($tests) {
        if (empty($tests)) return 0;
        
        $total = 0;
        $poids_total = 0;
        
        foreach ($tests as $test) {
            $poids = isset($test['poids']) ? intval($test['poids']) : 10;
            $resultat = isset($test['resultat']) ? intval($test['resultat']) : 0;
            
            $total += ($resultat * $poids);
            $poids_total += $poids;
        }
        
        return $poids_total > 0 ? min(100, $total / $poids_total) : 0;
    }
    
    /**
     * Évaluation des langues
     */
    private function evaluate_langues($langues) {
        if (empty($langues)) return 0;
        
        $scores_niveau = array(
            'debutant' => 25,
            'intermediaire' => 50,
            'courant' => 75,
            'bilingue' => 100
        );
        
        $total = 0;
        $count = 0;
        
        foreach ($langues as $langue) {
            $niveau = isset($langue['niveau']) ? $langue['niveau'] : '';
            if (isset($scores_niveau[$niveau])) {
                $total += $scores_niveau[$niveau];
                $count++;
            }
        }
        
        // Bonus pour plusieurs langues
        if ($count > 1) {
            $total += ($count - 1) * 10;
        }
        
        return $count > 0 ? min(100, $total / $count) : 0;
    }
    
    /**
     * Évaluation des projets
     */
    private function evaluate_projets($projets) {
        if (empty($projets)) return 0;
        
        $total = 0;
        $count = count($projets);
        
        foreach ($projets as $projet) {
            // Évaluation basée sur la complexité et les technologies utilisées
            $complexite = isset($projet['complexite']) ? intval($projet['complexite']) : 1;
            $technologies = isset($projet['technologies']) ? count($projet['technologies']) : 0;
            
            $score_projet = min(100, ($complexite * 20) + ($technologies * 10));
            $total += $score_projet;
        }
        
        return $count > 0 ? min(100, $total / $count) : 0;
    }
    
    /**
     * Sauvegarde dans l'historique
     */
    private function save_score_history($user_id, $score, $details) {
        global $wpdb;
        
        $wpdb->insert(
            $this->table_history,
            array(
                'user_id' => $user_id,
                'score' => $score,
                'score_details' => json_encode($details),
                'date_calcul' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s')
        );
        
        // Nettoyage : garder seulement les 50 derniers enregistrements
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$this->table_history} 
             WHERE user_id = %d 
             AND id NOT IN (
                 SELECT id FROM (
                     SELECT id FROM {$this->table_history} 
                     WHERE user_id = %d 
                     ORDER BY date_calcul DESC 
                     LIMIT 50
                 ) AS tmp
             )",
            $user_id,
            $user_id
        ));
    }
    
    /**
     * Hook de mise à jour du profil
     */
    public function on_profile_update($post_id) {
        if (strpos($post_id, 'user_') !== 0) {
            return;
        }
        
        $user_id = intval(str_replace('user_', '', $post_id));
        $this->calcul_score($user_id);
    }
    
    /**
     * Hook de mise à jour utilisateur
     */
    public function on_user_update($user_id, $old_user_data) {
        $this->calcul_score($user_id);
    }
    
    /**
     * Shortcode pour la jauge de score
     */
    public function render_score_jauge($atts) {
        $atts = shortcode_atts(array(
            'user_id' => get_current_user_id(),
            'width' => '300',
            'height' => '300'
        ), $atts);
        
        if (!$atts['user_id']) {
            return '<p>Veuillez vous connecter pour voir votre score.</p>';
        }
        
        $score = get_user_meta($atts['user_id'], '_piip_current_score', true);
        if ($score === '') {
            $score = $this->calcul_score($atts['user_id']);
        }
        
        $details = get_user_meta($atts['user_id'], '_piip_score_details', true);
        $last_calcul = get_user_meta($atts['user_id'], '_piip_last_calcul', true);
        
        ob_start();
        ?>
        <div class="piip-score-container" data-user-id="<?php echo esc_attr($atts['user_id']); ?>">
            <div class="piip-score-jauge">
                <canvas id="jauge-score-<?php echo esc_attr($atts['user_id']); ?>" 
                        width="<?php echo esc_attr($atts['width']); ?>" 
                        height="<?php echo esc_attr($atts['height']); ?>"
                        data-score="<?php echo esc_attr($score); ?>"></canvas>
                <div class="piip-score-value">
                    <span class="score-number"><?php echo esc_html($score); ?></span>
                    <span class="score-max">/100</span>
                </div>
            </div>
            
            <?php if ($last_calcul): ?>
            <p class="piip-score-date">Dernier calcul : <?php echo date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($last_calcul)); ?></p>
            <?php endif; ?>
            
            <?php if (current_user_can('edit_users') || get_current_user_id() == $atts['user_id']): ?>
            <button class="piip-recalc-btn" data-user-id="<?php echo esc_attr($atts['user_id']); ?>">
                Recalculer le score
            </button>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Shortcode pour l'historique
     */
    public function render_score_history($atts) {
        global $wpdb;
        
        $atts = shortcode_atts(array(
            'user_id' => get_current_user_id(),
            'limit' => 10
        ), $atts);
        
        if (!$atts['user_id']) {
            return '<p>Veuillez vous connecter pour voir votre historique.</p>';
        }
        
        $history = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$this->table_history} 
             WHERE user_id = %d 
             ORDER BY date_calcul DESC 
             LIMIT %d",
            $atts['user_id'],
            $atts['limit']
        ));
        
        if (empty($history)) {
            return '<p>Aucun historique disponible.</p>';
        }
        
        ob_start();
        ?>
        <div class="piip-history-container">
            <h3>Historique d'évolution du score</h3>
            
            <canvas id="history-chart-<?php echo esc_attr($atts['user_id']); ?>" 
                    width="400" height="200"
                    data-history='<?php echo json_encode($history); ?>'></canvas>
            
            <table class="piip-history-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Score</th>
                        <th>Détails</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $entry): ?>
                    <tr>
                        <td><?php echo date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($entry->date_calcul)); ?></td>
                        <td><strong><?php echo esc_html($entry->score); ?>/100</strong></td>
                        <td>
                            <?php if ($entry->score_details): ?>
                            <button class="view-details" data-details='<?php echo esc_attr($entry->score_details); ?>'>
                                Voir le détail
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Shortcode pour les conseils personnalisés
     */
    public function render_conseils($atts) {
        $atts = shortcode_atts(array(
            'user_id' => get_current_user_id()
        ), $atts);
        
        if (!$atts['user_id']) {
            return '<p>Veuillez vous connecter pour voir vos conseils.</p>';
        }
        
        $score = get_user_meta($atts['user_id'], '_piip_current_score', true);
        if ($score === '') {
            $score = $this->calcul_score($atts['user_id']);
        }
        
        $details = get_user_meta($atts['user_id'], '_piip_score_details', true);
        
        // Conseils basés sur le niveau de score
        $conseils = array();
        
        if ($score < 30) {
            $conseils[] = array(
                'titre' => '🚀 Démarrage - Priorités immédiates',
                'contenu' => array(
                    'Complétez votre profil avec toutes vos informations',
                    'Ajoutez au moins 3 compétences clés',
                    'Créez un projet personnel pour démontrer vos compétences',
                    'Commencez une certification en ligne gratuite'
                )
            );
        } elseif ($score < 50) {
            $conseils[] = array(
                'titre' => '📈 En progression - Consolidation',
                'contenu' => array(
                    'Développez vos compétences techniques avec des projets concrets',
                    'Obtenez une première certification reconnue',
                    'Améliorez votre niveau en anglais technique',
                    'Documentez vos expériences professionnelles en détail'
                )
            );
        } elseif ($score < 70) {
            $conseils[] = array(
                'titre' => '🌟 Bon niveau - Optimisation',
                'contenu' => array(
                    'Visez des certifications avancées dans votre domaine',
                    'Contribuez à des projets open source',
                    'Développez votre réseau professionnel',
                    'Préparez des études de cas de vos réalisations'
                )
            );
        } else {
            $conseils[] = array(
                'titre' => '🏆 Excellent - Excellence',
                'contenu' => array(
                    'Mentorez d\'autres développeurs',
                    'Publiez des articles techniques',
                    'Obtenez des certifications expertes',
                    'Devenez contributeur à des projets majeurs'
                )
            );
        }
        
        // Conseils spécifiques basés sur les détails du score
        if (is_array($details)) {
            if (isset($details['competences_techniques']['weighted']) && $details['competences_techniques']['weighted'] < 10) {
                $conseils[] = array(
                    'titre' => '🎯 Compétences techniques faibles',
                    'contenu' => array(
                        'Complétez votre liste de compétences',
                        'Évaluez honnêtement votre niveau dans chaque domaine',
                        'Suivez des formations ciblées en technos demandées'
                    )
                );
            }
            
            if (isset($details['experience']['weighted']) && $details['experience']['weighted'] < 15) {
                $conseils[] = array(
                    'titre' => '💼 Manque d\'expérience ?',
                    'contenu' => array(
                        'Commencez par un stage ou une alternance',
                        'Créez des projets personnels complets',
                        'Documentez vos contributions et responsabilités'
                    )
                );
            }
            
            if (isset($details['langues']['weighted']) && $details['langues']['weighted'] < 5) {
                $conseils[] = array(
                    'titre' => '🌐 Langues insuffisantes',
                    'contenu' => array(
                        'Apprenez l\'anglais technique (priorité absolue)',
                        'Lisez la documentation en anglais',
                        'Visez au minimum un niveau intermédiaire'
                    )
                );
            }
        }
        
        ob_start();
        ?>
        <div class="piip-conseils-container">
            <h3>Vos conseils personnalisés</h3>
            <div class="piip-conseils-list">
                <?php foreach ($conseils as $conseil): ?>
                <div class="piip-conseil-card" data-score="<?php echo esc_attr($score); ?>">
                    <h4><?php echo esc_html($conseil['titre']); ?></h4>
                    <ul>
                        <?php foreach ($conseil['contenu'] as $point): ?>
                        <li><?php echo esc_html($point); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Handler AJAX pour recalculation du score
     */
    public function ajax_recalc_score() {
        check_ajax_referer('piip_score_nonce', 'nonce');
        
        $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : get_current_user_id();
        
        // Vérification des permissions
        if (!current_user_can('edit_users') && get_current_user_id() !== $user_id) {
            wp_send_json_error('Permissions insuffisantes');
        }
        
        $score = $this->calcul_score($user_id);
        $details = get_user_meta($user_id, '_piip_score_details', true);
        
        wp_send_json_success(array(
            'score' => $score,
            'details' => $details
        ));
    }
}

// Instanciation
if (is_admin() || !is_admin()) {
    new PIIP_Score_Employabilite();
}

// Pour utiliser le plugin : 
// Dans votre thème ou shortcode : 
// [piip_score_jauge user_id="123" width="300" height="300"]
// [piip_score_history user_id="123" limit="12"]
// [piip_conseils user_id="123"]

?>