-- #######################################################################
-- # SCRIPT SQL V4.0 - FINAL ET CORRIGÉ
-- # Intègre CLASSE, ADMIN, et corrige les conflits de nom de module.
-- #######################################################################

-- 1. DÉSACTIVATION TEMPORAIRE DES VÉRIFICATIONS DE CLÉS ÉTRANGÈRES
SET FOREIGN_KEY_CHECKS = 0;

-- 2. CRÉATION ET SÉLECTION DE LA BASE DE DONNÉES
DROP DATABASE IF EXISTS `feedback_db`;
CREATE DATABASE `feedback_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `feedback_db`;

-- 3. SUPPRESSION DES TABLES EXISTANTES
DROP TABLE IF EXISTS `FEEDBACK`;
DROP TABLE IF EXISTS `ETUDIANT`;
DROP TABLE IF EXISTS `MODULE`;
DROP TABLE IF EXISTS `CLASSE`;
DROP TABLE IF EXISTS `ADMIN`;

-- 4. CRÉATION DES TABLES

-- 4.1 TABLE CLASSE
CREATE TABLE IF NOT EXISTS `CLASSE` (
    `id_classe` INT(11) NOT NULL AUTO_INCREMENT,
    `nom_classe` VARCHAR(100) NOT NULL UNIQUE,
    `annee` VARCHAR(50) NULL,
    PRIMARY KEY (`id_classe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4.2 TABLE ADMIN
