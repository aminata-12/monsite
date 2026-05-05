<?php
/**
 * Configuration ACF pour PIIP Score d'Employabilité
 * 
 * INSTALLATION:
 * 1. Copiez ce fichier dans le dossier du thème ou du plugin
 * 2. Nécessite ACF PRO activé
 * 3. Exécutez les actions via l'interface WordPress ACF
 */

// Éviter l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Champs ACF requis pour le calcul du score
 * 
 * Tous les champs suivants DOIVENT être créés dans ACF PRO
 * pour que le plugin fonctionne correctement
 */

if (function_exists('acf_add_local_field_group')) {
    
    acf_add_local_field_group(array(
        'key' => 'group_piip_employabilite',
        'title' => 'Profil d\'Employabilité',
        'fields' => array(
            
            // === 1. COMPÉTENCES TECHNIQUES ===
            array(
                'key' => 'field_competences',
                'label' => 'Compétences Techniques',
                'name' => 'competences',
                'type' => 'repeater',
                'instructions' => 'Ajoutez vos compétences principales avec leur niveau',
                'required' => 0,
                'collapsed' => 'field_competence_name',
                'min' => 0,
                'max' => 50,
                'layout' => 'block',
                'button_label' => 'Ajouter une compétence',
                'sub_fields' => array(
                    array(
                        'key' => 'field_competence_name',
                        'label' => 'Compétence',
                        'name' => 'competence',
                        'type' => 'text',
                        'required' => 1,
                    ),
                    array(
                        'key' => 'field_competence_niveau',
                        'label' => 'Niveau (1-5)',
                        'name' => 'niveau',
                        'type' => 'range',
                        'min' => 1,
                        'max' => 5,
                        'step' => 1,
                        'default_value' => 3,
                    ),
                ),
            ),
            
            // === 2. EXPÉRIENCE PROFESSIONNELLE ===
            array(
                'key' => 'field_experience',
                'label' => 'Expérience Professionnelle',
                'name' => 'experience',
                'type' => 'repeater',
                'instructions' => 'Listez vos expériences professionnelles',
                'collapsed' => 'field_exp_titre',
                'min' => 0,
                'max' => 20,
                'layout' => 'block',
                'button_label' => 'Ajouter une expérience',
                'sub_fields' => array(
                    array(
                        'key' => 'field_exp_titre',
                        'label' => 'Titre du poste',
                        'name' => 'titre',
                        'type' => 'text',
                        'required' => 1,
                    ),
                    array(
                        'key' => 'field_exp_entreprise',
                        'label' => 'Entreprise',
                        'name' => 'entreprise',
                        'type' => 'text',
                        'required' => 0,
                    ),
                    array(
                        'key' => 'field_exp_date_debut',
                        'label' => 'Date de début',
                        'name' => 'date_debut',
                        'type' => 'date_picker',
                        'required' => 1,
                        'display_format' => 'd/m/Y',
                        'return_format' => 'Y-m-d',
                    ),
                    array(
                        'key' => 'field_exp_date_fin',
                        'label' => 'Date de fin (laisser vide si en cours)',
                        'name' => 'date_fin',
                        'type' => 'date_picker',
                        'required' => 0,
                        'display_format' => 'd/m/Y',
                        'return_format' => 'Y-m-d',
                    ),
                    array(
                        'key' => 'field_exp_niveau',
                        'label' => 'Niveau (pour la pondération)',
                        'name' => 'niveau',
                        'type' => 'select',
                        'choices' => array(
                            'junior' => 'Junior',
                            'confirme' => 'Confirmé',
                            'senior' => 'Sénior'
                        ),
                    ),
                    array(
                        'key' => 'field_exp_description',
                        'label' => 'Description',
                        'name' => 'description',
                        'type' => 'textarea',
                        'required' => 0,
                    ),
                ),
            ),
            
            // === 3. FORMATIONS ===
            array(
                'key' => 'field_formations',
                'label' => 'Formations et Diplômes',
                'name' => 'formations',
                'type' => 'repeater',
                'instructions' => 'Listez vos formations académiques',
                'collapsed' => 'field_formation_titre',
                'min' => 0,
                'max' => 20,
                'layout' => 'block',
                'button_label' => 'Ajouter une formation',
                'sub_fields' => array(
                    array(
                        'key' => 'field_formation_titre',
                        'label' => 'Intitulé de la formation',
                        'name' => 'titre',
                        'type' => 'text',
                        'required' => 1,
                    ),
                    array(
                        'key' => 'field_formation_niveau',
                        'label' => 'Niveau d\'étude',
                        'name' => 'niveau',
                        'type' => 'select',
                        'choices' => array(
                            'bac' => 'Baccalauréat',
                            'bac+2' => 'BAC+2 (BTS, DUT)',
                            'bac+3' => 'BAC+3 (Licence)',
                            'bac+5' => 'BAC+5 (Master)',
                            'doctorat' => 'Doctorat'
                        ),
                        'required' => 1,
                    ),
                    array(
                        'key' => 'field_formation_etablissement',
                        'label' => 'Établissement',
                        'name' => 'etablissement',
                        'type' => 'text',
                        'required' => 0,
                    ),
                    array(
                        'key' => 'field_formation_annee',
                        'label' => 'Année d\'obtention',
                        'name' => 'annee',
                        'type' => 'number',
                        'required' => 0,
                    ),
                ),
            ),
            
            // === 4. TESTS & CERTIFICATIONS ===
            array(
                'key' => 'field_tests',
                'label' => 'Tests et Certifications',
                'name' => 'tests_certifications',
                'type' => 'repeater',
                'instructions' => 'Ajoutez vos certifications et résultats de tests',
                'collapsed' => 'field_test_nom',
                'min' => 0,
                'max' => 30,
                'layout' => 'block',
                'button_label' => 'Ajouter une certification',
                'sub_fields' => array(
                    array(
                        'key' => 'field_test_nom',
                        'label' => 'Nom du test/certification',
                        'name' => 'nom',
                        'type' => 'text',
                        'required' => 1,
                    ),
                    array(
                        'key' => 'field_test_resultat',
                        'label' => 'Résultat (%)',
                        'name' => 'resultat',
                        'type' => 'range',
                        'min' => 0,
                        'max' => 100,
                        'step' => 1,
                        'default_value' => 75,
                    ),
                    array(
                        'key' => 'field_test_poids',
                        'label' => 'Poids dans le calcul',
                        'name' => 'poids',
                        'type' => 'number',
                        'default_value' => 10,
                        'instructions' => 'Certifications plus importantes = poids plus élevé',
                    ),
                    array(
                        'key' => 'field_test_date',
                        'label' => 'Date d\'obtention',
                        'name' => 'date',
                        'type' => 'date_picker',
                        'required' => 0,
                        'display_format' => 'd/m/Y',
                        'return_format' => 'Y-m-d',
                    ),
                    array(
                        'key' => 'field_test_url',
                        'label' => 'Lien vers le certificat',
                        'name' => 'url',
                        'type' => 'url',
                        'required' => 0,
                    ),
                ),
            ),
            
            // === 5. LANGUES ===
            array(
                'key' => 'field_langues',
                'label' => 'Langues',
                'name' => 'langues',
                'type' => 'repeater',
                'instructions' => 'Listez les langues que vous maîtrisez',
                'collapsed' => 'field_langue_nom',
                'min' => 0,
                'max' => 10,
                'layout' => 'block',
                'button_label' => 'Ajouter une langue',
                'sub_fields' => array(
                    array(
                        'key' => 'field_langue_nom',
                        'label' => 'Langue',
                        'name' => 'langue',
                        'type' => 'select',
                        'choices' => array(
                            'francais' => 'Français',
                            'anglais' => 'Anglais',
                            'allemand' => 'Allemand',
                            'espagnol' => 'Espagnol',
                            'italien' => 'Italien',
                            'portugais' => 'Portugais',
                            'chinois' => 'Chinois',
                            'japonnais' => 'Japonais',
                            'autre' => 'Autre'
                        ),
                        'required' => 1,
                    ),
                    array(
                        'key' => 'field_langue_niveau',
                        'label' => 'Niveau',
                        'name' => 'niveau',
                        'type' => 'select',
                        'choices' => array(
                            'debutant' => 'Débutant',
                            'intermediaire' => 'Intermédiaire',
                            'courant' => 'Courant',
                            'bilingue' => 'Bilingue'
                        ),
                        'required' => 1,
                    ),
                ),
            ),
            
            // === 6. PROJETS ===
            array(
                'key' => 'field_projets',
                'label' => 'Projets Réalisés',
                'name' => 'projets',
                'type' => 'repeater',
                'instructions' => 'Décrivez vos projets marquants',
                'collapsed' => 'field_projet_titre',
                'min' => 0,
                'max' => 30,
                'layout' => 'block',
                'button_label' => 'Ajouter un projet',
                'sub_fields' => array(
                    array(
                        'key' => 'field_projet_titre',
                        'label' => 'Titre du projet',
                        'name' => 'titre',
                        'type' => 'text',
                        'required' => 1,
                    ),
                    array(
                        'key' => 'field_projet_description',
                        'label' => 'Description',
                        'name' => 'description',
                        'type' => 'textarea',
                    ),
                    array(
                        'key' => 'field_projet_complexite',
                        'label' => 'Complexité (1-10)',
                        'name' => 'complexite',
                        'type' => 'range',
                        'min' => 1,
                        'max' => 10,
                        'step' => 1,
                        'default_value' => 5,
                    ),
                    array(
                        'key' => 'field_projet_technologies',
                        'label' => 'Technologies utilisées',
                        'name' => 'technologies',
                        'type' => 'checkbox',
                        'choices' => array(
                            'php' => 'PHP',
                            'javascript' => 'JavaScript',
                            'python' => 'Python',
                            'java' => 'Java',
                            'react' => 'React',
                            'vue' => 'Vue.js',
                            'nodejs' => 'Node.js',
                            'wordpress' => 'WordPress',
                            'mysql' => 'MySQL',
                            'mongodb' => 'MongoDB',
                            'docker' => 'Docker',
                            'aws' => 'AWS',
                            'autre' => 'Autre'
                        ),
                    ),
                    array(
                        'key' => 'field_projet_url',
                        'label' => 'Lien du projet',
                        'name' => 'url',
                        'type' => 'url',
                        'required' => 0,
                    ),
                    array(
                        'key' => 'field_projet_github',
                        'label' => 'Lien GitHub',
                        'name' => 'github',
                        'type' => 'url',
                        'required' => 0,
                    ),
                ),
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'user_form',
                    'operator' => '==',
                    'value' => 'all' // S'applique à tous les utilisateurs
                )
            )
        ),
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => 'Champs pour calculer le score d\'employabilité',
    ));
    
}

?>
