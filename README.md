# MAGVIT - Système de Gestion Pharmacie Vétérinaire

## 📋 Vue d'ensemble

MAGVIT est une plateforme e-commerce complète dédiée à la pharmacie vétérinaire, permettant la gestion intégrale des médicaments, commandes en ligne, livraison à domicile et suivi GPS en temps réel. L'application offre une expérience utilisateur moderne avec une interface orange/noir distinctive.

## 🎯 Fonctionnalités principales

### 🛒 Boutique en ligne
- Catalogue de médicaments vétérinaires
- Recherche et filtrage avancés
- Gestion du panier d'achat
- Commandes en ligne sécurisées
- Suivi de commandes en temps réel

### 👥 Gestion des utilisateurs
- Système d'authentification multi-rôles
- Comptes clients, pharmaciens, administrateurs, livreurs
- Gestion des profils et mots de passe
- Vérification des comptes utilisateurs

### 📦 Gestion de stock
- Inventaire des médicaments
- Gestion des catégories
- Alertes de rupture de stock
- Historique des mouvements
- Gestion des prix d'achat et de vente

### 🚚 Service de livraison
- Assignation automatique des livreurs
- Suivi GPS en temps réel
- Géolocalisation des clients
- Confirmation de livraison
- Génération automatique des ventes

### 📊 Administration
- Tableau de bord complet
- Statistiques de vente
- Gestion des utilisateurs
- Configuration des méthodes de paiement
- Rapports détaillés

---

## 👥 Acteurs et procédures

### 🧑‍💼 **CLIENT** - Utilisateur final

#### Inscription et connexion
1. Accéder à `index.php`
2. Cliquer "Créer un compte" ou se connecter
3. Remplir le formulaire d'inscription (nom, email, téléphone, adresse)
4. Recevoir un email de vérification
5. Se connecter avec email/mot de passe

#### Navigation et achat
1. Parcourir le catalogue de médicaments
2. Utiliser la recherche ou les filtres par catégorie
3. Ajouter des produits au panier
4. Procéder au checkout
5. Choisir le mode de paiement (maintenant ou à la livraison)
6. Confirmer la commande

#### Suivi de commande
1. Accéder à "Suivre ma commande"
2. Entrer le numéro de commande
3. Voir le statut en temps réel
4. Recevoir des notifications par email

#### Partage de position (pour livraison)
1. Lors du checkout, cliquer "Localiser automatiquement"
2. Autoriser l'accès à la géolocalisation
3. Partager sa position pour faciliter la livraison

---

### 👨‍⚕️ **PHARMACIEN/ADMINISTRATEUR** - Gestionnaire de la pharmacie

#### Connexion
1. Accéder à `login.php`
2. Se connecter avec identifiants administrateur
3. Accéder au tableau de bord `admin.php`

#### Gestion des produits
1. **Ajouter/modifier médicaments** (`stock.php`)
   - Saisir nom, dosage, prix, stock, catégorie
   - Upload d'images de produits
   - Définir prix d'achat et de vente

2. **Gestion des catégories** (`categories.php`)
   - Créer/modifier des catégories
   - Organiser les produits

3. **Gestion des prix** (`prix_achat.php`)
   - Suivre les prix d'achat des fournisseurs
   - Calcul automatique des marges

#### Gestion des commandes
1. **Voir les commandes** (`admin_commandes.php`)
   - Consulter toutes les commandes
   - Modifier les statuts (en attente → confirmée → en préparation → en livraison → livrée)
   - Gérer les informations de livraison

2. **Assigner les livreurs** (`delivery_map.php`)
   - Visualiser les commandes sur une carte
   - Assigner automatiquement les livreurs disponibles
   - Suivre la position GPS des livreurs

#### Gestion des utilisateurs
1. **Utilisateurs clients** (`gestion_utilisateurs.php`)
   - Voir tous les comptes utilisateurs
   - Valider les nouveaux comptes
   - Bloquer/débloquer des comptes

2. **Livreurs** (`gestion_livreurs.php`)
   - Ajouter/modifier les livreurs
   - Définir leurs zones de livraison
   - Gérer leurs statuts (disponible, en livraison, indisponible)

#### Finances et rapports
1. **Voir les ventes** (`ventes.php`)
   - Consulter l'historique des ventes
   - Filtrer par date, produit, etc.
   - Imprimer des reçus

