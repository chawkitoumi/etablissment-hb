# Établissement Habib Bourguiba — plateforme de gestion scolaire (version finale)

Espaces : **Super admin · Admin · Enseignant · Parent · Élève · Comptable** + page d'accueil publique.
Stack : PHP 8.2 (PDO) · MySQL/MariaDB · JavaScript vanilla · thème **violet** commun à toutes les interfaces.

## Installation

### XAMPP / local
1. Copier le dossier dans `htdocs/`.
2. Importer **`gestion_ecole.sql`** dans phpMyAdmin (il crée la base `gestion_ecole`, les 33 tables et toutes les données de démonstration).
3. Ouvrir `http://localhost/etablissment-hb/` (redirige vers `pages/welcome.php`).

### Hébergeur / Render / Docker
- Importer **`gestion_ecole_hebergee.sql`** dans la base fournie (aucune création de base ; les tables sont recréées).
- Variables d'environnement : `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (`DB_SSL=1` si exigé).
- E-mails : `MAIL_DRIVER=log` (défaut : tout est journalisé, rien n'est envoyé) | `smtp` | `brevo` | `resend`, avec `MAIL_FROM`, `APP_URL`, etc.
- `docker build -t ecole . && docker run -p 8080:80 ecole`

### Base existante à mettre à niveau
Exécuter `migrations/004_final_upgrade.sql` **une seule fois** (après 002 et 003).

## Comptes de démonstration
| Rôle | E-mail | Mot de passe |
|---|---|---|
| Super admin | superadmin@gmail.com | super123 |
| Admin (école 1) | admin@gmail.com | admin123 |
| Admin (école 2) | admin2@gmail.com | admin123 |
| Enseignant | prof@gmail.com (école 2 : prof2@gmail.com) | prof123 |
| Parent (3 enfants) | parent@gmail.com | parent123 |
| Élève | eleve@gmail.com (aussi eleve2…eleve6@gmail.com) | eleve123 |
| Comptable | comptable@gmail.com (école 2 : comptable2@gmail.com) | comptable123 |

En attente de validation (pour tester l'espace admin) : `rania@email.com` (parent), `bilel@email.com` et `hela.by@email.com` (enseignants).
Les mots de passe sont stockés **hachés (bcrypt)**.

## Jeu de données
3 écoles (une suspendue, licences variées) · 69 comptes · 58 élèves en 9 classes · 12 enseignants avec affectations · ~150 créneaux d'emploi du temps sans conflit ·
164 évaluations / ~1000 notes · 58 bulletins T1 calculés (moyennes, rangs, mentions) · absences et retards · devoirs · tarifs, ~165 paiements (dont annulés) et charges ·
messages, annonces, réclamations, pré-inscriptions, certificats, messages de contact, journal d'audit, journal d'e-mails.

## Erreurs corrigées
- **Page d'accueil sans style** : la feuille `styles.css` avait perdu tous les styles de la landing page → restaurés (`welcome.css`).
- Feuilles CSS manquantes (`admin-enhanced.css`, `super_admin.css`) → remplacées par `components.css` ; bibliothèque d'icônes `lucide@1.81.0` inexistante → corrigée.
- **Admin multi-écoles** : le périmètre (`admin_schools`) n'était jamais chargé à la connexion ; `assign`/`create` ne le tenaient pas à jour.
- **Modification d'une évaluation (admin)** : requête SQL invalide (`WHERE … id = ?` sans `AND`).
- **Suppression d'une note** : un paramètre SQL en trop faisait échouer la requête.
- Notes : plus de saisie hors barème, ni pour un élève d'une autre classe ; évaluations validées (classe, matière, enseignant de la bonne école).
- **Impayés / frais / solde élève / reçu** : l'interface appelait des actions inexistantes (`impayes`, `frais`, `solde_eleve`) et un mode de paiement `CARTE` absent de la base ; le reçu affichait des champs vides ; taux d'impayés codé en dur sur 500 élèves.
- **Emploi du temps** : la grille mélangeait toutes les classes ; plus de modification, conflits de classe/enseignant/salle détectés (chevauchements compris).
- **Élèves sans compte** (enfants ajoutés par un parent) : impossibles à modifier ; nom/prénom non mis à jour dans la fiche élève.
- **Inscription parent** : l'élève était créé « actif » avant validation → la demande arrive maintenant dans les pré-inscriptions ; lieu de naissance, adresse, infos médicales enregistrés ; niveaux alignés sur le formulaire (7ème…Terminale).
- Matricules en collision à l'inscription ; e-mail d'un compte supprimé non réutilisable (message d'erreur trompeur).
- Modification d'un utilisateur sans champ « statut » : le compte était réactivé.
- Mot de passe oublié et formulaire de contact étaient **factices** → réellement branchés (jeton à usage unique 1 h, e-mail, anti-abus).
- Statistiques « à venir », « décrochage », « moyennes par école », courbe « nouvelles écoles » (données aléatoires) → vraies données.
- Colonnes `#`/classement affichant `NaN` (index non transmis aux tableaux).
- Sécurité : fichiers sensibles protégés (`.htaccess`), cookie de session HttpOnly/SameSite, limitation des tentatives de connexion, messages d'erreur SQL non exposés, école suspendue bloquée, fuseau horaire Tunis.

## Nouvelles fonctionnalités
- **Admin → Certificats** : certificat de scolarité, attestation d'inscription, certificat de réussite (mention/rang du dernier bulletin), attestation d'assiduité, bonne conduite, radiation — numérotés (`CERT-2026-0001`), historique, annulation, aperçu et impression, notification à la famille.
- **Admin → Absences & retards** : filtres, justification, saisie manuelle, top des absents, export CSV.
- **Admin → Fiche élève complète** (identité, parent, bulletins, notes, assiduité, finances, certificats) et **Messages du site**.
- **Admin → Statistiques avancées** réelles : moyenne par matière, classes, mentions, élèves à risque, recettes/dépenses.
- **Finances** : frais d'inscription + échéancier (nombre d'échéances), type de frais, référence, date du paiement, contrôle de dépassement, reçu complet, **reçus imprimables côté parent**.
- **Enseignant** : modifier évaluations et devoirs, message groupé aux familles d'une classe, emploi du temps en grille.
- **Élève / parent** : emploi du temps en grille ; **comptable** : messagerie et changement de mot de passe (aussi pour admin/super admin).
- **Super admin** : licences (plan, dates, quota d'élèves appliqué), zones, compteurs par école, journal d'audit global, statistiques plateforme.
- Mode sombre violet pour l'admin.

## Remarque
Cette version a été vérifiée par analyse statique (syntaxe JS, structure PHP, intégrité des clés/contraintes/unicités du jeu de données). PHP et MySQL n'étaient pas disponibles dans l'environnement de préparation : faites un **test de fonctionnement après import** (connexion avec chaque compte de démonstration).
