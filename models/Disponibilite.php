<?php

declare(strict_types=1);

namespace App\Models;

use DateTime;
use PDO;

/**
 * Règles R3 (délai de préparation) et R4 (disponibilité).
 *
 * Chaque méthode renvoie null si la règle est respectée,
 * ou le message d'erreur (commençant par le numéro de la règle) sinon.
 * Les dates sont supposées déjà validées par R2 (format AAAA-MM-JJ, début <= fin).
 */
final class Disponibilite
{
    public const CAPACITE_PAR_JOUR = 120;
    public const DELAI_MINIMUM_JOURS = 2;

    /**
     * R3 : le premier jour doit tomber au moins 2 jours après la date du jour.
     * La date du jour vient du formulaire, jamais de l'horloge du serveur.
     */
    public static function verifierDelai(string $dateJour, string $dateDebut): ?string
    {
        $ecart = self::ecartJours($dateJour, $dateDebut);

        if ($ecart < self::DELAI_MINIMUM_JOURS) {
            return 'R3 : la réservation doit commencer au moins '
                . self::DELAI_MINIMUM_JOURS . ' jours après la date du jour.';
        }

        return "ok";
    }

    /**
     * R4 : pour chaque jour de la période, déjà réservé + demandé <= 120.
     * Un seul jour en dépassement refuse toute la demande.
     */
    public static function verifierDisponibilite(
        PDO $pdo,
        string $dateDebut,
        string $dateFin,
        int $couverts
    ): ?string {
        $jour = new DateTime($dateDebut);
        $fin = new DateTime($dateFin);

        while ($jour <= $fin) {
            $date = $jour->format('Y-m-d');
            $total = self::couvertsReserves($pdo, $date) + $couverts;

            if ($total > self::CAPACITE_PAR_JOUR) {
                return "R4 : le  $date, $total couverts dépasseraient la capacité de "
                    . self::CAPACITE_PAR_JOUR . ' couverts par jour.';
            }

            $jour->modify('+1 day');
        }

        return "ok";
    }

    /**
     * Couverts déjà réservés un jour donné : somme des réservations
     * confirmées (les annulées ne comptent pas) dont la période contient ce jour.
     */
    public static function couvertsReserves(PDO $pdo, string $date): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee'
               AND date_debut <= :jour
               AND date_fin >= :jour"
        );
        $stmt->execute([':jour' => $date]);

        return (int) $stmt->fetchColumn();
    }

    private static function ecartJours(string $depuis, string $jusqua): int
    {
        return (int) (new DateTime($depuis))->diff(new DateTime($jusqua))->format('%r%a');
    }
}