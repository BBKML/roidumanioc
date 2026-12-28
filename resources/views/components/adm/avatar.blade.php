{{--
    Bulle d'avatar réutilisée partout où l'app affiche l'utilisateur courant (sidebar +
    topbar des layouts admin/learner) — photo de profil ("Mon compte", User::avatarUrl())
    si renseignée, repli sur les initiales sinon (comportement historique, inchangé).
--}}
@props(['user', 'size' => 34])
<span class="avatar" style="width:{{ $size }}px;height:{{ $size }}px;overflow:hidden;flex:none">
  @if ($user?->avatarUrl())
    <img src="{{ $user->avatarUrl() }}" alt="" style="width:100%;height:100%;object-fit:cover">
  @else
    {{ $user?->initials() }}
  @endif
</span>
