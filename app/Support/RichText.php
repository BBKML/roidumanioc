<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Rendu du contenu d'une leçon. Les anciennes leçons stockent du texte brut (sauts de ligne) ;
 * les nouvelles, du HTML produit par l'éditeur riche de l'admin. Dans les deux cas la sortie
 * est sûre : texte échappé, ou HTML passé à l'assainisseur (balises sûres seulement — pas de
 * script, pas d'attribut d'événement, pas d'URL javascript:).
 */
final class RichText
{
    public static function toHtml(?string $content): HtmlString
    {
        $content = (string) $content;

        if (trim($content) === '') {
            return new HtmlString('');
        }

        if (! self::looksLikeHtml($content)) {
            return new HtmlString(nl2br(e($content)));
        }

        return new HtmlString(Str::sanitizeHtml($content));
    }

    public static function looksLikeHtml(string $content): bool
    {
        return (bool) preg_match('/<\s*(p|h[1-6]|ul|ol|li|strong|em|a|br|blockquote|div|span|table|img|hr|pre|code)\b/i', $content);
    }

    /** Texte brut (résumés, aperçu) quelle que soit la forme stockée. */
    public static function plain(?string $content, int $limit = 160): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['<br>', '</p>', '</li>'], ' ', (string) $content))));

        return Str::limit(html_entity_decode($text, ENT_QUOTES | ENT_HTML5), $limit);
    }
}
