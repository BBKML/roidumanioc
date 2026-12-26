<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Http\Response;

/**
 * Page publique d'un certificat : sert à la fois de version imprimable (l'apprenant
 * l'enregistre en PDF depuis son navigateur) et de page de VÉRIFICATION pour un tiers qui
 * en reçoit le lien. Jamais indexée par les moteurs de recherche (nom de l'apprenant).
 */
class CertificateController extends Controller
{
    public function show(Certificate $certificate): Response
    {
        return response()
            ->view('certificates.show', [
                'certificate' => $certificate->load('formation'),
                'isOwner' => auth()->id() === $certificate->user_id,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