2. **Crédits** (`credits.php`)
   - Gérer les ventes à crédit
   - Suivre les paiements échelonnés

3. **Rapports** (`reports.php`)
   - Statistiques de vente
   - Analyse des performances
   - Export des données

#### Configuration
1. **Méthodes de paiement** (`admin_paiement.php`)
   - Configurer PayPal, cartes bancaires, etc.
   - Gérer les frais de transaction

---

### 🚚 **LIVREUR** - Prestataire de livraison

#### Configuration du compte
1. L'administrateur crée le compte livreur (`gestion_livreurs.php`)
2. Définit téléphone, nom, email, mot de passe
3. Active le compte

#### Connexion
1. Accéder à `livreur_login.php`
2. Se connecter avec numéro de téléphone + mot de passe
3. Accéder au dashboard livreur

#### Gestion des livraisons
1. **Voir les livraisons assignées** (`livreur_dashboard.php`)
   - Liste des commandes à livrer
   - Adresses des clients
   - Montants à encaisser

2. **Démarrer une livraison**
   - Cliquer "Démarrer livraison"
   - La commande passe en statut "en livraison"
   - Géolocalisation activée automatiquement

3. **Navigation GPS**
   - Carte interactive avec position du client
   - Itinéraire optimisé
   - Mise à jour temps réel de la position

4. **Finaliser la livraison**
   - Se rendre chez le client
   - Confirmer la livraison terminée
   - **Vente enregistrée automatiquement**
   - **Reçu généré et imprimable** pour le client

#### Suivi en temps réel
- Position GPS transmise à l'administrateur
- Statut des livraisons visible sur la carte
- Historique des livraisons effectuées

---

## 🛠️ Architecture technique

### Technologies utilisées
- **Backend** : PHP 8.0+, MySQL 8.0+
- **Frontend** : HTML5, CSS3, JavaScript ES6+
- **Framework CSS** : Bootstrap 5.3
- **Cartes** : Leaflet.js avec OpenStreetMap
- **Icônes** : Font Awesome 6.4
- **Polices** : Poppins (Google Fonts)

### Structure de base de données
```sql
-- Tables principales
users (clients, pharmaciens, admins)
medicaments (catalogue produits)
categories (organisation produits)
commandes_client (commandes)
details_commande (lignes de commande)
livraison (gestion livraison)
livreurs (prestataires livraison)
ventes (historique ventes)
details_vente (lignes de vente)
paiements (transactions)
prix_achat (gestion fournisseurs)
mouvements_stock (suivi inventaire)
```

### Sécurité
- **Sessions PHP** sécurisées
- **Mots de passe hashés** (password_hash)
- **Protection CSRF** sur les formulaires
- **Validation des entrées** (sanitize)
- **Vérification des rôles** utilisateur
- **Logs d'activité** système

---

## 🚀 Installation et configuration

### Prérequis
- PHP 8.0+ avec extensions PDO, GD
- MySQL 8.0+
- Serveur web (Apache/Nginx)
- Composer (optionnel)

### Installation
1. **Cloner ou télécharger le projet**
   ```bash
   cd /chemin/vers/xampp/htdocs
   # Placer les fichiers dans un dossier Pharmacie
   ```

2. **Configuration base de données**
   ```bash
   # Créer la base
   mysql -u root -p
   CREATE DATABASE magvit;
   exit;

   # Importer le schéma
   mysql -u root -p magvit < schema.sql
   ```

3. **Configuration PHP**
   ```php
   // config.php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'magvit');
   define('DB_USER', 'votre_user');
   define('DB_PASS', 'votre_password');
   ```

4. **Permissions**
   ```bash
   chmod 755 uploads/
   chmod 755 uploads/products/
   ```

5. **Premier accès**
   - Créer un compte admin via phpMyAdmin
   - Se connecter à `login.php`

### Configuration avancée
- **Email SMTP** pour notifications
- **API clés** pour paiements (PayPal, Stripe)
- **Clés API** pour géolocalisation
- **Configuration CDN** pour les images

---

## 💰 Coût de commercialisation

### Estimation des coûts de développement (2026)

#### **Coûts de développement initial**
- **Analyse et conception** : 15,000€
  - Cahier des charges : 5,000€
  - Maquettes UI/UX : 4,000€
  - Architecture technique : 6,000€

