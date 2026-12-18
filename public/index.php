<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Disponibilite;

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
    $message = "";
    $type = "succes";
    $erreur = false;
    // contrôles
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
    if(Disponibilite::couvertsReserves($pdo , $date_reservation)  != "ok") {
        $message = Disponibilite::couvertsReserves($pdo , $date_reservation);
        $erreur = true;
    }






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
