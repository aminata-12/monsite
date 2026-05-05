# ✅ Checklist de Vérification & Dépannage

## 📋 Avant le lancement

- [ ] **ACF PRO** est activé
- [ ] WordPress est à jour (5.0+)
- [ ] jQuery est activé
- [ ] PHP 7.2+ est installé
- [ ] La base de données est accessible

## 🔧 Installation

- [ ] Dossier `piip-score/` copié dans `/wp-content/plugins/`
- [ ] Plugin activé dans WordPress
- [ ] Fichiers présents :
  - [ ] `PIIP-score.php` (plugin principal)
  - [ ] `assets/piip-score.js`
  - [ ] `assets/piip-score.css`
  - [ ] `acf-fields-config.php` ou `acf-fields-export.json`

## 🎯 Configuration ACF

- [ ] Champs ACF importés (via JSON ou code)
- [ ] Groupe "Profil d'Employabilité" visible dans ACF
- [ ] Champs visibles dans le profil utilisateur :
  - [ ] Compétences Techniques
  - [ ] Expérience Professionnelle
  - [ ] Formations et Diplômes
  - [ ] Tests et Certifications
  - [ ] Langues
  - [ ] Projets Réalisés

## 🧪 Test Fonctionnel

### 1. Remplissage du Profil
- [ ] Ouvrir le profil utilisateur (WordPress admin)
- [ ] Voir les nouveaux champs ACF
- [ ] Remplir au moins :
  - [ ] 2 compétences avec niveaux
  - [ ] 1 expérience avec dates
  - [ ] 1 formation avec niveau
  - [ ] 1 certification
  - [ ] 1 langue

### 2. Calcul du Score
- [ ] Sauvegarder le profil
- [ ] Vérifier que le score a été calculé
- [ ] Vérifier dans les meta : `_piip_current_score`
```php
// Dans WordPress Console
echo '<pre>';
print_r(get_user_meta(get_current_user_id()));
echo '</pre>';
```

### 3. Affichage Shortcode
- [ ] Créer une page test
- [ ] Ajouter le shortcode `[piip_score_jauge]`
- [ ] Voir la jauge s'afficher
- [ ] Vérifier que le score s'affiche au centre

### 4. Vérification JavaScript
- [ ] Ouvrir F12 (Console)
- [ ] Vérifier qu'il n'y a pas d'erreur
- [ ] Vérifier que Chart.js est chargé
- [ ] Vérifier que jQuery est chargé
- [ ] Vérifier que piip-score.js est chargé

### 5. Vérification CSS
- [ ] La jauge a une bonne apparence
- [ ] Les couleurs correspondent au score
- [ ] Le layout est responsif
- [ ] Les textes sont lisibles

### 6. Tests de Tous les Shortcodes
```html
<!-- Test 1 : Jauge simple -->
[piip_score_jauge]

<!-- Test 2 : Jauge avec paramètres -->
[piip_score_jauge width="500" height="500"]

<!-- Test 3 : Historique -->
[piip_score_history]

<!-- Test 4 : Historique limité -->
[piip_score_history limit="5"]

<!-- Test 5 : Conseils -->
[piip_conseils]

<!-- Test 6 : Tout ensemble -->
[piip_score_jauge user_id="1"]
[piip_score_history user_id="1"]
[piip_conseils user_id="1"]
```

## 🔍 Vérifications Avancées

### Base de Données
- [ ] Table `wp_piip_score_history` existe
```sql
SHOW TABLES LIKE '%piip_score_history%';
```

- [ ] Meta `_piip_current_score` sauvegardée
```sql
SELECT * FROM wp_usermeta 
WHERE meta_key = '_piip_current_score';
```

- [ ] Historique enregistré
```sql
SELECT COUNT(*) FROM wp_piip_score_history;
```

### Permissions
- [ ] Utilisateur peut voir son propre score
- [ ] Admin peut voir tous les scores
- [ ] Les permissions ACF sont correctes

### Performances
- [ ] Les pages se chargent rapidement
- [ ] Chart.js ne ralentit pas le site
- [ ] Pas de requêtes DB en double (check debug.log)

## 🚨 Dépannage

### La jauge ne s'affiche pas

