<?php

declare(strict_types=1);

namespace App\Models;

use DateTime;
use PDO;

final class ValidationReservation
{
    public static function verifier(
        PDO $pdo,
        string $client,
        int $couverts,
        string $menu,
        string $date_debut,
        string $date_fin,
        string $date_reservation
    ): array {
        $message = "";
        $erreur = false;

        if (strlen($client) < 1 || strlen($client) > 40) {
            $message = "R1 : Le nom du client doit compter entre 1 à 40 caratères seulement.";
            $erreur = true;
        }
        if (!is_integer($couverts) || $couverts < 1 || $couverts > 50) {
            $message = "R1 : Le nombre de couverts par jour doit être entre 1 et 50.";
            $erreur = true;
        }
        $st1 = $pdo->prepare('SELECT code FROM menus');
        $st1->execute();
        $dedans = false;
        $menus = $st1->fetch();
        foreach ($menus as $un_menu) {
            if ($menu == $un_menu) $dedans = true;
        }
        if (!$dedans) {
            $message = "R1 : Le menu doit être parmi ceux proposés.";
            $erreur = true;
        }
        $dt_deb = new DateTime($date_debut);
        $dt_fin = new DateTime($date_fin);
        foreach ([$date_debut, $date_fin] as $dt) {
            $d = DateTime::createFromFormat('!Y-m-d', $dt);
            $valide = $d !== false && $d->format('Y-m-d') === $dt;
            if (!$valide) {
                $message = "R2 : Les dates de début et de fin doivent exister.";
                $erreur = true;
                break;
            }
        }
        $ecart = (int) $dt_deb->diff($dt_fin)->format('%r%a');
        if ($ecart < 0 || $ecart > 5) {
            $message = "R2 : La date de début doit être avant la date de fin et la durée max est de 5 jours.";
            $erreur = true;
        }

        if (Disponibilite::verifierDelai($date_reservation , $date_debut) != "ok") {
            $message = Disponibilite::verifierDelai($date_reservation , $date_debut);
            $erreur = true;
        }
        if(Disponibilite::verifierDisponibilite($pdo , $date_debut, $date_fin , $couverts)  != "ok") {
            $message = Disponibilite::verifierDisponibilite($pdo , $date_debut, $date_fin , $couverts);
            $erreur = true;
        }

        return ['message' => $message, 'erreur' => $erreur];
    }
}
