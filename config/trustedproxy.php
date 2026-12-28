<?php

/*
|--------------------------------------------------------------------------
| Proxys de confiance
|--------------------------------------------------------------------------
|
| Lu par le middleware TrustProxies de Laravel. Derrière un proxy ou un équilibreur de
| charge (Cloudflare, hébergeur mutualisé, Nginx devant PHP…), le site ne voit que l'adresse
| du proxy et une connexion en HTTP : il faut alors lui dire de croire les en-têtes
| X-Forwarded-* de ce proxy, sinon HTTPS n'est pas reconnu (pas d'en-tête HSTS, liens en
| http://) et toutes les limites de tentatives visent la même adresse (celle du proxy).
|
| TRUSTED_PROXIES : vide = aucun proxy (valeur sûre par défaut) ; « * » = le proxy qui nous
| appelle (quand le serveur n'est joignable QUE par lui) ; sinon des adresses ou plages
| séparées par des virgules (ex. 10.0.0.0/8,172.16.0.0/12).
|
*/

return [
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
