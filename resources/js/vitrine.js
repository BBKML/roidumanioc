// Vitrine — en-tête au scroll, menu mobile, révélations, carte de contact, formulaires.
(function(){
  var header=document.getElementById('header');
  var scrollTopBtn=document.getElementById('scrollTopBtn');
  var onScroll=function(){
    header.classList.toggle('scrolled',window.scrollY>12);
    if(scrollTopBtn)scrollTopBtn.classList.toggle('is-visible',window.scrollY>400);
  };
  onScroll();window.addEventListener('scroll',onScroll,{passive:true});

  // behavior omis : suit scroll-behavior défini sur <html> (smooth, sauf
  // prefers-reduced-motion:reduce où il repasse déjà à "auto" en CSS).
  if(scrollTopBtn)scrollTopBtn.addEventListener('click',function(){window.scrollTo({top:0});});

  var toggle=document.getElementById('navToggle');
  var menu=document.getElementById('mobileMenu');
  var setMenu=function(open){
    menu.classList.toggle('open',open);
    menu.setAttribute('aria-hidden',open?'false':'true');
    toggle.setAttribute('aria-expanded',open?'true':'false');
    toggle.setAttribute('aria-label',open?'Fermer le menu':'Ouvrir le menu');
    document.body.style.overflow=open?'hidden':'';
  };
  toggle.addEventListener('click',function(){setMenu(!menu.classList.contains('open'));});
  menu.addEventListener('click',function(e){if(e.target.tagName==='A')setMenu(false);});
  // F14 (audit Stitch) : Échap referme le menu mobile et rend le focus au bouton bascule.
  document.addEventListener('keydown',function(e){
    if(e.key==='Escape'&&menu.classList.contains('open')){
      setMenu(false);
      toggle.focus();
    }
  });

  // Compteur animé (chiffres du CMS/backend) : part de 0 et grandit jusqu'à la valeur
  // réelle déjà présente dans le HTML — celle-ci n'est jamais recalculée ni remplacée,
  // seulement affichée progressivement, et le texte final est toujours exactement le
  // texte d'origine (aucun risque de désynchronisation avec la BDD/le CMS).
  var runCountUp=function(el){
    if(el.dataset.counted)return;
    el.dataset.counted='1';
    var raw=el.textContent.trim();
    var m=raw.match(/\d[\d\s  .,]*\d|\d/);
    if(!m)return; // pas de nombre dans ce texte (ex. valeur CMS non numérique) : on n'y touche pas
    var target=parseInt(m[0].replace(/\D/g,''),10);
    if(!isFinite(target)||target<=0)return;
    var prefix=raw.slice(0,m.index);
    var suffix=raw.slice(m.index+m[0].length);
    var fmt=window.Intl&&Intl.NumberFormat?new Intl.NumberFormat('fr-FR'):null;
    var duration=Math.min(1400,Math.max(600,300+target/40));
    var start=null;
    var frame=function(now){
      if(start===null)start=now;
      var p=Math.min(1,(now-start)/duration);
      var eased=1-Math.pow(1-p,3);
      var value=Math.round(eased*target);
      el.textContent=prefix+(fmt?fmt.format(value):value)+suffix;
      if(p<1){requestAnimationFrame(frame);}else{el.textContent=raw;}
    };
    requestAnimationFrame(frame);
  };

  if(window.matchMedia&&window.matchMedia('(prefers-reduced-motion: no-preference)').matches){
    var io=new IntersectionObserver(function(entries){
      entries.forEach(function(en){
        if(en.isIntersecting){
          io.unobserve(en.target);
          // Petit délai avant de révéler : un bloc déjà visible au chargement (ex. les
          // stats du hero, au-dessus de la ligne de flottaison) sinon se déclenche
          // quasi instantanément et le compteur finit avant que l'œil n'ait le temps
          // de le voir démarrer.
          setTimeout(function(){
            en.target.classList.add('in');
            en.target.querySelectorAll('.count-up').forEach(runCountUp);
          },200);
        }
      });
    },{threshold:.12,rootMargin:'0px 0px -8% 0px'});
    document.querySelectorAll('.reveal').forEach(function(el){io.observe(el);});
  }
  // prefers-reduced-motion:reduce → aucun IntersectionObserver instancié, les .count-up
  // gardent simplement leur valeur réelle déjà rendue côté serveur (aucune animation).

  // Titre du hero "tapé" à l'écran, caractère par caractère (demande explicite : "animation
  // par saisir"). Refonte « Terre & prestige » : tapé UNE seule fois puis laissé affiché — la
  // boucle effacer/retaper (toutes les 2 s) rendait le titre principal illisible la moitié du
  // temps et faisait relire le titre en boucle aux lecteurs d'écran. title_html vient du CMS mais son HTML
  // autorisé se limite à <br> et <em> (cf. content-sections.php) — un petit tokenizer maison
  // suffit, pas besoin de gérer du HTML arbitraire. lead/hero-actions/hero-trust restent
  // masqués (voir vitrine.css) jusqu'à la classe .typed-done posée ici à la toute première
  // frappe complète — seule cette première fois compte, les boucles suivantes ne la retirent
  // jamais (sinon le reste du hero clignoterait à chaque cycle).
  var typeHero=function(){
    var content=document.querySelector('.hero-content');
    var h1=content&&content.querySelector('h1');
    if(!h1||h1.dataset.typed)return;
    if(!(window.matchMedia&&window.matchMedia('(prefers-reduced-motion: no-preference)').matches))return;
    h1.dataset.typed='1';

    var tokens=[];
    (function walk(node,inEm){
      node.childNodes.forEach(function(child){
        if(child.nodeType===Node.TEXT_NODE){
          child.textContent.split('').forEach(function(ch){tokens.push({v:ch,em:inEm});});
        }else if(child.tagName==='BR'){
          tokens.push({br:true});
        }else if(child.tagName==='EM'){
          walk(child,true);
        }else{
          // Balise inattendue (hors <br>/<em> autorisés côté CMS) : on tape son texte tel
          // quel plutôt que d'échouer.
          child.textContent.split('').forEach(function(ch){tokens.push({v:ch,em:inEm});});
        }
      });
    })(h1,false);

    // Le titre complet reste lisible par les lecteurs d'écran pendant la frappe.
    h1.setAttribute('aria-label',h1.textContent.replace(/\s+/g,' ').trim());
    h1.innerHTML='';
    h1.style.opacity='1';
    var caret=document.createElement('span');
    caret.className='hero-caret';
    caret.setAttribute('aria-hidden','true');

    var revealed=0;
    var render=function(){
      var html='';
      var inEm=false;
      for(var j=0;j<revealed;j++){
        var tok=tokens[j];
        if(tok.br){html+='<br>';continue;}
        if(tok.em&&!inEm){html+='<em>';inEm=true;}
        if(!tok.em&&inEm){html+='</em>';inEm=false;}
        html+=tok.v.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
      }
      if(inEm)html+='</em>';
      h1.innerHTML=html;
      h1.appendChild(caret);
    };

    // wire:navigate remplace tout le <body> sur une navigation vers/depuis l'accueil : le h1
    // d'origine est alors détaché du document — on s'arrête dès que c'est le cas.
    var typeStep=function(){
      if(!h1.isConnected)return;
      revealed++;
      render();
      if(revealed>=tokens.length){
        setTimeout(function(){
          if(!h1.isConnected)return;
          content.classList.add('typed-done');
          // Le curseur disparaît une fois le titre complet : il ne reste que le texte.
          setTimeout(function(){caret.remove();},1400);
        },250);
        return;
      }
      setTimeout(typeStep,tokens[revealed-1].br?200:22+Math.random()*26);
    };

    setTimeout(typeStep,350);
  };
  typeHero();
  document.addEventListener('livewire:navigated',typeHero);

  // Compte à rebours des cartes événement (page /evenements) — même principe que le
  // compteur du formulaire d'inscription (data-deadline en ISO 8601, recalculé côté
  // client), simplifié en jours/heures/minutes pour rester sobre sur plusieurs cartes
  // affichées en même temps. Un rafraîchissement de la minute suffit (pas besoin des
  // secondes ici) ; passé l'échéance, remplace le compte à rebours par un message fixe.
  document.querySelectorAll('[data-event-deadline]').forEach(function(box){
    var deadline=new Date(box.getAttribute('data-event-deadline')).getTime();
    var ringsEl=box.querySelector('.event-countdown');
    var endedEl=box.querySelector('.event-countdown-ended');
    var values={};
    box.querySelectorAll('[data-unit]').forEach(function(el){values[el.getAttribute('data-unit')]=el;});

    function pad(n){return String(n).padStart(2,'0');}

    function tick(){
      var diff=deadline-Date.now();
      if(diff<=0){
        clearInterval(interval);
        if(ringsEl)ringsEl.hidden=true;
        if(endedEl)endedEl.hidden=false;
        return;
      }
      var totalMinutes=Math.floor(diff/60000);
      if(values.days)values.days.textContent=pad(Math.floor(totalMinutes/1440));
      if(values.hours)values.hours.textContent=pad(Math.floor((totalMinutes%1440)/60));
      if(values.minutes)values.minutes.textContent=pad(totalMinutes%60);
    }

    tick();
    var interval=setInterval(tick,30000);
  });

  // Empêche toute double-soumission : bouton désactivé + petit spinner le temps de
  // l'envoi. Formulaires classiques (rechargement de page à la réponse) — le bouton
  // reste désactivé jusqu'à la navigation suivante, ce qui suffit à bloquer un second clic.
  document.querySelectorAll('.contact-form, .newsletter form').forEach(function(form){
    form.addEventListener('submit', function(){
      var btn=form.querySelector('button[type=submit]');
      if(!btn||btn.disabled)return;
      btn.disabled=true;
      btn.classList.add('is-loading');
      var spin=document.createElement('span');
      spin.className='spinner';
      spin.setAttribute('aria-hidden','true');
      btn.appendChild(spin);
    });
  });

  // Carte de contact (Leaflet auto-hébergé, fond OpenStreetMap). Coordonnées pilotées
  // par le CMS (section « pied ») — si absentes, le conteneur n'est simplement pas rendu
  // par le Blade (cf. contact.blade.php), donc rien à initialiser ici.
  var mapEl=document.getElementById('contactMap');
  if(mapEl){
    // Le CSS de Leaflet n'est chargé qu'ici, avec le JS — jamais sur les 5 autres pages
    // vitrine qui n'ont pas de carte (performance : ~10 Ko de CSS en moins ailleurs).
    import('leaflet/dist/leaflet.css');
    import('leaflet').then(function(mod){
      var L=mod.default||mod;
      // Les icônes par défaut de Leaflet référencent des chemins relatifs qui ne
      // survivent pas au bundling Vite — on les réimporte explicitement.
      Promise.all([
        import('leaflet/dist/images/marker-icon-2x.png'),
        import('leaflet/dist/images/marker-icon.png'),
        import('leaflet/dist/images/marker-shadow.png'),
      ]).then(function(icons){
        delete L.Icon.Default.prototype._getIconUrl;
        L.Icon.Default.mergeOptions({
          iconRetinaUrl: icons[0].default,
          iconUrl: icons[1].default,
          shadowUrl: icons[2].default,
        });

        var lat=parseFloat(mapEl.dataset.lat);
        var lng=parseFloat(mapEl.dataset.lng);
        var zoom=parseInt(mapEl.dataset.zoom,10)||14;
        var label=mapEl.dataset.label||'';

        var map=L.map(mapEl,{scrollWheelZoom:false}).setView([lat,lng],zoom);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{
          maxZoom:19,
          attribution:'&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
        }).addTo(map);
        var marker=L.marker([lat,lng]).addTo(map);
        if(label)marker.bindPopup(label);

        // La molette ne zoome qu'au clic (évite de piéger le scroll de page) ; le tactile reste libre.
        mapEl.addEventListener('click',function(){map.scrollWheelZoom.enable();});
        mapEl.addEventListener('mouseleave',function(){map.scrollWheelZoom.disable();});
      });
    });
  }

  // Bug signalé : un lien du type route('home').'#marche' suivi via wire:navigate
  // atterrissait toujours en haut de la page d'accueil au lieu de la section visée. Cause : wire:navigate remet TOUJOURS le scroll à 0 sur une nouvelle
  // page (vendor/livewire/.../scroll.js, restoreScrollPositionOrScrollToTop(), aucune
  // gestion de location.hash) — un simple lien HTML avec ancre fonctionnerait nativement,
  // mais Livewire écrase ce comportement après son propre swap. Le double
  // requestAnimationFrame s'exécute après la file de microtasks de Livewire (deux
  // queueMicrotask imbriqués), donc toujours après son reset — scroll-margin-top sur la
  // section cible (ex. .connect) dégage déjà le header fixe, ici et pour un premier
  // chargement natif direct sur l'ancre.
  var scrollToHash=function(){
    if(!location.hash)return;
    var target;
    try{target=document.getElementById(decodeURIComponent(location.hash.slice(1)));}catch(e){return;}
    // `behavior` volontairement omis : suit scroll-behavior défini sur <html> (smooth,
    // sauf prefers-reduced-motion:reduce, cf. scrollTopBtn plus haut).
    if(target)target.scrollIntoView({block:'start'});
  };
  document.addEventListener('livewire:navigated',function(){
    requestAnimationFrame(function(){requestAnimationFrame(scrollToHash);});
  });
})();

