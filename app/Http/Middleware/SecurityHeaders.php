<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité HTTP sur toutes les réponses web.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Fichiers servis (preuves de paiement, pièces jointes de leçon, exports CSV) : pas de
        // CSP de page, qui casserait le lecteur PDF du navigateur — mais jamais de
        // « devinette » du type (un fichier piégé ne doit pas être lu comme une page web) ni
        // d'affichage dans un cadre d'un autre site.
        if ($response->headers->has('Content-Disposition')) {
            $response->headers->set('X-Content-Type-Options', 'nosniff', false);
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);

            return $response;
        }

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=(), payment=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'X-Permitted-Cross-Domain-Policies' => 'none',
            // CSP volontairement modérée : on verrouille l'injection d'objets, les <base> et
            // les cibles de formulaire, on autorise l'embarquement vidéo (YouTube/Vimeo/Bunny).
            // (pas de restriction script-src : Livewire/Alpine ont besoin de eval + inline)
            'Content-Security-Policy' => implode('; ', [
                "default-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'self'",
                "img-src 'self' data: https: blob:",
                "media-src 'self' blob:",
                "font-src 'self' https://fonts.gstatic.com",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
                // blob: : le sachet 3D de /placali (three.js) lit les images de son modèle
                // par fetch() sur une adresse blob: que la page crée elle-même.
                "connect-src 'self' blob:",
                // Le champ photo du back-office (FilePond, Filament) prépare l'aperçu d'une
                // image dans un « worker » créé depuis une adresse blob: de la page elle-même ;
                // sans cette ligne, la CSP le bloquait (repli sur script-src).
                "worker-src 'self' blob:",
                "frame-src 'self' https://www.youtube-nocookie.com https://www.youtube.com https://player.vimeo.com https://iframe.mediadelivery.net",
            ]),
        ];

        // HSTS uniquement en HTTPS (production).
        if ($request->secure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $key => $value) {
            $response->headers->set($key, $value, false);
        }

        return $response;
    }
}
