# PIIP Score d'Employabilité - Documentation Complète

## 📋 Vue d'ensemble

Le **M3 Score d'Employabilité** est un système complet de calcul et d'affichage du score d'employabilité sur votre site WordPress. Il permet aux candidats de visualiser leur profil sous forme d'un score synthétique (0-100) avec historique et conseils personnalisés.

### Fonctionnalités principales
- ✅ Algorithme de calcul automatisé (compétences, expérience, formations, tests, langues, projets)
- ✅ Jauge visuelle avec Chart.js
- ✅ Recalcul automatique et manuel
- ✅ Historique d'évolution du score (base de données)
- ✅ Conseils personnalisés par niveau de score
- ✅ Dashboard pour les candidats
- ✅ Intégration ACF PRO pour les données

---

## 🚀 Installation

### Prérequis
1. WordPress 5.0+
2. **ACF PRO** (obligatoire)
3. jQuery (inclus dans WordPress)
4. PHP 7.2+

### Étapes d'installation

#### 1. **Copier les fichiers du plugin**
```
Copier le dossier complet dans : /wp-content/plugins/piip-score/
Ou dans votre thème enfant : /wp-content/themes/votre-theme/plugins/
```

#### 2. **Activer le plugin WordPress**
- Allez dans `WordPress admin > Extensions`
- Cherchez "PIIP Score d'Employabilité"
- Activez-le

#### 3. **Importer la configuration ACF**
Deux options :

**Option A : Via fichier JSON (recommandé)**
- Allez dans `ACF > Tools > Import Field Groups`
- Téléchargez le fichier `acf-fields-export.json`
- Validez l'import

**Option B : Via code (développeurs)**
- Incluez le fichier `acf-fields-config.php` dans votre `functions.php`
- Ou utilisez le hook dans `PIIP-score.php`

#### 4. **Activer les nouveaux champs ACF**
- Allez dans `ACF > Field Groups`
- Activez le groupe "Profil d'Employabilité"

#### 5. **Tester le plugin**
- Allez dans `Utilisateurs > Profil`
- Vous verrez les nouveaux champs ACF intégrés

---

## 📊 Structure du score (pondération)

Le score est calculé sur **100 points** répartis ainsi :

```
├─ Compétences techniques ........... 25%
├─ Expérience professionnelle ....... 30%
├─ Formations académiques .......... 15%
├─ Tests/Certifications ............ 15%
├─ Langues maîtrisées .............. 10%
└─ Projets réalisés ................ 5%
                                  ──────
                            Total : 100%
```

### Algorithmes d'évaluation

#### 🎯 Compétences techniques
- Basé sur le **niveau moyen** (1-5) des compétences
- Calcul : `(somme des niveaux / nombre de compétences) * 20`

#### 💼 Expérience professionnelle
- Basé sur l'**ancienneté totale** (en années)
- Bonus pour les postes "sénior" (coefficient 1.5x)
- Barème :
  - 10+ ans : 100 pts
  - 5-10 ans : 70 + (années - 5) × 6 pts
  - 2-5 ans : 50 + (années - 2) × 6.67 pts
  - < 2 ans : 25 + années × 12.5 pts

#### 🎓 Formations
- Basé sur le **plus haut niveau** atteint
  - Bac : 30 pts
  - Bac+2 : 50 pts
  - Bac+3 : 70 pts
  - Bac+5 : 90 pts
  - Doctorat : 100 pts

#### 📜 Tests/Certifications
- Calcul **pondéré** par importance
- `Formule : (résultat × poids) / poids total`

#### 🌐 Langues
- Points par langue et niveau
  - Débutant : 25 pts
  - Intermédiaire : 50 pts
  - Courant : 75 pts
  - Bilingue : 100 pts
- Bonus : +10 pts par langue supplémentaire

#### 🚀 Projets
- Basé sur la **complexité** (1-10) et le **nombre de technologies**
- `Score projet = (complexité × 20) + (technologies × 10)`
- Moyenne sur le nombre de projets

---

## 🎨 Utilisation des shortcodes

### 1. **Afficher la jauge du score**
```php
[piip_score_jauge user_id="123" width="300" height="300"]
```

**Paramètres :**
- `user_id` : ID de l'utilisateur (défaut : utilisateur connecté)
- `width` : Largeur en pixels (défaut : 300)
- `height` : Hauteur en pixels (défaut : 300)

### 2. **Afficher l'historique**
```php
[piip_score_history user_id="123" limit="12"]
```

**Paramètres :**
- `user_id` : ID de l'utilisateur (défaut : utilisateur connecté)
- `limit` : Nombre d'entrées à afficher (défaut : 10)

### 3. **Afficher les conseils personalisés**
```php
[piip_conseils user_id="123"]
```

**Paramètres :**
- `user_id` : ID de l'utilisateur (défaut : utilisateur connecté)

