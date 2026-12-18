<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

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
    $pdo = Database::connexion();
    $sql = 'INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, date_reservation, montant) VALUES (?, ?, ?, ?, ?, ?, ?)';
    $client = Flight::request()->data->client;
    $couverts = Flight::request()->data->couverts;
    $menu = Flight::request()->data->menu;
    $date_debut = Flight::request()->data->date_debut;
    $date_fin = Flight::request()->data->date_fin;
    $date_jour = Flight::request()->data->date_jour;
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$client, $menu, $couverts, $date_debut, $date_fin, $date_jour, 0]);
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => 'Révervation enregistrée!',        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => $date_jour,
    ]);
});

Flight::start();
