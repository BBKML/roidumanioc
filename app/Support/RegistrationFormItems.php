<?php

namespace App\Support;

/**
 * Les blocs « à points » d'un formulaire de campagne (objectifs, programme, tarif…) sont
 * stockés en texte brut — `## sous-titre`, `**partie en gras** suite` — et lus par
 * `RegistrationForm::renderLines()`. L'admin ne tape jamais cette syntaxe : il édite une
 * liste de points, convertie dans les deux sens ici (une seule implémentation, utilisée par
 * l'éditeur Filament et l'ancien éditeur Livewire).
 *
 * Un point = ['type' => 'text'|'heading', 'label' => string, 'text' => string].
 */
final class RegistrationFormItems
{
    /** @return list<array{type: string, label: string, text: string}> */
    public static function parse(?string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $text))
            ->map(fn ($line) => trim($line))
            ->filter(fn ($line) => $line !== '')
            ->map(function (string $line) {
                if (str_starts_with($line, '##')) {
                    return ['type' => 'heading', 'label' => '', 'text' => ltrim(substr($line, 2))];
                }
                if (preg_match('/^\*\*(.+?)\*\*\s*(.*)$/s', $line, $m)) {
                    return ['type' => 'text', 'label' => $m[1], 'text' => $m[2]];
                }

                return ['type' => 'text', 'label' => '', 'text' => $line];
            })
            ->values()
            ->all();
    }

    public static function serialize(?array $items): string
    {
        return collect($items ?? [])
            ->map(function ($item) {
                if (! is_array($item)) {
                    return null;
                }
                $text = trim((string) ($item['text'] ?? ''));
                if (($item['type'] ?? 'text') === 'heading') {
                    return $text !== '' ? '## '.$text : null;
                }
                $label = trim((string) ($item['label'] ?? ''));
                if ($label === '') {
                    return $text !== '' ? $text : null;
                }
                if ($text === '') {
                    return "**{$label}**";
                }
                // Pas d'espace avant une virgule/point qui doit rester collé au gras (ex : "**Titre**, suite").
                // Le français met en revanche une espace avant : ; ! ? — on la garde (comportement par défaut).
                $glue = preg_match('/^[,.)]/u', $text) ? '' : ' ';

                return "**{$label}**{$glue}{$text}";
            })
            ->filter()
            ->implode("\n");
    }
}