**Vérifications :**
1. F12 > Console : Y a-t-il des erreurs JS ?
2. Chart.js est-il chargé ?
   ```javascript
   console.log(typeof Chart); // devrait être 'function'
   ```
3. jQuery fonctionne-t-il ?
   ```javascript
   console.log(typeof jQuery); // devrait être 'function'
   ```
4. Vérifier le HTML généré :
   ```javascript
   console.log(document.getElementById('jauge-score-1'));
   ```

**Solutions :**
- [ ] Activer le mode debug WordPress
- [ ] Vérifier `/wp-content/debug.log`
- [ ] Videz le cache (tous les plugins de cache)
- [ ] Désactivez les plugins de sécurité temporairement
- [ ] Vitesse du site : réduisez le délai de timeout

### Le score ne se calcule pas

**Vérifications :**
1. ACF PRO est bien activé ?
2. Les champs ACF sont bien créés ?
3. L'hook `acf/save_post` fonctionne ?
```php
// Dans functions.php temporaire
add_action('acf/save_post', function() {
    error_log('ACF save_post déclenché');
}, 1);
```

**Solutions :**
- [ ] Récalculez manuellement via le bouton
- [ ] Vérifiez les logs : `/wp-content/debug.log`
- [ ] Activez WP_DEBUG dans wp-config.php
- [ ] Testez avec un autre utilisateur

### Erreur 403 ou permission denied

**Vérifications :**
1. Les nonces sont-ils corrects ?
2. L'utilisateur a-t-il les bonnes permissions ?
3. Y a-t-il un WAF/pare-feu bloquant les AJAX ?

**Solutions :**
- [ ] Videz le cache
- [ ] Revalidez le nonce
- [ ] Vérifiez les logs d'erreur Apache/Nginx
- [ ] Testez sans plugins de sécurité

### Erreur 500 ou white screen

**Vérifications :**
1. Activer WP_DEBUG
2. Vérifier `/wp-content/debug.log`
3. Vérifier les logs serveur Apache/Nginx

**Solutions :**
- [ ] Augmentez memory_limit dans wp-config.php
- [ ] Vérifiez la syntaxe PHP (php -l PIIP-score.php)
- [ ] Testez avec un thème par défaut
- [ ] Désactivez tous les plugins sauf ACF et PIIP

## 📊 Performance

Vérifications de performance :
- [ ] Temps de chargement < 2s
- [ ] Jauge s'affiche < 1s après
- [ ] AJAX répond en < 500ms
- [ ] Page < 2MB

**Optimisations :**
- [ ] Activer le caching (WP Super Cache, etc.)
- [ ] Minifier CSS/JS
- [ ] Lazyload les images
- [ ] CDN pour Chart.js (déjà utilisé)

## 🔐 Sécurité

- [ ] Nonces vérifiées
- [ ] Permissions WordPress vérifiées
- [ ] Inputs échappés
- [ ] SQL prepared statements utilisés
- [ ] XSS protection activée
- [ ] CSRF protection activée

## 📝 Logs Recommandés

Activez le debug mode temporairement :
```php
// wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

Consultez les logs :
```
/wp-content/debug.log
```

Cherchez les erreurs :
```
[Plugin Deprecated]
[PHP Error]
[PHP Warning]
```

## ✨ Tests Finaux

- [ ] Un utilisateur peut remplir son profil
- [ ] Le score se calcule automatiquement
- [ ] La jauge s'affiche correctement
- [ ] L'historique s'accumule
- [ ] Les conseils s'affichent selon le score
- [ ] Recalcul manuel fonctionne
- [ ] Page mobile fonctionne
- [ ] Performance acceptable

## 🎯 Checklist Pré-Lancement

- [ ] Tous les tests précédents sont passés
- [ ] Documentation lue et comprise
- [ ] Exemples testés
- [ ] Utilisateurs formés
- [ ] Backups effectuées
- [ ] Plan de rollback préparé

---

## 📞 Si Vous Êtes Bloqué

1. **Activer le debug mode** complet
2. **Consulter les logs** `/wp-content/debug.log`
3. **Vérifier console F12** pour erreurs JS
4. **Tester avec plugins minimaux**
5. **Vérifier les permissions** WordPress

---

**Dernière mise à jour : Mars 2026**
