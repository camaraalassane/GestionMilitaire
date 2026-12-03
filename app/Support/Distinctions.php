<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Diplômes et décorations d'un militaire : liste JSON d'éléments
 * { nom, date_obtention (AAAA-MM-JJ), ecole | lieu }.
 * Les anciennes saisies (texte libre ou liste de noms) restent lisibles.
 */
class Distinctions
{
    public const LIEU_DIPLOME = 'ecole';
    public const LIEU_DECORATION = 'lieu';

    /** Champ du militaire => clé du lieu. */
    public const CHAMPS = [
        'diplomes_academiques' => self::LIEU_DIPLOME,
        'decorations' => self::LIEU_DECORATION,
    ];

    /** @return array<int, array{nom: string, date_obtention: ?string}> */
    public static function parse($val, string $champLieu): array
    {
        if ($val === null || $val === '') {
            return [];
        }

        $liste = null;
        if (is_array($val)) {
            $liste = $val;
        } else {
            $trimmed = trim((string) $val);
            if (str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']')) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    $liste = $decoded;
                }
            }
            if ($liste === null) {
                $liste = str_contains($trimmed, "\n")
                    ? array_map(fn ($l) => preg_replace('/^[-•*]\s*/u', '', trim($l)), explode("\n", $trimmed))
                    : [$trimmed];
            }
        }

        $resultat = [];
        foreach ($liste as $item) {
            $element = is_array($item)
                ? [
                    'nom' => self::texte($item['nom'] ?? ''),
                    'date_obtention' => self::date($item['date_obtention'] ?? null),
                    $champLieu => self::texte($item[$champLieu] ?? ''),
                ]
                : ['nom' => self::texte($item), 'date_obtention' => null, $champLieu => ''];

            if ($element['nom'] !== '') {
                $resultat[] = $element;
            }
        }

        return $resultat;
    }

    /** Valeur reçue du formulaire -> JSON à enregistrer (null si vide). */
    public static function normaliser($val, string $champLieu): ?string
    {
        $liste = self::parse($val, $champLieu);

        return $liste ? json_encode($liste, JSON_UNESCAPED_UNICODE) : null;
    }

    /** Texte lisible : « Licence (12/03/2020, Université X) ; Bac (2015) ». */
    public static function format($val, string $champLieu, bool $numeroter = false): string
    {
        $liste = self::parse($val, $champLieu);
        $morceaux = [];
        foreach ($liste as $i => $e) {
            $details = array_filter([
                $e['date_obtention'] ? Carbon::parse($e['date_obtention'])->format('d/m/Y') : null,
                $e[$champLieu] ?: null,
            ]);
            $texte = $e['nom'] . ($details ? ' (' . implode(', ', $details) . ')' : '');
            $morceaux[] = $numeroter && count($liste) > 1 ? ($i + 1) . '. ' . $texte : $texte;
        }

        return implode($numeroter ? ' ; ' : ', ', $morceaux);
    }

    private static function texte($v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
    }

    private static function date($v): ?string
    {
        $v = self::texte($v);
        if ($v === '') {
            return null;
        }
        try {
            return Carbon::parse(substr($v, 0, 10))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
