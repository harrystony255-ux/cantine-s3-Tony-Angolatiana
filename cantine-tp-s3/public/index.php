<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

   Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,
        'type' => 'succes',
        'saisie' => [
            'client'     => 'Rakoto',
            'menu'       => 'classique',
            'couverts'   => '20',
            'date_debut' => '2026-04-10',
            'date_fin'   => '2026-04-10',
        ],
        'dateJour' => '2026-03-02',
    ]);
});


function afficherAccueil(string $message, string $type, array $saisie, string $dateJour): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

function verifierR1(PDO $pdo, array $saisie): ?string
{
    $client = trim($saisie['client']);
    $longueur = mb_strlen($client);
    if ($longueur < 1 || $longueur > 40) {
        return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
    }

    // Couverts : uniquement des chiffres (refuse "abc", "12,5", "-3", ""), puis entre 1 et 50
    $couverts = trim($saisie['couverts']);
    if (!ctype_digit($couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
        return 'R1 : le nombre de couverts par jour doit être un entier de 1 à 50.';
    }

    // Menu : il doit exister dans la table menus (requête préparée)
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
    $stmt->execute([':code' => $saisie['menu']]);
    if ((int) $stmt->fetchColumn() === 0) {
        return 'R1 : ce menu n\'existe pas.';
    }

    return null;
}

function lireDate(string $texte): ?DateTime
{
    $d = DateTime::createFromFormat('!Y-m-d', $texte);

    // createFromFormat accepte parfois des dates "corrigées" (2026-02-30 devient 2026-03-02).
    // On compare donc avec le texte d'origine pour refuser tout ce qui n'existe pas vraiment.
    if ($d === false || $d->format('Y-m-d') !== $texte) {
        return null;
    }

    return $d;
}

function verifierR2(array $saisie): ?string
{
    $debut = lireDate(trim($saisie['date_debut']));
    $fin = lireDate(trim($saisie['date_fin']));

    // Format AAAA-MM-JJ et date qui existe vraiment
    if ($debut === null || $fin === null) {
        return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister vraiment.';
    }

    // Écart signé en jours entre le début et la fin (négatif si la fin est avant le début)
    $ecart = (int) $debut->diff($fin)->format('%r%a');

    if ($ecart < 0) {
        return 'R2 : la date de fin ne peut pas être avant la date de début.';
    }

    // Écart de 4 = 5 jours, car on compte le premier et le dernier jour
    if ($ecart + 1 > 5) {
        return 'R2 : la durée est de 5 jours au plus.';
    }

    return null;
}

function verifierR3(array $saisie, string $dateJour): ?string
{
    $jour = lireDate(trim($dateJour));
    $debut = lireDate(trim($saisie['date_debut']));   // déjà validée par R2

    // La date du jour vient aussi du formulaire : elle peut être fausse
    if ($jour === null || $debut === null) {
        return 'R3 : la date du jour doit être au format AAAA-MM-JJ et exister vraiment.';
    }

    // Nombre de jours entre la date du jour et le premier jour de la réservation
    $ecart = (int) $jour->diff($debut)->format('%r%a');

    if ($ecart < 2) {
        return 'R3 : la réservation doit commencer au moins 2 jours après la date du jour.';
    }

    return null;
}

const CAPACITE_JOUR = 120;

function verifierR4(PDO $pdo, array $saisie): ?string
{
    $debut = lireDate(trim($saisie['date_debut']));   // déjà validées par R2
    $fin = lireDate(trim($saisie['date_fin']));
    $demandes = (int) trim($saisie['couverts']);       // déjà validé par R1

    // Couverts déjà réservés un jour donné : uniquement les réservations CONFIRMÉES
    // dont la période contient ce jour. COALESCE donne 0 quand il n'y en a aucune.
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(couverts), 0)
         FROM reservations
         WHERE statut = 'confirmee'
           AND date_debut <= :jour
           AND date_fin >= :jour"
    );

    // On passe en revue chaque jour, du premier au dernier
    for ($jour = clone $debut; $jour <= $fin; $jour->modify('+1 day')) {
        $stmt->execute([':jour' => $jour->format('Y-m-d')]);
        $dejaReserves = (int) $stmt->fetchColumn();

        // Un seul jour en dépassement suffit à refuser toute la demande
        if ($dejaReserves + $demandes > CAPACITE_JOUR) {
            return 'R4 : plus assez de places le ' . $jour->format('Y-m-d')
                . ' (' . $dejaReserves . ' couverts déjà réservés, capacité '
                . CAPACITE_JOUR . ' par jour).';
        }
    }

    return null;
}

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();

    $saisie = [
        'client'     => (string) ($donnees['client'] ?? ''),
        'menu'       => (string) ($donnees['menu'] ?? ''),
        'couverts'   => (string) ($donnees['couverts'] ?? ''),
        'date_debut' => (string) ($donnees['date_debut'] ?? ''),
        'date_fin'   => (string) ($donnees['date_fin'] ?? ''),
    ];
    $dateJour = (string) ($donnees['date_jour'] ?? '');

    // Contrôles, dans l'ordre : R1, puis (bientôt) R2, R3, R4. Le premier refus s'affiche seul.
    $erreur = verifierR1($pdo, $saisie);
    if ($erreur !== null) {
        afficherAccueil($erreur, 'erreur', $saisie, $dateJour);
        return;
    }
    afficherAccueil('Saisies valides.', 'succes', $saisie, $dateJour);

    $erreur = verifierR2($saisie);
    if ($erreur !== null) {
        afficherAccueil($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    $erreur = verifierR3($saisie, $dateJour);
    if ($erreur !== null) {
        afficherAccueil($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    $erreur = verifierR4($pdo, $saisie);
    if ($erreur !== null) {
        afficherAccueil($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    // Tout est correct : on enregistre (montant = 0 pour l'instant, le prix arrive au niveau 2)
    $stmt = $pdo->prepare(
        "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES
            (:client, :menu, :couverts, :debut, :fin, 0, 'confirmee', :date_reservation)"
    );
    $stmt->execute([
        ':client' => trim($saisie['client']),
        ':menu' => $saisie['menu'],
        ':couverts' => (int) trim($saisie['couverts']),
        ':debut' => trim($saisie['date_debut']),
        ':fin' => trim($saisie['date_fin']),
        ':date_reservation' => trim($dateJour),
    ]);

    $numero = $pdo->lastInsertId();
    afficherAccueil('Réservation n° ' . $numero . ' enregistrée.', 'succes', $saisie, $dateJour);
});


Flight::start();