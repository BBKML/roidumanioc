<?php

namespace App\Filament\Espace\Pages;

use App\Filament\Espace\Support\EspacePage;
use App\Models\Collaboration;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Ancienne page « Ma collaboration » (`/mon-espace/collaborations/{collaboration}`) : depuis
 * la simplification du parcours (Demande → Discussion → Accord → Reçu), tout se passe sur la
 * page de l'affaire (ConnectionRequestDetail). Cette adresse reste valable — e-mails,
 * notifications, liens du back-office — et y renvoie, après le même contrôle d'accès.
 */
class CollaborationDetail extends EspacePage
{
    use AuthorizesRequests;

    protected static ?string $slug = 'collaborations/{collaboration}';

    protected static bool $shouldRegisterNavigation = false;

    public function mount(Collaboration $collaboration): void
    {
        $this->authorize('view', $collaboration);

        abort_unless($collaboration->connection_request_id, 404);

        throw new HttpResponseException(redirect()->to(
            ConnectionRequestDetail::getUrl(['connectionRequest' => $collaboration->connection_request_id])
        ));
    }
}
