<?php

namespace App\Livewire\Admin;

use App\Models\Collaboration;
use App\Models\CommunityPost;
use App\Models\ContactMessage;
use App\Models\Conversation;
use App\Models\CropOrder;
use App\Models\MarketplaceListing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProducerProfile;
use App\Models\RegistrationLead;
use Livewire\Component;

/**
 * Navigation latérale du back-office — compteurs rafraîchis en quasi-temps réel
 * (wire:poll), sans websocket.
 */
class Nav extends Component
{
    public function render()
    {
        $badges = [
            'admin.payments' => Payment::where('status', 'a_verifier')->count(),
            'admin.orders' => Order::where('status', 'validee')->count(),
            'admin.messages' => ContactMessage::where('status', 'nouveau')->count(),
            'admin.marketplace' => MarketplaceListing::where('status', 'en_attente')->count(),
            'admin.community' => CommunityPost::where('status', 'signale')->count(),
            'admin.registration-leads' => RegistrationLead::where('status', 'nouveau')->count(),
            'admin.conversations' => Conversation::query()
                ->whereHas('messages', fn ($q) => $q->where('contains_flagged_content', true), '>=', Conversation::FLAG_THRESHOLD)
                ->count(),
            'admin.producers' => ProducerProfile::whereNull('verified_at')->count(),
            'admin.collaborations' => Collaboration::where('status', 'litige')->count(),
            // Parcours simplifié (§7) : l'admin n'agit plus qu'en cas de litige, jamais sur le
            // déroulement normal d'une commande — le badge ne compte donc plus que ça (avant :
            // comptait aussi les commandes en attente de validation admin, pouvoir supprimé).
            'admin.crop-orders' => CropOrder::where('status', 'litige')->count(),
        ];

        // Ordre des groupes réorganisé par fréquence d'usage réelle (demande explicite,
        // plan validé avant application — même méthode que pour l'apprenant) : "Pilotage"
        // reste premier (files d'action quotidiennes, "Vue d'ensemble" déjà épinglée en
        // tête). "Mise en relation" — "le cœur de la V1" (§14) : supervision continue des
        // producteurs/acheteurs/offres/demandes/collaborations — passe AVANT "Contenu",
        // qui reste surtout du paramétrage ponctuel une fois le site en place. "Gestion"
        // (membres, etc.) garde une fréquence intermédiaire entre les deux. "Campagnes"
        // (le plus occasionnel/saisonnier) reste en dernier avant "Mon compte".
        $nav = [
            'Pilotage' => [
                ['admin.dashboard', "Vue d'ensemble", 'grid'],
                ['admin.payments', 'Paiements à vérifier', 'wallet'],
                ['admin.orders', 'Commandes', 'cart'],
                ['admin.messages', 'Messages reçus', 'chat'],
                ['admin.conversations', 'Conversations signalées', 'flag'],
            ],
            'Mise en relation' => [
                // Plus de "Chiffres de la mise en relation" ici : ces agrégats vivent
                // désormais dans le tableau de bord unique (admin.dashboard, Phase 16) —
                // sinon deux écrans candidats au titre de "vue d'ensemble" dans le même
                // menu, exactement le défaut corrigé côté apprenant en Phase 15.
                ['admin.producers', 'Producteurs', 'award'],
                ['admin.buyers', 'Acheteurs', 'basket'],
                ['admin.crop-offers', 'Offres', 'box'],
                ['admin.buyer-needs', 'Besoins', 'target'],
                ['admin.connection-requests', 'Demandes', 'link'],
                ['admin.collaborations', 'Collaborations', 'leaf'],
                ['admin.reviews', 'Avis', 'flag'],
                ['admin.crop-orders', 'Commandes producteur', 'cart'],
            ],
            'Gestion' => [
                ['admin.members', 'Membres', 'users'],
                ['admin.newsletter', 'Infolettre', 'spark'],
                ['admin.activity', "Journal d'activité", 'grid'],
                ['admin.settings', 'Paramètres', 'gear'],
            ],
            'Contenu' => [
                ['admin.content', 'Contenu du site', 'layout'],
                ['admin.formations', 'Formations', 'book'],
                ['admin.marketplace', 'Marketplace', 'spark'],
                ['admin.shop', 'Boutique officielle', 'box'],
                ['admin.events', 'Événements', 'calendar'],
                ['admin.community', 'Communauté', 'chat'],
            ],
            'Campagnes' => [
                ['admin.registration-forms', "Formulaires d'inscription", 'link'],
                ['admin.registration-leads', 'Prospects', 'users'],
            ],
            // Toujours le tout dernier groupe (même patron que côté apprenant) : "Mon
            // compte" n'est pas une activité opérationnelle, il ne doit jamais se retrouver
            // au milieu des autres groupes selon leur fréquence d'usage.
            'Compte' => [
                ['account.edit', 'Mon compte', 'users'],
            ],
        ];

        return view('livewire.admin.nav', [
            'nav' => $nav,
            'badges' => $badges,
            'current' => request()->route()?->getName(),
        ]);
    }
}
