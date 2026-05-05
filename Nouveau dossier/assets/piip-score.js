/**
 * PIIP Score d'Employabilité - JavaScript
 */

(function($) {
    'use strict';
    
    // Initialisation au chargement DOM
    $(document).ready(function() {
        // Initialiser les jauges de score
        piipInitializeGauges();
        
        // Initialiser les graphiques d'historique
        piipInitializeHistoryCharts();
        
        // Événements des boutons
        $(document).on('click', '.piip-recalc-btn', piipRecalculateScore);
        $(document).on('click', '.view-details', piipShowDetails);
        $(document).on('click', '.piip-details-modal .close', piipCloseDetails);
        $(document).on('click', '.piip-details-modal', function(e) {
            if ($(e.target).hasClass('piip-details-modal')) {
                piipCloseDetails();
            }
        });
    });
    
    /**
     * Initialiser les jauges de score avec Chart.js
     */
    function piipInitializeGauges() {
        $('[id^="jauge-score-"]').each(function() {
            const $canvas = $(this);
            const score = parseInt($canvas.data('score')) || 0;
            const userId = $canvas.closest('.piip-score-container').data('user-id');
            
            if (typeof Chart !== 'undefined') {
                new Chart(this, {
                    type: 'doughnut',
                    data: {
                        datasets: [
                            {
                                data: [score, 100 - score],
                                backgroundColor: [
                                    piipGetScoreColor(score),
                                    '#e0e0e0'
                                ],
                                borderColor: ['#fff', '#fff'],
                                borderWidth: 3
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        cutout: '70%',
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                enabled: true,
                                callbacks: {
                                    label: function(context) {
                                        if (context.dataIndex === 0) {
                                            return 'Score: ' + score + '/100';
                                        }
                                        return 'Reste: ' + (100 - score) + '/100';
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });
    }
    
    /**
     * Initialiser les graphiques d'historique
     */
    function piipInitializeHistoryCharts() {
        $('[id^="history-chart-"]').each(function() {
            const $canvas = $(this);
            const historyData = $canvas.data('history');
            
            if (!historyData || !Array.isArray(historyData) || historyData.length === 0) {
                return;
            }
            
            // Préparer les données
            const scores = historyData.map(entry => entry.score).reverse();
            const dates = historyData.map(entry => piipFormatDate(entry.date_calcul)).reverse();
            
            if (typeof Chart !== 'undefined') {
                new Chart(this, {
                    type: 'line',
                    data: {
                        labels: dates,
                        datasets: [{
                            label: 'Évolution du score',
                            data: scores,
                            borderColor: '#667eea',
                            backgroundColor: 'rgba(102, 126, 234, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 5,
                            pointBackgroundColor: '#667eea',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointHoverRadius: 7
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                labels: {
                                    color: '#333',
                                    font: { size: 13, weight: '500' }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                ticks: {
                                    color: '#666',
                                    font: { size: 12 }
                                },
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.05)'
                                }
                            },
                            x: {
                                ticks: {
                                    color: '#666',
                                    font: { size: 11 }
                                },
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }
        });
    }
    
    /**
     * Recalculer le score
     */
    function piipRecalculateScore(e) {
        e.preventDefault();
        
        const $btn = $(this);
        const userId = $btn.data('user-id');
        const nonce = piip_ajax.nonce;
        
        // Désactiver le bouton
        $btn.addClass('loading').prop('disabled', true);
        const originalText = $btn.text();
        $btn.text('Calcul en cours...');
        
        $.ajax({
            type: 'POST',
            url: piip_ajax.ajax_url,
            data: {
                action: 'recalc_score',
                user_id: userId,
                nonce: nonce
            },
            success: function(response) {
                if (response.success) {
                    const newScore = response.data.score;
                    
                    // Mettre à jour le DOM
                    const $container = $btn.closest('.piip-score-container');
                    $container.find('.score-number').text(newScore);
                    
                    // Réinitialiser les jauges
                    $container.find('[id^="jauge-score-"]').each(function() {
                        $(this).data('score', newScore);
                    });
                    
                    // Recréer le graphique
                    piipInitializeGauges();
                    
                    // Afficher un message de succès
                    piipShowNotification('Score calculé avec succès !', 'success');
                } else {
                    piipShowNotification('Erreur lors du calcul du score.', 'error');
                }
            },
            error: function() {
                piipShowNotification('Erreur de communication avec le serveur.', 'error');
            },
            complete: function() {
                // Réactiver le bouton
                $btn.removeClass('loading').prop('disabled', false).text(originalText);
            }
        });
    }
    
    /**
     * Afficher les détails du score
     */
    function piipShowDetails(e) {
        e.preventDefault();
        
        const $btn = $(this);
        const detailsJson = $btn.data('details');
        
        if (!detailsJson) {
            return;
        }
        
        let details;
        if (typeof detailsJson === 'string') {
            try {
                details = JSON.parse(detailsJson);
            } catch (e) {
                console.error('Erreur parsing JSON:', e);
                return;
            }
        } else {
            details = detailsJson;
        }
        
        // Créer le modal
        const modal = piipCreateDetailsModal(details);
        $('body').append(modal);
    }
    
    /**
     * Créer le modal de détails
     */
    function piipCreateDetailsModal(details) {
        const html = `
            <div class="piip-details-modal active">
                <div class="piip-details-content">
                    <span class="close">&times;</span>
                    <h4>Détails du score</h4>
                    <div class="piip-details-body">
                        ${piipRenderDetailsContent(details)}
                    </div>
                </div>
            </div>
        `;
        return $(html);
    }
    
    /**
     * Rendre le contenu des détails
     */
    function piipRenderDetailsContent(details) {
        let html = '';
        
        const categoryLabels = {
            'competences_techniques': 'Compétences techniques',
            'experience': 'Expérience',
            'formations': 'Formations',
            'tests_certifications': 'Tests/Certifications',
            'langues': 'Langues',
            'projets': 'Projets'
        };
        
        for (const [key, value] of Object.entries(details)) {
            const label = categoryLabels[key] || key;
            const raw = value.raw ? parseFloat(value.raw).toFixed(1) : 'N/A';
            const weighted = value.weighted ? parseFloat(value.weighted).toFixed(1) : 'N/A';
            
            html += `
                <div class="piip-detail-item">
                    <span class="piip-detail-label">${label}</span>
                    <div>
                        <span class="piip-detail-value">${raw} pts (pondéré: ${weighted})</span>
                    </div>
                </div>
            `;
        }
        
        return html;
    }
    
    /**
     * Fermer le modal
     */
    function piipCloseDetails() {
        $('.piip-details-modal').remove();
    }
    
    /**
     * Obtenir la couleur en fonction du score
     */
    function piipGetScoreColor(score) {
        if (score >= 80) {
            return '#4caf50'; // Vert - Excellent
        } else if (score >= 60) {
            return '#21ba45'; // Vert clair - Bon
        } else if (score >= 40) {
            return '#f5a623'; // Orange - Moyen
        } else {
            return '#e74c3c'; // Rouge - Faible
        }
    }
    
    /**
     * Formater la date
     */
    function piipFormatDate(dateString) {
        const date = new Date(dateString);
        const options = { day: '2-digit', month: '2-digit', year: 'numeric' };
        return date.toLocaleDateString('fr-FR', options);
    }
    
    /**
     * Afficher une notification
     */
    function piipShowNotification(message, type) {
        const classes = 'piip-notification piip-notification-' + type;
        const html = '<div class="' + classes + '">' + message + '</div>';
        const $notification = $(html);
        
        $('body').append($notification);
        
        // Animation d'apparition
        setTimeout(function() {
            $notification.fadeOut(500, function() {
                $(this).remove();
            });
        }, 3000);
    }
    
})(jQuery);
