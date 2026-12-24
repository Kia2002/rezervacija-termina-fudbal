<?php

return [
    'required' => 'Polje :attribute je obavezno.',
    'string' => 'Polje :attribute mora biti tekst.',
    'integer' => 'Polje :attribute mora biti ceo broj.',
    'numeric' => 'Polje :attribute mora biti broj.',
    'boolean' => 'Polje :attribute mora biti da ili ne.',
    'email' => 'Polje :attribute mora biti ispravna email adresa.',
    'unique' => 'Vrednost polja :attribute je već zauzeta.',
    'confirmed' => 'Potvrda za polje :attribute se ne poklapa.',
    'after' => 'Polje :attribute mora biti u budućnosti.',
    'date_format' => 'Polje :attribute mora biti u formatu :format.',
    'enum' => 'Izabrana vrednost za polje :attribute nije ispravna.',
    'min' => [
        'numeric' => 'Polje :attribute mora biti najmanje :min.',
        'string' => 'Polje :attribute mora imati najmanje :min karaktera.',
    ],
    'max' => [
        'numeric' => 'Polje :attribute može biti najviše :max.',
        'string' => 'Polje :attribute može imati najviše :max karaktera.',
    ],
    'between' => [
        'numeric' => 'Polje :attribute mora biti između :min i :max.',
    ],
    'attributes' => [
        'name' => 'ime',
        'email' => 'email',
        'password' => 'lozinka',
        'city' => 'grad',
        'address' => 'adresa',
        'description' => 'opis',
        'players_per_team' => 'broj igrača po timu',
        'is_indoor' => 'zatvoren teren',
        'price_per_hour' => 'cena po satu',
        'starts_at' => 'početak termina',
        'hours' => 'broj sati',
        'date' => 'datum',
        'rating' => 'ocena',
        'comment' => 'komentar',
        'role' => 'uloga',
    ],
];
