@php
  $user = auth()->user();
  $railVisible = $isProducer || $isBuyer;
@endphp
<div class="mkt mkt-embedded">
  <div class="{{ $railVisible ? 'mkt-dash-grid' : '' }}">
    <div class="mkt-dash-main">

      <div class="mkt-dash-hero">
        <div>
          <h2>Bonjour {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->first() }} 🌱</h2>
          <p>Reprenez votre apprentissage là où vous vous êtes arrêté.</p>
          <p class="mkt-dash-hero-quote">« Chaque jour est une nouvelle opportunité de progresser ! »</p>
          <a class="mkt-btn white" style="margin-top:1rem" href="{{ route('learner.catalog') }}" wire:navigate>
            <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v16l7-2 7 2V4l-7 2-7-2z"/></svg>
            Parcourir le catalogue
          </a>
        </div>
        <div class="mkt-dash-hero-photo">
          {{-- Photo de profil ("Mon compte") si renseignée, sinon la photo générique par défaut. --}}
          <img src="{{ $user->avatarUrl() ?? asset('img/producteur-agent.jpg') }}" alt="">
        </div>
      </div>

      @if ($railVisible && $unreadMessages->isNotEmpty())
        {{-- Doit se remarquer dès la connexion, pas seulement dans la petite cloche du
             topbar (demande explicite) — placée juste après le bandeau d'accueil. --}}
        <div class="mkt-card pad-lg" style="border:2px solid var(--mkt-gold, #d4a418);background:var(--mkt-p50)">
          <div class="mkt-card-head">
            <h3 style="display:flex;align-items:center;gap:.5rem;margin:0">
              <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H9l-4 4V5z"/></svg>
              {{ $unreadMessages->count() }} nouveau{{ $unreadMessages->count() > 1 ? 'x' : '' }} message{{ $unreadMessages->count() > 1 ? 's' : '' }}
            </h3>
            <button type="button" wire:click="markAllMessagesRead" class="mkt-btn sm ghost">Tout marquer comme lu</button>
          </div>
          <ul class="reset" style="display:flex;flex-direction:column;gap:.6rem;margin:0">
            @foreach ($unreadMessages as $n)
              <li>
                <a href="{{ $n->data['url'] ?? '#' }}" wire:navigate wire:click="markMessageRead('{{ $n->id }}')"
                   style="display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:.7rem .9rem;background:var(--paper);border-radius:10px;border:1px solid var(--sand)">
                  <span style="min-width:0">
                    <b style="display:block;font-size:.86rem">{{ $n->data['message'] ?? $n->data['title'] ?? 'Nouveau message' }}</b>
                    <span class="muted" style="font-size:.74rem">{{ $n->created_at->diffForHumans() }}</span>
                  </span>
                  <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex:none"><path d="M9 6l6 6-6 6"/></svg>
                </a>
              </li>
            @endforeach
          </ul>
        </div>
      @endif

      @if ($enrolled->isNotEmpty() && ! $isProducer)
        <div class="grid g-2">
          @foreach ($enrolled as $enrollment)
            @php
              $f = $enrollment->formation;
              $total = $f->lessons->count();
              $done = $f->lessons->filter(fn ($l) => $completedLessonIds->has($l->id))->count();
              $pr = ['done' => $done, 'total' => $total, 'pct' => $total ? (int) round($done / $total * 100) : 0];
              $next = $f->lessons->first(fn ($l) => ! $completedLessonIds->has($l->id));
            @endphp
            <div class="mkt-card pad-lg" wire:key="enr-{{ $enrollment->id }}">
              <div style="display:flex;gap:1rem">
                @if ($f->image_path)
                  <img src="{{ $f->imageUrl() }}" alt="" style="width:96px;height:72px;border-radius:10px;object-fit:cover;object-position:center 20%;flex:none">
                @endif
                <div style="min-width:0">
                  <h3 style="font-size:1.05rem">{{ $f->title }}</h3>
                  <p class="muted" style="margin:.2rem 0 0;font-size:.8rem">{{ $pr['done'] }}/{{ $pr['total'] }} leçons · {{ $pr['pct'] }}%</p>
                </div>
              </div>
              <div class="progress" style="margin:1rem 0 .8rem"><i style="width:{{ $pr['pct'] }}%"></i></div>
              <div style="display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap">
                <span class="muted" style="font-size:.8rem">{{ $next ? 'Suivant : '.$next->title : 'Formation terminée 🎉' }}</span>
                <a class="mkt-btn sm" href="{{ route('learner.course', $f) }}" wire:navigate>{{ $pr['pct'] ? 'Continuer' : 'Commencer' }}</a>
              </div>
            </div>
          @endforeach
        </div>
      @endif

      @if ($pending->isNotEmpty())
        <div class="mkt-card">
          <div class="mkt-card-head"><h3>Paiement en cours de vérification</h3></div>
          @foreach ($pending as $enrollment)
            <div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem 0">
              <span>{{ $enrollment->formation->title }}</span>
              <x-adm.pill :status="$enrollment->status" />
            </div>
          @endforeach
          <p class="muted" style="font-size:.78rem;margin:.6rem 0 0">Votre accès s'active dès que notre équipe a vérifié le paiement (généralement sous quelques heures).</p>
        </div>
      @endif

      @if ($isProducer)
        @php $stars = $producerAverageRating ? number_format((float) $producerAverageRating, 1, ',', ' ').'/5' : '—'; @endphp
        <div class="mkt mkt-embedded">
          <div class="mkt-card-head">
            <h3 class="mkt-h2">Espace producteur — {{ $producerProfile->business_name }}</h3>
            <a href="{{ route('learner.producer.offers') }}" wire:navigate class="mkt-btn secondary sm">Mes offres →</a>
          </div>
          <div class="mkt-kpi-grid">
            <div class="mkt-kpi">
              <div class="mkt-kpi-top"><span class="mkt-kpi-label">Produits publiés</span><span class="mkt-kpi-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l9-5 9 5v8l-9 5-9-5z"/><path d="M3 8l9 5 9-5"/></svg></span></div>
              <div class="mkt-kpi-value">{{ $producerOffersPublishedCount }}</div>
              <div class="mkt-kpi-hint flat">{{ $producerOffersTotalCount }} au total</div>
            </div>
            <div class="mkt-kpi">
              <div class="mkt-kpi-top"><span class="mkt-kpi-label">Demandes reçues</span><span class="mkt-kpi-ic blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 15 15 9"/><path d="M11 6l1-1a4 4 0 0 1 6 6l-1 1"/><path d="M13 18l-1 1a4 4 0 0 1-6-6l1-1"/></svg></span></div>
              <div class="mkt-kpi-value">{{ $producerRequestsReceivedCount }}</div>
              <div class="mkt-kpi-hint {{ $producerRequestsPendingCount ? '' : 'flat' }}">{{ $producerRequestsPendingCount }} en attente</div>
            </div>
            <div class="mkt-kpi">
              <div class="mkt-kpi-top"><span class="mkt-kpi-label">Collaborations</span><span class="mkt-kpi-ic purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20c8 0 16-8 16-16-8 0-16 8-16 16z"/><path d="M4 20c2-6 6-10 12-12"/></svg></span></div>
              <div class="mkt-kpi-value">{{ $producerCollaborationsOngoing }}</div>
              <div class="mkt-kpi-hint flat">{{ $producerCollaborationsDone }} terminée(s)</div>
            </div>
            <div class="mkt-kpi">
              <div class="mkt-kpi-top"><span class="mkt-kpi-label">Note moyenne</span><span class="mkt-kpi-ic amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6-5.4-3-5.4 3 1.2-6-4.5-4.2 6.1-.7z"/></svg></span></div>
              <div class="mkt-kpi-value">{{ $stars }}</div>
              <div class="mkt-kpi-hint flat">{{ $producerReviewsCount }} avis</div>
            </div>
            <div class="mkt-kpi">
              <div class="mkt-kpi-top"><span class="mkt-kpi-label">Commandes</span><span class="mkt-kpi-ic red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.5 13h11L21 7H6"/></svg></span></div>
              <div class="mkt-kpi-value">{{ $producerCropOrdersActiveCount }}</div>
              <div class="mkt-kpi-hint {{ $producerCropOrdersPendingCount ? '' : 'flat' }}">{{ $producerCropOrdersPendingCount }} en attente de réponse</div>
            </div>
          </div>

          @if ($producerReceivedRequests->isNotEmpty())
            <p class="mkt-eyebrow" style="margin:1.4rem 0 .6rem">Demandes des acheteurs</p>
            <div class="mkt-table-wrap">
              <table class="mkt-table">
                <thead><tr><th>Produit</th><th>Acheteur</th><th>Statut</th><th>Date</th><th></th></tr></thead>
                <tbody>
                  @foreach ($producerReceivedRequests as $req)
                    <tr wire:key="dash-received-req-{{ $req->id }}">
                      <td>{{ $req->productLabel() }}</td>
                      <td class="mkt-muted">{{ $req->buyerProfile->company_name ?: 'Acheteur' }}</td>
                      <td><span class="mkt-badge">{{ $req->status->label() }}</span></td>
                      <td class="mkt-muted">{{ $req->updated_at->format('d/m/Y') }}</td>
                      <td style="text-align:right"><a href="{{ route('learner.requests.show', $req) }}" wire:navigate class="mkt-btn secondary sm">Voir →</a></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <a href="{{ route('learner.producer.requests') }}" wire:navigate class="mkt-btn ghost sm" style="margin-top:.8rem">Voir toutes les demandes reçues →</a>
          @endif

          @if ($producerCropOrdersActive->isNotEmpty())
            <p class="mkt-eyebrow" style="margin:1.4rem 0 .6rem">Commandes en cours</p>
            <div class="mkt-table-wrap">
              <table class="mkt-table">
                <thead><tr><th>Produit</th><th>Quantité</th><th>Acheteur</th><th>Statut</th><th>Date</th><th></th></tr></thead>
                <tbody>
                  @foreach ($producerCropOrdersActive as $order)
                    <tr wire:key="dash-crop-order-p-{{ $order->id }}">
                      <td>{{ $order->product_name }}</td>
                      <td class="mkt-muted">{{ rtrim(rtrim(number_format((float) $order->requested_quantity, 2, '.', ' '), '0'), '.') }} {{ $order->requested_unit }}</td>
                      <td class="mkt-muted">{{ $order->buyerProfile->company_name ?: 'Acheteur' }}</td>
                      <td><span class="mkt-badge">{{ $order->status->label() }}</span></td>
                      <td class="mkt-muted">{{ $order->updated_at->format('d/m/Y') }}</td>
                      <td style="text-align:right"><a href="{{ route('learner.crop-orders.show', $order) }}" wire:navigate class="mkt-btn secondary sm">Voir →</a></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <a href="{{ route('learner.orders') }}" wire:navigate class="mkt-btn ghost sm" style="margin-top:.8rem">Voir toutes les commandes reçues →</a>
          @endif

          @if ($producerActiveItems->isNotEmpty())
            <p class="mkt-eyebrow" style="margin:1.4rem 0 .6rem">En cours</p>
            <div class="mkt-table-wrap">
              <table class="mkt-table">
                <thead><tr><th>Produit</th><th>Partenaire</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                  @foreach ($producerActiveItems as $item)
                    <tr wire:key="dash-producer-{{ $item['url'] }}">
                      <td>{{ $item['label'] }}</td>
                      <td class="mkt-muted">{{ $item['otherParty'] }}</td>
                      <td><span class="mkt-badge">{{ $item['status']->label() }}</span></td>
                      <td style="text-align:right"><a href="{{ $item['url'] }}" wire:navigate class="mkt-btn secondary sm">Voir →</a></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
      @endif

      @if ($isBuyer)
        <div class="mkt mkt-embedded">
          <div class="mkt-card-head">
            <h3 class="mkt-h2">Espace acheteur</h3>
            <span>
              <a href="{{ route('learner.buyer.needs') }}" wire:navigate class="mkt-btn secondary sm">Mes besoins →</a>
              <a href="{{ route('learner.buyer.favorites') }}" wire:navigate class="mkt-btn secondary sm">Mes favoris →</a>
            </span>
          </div>
          <div class="mkt-kpi-grid">
            <div class="mkt-kpi">
              <div class="mkt-kpi-top"><span class="mkt-kpi-label">Besoins publiés</span><span class="mkt-kpi-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/></svg></span></div>
              <div class="mkt-kpi-value">{{ $buyerNeedsOpenCount }}</div>
              <div class="mkt-kpi-hint flat">{{ $buyerNeedsTotalCount }} au total</div>
            </div>
            <div class="mkt-kpi">
              <div class="mkt-kpi-top"><span class="mkt-kpi-label">Demandes reçues</span><span class="mkt-kpi-ic blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 15 15 9"/><path d="M11 6l1-1a4 4 0 0 1 6 6l-1 1"/><path d="M13 18l-1 1a4 4 0 0 1-6-6l1-1"/></svg></span></div>
              <div class="mkt-kpi-value">{{ $buyerRequestsReceivedCount }}</div>
              <div class="mkt-kpi-hint {{ $buyerRequestsPendingCount ? '' : 'flat' }}">{{ $buyerRequestsPendingCount }} en attente</div>
            </div>
            <div class="mkt-kpi">
              <div class="mkt-kpi-top"><span class="mkt-kpi-label">Collaborations</span><span class="mkt-kpi-ic purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20c8 0 16-8 16-16-8 0-16 8-16 16z"/><path d="M4 20c2-6 6-10 12-12"/></svg></span></div>
              <div class="mkt-kpi-value">{{ $buyerCollaborationsOngoing }}</div>
              <div class="mkt-kpi-hint flat">{{ $buyerCollaborationsDone }} terminée(s)</div>
            </div>
            <div class="mkt-kpi">
              <div class="mkt-kpi-top"><span class="mkt-kpi-label">Producteurs favoris</span><span class="mkt-kpi-ic amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.35-9.5-8.5C1 9 2.5 5.5 6 5c2-.3 3.7.8 6 3 2.3-2.2 4-3.3 6-3 3.5.5 5 4 3.5 7.5C19 16.65 12 21 12 21z"/></svg></span></div>
              <div class="mkt-kpi-value">{{ $buyerFavoritesCount }}</div>
            </div>
          </div>

          @if ($buyerCropOrdersActive->isNotEmpty())
            <p class="mkt-eyebrow" style="margin:1.4rem 0 .6rem">Mes commandes en cours</p>
            <div class="mkt-table-wrap">
              <table class="mkt-table">
                <thead><tr><th>Produit</th><th>Quantité</th><th>Producteur</th><th>Statut</th><th>Date</th><th></th></tr></thead>
                <tbody>
                  @foreach ($buyerCropOrdersActive as $order)
                    <tr wire:key="dash-crop-order-b-{{ $order->id }}">
                      <td>{{ $order->product_name }}</td>
                      <td class="mkt-muted">{{ rtrim(rtrim(number_format((float) $order->requested_quantity, 2, '.', ' '), '0'), '.') }} {{ $order->requested_unit }}</td>
                      <td class="mkt-muted">{{ $order->producerProfile->business_name }}</td>
                      <td><span class="mkt-badge">{{ $order->status->label() }}</span></td>
                      <td class="mkt-muted">{{ $order->updated_at->format('d/m/Y') }}</td>
                      <td style="text-align:right"><a href="{{ route('learner.crop-orders.show', $order) }}" wire:navigate class="mkt-btn secondary sm">Voir →</a></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <a href="{{ route('learner.orders') }}" wire:navigate class="mkt-btn ghost sm" style="margin-top:.8rem">Voir toutes mes commandes produits →</a>
          @endif

          @if ($buyerActiveItems->isNotEmpty())
            <p class="mkt-eyebrow" style="margin:1.4rem 0 .6rem">En cours</p>
            <div class="mkt-table-wrap">
              <table class="mkt-table">
                <thead><tr><th>Produit</th><th>Partenaire</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                  @foreach ($buyerActiveItems as $item)
                    <tr wire:key="dash-buyer-{{ $item['url'] }}">
                      <td>{{ $item['label'] }}</td>
                      <td class="mkt-muted">{{ $item['otherParty'] }}</td>
                      <td><span class="mkt-badge">{{ $item['status']->label() }}</span></td>
                      <td style="text-align:right"><a href="{{ $item['url'] }}" wire:navigate class="mkt-btn secondary sm">Voir →</a></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif

          @if ($buyerRecentOffers->isNotEmpty())
            @php $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA'; @endphp
            <p class="mkt-eyebrow" style="margin:1.4rem 0 .6rem">Offres récentes des producteurs</p>
            {{-- Mêmes informations que la carte du catalogue public (/produits) — demande
                 explicite : photo, grade qualité, note, zone, palier de prix, stock/MOQ. --}}
            <div class="mkt-grid">
              @foreach ($buyerRecentOffers as $offer)
                @php
                  $tier1 = $offer->priceTiers->first();
                  $displayPrice = $tier1?->price ?? $offer->price_indicative;
                  $rating = $offer->producerProfile->averageRating();
                @endphp
                <article class="mkt-product-card" wire:key="dash-offer-{{ $offer->id }}">
                  <a href="{{ route('products.show', $offer) }}" wire:navigate class="mkt-product-photo">
                    <img loading="lazy" src="{{ $offer->photos->first() ? asset('storage/'.$offer->photos->first()->path) : asset('img/champ-manioc.jpg') }}" alt="{{ $offer->product_name }}">
                    @if ($offer->quality_grade)
                      <span class="mkt-badge success">{{ $offer->quality_grade }}</span>
                    @endif
                  </a>
                  <div class="mkt-product-body">
                    <a href="{{ route('products.show', $offer) }}" wire:navigate class="mkt-product-title">
                      {{ $offer->product_name }}
                      @if ($offer->variety)<span class="mkt-muted" style="font-weight:400"> · {{ $offer->variety }}</span>@endif
                    </a>
                    <div class="mkt-product-meta">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 6-9 12-9 12S3 16 3 10a9 9 0 1 1 18 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                      {{ $offer->producerProfile->zone }}
                      @if ($offer->producerProfile->isVerified())<span title="Producteur vérifié">✅</span>@endif
                      @if ($rating)
                        <span class="mkt-rating" style="margin-left:auto">
                          <svg viewBox="0 0 20 20"><path d="M10 1l2.7 6 6.6.6-5 4.4 1.5 6.5L10 15l-5.8 3.5 1.5-6.5-5-4.4 6.6-.6z"/></svg>
                          {{ number_format($rating, 1) }}
                        </span>
                      @endif
                    </div>
                    <p class="mkt-muted" style="font-size:.8rem">{{ $offer->producerProfile->business_name }}</p>
                    <div class="mkt-product-price">
                      <b>{{ $displayPrice ? $fcfa($displayPrice) : 'Prix à convenir' }}</b>
                      <span class="unit">/ {{ $offer->unit->label() }}</span>
                      <div class="mkt-product-stock">
                        Disponible {{ number_format((float) $offer->quantity, 0, ',', ' ') }} {{ $offer->unit->label() }}
                        @if ($offer->min_order_quantity)
                          · MOQ {{ number_format((float) $offer->min_order_quantity, 0, ',', ' ') }} {{ $offer->unit->label() }}
                        @endif
                      </div>
                    </div>
                  </div>
                  <div class="mkt-product-actions stack-3">
                    <a href="{{ route('products.show', $offer) }}" wire:navigate class="mkt-btn secondary sm">Voir le produit</a>
                    <a href="{{ route('learner.buyer.offers.contact', $offer) }}" wire:navigate class="mkt-btn secondary sm">Demander un devis</a>
                    <a href="{{ route('learner.buyer.crop-orders.create', $offer) }}" wire:navigate class="mkt-btn sm">Commander</a>
                  </div>
                </article>
              @endforeach
            </div>
            <a href="{{ route('products.index') }}" wire:navigate class="mkt-btn ghost sm" style="margin-top:.8rem">Voir tout le catalogue →</a>
          @endif
        </div>
      @endif

      @if ($railVisible && $connectUnreadNotificationsCount > $unreadMessages->count())
        {{-- Notifications de mise en relation autres que des messages (demande acceptée,
             paiement déclaré…) — pas de bannière dédiée pour celles-ci (déjà couvertes par
             la cloche du topbar), juste un rappel discret qu'il y en a. --}}
        <div class="mkt-card" style="display:flex;align-items:center;gap:.6rem">
          <svg class="ic muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 17h14l-1.4-2.1A6 6 0 0 1 16.5 11V9a4.5 4.5 0 0 0-9 0v2a6 6 0 0 1-1.1 3.9L5 17z"/></svg>
          <span class="muted" style="font-size:.84rem">
            {{ $connectUnreadNotificationsCount - $unreadMessages->count() }} autre(s) notification(s) de mise en relation non lue(s) — voir la cloche en haut de page.
          </span>
        </div>
      @endif

      <div class="mkt-card">
        <div class="mkt-card-head"><h3>Prochains événements</h3><a class="link-btn" href="{{ route('learner.community') }}" wire:navigate>Communauté →</a></div>
        @if ($events->isNotEmpty())
          <ul class="activity reset">
            @foreach ($events as $event)
              <li>
                <span class="di"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></span>
                <div><b>{{ $event->title }}</b><br><time>{{ $event->date_label ?: $event->starts_at?->format('d/m/Y') }} · {{ $event->type }}</time></div>
              </li>
            @endforeach
          </ul>
        @else
          <p class="muted" style="font-size:.82rem">Aucun événement programmé pour l'instant.</p>
        @endif
      </div>

      @php
        // Discret, en bas de page (ne doit pas concurrencer les formations) : s'adapte à ce
        // qui est déjà activé, et disparaît complètement une fois les deux profils créés.
        $connectHeadline = match (true) {
            $isProducer && $isBuyer => null,
            $isProducer => 'Vous achetez aussi du manioc ?',
            $isBuyer => 'Vous produisez aussi du manioc ?',
            default => 'Vous produisez ou recherchez du manioc ?',
        };
      @endphp
      @if ($connectHeadline)
        <div class="mkt-card" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
          <div>
            <p style="margin:0;font-weight:600">{{ $connectHeadline }}</p>
            <p class="muted" style="margin:.2rem 0 0;font-size:.82rem">Activez votre profil pour publier vos offres ou vos besoins sur la marketplace.</p>
          </div>
          <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            @unless ($isProducer)
              <a class="mkt-btn sm secondary" href="{{ route('learner.producer') }}" wire:navigate>Devenir producteur</a>
            @endunless
            @unless ($isBuyer)
              <a class="mkt-btn sm secondary" href="{{ route('learner.buyer') }}" wire:navigate>Devenir acheteur</a>
            @endunless
          </div>
        </div>
      @endif

    </div>

    @if ($railVisible)
      <aside class="mkt-dash-side">
        @if ($isProducer)
          <div class="mkt-status-card">
            <div class="mkt-status-top">
              <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20c8 0 16-8 16-16-8 0-16 8-16 16z"/><path d="M4 20c2-6 6-10 12-12"/></svg>
              <b>Votre espace producteur</b>
              <span class="mkt-badge success">Actif</span>
            </div>
            <p>Publiez vos produits, trouvez des acheteurs et développez votre activité.</p>
            <a href="{{ route('learner.producer.offers') }}" wire:navigate class="mkt-btn sm block">Gérer mes offres →</a>
          </div>
        @endif

        @if ($isBuyer)
          <div class="mkt-status-card">
            <div class="mkt-status-top">
              <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9h16l-1.5 10a2 2 0 0 1-2 1.8H7.5a2 2 0 0 1-2-1.8L4 9z"/><path d="M8 9V7a4 4 0 0 1 8 0v2"/></svg>
              <b>Votre espace acheteur</b>
              <span class="mkt-badge success">Actif</span>
            </div>
            <p>Trouvez des produits, contactez des producteurs et suivez vos commandes.</p>
            <a href="{{ route('producers.index') }}" wire:navigate class="mkt-btn sm block">Voir le catalogue →</a>
          </div>
        @endif

        <div class="mkt-status-card">
          <div class="mkt-status-top">
            <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H9l-4 4V5z"/></svg>
            <b>Communauté</b>
          </div>
          <p>
            {{ $communityPostsThisWeekCount }} nouvelle{{ $communityPostsThisWeekCount > 1 ? 's' : '' }} publication{{ $communityPostsThisWeekCount > 1 ? 's' : '' }} cette semaine.
            Échangez, partagez et apprenez ensemble.
          </p>
          <a href="{{ route('learner.community') }}" wire:navigate class="mkt-btn secondary sm block">Voir tout →</a>
        </div>

        <div class="mkt-status-card">
          <div class="mkt-status-top">
            <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v6M12 15v6M3 12h6M15 12h6"/></svg>
            <b>Raccourcis</b>
          </div>
          <div class="mkt-shortcut-grid">
            @if ($isProducer)
              <a href="{{ route('learner.producer.offers.create') }}" wire:navigate class="mkt-shortcut">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/></svg>
                Publier un produit
              </a>
            @elseif ($isBuyer)
              <a href="{{ route('learner.buyer.needs.create') }}" wire:navigate class="mkt-shortcut">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/></svg>
                Publier un besoin
              </a>
            @endif
            <a href="{{ route('learner.orders') }}" wire:navigate class="mkt-shortcut">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.5 13h11L21 7H6"/></svg>
              Voir mes commandes
            </a>
            <a href="{{ $isProducer ? route('learner.producer.requests') : route('learner.buyer.requests') }}" wire:navigate class="mkt-shortcut">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H9l-4 4V5z"/></svg>
              Mes demandes
            </a>
            <a href="{{ route('account.edit') }}" wire:navigate class="mkt-shortcut">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 20c.7-3.4 3-5 5.5-5s4.8 1.6 5.5 5"/></svg>
              Mon profil
            </a>
          </div>
        </div>
      </aside>
    @endif
  </div>
</div>
