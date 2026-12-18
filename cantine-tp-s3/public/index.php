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

Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();

    $saisie = [
        'client'     => (string) ($donnees['client'] ?? ''),
        'menu'       => (string) ($donnees['menu'] ?? ''),
        'couverts'   => (string) ($donnees['couverts'] ?? ''),
        'date_debut' => (string) ($donnees['date_debut'] ?? ''),
        'date_fin'   => (string) ($donnees['date_fin'] ?? ''),
    ];
    $dateJour = (string) ($donnees['date_jour'] ?? '');

    afficherAccueil('Formulaire reçu pour : ' . $saisie['client'], 'succes', $saisie, $dateJour);
});


Flight::start();