### Exemple complet de page candidat
```php
<div class="candidat-dashboard">
    <h1>Tableau de bord d'employabilité</h1>
    
    <div class="score-section">
        [piip_score_jauge user_id="[current_user_id]"]
    </div>
    
    <div class="history-section">
        [piip_score_history user_id="[current_user_id]" limit="12"]
    </div>
    
    <div class="conseils-section">
        [piip_conseils user_id="[current_user_id]"]
    </div>
</div>
```

---

## 🔄 Recalcul automatique

Le score est **recalculé automatiquement** dans les cas suivants :

1. **Modification du profil ACF** : Quand l'utilisateur sauvegarde ses champs :
   - Compétences
   - Expérience
   - Formations
   - Certifications
   - Langues
   - Projets

2. **Mise à jour du profil utilisateur** : Quand les données de base changent

3. **Recalcul manuel** : Via le bouton "Recalculer le score" (si l'utilisateur a des permissions)

---

## 💾 Stockage des données

### Meta utilisateur WordPress
```
_piip_current_score .......... Score actuel (0-100)
_piip_score_details .......... Tableau JSON avec détails
_piip_last_calcul ............ Date/heure du dernier calcul
```

### Table d'historique
```
wp_piip_score_history
├─ id ..................... Identifiant unique
├─ user_id ................ ID utilisateur
├─ score .................. Score calculé
├─ score_details .......... JSON (détails par catégorie)
└─ date_calcul ............ Timestamp
```

**Nettoyage automatique :** Seules les 50 dernières entrées sont conservées par utilisateur

---

## 🎯 Niveaux de conseils

### ⚠️ Score < 30 : "Démarrage"
- Complétez votre profil
- Ajoutez au moins 3 compétences
- Créez un projet personnel
- Commencez une certification gratuite

### 📈 Score 30-50 : "En progression"
- Développez vos compétences avec des projets
- Obtenez une certification reconnue
- Améliorez votre anglais technique
- Documentez vos expériences

### 🌟 Score 50-70 : "Bon niveau"
- Visez des certifications avancées
- Contribuez à l'open source
- Développez votre réseau
- Préparez des études de cas

### 🏆 Score ≥ 80 : "Excellent"
- Mentorez d'autres développeurs
- Publiez des articles techniques
- Obtenez des certifications expertes
- Devenez contributeur majeur

---

## 🛠️ Développement personnalisé

### Modifier les poids de pondération
Éditez la méthode `calcul_score()` dans [PIIP-score.php](PIIP-score.php#L110) :

```php
$weights = array(
    'competences_techniques' => 25,  // Changer à votre guise
    'experience' => 30,
    'formations' => 15,
    'tests_certifications' => 15,
    'langues' => 10,
    'projets' => 5
);
```

### Ajouter une nouvelle catégorie
1. Créer un champ ACF
2. Ajouter une méthode `evaluate_categorie()`
3. Intégrer dans `calcul_score()`
4. Ajouter un poids

### Utiliser l'API du plugin
```php
// Récupérer le score d'un utilisateur
$score = do_action('piip_get_score', $user_id);

// Recalculer le score
do_action('piip_recalc_score', $user_id);

// Obtenir l'historique
global $wpdb;
$history = $wpdb->get_results(
    "SELECT * FROM {$wpdb->prefix}piip_score_history 
     WHERE user_id = $user_id"
);
```

---

## 🔐 Sécurité

- ✅ **Nonce verification** pour les actions AJAX
- ✅ **Permissions WordPress** vérifiées
- ✅ **Escaping** de tous les outputs
- ✅ **Prepared statements** pour les requêtes DB
- ✅ **Sanitization** des inputs utilisateur

---

## 📱 Responsabilité

Le plugin est entièrement **responsive** pour :
- 📺 Desktops (1920px+)
- 💻 Tablets (768px-1920px)
- 📱 Mobiles (< 768px)

---

## 🐛 Dépannage

### Le score ne se met à jour pas
- Vérifiez que ACF PRO est activé
- Assurez-vous que les champs sont bien liés à l'utilisateur
- Videz le cache si utilisé

### La jauge ne s'affiche pas
- Vérifiez que Chart.js s'est chargé (F12 > Network)
- Vérifiez jQuery est actif
- Contrôlez la console pour les erreurs JS

### Les champs ACF ne s'affichent pas
- Vérifiez que la configuration ACF est importée
- Vérifiez les permissions utilisateur
- Allez en Édition > Utilisateurs

---

## 📞 Support

Pour les problèmes, consultez :
1. La console WordPress (F12)
2. Les logs d'erreur PHP
3. Les paramètres ACF Pro
4. Les permissions utilisateur WordPress

---

## 📄 License

Copyright © 2026 PIIP - Tous droits réservés

---

## 🔄 Mise à jour et maintenance

### Sauvegardes recommandées
- Table `wp_piip_score_history`
- Meta utilisateur `_piip_current_score`
- Configuration des champs ACF

### Mises à jour futures
- Support des compétences par catégorie
- Comparaison avec les pairs
- Export PDF des scores
- Intégration avec les autres plugins M1, M2, M4

---

**Documentation v1.0 - Mars 2026**
