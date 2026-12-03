\# 🎓 CAMPUS360 — Système de Gestion Académique



\*\*CAMPUS360\*\* est une application web de gestion académique conçue pour faciliter l'administration et le suivi des activités d'un établissement d'enseignement.



La plateforme centralise la gestion des étudiants, des filières, des années académiques, des matières, des notes et des résultats dans une interface moderne et intuitive.



\## ✨ Fonctionnalités principales



\### 📊 Tableau de bord

\- Vue globale des données académiques.

\- Accès rapide aux principales fonctionnalités.

\- Indicateurs et statistiques de gestion.



\### 👨‍🎓 Gestion des étudiants

\- Ajouter de nouveaux étudiants.

\- Consulter la liste des étudiants.

\- Modifier les informations.

\- Supprimer des dossiers étudiants.



\### 🏫 Gestion académique

\- Gestion des filières.

\- Gestion des années académiques.

\- Gestion des matières.

\- Organisation des informations pédagogiques.



\### 📝 Gestion des notes et résultats

\- Enregistrement et modification des notes.

\- Consultation des résultats.

\- Classement des étudiants.

\- Gestion des bulletins.



\### 👥 Gestion des utilisateurs

\- Création et modification des comptes.

\- Administration des utilisateurs.

\- Gestion des accès à la plateforme.



\### 📁 Historique et exports

\- Consultation de l'historique.

\- Journal des activités.

\- Exportation des listes d'étudiants.

\- Exportation des classements et résultats.



\## 🛠️ Technologies utilisées



| Technologie | Utilisation |

|---|---|

| PHP | Développement côté serveur |

| MySQL | Gestion de la base de données |

| PDO | Connexion et interactions avec la base de données |

| HTML5 | Structure des pages |

| CSS3 | Mise en forme et design |

| JavaScript | Interactivité |

| Bootstrap / CSS personnalisé | Interface utilisateur |



\## 📂 Structure du projet



```text

gestion-etudiants/

│

├── annees/              # Gestion des années académiques

├── assets/

│   ├── css/             # Feuilles de style

│   ├── js/              # Scripts JavaScript

│   └── images/          # Images et ressources

├── bulletins/           # Gestion des bulletins

├── classement/          # Classement des étudiants

├── config/              # Configuration de l'application

├── database/            # Scripts SQL

├── etudiants/           # Gestion des étudiants

├── exports/             # Exports des données

├── filieres/            # Gestion des filières

├── historique/          # Historique

├── includes/            # Composants partagés

├── journal/             # Journal des activités

├── matieres/            # Gestion des matières

├── notes/               # Gestion des notes

├── parametres/          # Paramètres

├── resultats/           # Gestion des résultats

├── utilisateurs/        # Gestion des utilisateurs

│

├── connexion.php

├── dashboard.php

├── index.php

├── logout.php

├── .gitignore

└── README.md

```



\## ⚙️ Installation et configuration



\### 1. Prérequis



Installer les outils suivants :



\- XAMPP

\- PHP

\- MySQL

\- Un navigateur web

\- Git (facultatif)



\### 2. Cloner le projet



```bash

git clone https://github.com/ibnousarr85-eng/CAMPUS360.git

```



\### 3. Placer le projet



Déplacer le dossier dans le répertoire `htdocs` de XAMPP.



\### 4. Configurer la base de données



\- Démarrer Apache et MySQL depuis XAMPP.

\- Ouvrir phpMyAdmin.

\- Importer le fichier `database/gestion\_etudiants.sql`.

\- Vérifier que la base de données `gestion\_etudiants` est créée.



\### 5. Configurer la connexion MySQL



Copier `config/database.example.php` vers `config/database.php`, puis renseigner les paramètres de connexion à MySQL.



\*\*Important :\*\* le fichier `config/database.php` contient les identifiants locaux et ne doit pas être publié sur GitHub.



\### 6. Lancer l'application



Ouvrir le navigateur et accéder à :



```text

http://localhost/gestion-etudiants/

```



\## 🔐 Sécurité



\- Les identifiants de connexion à la base de données sont conservés dans un fichier de configuration local.

\- Les fichiers sensibles et les sauvegardes de la base de données sont exclus du dépôt Git grâce au `.gitignore`.



\## 🚀 Améliorations futures



\- Renforcement de la sécurité et des permissions.

\- Amélioration des statistiques académiques.

\- Enrichissement des fonctionnalités de reporting.

\- Optimisation de l'expérience utilisateur.



\## 👨‍💻 Auteur



\*\*Ibnou Sarr\*\*



Étudiant en Informatique et Sciences des Données — BEM Tech.



GitHub : \[@ibnousarr85-eng](https://github.com/ibnousarr85-eng)



\## 📜 Licence



Projet académique. Toute utilisation ou redistribution doit respecter les conditions définies par son auteur.