- **Développement backend** : 25,000€
  - API RESTful : 8,000€
  - Base de données : 6,000€
  - Authentification : 4,000€
  - Géolocalisation GPS : 7,000€

- **Développement frontend** : 20,000€
  - Interface responsive : 8,000€
  - Intégration cartes : 5,000€
  - Dashboard admin : 7,000€

- **Intégrations tierces** : 8,000€
  - Passerelles paiement : 4,000€
  - Services géolocalisation : 2,000€
  - Notifications email/SMS : 2,000€

- **Tests et qualité** : 7,000€
  - Tests unitaires/intégration : 3,000€
  - Tests de sécurité : 2,000€
  - Tests de performance : 2,000€

**Total développement : 75,000€**

#### **Coûts d'infrastructure (mensuel)**
- **Hébergement cloud** : 150€
  - Serveur dédié (4CPU, 8GB RAM) : 100€
  - Base de données managée : 30€
  - CDN pour images : 20€

- **Services externes** : 80€
  - Géolocalisation API : 30€
  - Passerelles paiement : 25€
  - Service email : 15€
  - Monitoring : 10€

- **Maintenance** : 200€
  - Mises à jour sécurité : 100€
  - Support technique : 50€
  - Sauvegardes : 50€

**Total mensuel : 430€**

#### **Coûts de commercialisation**

##### **Licence SaaS (mensuel par pharmacie)**
- **Tarif recommandé** : 49€/mois
  - Version Basic : 29€
  - Version Pro : 49€ (avec livraison GPS)
  - Version Entreprise : 99€ (multi-établissements)

##### **Calcul de rentabilité**
- **Objectif clients** : 100 pharmacies (première année)
- **Revenus annuels** : 100 × 49€ × 12 = 58,800€
- **Charges annuelles** : 75,000€ + (430€ × 12) = 80,160€
- **Résultat net** : 58,800€ - 80,160€ = **-21,360€** (année 1)

##### **Point d'équilibre**
- **Nombre de clients nécessaire** : 80,160€ / (49€ × 12) = **137 pharmacies**
- **Avec 200 pharmacies** : Revenus 117,600€ - Charges 80,160€ = **+37,440€**

#### **Stratégie de tarification**
- **Gratuit 30 jours** pour conquête clients
- **Remises annuelles** : -10% sur abonnement annuel
- **Modules optionnels** :
  - Gestion stock avancée : +15€
  - Rapports personnalisés : +25€
  - Support premium : +35€

#### **Coûts marketing (année 1)**
- **Site web** : 3,000€
- **Campagne digitale** : 8,000€
- **Salons professionnels** : 5,000€
- **Matériel marketing** : 2,000€
- **Formation partenaires** : 4,000€

**Total marketing : 22,000€**

#### **Projection financière 3 ans**
- **Année 1** : 100 clients → 58,800€ (perte)
- **Année 2** : 300 clients → 176,400€
- **Année 3** : 500 clients → 294,000€
- **ROI positif** dès l'année 2

---

## 📞 Support et maintenance

### Support technique
- **Email** : support@magvit.com
- **Téléphone** : +225 XX XX XX XX
- **Forum communautaire** : forum.magvit.com
- **Documentation** : docs.magvit.com

### Mises à jour
- **Sécurité** : Mises à jour mensuelles
- **Fonctionnalités** : Nouvelles versions trimestrielles
- **Compatibilité** : Support PHP 8.0+, MySQL 8.0+

### Formation
- **Documentation utilisateur** complète
- **Vidéos tutorielles** pour chaque module
- **Sessions de formation** en ligne
- **Support onboarding** pour nouveaux clients

---

## 🔒 Sécurité et conformité

### Protection des données
- **RGPD compliant** pour l'Europe
- **Chiffrement** des données sensibles
- **Anonymisation** des données personnelles
- **Droit à l'oubli** implémenté

### Conformité pharmacie
- **Respect des normes** de traçabilité médicaments
- **Archivage légal** des transactions
- **Authentification** des professionnels de santé
- **Traçabilité** des prescriptions (extension possible)

### Sauvegarde et disponibilité
- **Sauvegarde automatique** quotidienne
- **Récupération de données** en cas d'incident
- **SLA 99.9%** de disponibilité
- **Plan de continuité** d'activité

---

*MAGVIT - Solution complète pour la pharmacie vétérinaire moderne* 🐾💊