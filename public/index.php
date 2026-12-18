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

    function verifierR3($debut, $dateJour) {
        $a = new DateTime($dateJour);
        $b = new DateTime($debut);
        $ecart = (int) $a->diff($b)->format('%r%a');

        if ($ecart < 2) {
            return "R3 : la réservation doit commencer au moins 2 jours après la date du jour.";
        }
        return "";
    }

    function couvertsReserves($pdo, $jour) {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
            FROM reservations
            WHERE statut = 'confirmee'
            AND date_debut <= :jour
            AND date_fin >= :jour"
        );
        $stmt->execute([':jour' => $jour]);
        return (int) $stmt->fetchColumn();
    }

    function verifierR4($pdo, $debut, $fin, $couverts) {
        $jour = new DateTime($debut);
        $dernier = new DateTime($fin);

        while ($jour <= $dernier) {
            $texte = $jour->format('Y-m-d');
            $dejaReserves = couvertsReserves($pdo, $texte);

            if ($dejaReserves + $couverts > 120) {
                return "R4 : plus assez de places le " . $texte . " (déjà " . $dejaReserves . " couverts, maximum 120).";
            }
            $jour->modify('+1 day');
        }
        return "";
    }

    function calculerMontant($prixCouvert, $couverts, $debut, $fin, $dateJour) {
        $d1 = new DateTime($debut);
        $d2 = new DateTime($fin);
        $nbJours = (int) $d1->diff($d2)->format('%a') + 1;

        $repas = $couverts * $nbJours;

        $montant = $repas * $prixCouvert;

        $aujourdhui = new DateTime($dateJour);
        $ecart = (int) $aujourdhui->diff($d1)->format('%r%a');
        if ($ecart >= 2 && $ecart <= 4) {
            $montant = $montant + intdiv($montant * 10, 100);
        }

        if ($repas >= 100) {
            $montant = $montant - intdiv($montant * 10, 100);
        }

        $montant = intdiv($montant + 99, 100) * 100;

    return $montant;
}


$dateValide = function (string $texte): bool {
    $d = DateTime::createFromFormat('!Y-m-d', $texte);
    return $d !== false && $d->format('Y-m-d') === $texte;
};

Flight::route('POST /reserver', function () use ($dateValide) {
    $pdo = Database::connexion();
    $sql = 'INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, date_reservation, montant) VALUES (?, ?, ?, ?, ?, ?, ?)';
    $donnees = Flight::request()->data->getData();

    $refuser = function (string $message) use ($pdo, $donnees) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $message,
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $donnees['date_jour'] ?? '',
        ]);
    };

    $client = trim($donnees['client'] ?? '');
    $longueur = mb_strlen($client);
    if ($longueur < 1 || $longueur > 40) {
        $refuser('R1 : le nom doit avoir de 1 à 40 caractères.');
        return;
    }

    $couverts = $donnees['couverts'] ?? '';

    if (!ctype_digit($couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
        $refuser('R1 : Les couverts doivent être un entier de 1 à 50.');
        return;
    }

    $menu = $donnees['menu'] ?? '';
    $stmt = $pdo->prepare('SELECT code FROM menus WHERE code = :menu');
    $stmt->execute([':menu' => $menu]);
    $trouve = $stmt->fetchColumn();
    if ($trouve === false) {
        $refuser('R1 : Menu inexistant.');
        return;
    }

    $date_debut = $donnees['date_debut'] ?? '';
    $date_fin = $donnees['date_fin'] ?? '';
    $date_jour = $donnees['date_jour'] ?? '';

    $dateValide = function (string $texte): bool {
        $d = DateTime::createFromFormat('!Y-m-d', $texte);
        return $d !== false && $d->format('Y-m-d') === $texte;
    };

    if (!$dateValide($date_debut) || !$dateValide($date_fin)) {
        $refuser('R2 : les dates doivent exister et être au format AAAA-MM-JJ.');
        return;
    }
    if ($date_fin < $date_debut) {
        $refuser('R2 : la date de fin ne peut pas être avant la date de début.');
        return;
    }
    $debut = new DateTime($date_debut);
    $fin = new DateTime($date_fin);
    $duree = (int) $debut->diff($fin)->format('%a') + 1;

    if ($duree > 5) {
        $refuser('R2 : la durée est au plus de 5 jours.');
        return;
    }

    $erreurR3 = verifierR3($date_debut, $date_jour);
    if ($erreurR3 != '') {
        $refuser($erreurR3);
        return;
    }

    $erreurR4 = verifierR4($pdo, $date_debut, $date_fin, (int) $couverts);
    if ($erreurR4 != '') {
        $refuser($erreurR4);
        return;
    }

    $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $stmt->execute([':code' => $menu]);
    $prix = (int) $stmt->fetchColumn();

    $montant = calculerMontant($prix, (int) $couverts, $date_debut, $date_fin, $date_jour);

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$client, $menu, $couverts, $date_debut, $date_fin, $date_jour, $montant]);
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' =>         'message' => 'Réservation enregistrée! Montant : ' . number_format($montant, 0, '', ' ') . ' Ar',       // texte affiché en haut de page
        'type' => 'succes',       
        'saisie' => [],           
        'dateJour' => $date_jour,
    ]);
});


Flight::route('POST /annuler/@id', function (string $id) use ($dateValide) {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();
    $date_jour = trim((string) ($donnees['date_jour'] ?? ''));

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

    if (!$dateValide($date_jour)) {
        $refuser('R8 : date du jour invalide.');
        return;
    }

    $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $reservation = $stmt->fetch();

    if ($reservation === false) {
        $refuser('R8 : réservation inconnue.');
        return;
    }

    if ($reservation['statut'] === 'annulee') {
        $refuser('R8 : cette réservation est déjà annulée.');
        return;
    }

    $ecart = (int) (new DateTime($date_jour))
        ->diff(new DateTime($reservation['date_debut']))
        ->format('%r%a');

    if ($ecart < 0) {
        $refuser('R8 : la réservation a déjà commencé.');
        return;
    }

    if ($ecart >= 7) {
        $pourcentage = 100;
    } elseif ($ecart >= 3) {
        $pourcentage = 50;
    } else {
        $pourcentage = 0;
    }

    $remboursement = intdiv((int) $reservation['montant'] * $pourcentage, 100);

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


Flight::start();