CREATE TABLE IF NOT EXISTS `ADMIN` (
    `id_admin` INT(11) NOT NULL AUTO_INCREMENT,
    `nom_utilisateur` VARCHAR(100) NOT NULL UNIQUE,
    `mot_de_passe` VARCHAR(255) NOT NULL, 
    PRIMARY KEY (`id_admin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4.3 TABLE ETUDIANT (FK vers CLASSE)
CREATE TABLE IF NOT EXISTS `ETUDIANT` (
    `etudiant_id` INT(11) NOT NULL AUTO_INCREMENT,
    `nom_prenom` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `id_classe` INT(11) NOT NULL,
    PRIMARY KEY (`etudiant_id`),
    CONSTRAINT `fk_etudiant_classe`
        FOREIGN KEY (`id_classe`)
        REFERENCES `CLASSE` (`id_classe`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4.4 TABLE MODULE (FK vers CLASSE)
CREATE TABLE IF NOT EXISTS `MODULE` (
    `module_id` INT(11) NOT NULL AUTO_INCREMENT,
    `nom_module` VARCHAR(255) NOT NULL UNIQUE,
    `id_classe` INT(11) NOT NULL,
    PRIMARY KEY (`module_id`),
    CONSTRAINT `fk_module_classe`
        FOREIGN KEY (`id_classe`)
        REFERENCES `CLASSE` (`id_classe`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4.5 TABLE FEEDBACK (FK vers ETUDIANT et MODULE)
CREATE TABLE IF NOT EXISTS `FEEDBACK` (
    `feedback_id` INT(11) NOT NULL AUTO_INCREMENT,
    `etudiant_id` INT(11) NOT NULL,
    `module_id` INT(11) NOT NULL,
    `date_seance` DATE NOT NULL,
    `nombre_heures` TINYINT(4) NOT NULL,
    `clarite` TINYINT(4) NOT NULL,
    `rythme` TINYINT(4) NOT NULL,
    `qualite_formateur` TINYINT(4) NOT NULL,
    `qualite_support` TINYINT(4) NOT NULL,
    `commentaire` TEXT NULL,
    `date_soumission` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    PRIMARY KEY (`feedback_id`),
    UNIQUE KEY `UQ_etudiant_module` (`etudiant_id`, `module_id`), 
    
    CONSTRAINT `fk_feedback_etudiant`
        FOREIGN KEY (`etudiant_id`)
        REFERENCES `ETUDIANT` (`etudiant_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_feedback_module`
        FOREIGN KEY (`module_id`)
        REFERENCES `MODULE` (`module_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 5. INSERTION DES DONNÉES INITIALES

-- 5.1 Insertion des Classes (ID 1, 2, 3)
INSERT INTO `CLASSE` (`id_classe`, `nom_classe`, `annee`) VALUES
(1, 'Bachelor 3', 'B3'),
(2, 'Master 1', 'M1'),
(3, 'Master 2', 'M2');

-- 5.2 Insertion des Administrateurs
INSERT INTO `ADMIN` (`nom_utilisateur`, `mot_de_passe`) VALUES
('admin_user', '$2y$10$QWzT8UqS8zY3Z9Zt6L7.U.D.P.U/qT/C0y/mU0oT/G.pA6S7Z9Zt6L'); 

-- 5.3 Insertion des Étudiants (Assignés au Bachelor 3 - id_classe 1)
INSERT INTO `ETUDIANT` (`nom_prenom`, `email`, `id_classe`) VALUES
('ABID Faycal', 'cel952498@gmail.com', 1),
('BAH Amadou oury', '224wourybah@gmail.com', 1),
('Benhabboul Soufiane', 'soufiane0bn@gmail.com', 1),
('BIASSO SANGKONG Bryan', 'biassobryan06@gmail.com', 1),
('BISSOKOT Joachim', 'bissokot.joachim@gmail.com', 1),
('CHANG Jonathan', 'jc.jonathan.chang94@gmail.com', 1),
('DA SILVA FERREIRA BATISTA William', 'williambatista01072004@gmail.com', 1),
('Droual Clément', 'droucook@gmail.com', 1),
('EMANE MBA Aimé Césaire', 'kimmichcesaire@gmail.com', 1),
('GUERIN Romain', 'romainguerin033@gmail.com', 1),
('KAMGAING DOMEGNE Patrick Jovani', 'jovyberny@gmail.com', 1),
('MAALLEMI Massi', 'maallemimassi@gmail.com', 1),
('MEKCHICHE Aksel', 'aksel.mekchiche@gmail.com', 1),
('Moukam Kevin', 'kevinnkameni@gmail.com', 1),
('NAGOLOUM TALLA Daniel Parfait', 'landhack049@gmail.com', 1),
('NAMORY Soumahoro', 'nnamorykanate5@gmail.com', 1),
('Nkot Daniel Xavier', 'nkotdanielxavier4@gmail.com', 1),
('NYAMSI MENYIN VANELE BRICE', 'bnyamsi10@gmail.com', 1),
('RAHMOUNI Salim', 'salim.rahmouni@outlook.com', 1),
('RAMANAMPAMONJY Riantsoa Lahatriniaina', 'lahatrariantsoaa@gmail.com', 1),
('REBELO Téo', 'teo.rebelo05@gmail.com', 1),
('Stavrakakis Emmanouil', 'manos.stavrakakis@hotmail.com', 1),
('TWIZEYIMANA Joseph', 'johnfres.45@gmail.com', 1);

-- 5.4 Insertion des Modules (Bachelor 3, Master 1 et Master 2)
INSERT INTO `MODULE` (`nom_module`, `id_classe`) VALUES
-- Modules Bachelor 3 (id_classe = 1)
('MOBILE IOS', 1), ('MOBILE ANDROID', 1), ('JAVA', 1), ('Exploitation BDD', 1), ('Anglais', 1), 
('Cadre légal (droit numérique, RGPD, CNIL, propriété intellectuelle)', 1), ('HTML / CSS / JS', 1), 
('Mise en situation DEV', 1), ('BACKEND', 1), ('Gestion des versions de développement', 1), 
('Windows Serveur', 1), ('Azure', 1), ('Administration Linux', 1), ('Virtualisation', 1), 
('DEVOPS', 1), ('Méthode Agile - Renforcement', 1), ('Prise de parole en public', 1), 
('Communication en situation conflictuelle', 1), ('Méthodes et bonnes pratiques : méthode SCRUM', 1), 
('Rédaction du DAT', 1), ('Office 365', 1), ('Firewall', 1), ('Hacking', 1), ('Cloud', 1), 
('AWS', 1), ('Business Intelligence', 1), ('Big Data Cloud', 1), ('Mise en situation DATA', 1), 
('Ingénierie des données', 1), ('Administration entrepôt données', 1), ('Algorithme IA', 1), 
('Maths Big Data', 1), ('DATA VIZ', 1), ('Création d’une IA', 1), ('C#', 1), 
('Gestion de projet - avancé', 1), ('Connaissance de l entreprise', 1), 
('Réseaux : notions globales et transverses', 1),

-- Modules Master 1 (id_classe = 2)
('Advanced Cryptography & PKI', 2),
('Advanced React / Next.js', 2), ('Advanced Routing & IPv6 (OSPF, BGP, MPLS)', 2), 
('Agile Project Management & Scrum', 2), ('Alt-stack (Spring / .NET)', 2), 
('Cloud Data Storage', 2), ('Cloud Fundamentals & IAM', 2), ('Data Model (Dim. / Vault)', 2), 
('DataOps & Git workflow', 2), ('DevOps culture & CI / CD basics', 2), 
('DevSecOps & Supply-chain Security', 2), 
('Digital Law & GDPR', 2), ('Enterprise Switching & VLAN Design', 2), 
('ETL / ELT (dbt, Talend)', 2), ('Fil-rouge 1A (projet commun)', 2), 
('Fil-rouge Pipeline Data Eng.', 2), ('GraphQL & API Gateway', 2), 
('GRC (ISO 27001, NIS2)', 2), 
('Green IT & Numérique Responsable', 2), 
('Identity & CASB multi-cloud', 2),
('Kafka basics', 2), ('Malware Analysis & Forensics', 2), 
('Micro-services & Docker', 2), ('Modélisation : BPMN / UML', 2), 
('Node.js / Express APIs', 2), ('NoSQL (Mongo / Cassandra)', 2), 
('Observability & Monitoring', 2), ('OT / ICS Security', 2), 
('Purple Team / IR Advanced', 2), ('Python for Data Eng.', 2), 
('QA & Tests Data', 2), ('Red Team / Offensive Security', 2), 
('SDN & Network Virtualisation (VXLAN / EVPN)', 2), ('Secure Coding basics', 2), 
('Security Automation (SOAR)', 2), ('SOC Operations (Splunk / Elastic)', 2), 
('Soft-skills & Leadership', 2), ('Spark Fundamentals', 2), ('SQL avancé', 2), 
('Testing & Quality Engineering', 2), ('Threat Hunting & Detection Eng.', 2), 
('Zero-Trust Architecture', 2),

-- Modules Master 2 (id_classe = 3) -- Noms corrigés pour unicité
('Advanced DevOps : GitOps pipelines', 3),
('Architecture SI & IaC (Terraform)', 3),
('Backend Micro-services (Spring / .NET)', 3),
('Business & Tech Ethics', 3),
('Cloud DW (Snowflake / BigQuery)', 3),
('Cloud-Multi sec (AWS / GCP)', 3),
('Cost & Perf Optimisation Cloud', 3),
('Data Governance & Lineage', 3),
('Data Quality avancée', 3),
('Data Security / DLP', 3),
('Event-driven Architecture (Kafka / Flink)', 3),
('Fil-rouge 2A (projet commun)', 3),
('Front-end Performance & SSR', 3),
('GitOps & IaC avancé', 3),
('Haute disponibilité / PCA / PRA', 3),
('Kubernetes & Helm', 3),
-- Correction des conflits de noms pour M2 :
('Advanced Cryptography & PKI (M2)', 3), 
('DevSecOps & Supply-chain Security (M2)', 3), 
('GRC (ISO 27001, NIS2) (M2)', 3),
('Identity & CASB multi-cloud (M2)', 3); 

-- 6. RÉACTIVATION ET NETTOYAGE
SET FOREIGN_KEY_CHECKS = 1;