// Visionneuse du produit (bandeau de /placali, [data-product-viewer]) : le sachet « tourne »
// d'une photo à l'autre (rotation 3D en CSS, sens donné par --pv-dir). Vignettes, flèches,
// flèches du clavier, glisser du doigt ; rotation automatique toutes les 4,5 s, en pause au
// survol/au focus/onglet caché, arrêtée pour de bon dès que le visiteur prend la main (et
// jamais lancée sous prefers-reduced-motion). La légende n'est annoncée aux lecteurs d'écran
// (aria-live) qu'après une action du visiteur — jamais à chaque rotation automatique.
// Vue « En 3D » ([data-product-3d], en tête des vues) : le vrai modèle 3D du sachet
// (product-3d.js, chargé à la demande avec three.js). Tant qu'il est là, la visionneuse ne
// change plus de vue toute seule (c'est le sachet qui tourne) et glisser fait tourner le
// sachet au lieu de changer de photo. Sans WebGL ou si le modèle ne charge pas, la vue
// garde son affiche (un rendu fixe du sachet) et la visionneuse retrouve son défilement.
(function(){
  var motionOK=function(){
    return !!(window.matchMedia&&window.matchMedia('(prefers-reduced-motion: no-preference)').matches);
  };

  var initViewer=function(root){
    if(root.dataset.ready)return;
    root.dataset.ready='1';
    var stage=root.querySelector('.pv-stage');
    var views=Array.prototype.slice.call(root.querySelectorAll('.pv-view'));
    var thumbs=Array.prototype.slice.call(root.querySelectorAll('[data-pv-go]'));
    var label=root.querySelector('[data-pv-label]');
    var count=root.querySelector('[data-pv-count]');
    var caption=root.querySelector('.pv-caption');
    var n=views.length,i=0,timer=null,paused=false,stopped=false;
    var model=root.querySelector('[data-product-3d]');
    var model3dActive=function(){
      return !!(model&&model.classList.contains('is-3d-ready')&&model.classList.contains('is-active'));
    };

    // Léger basculement 3D qui suit la souris (ordinateur seulement).
    if(stage&&motionOK()&&window.matchMedia('(hover: hover)').matches){
      stage.addEventListener('pointermove',function(e){
        if(e.pointerType!=='mouse')return;
        if(model3dActive()){stage.style.removeProperty('--pv-ry');stage.style.removeProperty('--pv-rx');return;}
        var r=stage.getBoundingClientRect();
        var x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;
        stage.style.setProperty('--pv-ry',(x*16).toFixed(2)+'deg');
        stage.style.setProperty('--pv-rx',(-y*12).toFixed(2)+'deg');
      });
      stage.addEventListener('pointerleave',function(){
        stage.style.removeProperty('--pv-ry');
        stage.style.removeProperty('--pv-rx');
      });
    }
    var startAuto=function(){};
    if(model){
      var webgl=false;
      try{webgl=!!document.createElement('canvas').getContext('webgl2');}catch(e){}
      var fail=function(){
        model.classList.add('is-3d-failed');
        startAuto();
      };
      var go=function(){
        if(!webgl){fail();return;}
        import('./product-3d.js')
          .then(function(mod){return mod.mount(model);})
          .then(function(){model.classList.add('is-3d-ready');})
          .catch(function(){if(model.isConnected)fail();});
      };
      // Après le chargement de la page : l'affiche suffit pour le premier affichage.
      if(document.readyState==='complete')go();else window.addEventListener('load',go,{once:true});
    }
    if(n<2)return;

    var show=function(k,dir){
      k=(k+n)%n;
      if(k===i)return;
      var from=views[i],to=views[k];
      // La photo qui arrive se place d'abord, sans transition, du bon côté.
      to.style.transition='none';
      root.style.setProperty('--pv-dir',dir);
      void to.offsetWidth;
      to.style.transition='';
      from.classList.remove('is-active');
      from.classList.add('is-leaving');
      from.setAttribute('aria-hidden','true');
      to.classList.remove('is-leaving');
      to.classList.add('is-active');
      to.removeAttribute('aria-hidden');
      setTimeout(function(){if(!from.classList.contains('is-active'))from.classList.remove('is-leaving');},850);
      thumbs.forEach(function(t,j){t.setAttribute('aria-current',j===k?'true':'false');});
      if(label)label.textContent=to.getAttribute('data-label')||'';
      if(count)count.textContent=(k+1)+' / '+n;
      i=k;
    };

    var takeOver=function(){
      stopped=true;
      if(timer)clearInterval(timer);
      if(caption)caption.setAttribute('aria-live','polite');
    };

    var prev=root.querySelector('[data-pv-prev]'),next=root.querySelector('[data-pv-next]');
    if(prev)prev.addEventListener('click',function(){takeOver();show(i-1,-1);});
    if(next)next.addEventListener('click',function(){takeOver();show(i+1,1);});
    thumbs.forEach(function(t,j){
      t.addEventListener('click',function(){takeOver();show(j,j>i?1:-1);});
    });
    root.addEventListener('keydown',function(e){
      if(e.key==='ArrowLeft'){e.preventDefault();takeOver();show(i-1,-1);}
      else if(e.key==='ArrowRight'){e.preventDefault();takeOver();show(i+1,1);}
    });

    // Glisser (doigt ou souris) : plus de 40 px à l'horizontale = vue suivante/précédente.
    var startX=null;
    stage.addEventListener('pointerdown',function(e){
      if(e.target.closest('.pv-arrow'))return;
      startX=e.clientX;
    });
    stage.addEventListener('pointerup',function(e){
      if(startX===null)return;
      var dx=e.clientX-startX;
      startX=null;
      if(Math.abs(dx)>40){takeOver();show(dx<0?i+1:i-1,dx<0?1:-1);}
    });
    stage.addEventListener('pointercancel',function(){startX=null;});

    startAuto=function(){
      if(timer||!motionOK())return;
      timer=setInterval(function(){
        if(!root.isConnected){clearInterval(timer);return;}
        if(!paused&&!stopped&&!document.hidden)show(i+1,1);
      },4500);
    };
    root.addEventListener('mouseenter',function(){paused=true;});
    root.addEventListener('mouseleave',function(){paused=false;});
    root.addEventListener('focusin',function(){paused=true;});
    root.addEventListener('focusout',function(){paused=false;});
    if(!model||model.classList.contains('is-3d-failed'))startAuto();
  };

  var init=function(){
    document.querySelectorAll('[data-product-viewer]').forEach(initViewer);
  };
  init();
  document.addEventListener('livewire:navigated',init);
})();
