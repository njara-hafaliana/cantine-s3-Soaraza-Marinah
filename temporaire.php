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


