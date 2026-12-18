<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../models/Disponibilite.php';
require_once __DIR__ . '/../models/ValidationReservation.php';

use App\Database;
use App\Models\ValidationReservation;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = trim($donnees['client']) ?? '';
    $menu = $donnees['menu'] ?? '';
    $couverts = ((int) $donnees['couverts']) ?? 0;
    $date_debut = $donnees['date_debut'] ?? '';
    $date_fin = $donnees['date_fin'] ?? '';
    $montant = 0;
    $date_reservation = $donnees['date_jour'] ?? '';

    $pdo = Database::connexion();
    $resultat = ValidationReservation::verifier(
        $pdo,
        $client,
        $couverts,
        $menu,
        $date_debut,
        $date_fin,
        $date_reservation
    );
    $message = $resultat['message'];
    $type = "succes";
    $erreur = $resultat['erreur'];

    // enregistrement
    $st = $pdo->prepare('INSERT INTO reservations(client, menu, couverts, date_debut, date_fin, montant, date_reservation) VALUES(:client, :menu, :couverts, :date_debut, :date_fin, :montant, :date_reservation)');
    $st->execute(['client' => $client, 'menu' => $menu, 'couverts' => $couverts, 'date_debut' => $date_debut, 'date_fin' => $date_fin, 'montant' => $montant, 'date_reservation' => $date_reservation]);

    if (!$erreur) {
        $message = "Réservation enregistré avec succès !";
        $type = "succes";
    } else {
        $type = "erreur";
    }
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $donnees,
        'dateJour' => '2026-03-02',
    ]);
});


Flight::start();
