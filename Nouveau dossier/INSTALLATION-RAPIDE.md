# 🚀 Guide d'Installation Rapide

## ⏱️ Installation en 5 minutes

### 1️⃣ **Pré-requis (90 secondes)**
```
✅ WordPress 5.0+
✅ ACF PRO activé
✅ jQuery activé (par défaut)
```

### 2️⃣ **Copier les fichiers (30 secondes)**
Placez l'intégralité du dossier dans :
```
/wp-content/plugins/piip-score/
```

**Contenu du dossier :**
```
piip-score/
├── PIIP-score.php ...................... (Plugin principal)
├── assets/
│   ├── piip-score.js ................... (Frontend)
│   └── piip-score.css .................. (Styles)
├── acf-fields-config.php ............... (Configuration ACF)
├── acf-fields-export.json .............. (JSON pour import)
├── README.md ........................... (Documentation)
└── EXEMPLES-UTILISATION.php ............ (Exemples de code)
```

### 3️⃣ **Activer le plugin (45 secondes)**
WordPress Admin → Extensions → Chercher "PIIP Score" → Activer

### 4️⃣ **Importer les champs ACF (2 minutes)**

**Méthode Simple (Recommandée) :**
1. WordPress Admin → ACF → Tools
2. Cliquez sur "Import Field Groups"
3. Uploadez le fichier `acf-fields-export.json`
4. Validez l'import

**OU Méthode Code :**
Ajoutez dans `functions.php` de votre thème :
```php
require_once get_template_directory() . '/plugins/piip-score/acf-fields-config.php';
```

### 5️⃣ **Tester le plugin (60 secondes)**
1. Allez dans votre profil utilisateur
2. Vous verrez les nouveaux champs ACF
3. Remplissez quelques informations
4. Sauvegardez
5. Le score se calcule automatiquement ! 

---

## 📍 Où afficher les résultats ?

### Option 1 : Page Candidat
```php
[piip_score_jauge user_id="[current_user_id]"]
[piip_conseils user_id="[current_user_id]"]
[piip_score_history user_id="[current_user_id]"]
```

### Option 2 : Dans une Page WordPress
```
Titre page : Mon Score d'Employabilité
Contenu :
[piip_score_jauge]
[piip_score_history limit="12"]
[piip_conseils]
```

### Option 3 : Dans le Code du Thème
```php
<?php
if (is_user_logged_in()) {
    echo do_shortcode('[piip_score_jauge]');
}
?>
```

---

## 🔍 Vérifier que ça fonctionne

**Points de vérification :**
- ✅ Les champs ACF s'affichent dans le profil utilisateur
- ✅ La jauge s'affiche sur la page
- ✅ Les scores sont calculés
- ✅ Les conseils s'affichent selon le score

**Si ça ne fonctionne pas :**
1. Vérifie que ACF PRO est activé
2. Videz le cache
3. Regarde la F12 de la console pour les erreurs JS
4. Vérifie que jQuery est loaded

---

## 📊 Exemple de Page Complète

Créez une page WordPress avec ce contenu :

```
[piip_score_jauge user_id="[current_user_id]" width="400" height="400"]

--- 

Voici votre score d'employabilité personnel. Consultez les conseils ci-dessous pour progresser.

[piip_conseils]

---

**Votre progression**

[piip_score_history user_id="[current_user_id]" limit="12"]

Mettez à jour votre profil pour recalculer votre score :
[Modifier mon profil](link-vers-profil)
```

---

## 🛠️ Commandes Utiles

### Recalculer tous les scores
```php
// Dans WordPress Console ou functions.php
$users = get_users();
foreach ($users as $user) {
    do_action('piip_recalc_score', $user->ID);
}
```

### Obtenir le score d'un utilisateur
```php
$score = get_user_meta($user_id, '_piip_current_score', true);
echo 'Score : ' . $score . '/100';
```

### Voir l'historique dans la base de données
```sql
SELECT * FROM wp_piip_score_history 
WHERE user_id = 123 
ORDER BY date_calcul DESC 
LIMIT 10;
```

---

## 📱 Responsive Design

Le plugin est automatiquement adapté pour :
- 📺 Desktop (1920px+) : Jauge 400x400
- 💻 Tablette (768px) : Jauge 300x300  
- 📱 Mobile (< 480px) : Jauge 200x200

---

## 🎨 Personnalisation

### Changer les couleurs
Modifiez dans `assets/piip-score.css` :
```css
.piip-score-container {
    background: linear-gradient(135deg, #VOTRE_COULEUR_1 0%, #VOTRE_COULEUR_2 100%);
}
```

### Changer les pondérations
Modifiez dans `PIIP-score.php` la section `calcul_score()` :
```php
$weights = array(
    'competences_techniques' => 30,  // Augmenté à 30
    'experience' => 25,               // Réduit à 25
    // ... etc
);
```

---

## 🆘 Support Rapide

| Problème | Solution |
|----------|----------|
| Champs ACF absent | Importez le JSON via ACF > Tools |
| Jauge ne s'affiche pas | Vérifiez Chart.js et jQuery en F12 |
| Score ne se calcule pas | Vérifiez ACF PRO est activé |
| Erreur 403 en AJAX | Vérifiez les nonces et permissions |
| Base de données pleine | Vérifiez les logs d'erreur PHP |

---

## ✨ Prochaines Étapes

1. ✅ Installation complète
2. 📝 Remplir quelques profils test
3. 📊 Vérifier les calculs de score
4. 💌 Envoyer des emails de notification (optionnel)
5. 📈 Intégrer avec les autres modules M1, M2, M4

---

## 📞 Support

- Consultez [README.md](README.md) pour la doc complète
- Voir [EXEMPLES-UTILISATION.php](EXEMPLES-UTILISATION.php) pour le code
- Logs WordPress : `/wp-content/debug.log`

---

**Installation complète en 5 minutes ⏱️**

Vous êtes prêt ! 🎉
