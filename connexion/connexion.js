// L'avion en papier est la lettre du mot de passe, pliée : on le lance, il réveille des
// conversations, puis se déplie. À l'envoi il se replie, et ne repart que si le mot de passe est bon.
(() => {
  const ciel = document.querySelector('.ciel');
  const lettre = ciel.querySelector('.lettre');
  const champ = lettre.querySelector('#security_password');
  const message = lettre.querySelector('.message');
  const envoyer = lettre.querySelector('.envoyer');
  const voir = lettre.querySelector('.voir');
  const prise = ciel.querySelector('.prise');
  const avion = ciel.querySelector('.avion');
  const trace = ciel.querySelector('.trace');
  const visee = ciel.querySelector('.visee');
  const formes = ['.aile.gauche', '.aile.droite', '.pli.gauche', '.pli.droite'].map(nom => avion.querySelector(nom));
  const bulles = [...ciel.querySelectorAll('.bulle')].map(element => ({ element, pupilles: element.querySelector('.pupilles'), minuterie: 0 }));

  const animationsReduites = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const TIR_MAX = 130;
  const TIR_MIN = 24;
  const REVEIL_MS = 4500;
  const DUREE_VOL_MAX = 2.2;

  // pli : 0 = feuille à plat, 1 = coins rabattus, 2 = avion. angle : 0 = nez vers le haut.
  const etat = { x: 0, y: 0, angle: 0.5, pli: 2, roulis: 0 };
  let repos = { x: 0, y: 0 };
  let souris = null;
  let tir = null;
  let ignorerClic = false;
  let points = [];

  const entre = (a, b, t) => a + (b - a) * t;
  const borner = (valeur, min, max) => Math.min(Math.max(valeur, min), max);
  const adoucir = t => (t < 0.5 ? 2 * t * t : 1 - (2 - 2 * t) ** 2 / 2);
  const pause = ms => new Promise(fin => setTimeout(fin, ms));
  /** Plus petit écart entre deux angles. */
  const ecart = (de, vers) => Math.atan2(Math.sin(vers - de), Math.cos(vers - de));
  const centre = element => {
    const boite = element.getBoundingClientRect();
    const origine = ciel.getBoundingClientRect();
    return { x: boite.left - origine.left + boite.width / 2, y: boite.top - origine.top + boite.height / 2, largeur: boite.width, hauteur: boite.height };
  };
  const versCiel = evenement => {
    const origine = ciel.getBoundingClientRect();
    return { x: evenement.clientX - origine.left, y: evenement.clientY - origine.top };
  };

  // ── Dessin ─────────────────────────────────────────────────
  /** Points de la moitié gauche du papier : l'aile, puis le coin rabattu. */
  const plier = pli => {
    const { largeur, hauteur } = feuille;
    const cote = largeur / 2;
    const haut = -hauteur / 2;
    const rabat = Math.min(pli, 1);
    const coin = [entre(-cote, 0, rabat), entre(haut, haut + cote, rabat)];
    const aile = [[0, haut], [-cote, haut + cote], [-cote, -haut], [0, -haut]];
    const coinPlie = [[0, haut], coin, [-cote, haut + cote]];
    const t = Math.max(0, pli - 1);
    const vers = (depart, arrivee) => depart.map(([x, y], i) => [entre(x, arrivee[i][0], t), entre(y, arrivee[i][1], t)]);
    return [
      vers(aile, [[0, -60], [-47, 46], [-11, 33], [0, 33]]),
      vers(coinPlie, [[0, -60], [0, 54], [-11, 33]])
    ];
  };

  let feuille = { largeur: 400, hauteur: 400 };

  const dessiner = () => {
    const [aile, pli] = plier(etat.pli);
    const ecrire = (forme, liste, sens) => forme.setAttribute('points', liste.map(([x, y]) => `${(x * sens).toFixed(1)},${y.toFixed(1)}`).join(' '));
    ecrire(formes[0], aile, 1);
    ecrire(formes[1], aile, -1);
    ecrire(formes[2], pli, 1);
    ecrire(formes[3], pli, -1);
    avion.setAttribute('transform', `translate(${etat.x.toFixed(1)} ${etat.y.toFixed(1)}) rotate(${(etat.angle * 180 / Math.PI).toFixed(1)}) scale(${Math.cos(etat.roulis).toFixed(3)} 1)`);
    prise.style.transform = `translate(${etat.x}px, ${etat.y}px) translate(-50%, -50%)`;
  };

  const tracer = () => trace.setAttribute('d', points.length ? 'M' + points.map(p => `${p.x.toFixed(0)} ${p.y.toFixed(0)}`).join('L') : '');

  const animer = (duree, image) => new Promise(fin => {
    const debut = performance.now();
    const suivre = () => {
      const t = Math.min(1, (performance.now() - debut) / duree);
      image(adoucir(t));
      dessiner();
      t < 1 ? requestAnimationFrame(suivre) : fin();
    };
    suivre();
  });

  // ── Conversations ──────────────────────────────────────────
  const regarder = point => {
    for (const { element, pupilles } of bulles) {
      if (element.classList.contains('reveillee')) {
        const { x, y } = centre(element);
        const angle = Math.atan2(point.y - y, point.x - x);
        pupilles.setAttribute('transform', `translate(${(Math.cos(angle) * 4).toFixed(1)} ${(Math.sin(angle) * 4).toFixed(1)})`);
      }
    }
  };

  const reveiller = bulle => {
    clearTimeout(bulle.minuterie);
    bulle.element.classList.add('reveillee');
    if (!ciel.classList.contains('jour')) {
      bulle.minuterie = setTimeout(() => bulle.element.classList.remove('reveillee'), REVEIL_MS);
    }
  };

  const reveillerAutour = (point, distance) => {
    for (const bulle of bulles) {
      const { x, y, largeur } = centre(bulle.element);
      if (Math.hypot(point.x - x, point.y - y) < largeur / 2 + distance) {
        reveiller(bulle);
      }
    }
  };

  // ── Vol ────────────────────────────────────────────────────
  /** L'avion tourne vers chaque étape comme un vrai avion : il ne change pas de direction d'un coup. */
  const voler = (etapes, vitesse) => new Promise(fin => {
    let precedent = performance.now();
    let duree = 0;
    points = [];
    trace.classList.remove('efface');

    const avancer = () => {
      const maintenant = performance.now();
      let reste = Math.min((maintenant - precedent) / 1000, 1);
      precedent = maintenant;

      while (reste > 0 && etapes.length) {
        const dt = Math.min(reste, 1 / 120);
        reste -= dt;
        duree += dt;
        const but = etapes[0];
        const virage = ecart(etat.angle, Math.atan2(but.y - etat.y, but.x - etat.x) + Math.PI / 2);
        // Il vire de plus en plus serré, pour ne jamais tourner en rond autour d'une étape.
        const rotation = borner(virage * 7, -1, 1) * (5 + duree * 5);
        etat.angle += rotation * dt;
        etat.roulis = entre(etat.roulis, borner(rotation * 0.13, -1.1, 1.1), 0.1);
        etat.x += Math.sin(etat.angle) * vitesse * dt;
        etat.y -= Math.cos(etat.angle) * vitesse * dt;
        if (Math.hypot(but.x - etat.x, but.y - etat.y) < 55) {
          etapes.shift();
        }
      }

      points.push({ x: etat.x, y: etat.y });
      points = points.slice(-90);
      tracer();
      reveillerAutour(etat, 45);
      regarder(etat);
      dessiner();

      if (etapes.length && duree < DUREE_VOL_MAX) {
        requestAnimationFrame(avancer);
      } else {
        trace.classList.add('efface');
        fin();
      }
    };
    avancer();
  });

  /** Les trois conversations à survoler : chaque fois la plus proche de là où l'avion regarde. */
  const choisirEtapes = () => {
    const restantes = bulles.map(({ element }) => centre(element));
    const position = { x: etat.x + Math.sin(etat.angle) * 260, y: etat.y - Math.cos(etat.angle) * 260 };
    return Array.from({ length: 3 }, () => {
      restantes.sort((a, b) => Math.hypot(a.x - position.x, a.y - position.y) - Math.hypot(b.x - position.x, b.y - position.y));
      const etape = restantes.shift();
      Object.assign(position, { x: etape.x, y: etape.y });
      return etape;
    });
  };

  const mesurer = () => {
    feuille = centre(lettre);
    repos = { x: ciel.clientWidth / 2, y: ciel.clientHeight * 0.62 };
  };

  const deplier = async () => {
    mesurer();
    const depart = { ...etat };
    const angle = depart.angle - ecart(0, depart.angle);
    await animer(animationsReduites ? 0 : 620, t => {
      etat.x = entre(depart.x, feuille.x, t);
      etat.y = entre(depart.y, feuille.y, t);
      etat.angle = entre(depart.angle, angle, t);
      etat.roulis = entre(depart.roulis, 0, t);
      etat.pli = entre(depart.pli, 0, t);
    });
    etat.angle = 0;
    ciel.dataset.etape = 'lettre';
    champ.focus({ preventScroll: true });
  };

  const replier = () => {
    mesurer();
    Object.assign(etat, { x: feuille.x, y: feuille.y, angle: 0, pli: 0, roulis: 0 });
    dessiner();
    ciel.dataset.etape = 'vol';
    return animer(animationsReduites ? 0 : 520, t => (etat.pli = t * 2));
  };

  const lancer = async () => {
    if (ciel.dataset.etape !== 'attente') {
      return;
    }
    ciel.dataset.etape = 'vol';
    visee.setAttribute('d', '');
    if (!animationsReduites) {
      await voler([...choisirEtapes(), feuille], Math.max(900, Math.hypot(ciel.clientWidth, ciel.clientHeight) * 0.9));
    }
    deplier();
  };

  // ── Attente : l'avion flotte et regarde la souris ──────────
  const attendre = temps => {
    if (ciel.dataset.etape !== 'attente') {
      return;
    }
    if (tir) {
      const dx = repos.x - etat.x;
      const dy = repos.y - etat.y;
      const force = Math.hypot(dx, dy);
      if (force > TIR_MIN) {
        etat.angle = Math.atan2(dy, dx) + Math.PI / 2;
        const portee = 70 + force * 1.8;
        visee.setAttribute('d', `M${etat.x + dx / force * 78} ${etat.y + dy / force * 78}L${etat.x + dx / force * portee * 1.4} ${etat.y + dy / force * portee * 1.4}`);
      } else {
        visee.setAttribute('d', '');
      }
    } else {
      const but = souris ? Math.atan2(souris.y - etat.y, souris.x - etat.x) + Math.PI / 2 : 0.5;
      etat.angle += ecart(etat.angle, but) * 0.09;
      etat.x = entre(etat.x, repos.x, 0.18);
      etat.y = entre(etat.y, repos.y + Math.sin(temps / 620) * 7, 0.18);
      etat.roulis = Math.sin(temps / 900) * 0.25;
    }
    dessiner();
    requestAnimationFrame(attendre);
  };

  prise.addEventListener('pointerdown', evenement => {
    prise.setPointerCapture(evenement.pointerId);
    ignorerClic = false;
    tir = versCiel(evenement);
    ciel.classList.add('tire');
  });

  prise.addEventListener('pointermove', evenement => {
    if (tir) {
      const point = versCiel(evenement);
      const dx = point.x - tir.x;
      const dy = point.y - tir.y;
      const force = Math.hypot(dx, dy) || 1;
      const retenue = Math.min(force, TIR_MAX) / force;
      etat.x = repos.x + dx * retenue;
      etat.y = repos.y + dy * retenue;
    }
  });

  const lacher = lance => {
    if (!tir) {
      return;
    }
    const force = Math.hypot(repos.x - etat.x, repos.y - etat.y);
    tir = null;
    ciel.classList.remove('tire');
    visee.setAttribute('d', '');
    // Le navigateur envoie aussi un clic après le geste.
    ignorerClic = force > 12;
    if (lance && force > TIR_MIN) {
      lancer();
    }
  };
  prise.addEventListener('pointerup', () => lacher(true));
  prise.addEventListener('pointercancel', () => lacher(false));

  // Clavier, ou simple clic.
  prise.addEventListener('click', () => {
    if (!ignorerClic) {
      lancer();
    }
    ignorerClic = false;
  });

  ciel.addEventListener('pointermove', evenement => {
    souris = versCiel(evenement);
    if (ciel.dataset.etape !== 'vol') {
      reveillerAutour(souris, 0);
      regarder(souris);
    }
  });

  // ── Lettre ─────────────────────────────────────────────────
  let prochaine = 0;
  champ.addEventListener('input', () => {
    champ.removeAttribute('aria-invalid');
    message.classList.remove('erreur');
    message.textContent = '';
    reveiller(bulles[prochaine++ % bulles.length]);
    regarder(centre(champ));
  });

  voir.hidden = false;
  voir.addEventListener('click', () => {
    const visible = champ.type === 'password';
    champ.type = visible ? 'text' : 'password';
    voir.setAttribute('aria-pressed', visible);
  });

  const demander = async () => {
    try {
      const reponse = await fetch(lettre.action, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(lettre) });
      if (!reponse.ok) {
        throw new Error(reponse.status);
      }
      // Autre chose que du JSON : déjà connecté ailleurs, ou adresse bloquée. La page suivante le dira.
      return reponse.headers.get('Content-Type')?.includes('json') ? await reponse.json() : { ouvert: true };
    } catch {
      return { message: 'Connexion impossible. Vérifiez votre accès à Internet, puis réessayez.' };
    }
  };

  const accepter = async () => {
    ciel.classList.add('jour');
    bulles.forEach((bulle, i) => setTimeout(() => reveiller(bulle), i * 90));
    if (!animationsReduites) {
      const { clientWidth: largeur, clientHeight: hauteur } = ciel;
      const sortie = { x: largeur + 200, y: -160 };
      await Promise.race([voler([sortie], Math.hypot(largeur, hauteur) * 0.75), pause(1200)]);
    }
    location.href = 'index.php';
  };

  /** L'avion pique du nez, puis remonte avec la lettre. */
  const refuser = async ({ message: texte, essais, csrf_token: jeton, bloque }) => {
    bulles.forEach(bulle => bulle.element.classList.remove('reveillee'));
    if (!animationsReduites) {
      const { x, y } = etat;
      const bas = Math.min(y + 190, ciel.clientHeight - 60);
      await animer(480, t => {
        etat.x = x + Math.sin(t * Math.PI) * 60;
        etat.y = y - Math.sin(t * Math.PI) * 70 + (bas - y) * t * t;
        etat.angle = t * Math.PI;
      });
      await pause(160);
    }
    if (bloque) {
      location.href = 'index.php';
      return;
    }
    if (jeton) {
      lettre.elements.csrf_token.value = jeton;
    }
    await deplier();
    message.textContent = texte;
    message.classList.add('erreur');
    champ.setAttribute('aria-invalid', 'true');
    champ.select();
    if (essais !== undefined) {
      lettre.querySelectorAll('.timbre').forEach((timbre, i) => timbre.classList.toggle('annule', i >= essais));
    }
  };

  lettre.addEventListener('submit', async evenement => {
    evenement.preventDefault();
    if (ciel.dataset.etape !== 'lettre') {
      return;
    }
    const reponse = demander();
    await replier();
    const resultat = await reponse;
    resultat.ouvert ? accepter() : refuser(resultat);
  });

  // ── Départ ─────────────────────────────────────────────────
  addEventListener('resize', () => {
    mesurer();
    if (animationsReduites && ciel.dataset.etape === 'attente') {
      Object.assign(etat, repos);
      dessiner();
    }
  });
  // Retour en arrière après la connexion : la page gardée en mémoire serait restée sur le jour levé.
  addEventListener('pageshow', evenement => evenement.persisted && location.reload());

  mesurer();
  Object.assign(etat, repos);
  dessiner();
  ciel.dataset.etape = 'attente';
  if (!animationsReduites) {
    requestAnimationFrame(attendre);
  }
})();
