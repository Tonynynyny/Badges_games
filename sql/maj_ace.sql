-- ============================================================================
-- FICHIER : sql/maj_ace.sql
-- À lancer UNE SEULE FOIS sur une base badges_game créée avec une ancienne
-- version de sql/base.sql (phpMyAdmin > base badges_game > onglet SQL).
--
-- 1. Ajoute le statut « en_attente » (sans lui, la création d'équipe plantait
--    et les équipes recevaient un statut vide → « Équipe introuvable ou
--    partie déjà terminée » à la connexion).
-- 2. Relie chaque partie à une équipe du site ACE (id_equipe_ace).
--
-- Si phpMyAdmin répond « Duplicate column name 'id_equipe_ace' », c'est que
-- la mise à jour a déjà été faite : rien d'autre à faire.
-- ============================================================================

-- Anciennes parties au statut vide (créées avant la correction) : on les clôt
UPDATE parties SET statut = 'abandon' WHERE statut = '';

ALTER TABLE parties
  MODIFY statut ENUM('en_attente', 'en_cours', 'gagne', 'abandon') NOT NULL DEFAULT 'en_attente';

ALTER TABLE parties
  ADD COLUMN id_equipe_ace CHAR(36) NULL AFTER id,
  ADD UNIQUE KEY uq_parties_equipe_ace (id_equipe_ace);
