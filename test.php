<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Fonction utilitaire : une date AAAA-MM-JJ existe-t-elle vraiment ?
$dateValide = function (string $texte): bool {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $texte);
    return $d !== false && $d->format('Y-m-d') === $texte;
};

Flight::route('POST /annuler/@id', function (string $id) use ($dateValide) {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();
    $date_jour = trim((string) ($donnees['date_jour'] ?? ''));

    // Helper : réafficher la page avec un message d'erreur
    $refuser = function (string $message) use ($pdo, $date_jour) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus'        => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message'      => $message,
            'type'         => 'erreur',
            'saisie'       => [],
            'dateJour'     => $date_jour,
        ]);
    };

    // Helper : réafficher la page avec un message de succès
    $reussir = function (string $message) use ($pdo, $date_jour) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus'        => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message'      => $message,
            'type'         => 'succes',
            'saisie'       => [],
            'dateJour'     => $date_jour,
        ]);
    };

    // 0) La date du jour doit être une vraie date (AAAA-MM-JJ)
    if (!$dateValide($date_jour)) {
        $refuser('R8 : date du jour invalide.');
        return;
    }

    // 1) Réservation existante ?
    $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $reservation = $stmt->fetch();

    if ($reservation === false) {
        $refuser('R8 : réservation inconnue.');
        return;
    }

    // 2) Déjà annulée ?
    if ($reservation['statut'] === 'annulee') {
        $refuser('R8 : cette réservation est déjà annulée.');
        return;
    }

    // 3) Écart entre la date du jour et le premier jour (négatif = déjà commencé)
    $ecart = (int) (new DateTimeImmutable($date_jour))
        ->diff(new DateTimeImmutable($reservation['date_debut']))
        ->format('%r%a');

    if ($ecart < 0) {
        $refuser('R8 : la réservation a déjà commencé.');
        return;
    }

    // 4) Barème de remboursement (division entière : pas de virgule)
    if ($ecart >= 7) {
        $pourcentage = 100;
    } elseif ($ecart >= 3) {
        $pourcentage = 50;
    } else {
        $pourcentage = 0;
    }

    $remboursement = intdiv((int) $reservation['montant'] * $pourcentage, 100);

    // 5) On ne supprime rien : on change le statut et on note l'annulation
    $upd = $pdo->prepare(
        'UPDATE reservations
            SET statut = :statut,
                date_annulation = :date_annulation,
                remboursement   = :remboursement
        WHERE id = :id'
    );
    $upd->execute([
        ':statut'          => 'annulee',
        ':date_annulation' => $date_jour,
        ':remboursement'   => $remboursement,
        ':id'              => $id,
    ]);

    $reussir("Réservation n° {$id} annulée. Remboursement : {$remboursement} Ar ({$pourcentage} %).");
});