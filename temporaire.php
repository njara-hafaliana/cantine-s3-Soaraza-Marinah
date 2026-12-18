<?php

function dateValide($texte) {
    $d = DateTime::createFromFormat('!Y-m-d', $texte);
    return $d !== false && $d->format('Y-m-d') === $texte;
}

function verifierR2($debut, $fin) {
    if (!dateValide($debut) || !dateValide($fin)) {
        return "R2 : les dates doivent être au format AAAA-MM-JJ et exister.";
    }
    if ($fin < $debut) {
        return "R2 : la date de fin ne peut pas être avant la date de début.";
    }
    // durée : premier et dernier jour compris => écart + 1
    $a = new DateTime($debut);
    $b = new DateTime($fin);
    $nbJours = (int) $a->diff($b)->format('%r%a') + 1;

    if ($nbJours > 5) {
        return "R2 : la durée ne peut pas dépasser 5 jours.";
    }
    return "";
}



// Couverts déjà réservés (réservations confirmées) pour un jour donné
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

// R4 : on teste chaque jour de la période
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