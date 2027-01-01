// Les conversations sans réponse dorment. Une relance se plie en avion et va réveiller la sienne.
(() => {
  const PAR_PAGE = 12;
  const MAX_ANNUAIRE = 100;
  const COULEURS = ['#ffb454', '#ff8f7a', '#7fd6c2', '#9db8ff', '#ffd966', '#f5a3c7'];
  const STATUTS = { active: 'Active', en_attente: 'En attente', terminee: 'Terminée' };
  const ETATS = { bloquee: 'Bloquée', debloquee: 'Débloquée à la main', terminee: 'Terminé' };
  const ONGLETS = ['relances', 'conversations', 'nouvelle', 'blocages'];

  const un = (selecteur, racine = document) => racine.querySelector(selecteur);
  const tous = (selecteur, racine = document) => [...racine.querySelectorAll(selecteur)];
  const animationsReduites = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const surTelephone = matchMedia('(max-width: 760px)');
  const pause = ms => new Promise(fin => setTimeout(fin, ms));

  const { jeton, ...initiales } = JSON.parse(un('#donnees').textContent);
  let donnees = initiales;

  /** Crée un élément. Les textes passent par textContent : rien de la base n'est lu comme du HTML. */
  const creer = (balise, attributs = {}, ...enfants) => {
    const element = document.createElement(balise);
    for (const [nom, valeur] of Object.entries(attributs)) {
      if (nom.startsWith('on')) {
        element.addEventListener(nom.slice(2), valeur);
      } else if (valeur !== false && valeur != null) {
        element.setAttribute(nom, valeur === true ? '' : valeur);
      }
    }
    element.append(...enfants);
    return element;
  };

  const pluriel = (nombre, singulier, plusieurs) => (nombre > 1 ? plusieurs : singulier);
  const simplifier = texte => (texte ?? '').normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
  const contient = (recherche, ...textes) => simplifier(textes.join(' ')).includes(simplifier(recherche.trim()));

  const ecrireDuree = minutes => {
    if (minutes < 60) {
      return `${minutes} min`;
    }
    if (minutes < 1440) {
      return `${Math.floor(minutes / 60)} h`;
    }
    const jours = Math.floor(minutes / 1440);
    return jours < 60 ? `${jours} ${pluriel(jours, 'jour', 'jours')}` : `${Math.floor(jours / 30)} mois`;
  };

  let annonceFinie = 0;
  const annoncer = texte => {
    clearTimeout(annonceFinie);
    un('.annonce').textContent = texte;
    annonceFinie = setTimeout(() => (un('.annonce').textContent = ''), 4500);
  };

  // ── Serveur ────────────────────────────────────────────────
  const demander = async (adresse, champs) => {
    let reponse;
    try {
      const options = { headers: { Accept: 'application/json' } };
      if (champs) {
        const corps = new URLSearchParams({ csrf_token: jeton });
        Object.entries(champs).forEach(([nom, valeur]) => [valeur].flat().forEach(v => corps.append(nom, v)));
        Object.assign(options, { method: 'POST', body: corps });
      }
      reponse = await fetch(adresse, options);
    } catch {
      throw new Error('Le serveur ne répond pas. Vérifiez votre accès à Internet.');
    }
    if (!reponse.headers.get('Content-Type')?.includes('json')) {
      throw new Error(reponse.ok ? 'Session expirée. Rechargez la page pour vous reconnecter.' : 'Le serveur a rencontré une erreur. Réessayez.');
    }
    const contenu = await reponse.json();
    if (!reponse.ok) {
      throw new Error(contenu.message);
    }
    return contenu;
  };

  const rafraichir = async () => {
    try {
      donnees = await demander('index.php?donnees=1');
      toutDessiner();
    } catch (erreur) {
      annoncer(erreur.message);
    }
  };

  // ── Listes paginées ────────────────────────────────────────
  const creerListe = ({ section, lignes, rendre, vide }) => {
    const corps = un(lignes, section);
    const pages = un('.pages', section);
    let elements = [];
    let page = 0;

    const dessiner = () => {
      page = Math.min(page, Math.max(0, Math.ceil(elements.length / PAR_PAGE) - 1));
      const debut = page * PAR_PAGE;
      const visibles = elements.slice(debut, debut + PAR_PAGE);
      if (visibles.length) {
        corps.replaceChildren(...visibles.map(rendre));
      } else {
        const texte = creer('p', { class: 'vide' }, vide());
        corps.replaceChildren(corps.tagName === 'UL' ? creer('li', {}, texte) : creer('tr', {}, creer('td', { colspan: 5 }, texte)));
      }

      pages.hidden = elements.length <= PAR_PAGE;
      const bouton = (texte, pas, bloque) => creer('button', { type: 'button', disabled: bloque, onclick: () => {
        page += pas;
        dessiner();
        section.scrollIntoView();
        un('h1', section).focus({ preventScroll: true });
      } }, texte);
      pages.replaceChildren(
        `${debut + 1} à ${debut + visibles.length} sur ${elements.length}`,
        bouton('Précédent', -1, page === 0),
        bouton('Suivant', 1, debut + PAR_PAGE >= elements.length)
      );
    };

    return {
      afficher(nouveaux, { garderPage = false } = {}) {
        elements = nouveaux;
        page = garderPage ? page : 0;
        dessiner();
      },
      montrer(element) {
        page = Math.max(0, Math.floor(elements.indexOf(element) / PAR_PAGE));
        dessiner();
      }
    };
  };

  // ── À relancer ─────────────────────────────────────────────
  const SVG_BULLE = `<svg viewBox="0 0 120 104" aria-hidden="true">
    <path class="corps" d="M28 6h64a22 22 0 0 1 22 22v30a22 22 0 0 1-22 22H56L34 99c-2 2-5 0-4-3l3-16h-5A22 22 0 0 1 6 58V28A22 22 0 0 1 28 6Z"/>
    <path class="dort" d="M36 40q7 7 14 0M70 40q7 7 14 0"/>
    <g class="eveil"><circle cx="43" cy="39" r="9"/><circle cx="77" cy="39" r="9"/><g class="pupilles"><circle cx="43" cy="39" r="4.5"/><circle cx="77" cy="39" r="4.5"/></g><path d="M49 58q11 10 22 0"/></g>
  </svg>`;

  /** Plus le silence est long, plus la bulle ronfle : un « z » jusqu'à un jour, deux jusqu'à une semaine, puis trois. */
  const dessinerBulle = ({ id, minutes }) => {
    const bulle = creer('div', { class: 'bulle', 'aria-hidden': 'true' });
    bulle.style.setProperty('--reveil', COULEURS[id % COULEURS.length]);
    bulle.innerHTML = SVG_BULLE;
    const ronflements = minutes < 1440 ? 1 : minutes < 10080 ? 2 : 3;
    bulle.append(...Array.from({ length: ronflements }, () => creer('span', {}, 'z')));
    return bulle;
  };

  const relances = un('#ecran-relances');
  const lettre = un('#lettre-relance');
  const texteRelance = un('textarea', lettre);
  const brouillons = new Map();
  let choisie = null;
  let choisieALaMain = false;
  let envoiEnCours = false;

  const avecAuteur = conversation => (conversation.message
    ? `${conversation.auteur === 'client' ? conversation.client : conversation.profil} : ${conversation.message}`
    : 'Aucun message');

  const listeRelances = creerListe({
    section: relances,
    lignes: '.dormeurs',
    vide: () => (un('#chercher-relance').value.trim() ? 'Aucune conversation ne correspond à votre recherche.' : 'Tout le monde est réveillé. Choisissez une durée plus courte pour en voir d\'autres.'),
    rendre: conversation => creer('li', { class: `dormeur${conversation.id === choisie?.id ? ' choisi' : ''}`, 'data-id': conversation.id },
      dessinerBulle(conversation),
      creer('div', {},
        creer('p', { class: 'qui' }, creer('strong', {}, conversation.client), ` avec ${conversation.profil}`),
        creer('p', { class: 'extrait' }, avecAuteur(conversation)),
        creer('p', { class: 'duree', title: conversation.date }, `Endormie depuis ${ecrireDuree(conversation.minutes)}`)
      ),
      creer('button', { type: 'button', class: 'relancer', 'aria-label': `Relancer ${conversation.client}, avec ${conversation.profil}`, onclick: () => ouvrirLettre(conversation) }, 'Relancer')
    )
  });

  const choisir = conversation => {
    if (choisie) {
      brouillons.set(choisie.id, texteRelance.value);
    }
    choisie = conversation;
    lettre.hidden = !conversation;
    tous('.dormeur', relances).forEach(ligne => ligne.classList.toggle('choisi', Number(ligne.dataset.id) === conversation?.id));
    if (!conversation) {
      return;
    }
    un('h2', lettre).textContent = `À ${conversation.client}`;
    un('.de-la-part', lettre).textContent = `De la part de ${conversation.profil}`;
    un('blockquote', lettre).textContent = `${avecAuteur(conversation)}\n${conversation.date}`;
    texteRelance.value = brouillons.get(conversation.id) ?? '';
    afficherMessage(lettre, '');
  };

  const ouvrirLettre = conversation => {
    if (envoiEnCours) {
      return;
    }
    choisir(conversation);
    choisieALaMain = true;
    lettre.classList.add('ouverte');
    texteRelance.focus({ preventScroll: true });
  };

  const fermerLettre = () => {
    lettre.classList.remove('ouverte');
    un('.dormeur.choisi .relancer', relances)?.focus({ preventScroll: true });
  };

  const afficherMessage = (formulaire, texte, genre = 'erreur') => {
    const message = un('.message', formulaire);
    message.textContent = texte;
    message.className = texte ? `message ${genre}` : 'message';
  };

  const dessinerRelances = options => {
    const minimum = Number(un('#intervalle :checked').value);
    const recherche = un('#chercher-relance').value;
    const endormies = donnees.conversations.filter(c => c.joignable && c.minutes !== null && c.minutes >= minimum);
    const sens = un('#tri-relance').value === 'longtemps' ? -1 : 1;
    const visibles = endormies.filter(c => contient(recherche, c.client, c.profil, c.message)).sort((a, b) => sens * (a.minutes - b.minutes));

    const nombre = endormies.length;
    un('h1', relances).textContent = nombre ? `${nombre} ${pluriel(nombre, 'conversation dort', 'conversations dorment')}` : 'Aucune conversation ne dort';
    // Sans choix de la personne ni texte commencé, la lettre suit la première conversation affichée.
    const gardee = (choisieALaMain || texteRelance.value.trim()) && visibles.find(c => c.id === choisie?.id);
    choisieALaMain &&= Boolean(gardee);
    choisir(gardee || (surTelephone.matches ? null : visibles[0]) || null);
    listeRelances.afficher(visibles, options);
  };

  /** La lettre se plie en avion, qui vole jusqu'à la bulle et la réveille. */
  const envoler = async ligne => {
    const bulle = un('.bulle', ligne);
    if (!animationsReduites) {
      ligne.scrollIntoView({ block: 'nearest' });
      const depart = lettre.getBoundingClientRect();
      const x = depart.left + depart.width / 2;
      const y = depart.top + depart.height / 2;
      await lettre.animate([
        { clipPath: 'polygon(0 0, 50% 0, 100% 0, 100% 100%, 50% 100%, 0 100%)', transform: 'none' },
        { clipPath: 'polygon(0 50%, 50% 0, 100% 50%, 100% 100%, 50% 100%, 0 100%)', transform: 'scale(0.7)', offset: 0.5 },
        { clipPath: 'polygon(50% 0, 50% 0, 50% 0, 100% 100%, 50% 80%, 0 100%)', transform: 'scale(0.13) rotate(-70deg)', opacity: 1, offset: 0.99 },
        { clipPath: 'polygon(50% 0, 50% 0, 50% 0, 100% 100%, 50% 80%, 0 100%)', transform: 'scale(0.13) rotate(-70deg)', opacity: 0 }
      ], { duration: 520, easing: 'ease-in-out', fill: 'forwards' }).finished;

      lettre.classList.remove('ouverte');
      const arrivee = bulle.getBoundingClientRect();
      const but = { x: arrivee.left + arrivee.width / 2, y: arrivee.top + arrivee.height / 2 };
      const avion = creer('div', { class: 'avion', 'aria-hidden': 'true' });
      avion.innerHTML = '<svg viewBox="-60 -50 120 100"><path fill="#fff" d="M60 0-46-47-33-11Z"/><path fill="#eef3fc" d="M60 0-46 47-33 11Z"/><path fill="#d3ddf0" d="M60 0-54 0-33-11Z"/><path fill="#b9c8e6" d="M60 0-54 0-33 11Z"/></svg>';
      avion.style.offsetPath = `path("M${x} ${y}C${x - 60} ${y - 260} ${but.x + 320} ${but.y - 190} ${but.x} ${but.y}")`;
      document.body.append(avion);
      await avion.animate({ offsetDistance: ['0%', '100%'] }, { duration: 850, easing: 'cubic-bezier(0.45, 0.1, 0.6, 1)', fill: 'forwards' }).finished;
      avion.remove();
    }
    bulle.classList.add('reveillee');
    un('.duree', ligne).textContent = 'Réveillée';
    un('.relancer', ligne).hidden = true;
    await pause(1300);
  };

  lettre.addEventListener('submit', async evenement => {
    evenement.preventDefault();
    if (envoiEnCours || !choisie) {
      return;
    }
    const conversation = choisie;
    const bouton = un('.envoyer', lettre);
    envoiEnCours = true;
    bouton.disabled = true;
    bouton.textContent = 'Envoi…';
    afficherMessage(lettre, '');
    try {
      await demander('relancer_conversation.php', { conversation_id: conversation.id, message_relance: texteRelance.value });
      annoncer(`Relance envoyée à ${conversation.client}.`);
      texteRelance.value = '';
      listeRelances.montrer(conversation);
      await envoler(un(`.dormeur[data-id="${conversation.id}"]`, relances));
      lettre.classList.remove('ouverte');
      choisie = null;
      choisieALaMain = false;
      brouillons.delete(conversation.id);
      // La liste se met à jour même si le serveur ne répond plus : une relance ne doit pas partir deux fois.
      conversation.minutes = 0;
      dessinerRelances({ garderPage: true });
      await rafraichir();
    } catch (erreur) {
      afficherMessage(lettre, erreur.message);
    } finally {
      lettre.getAnimations().forEach(animation => animation.cancel());
      envoiEnCours = false;
      bouton.disabled = false;
      bouton.textContent = 'Envoyer la relance';
    }
  });

  un('.fermer', lettre).addEventListener('click', fermerLettre);
  document.addEventListener('keydown', evenement => {
    if (evenement.key === 'Escape' && lettre.classList.contains('ouverte') && surTelephone.matches) {
      fermerLettre();
    }
  });
  un('#intervalle').addEventListener('change', () => dessinerRelances());
  un('#chercher-relance').addEventListener('input', () => dessinerRelances());
  un('#tri-relance').addEventListener('change', () => dessinerRelances());

  // ── Toutes les conversations ───────────────────────────────
  const conversations = un('#ecran-conversations');
  let statut = '';

  const listeConversations = creerListe({
    section: conversations,
    lignes: 'tbody',
    vide: () => 'Aucune conversation à afficher.',
    rendre: c => creer('tr', {},
      creer('td', {}, c.client),
      creer('td', { 'data-nom': 'avec' }, c.profil),
      creer('td', { class: 'long', title: c.message }, avecAuteur(c)),
      creer('td', { class: 'date' }, c.date ?? 'Jamais'),
      creer('td', {}, creer('span', { class: `etat ${c.statut}` }, STATUTS[c.statut] ?? c.statut ?? 'Inconnu'))
    )
  });

  const dessinerConversations = options => {
    const tri = un('#tri-conversation').value;
    const recherche = un('#chercher-conversation').value;
    const silence = c => c.minutes ?? Infinity;
    const ordres = {
      recent: (a, b) => silence(a) - silence(b) || b.id - a.id,
      ancien: (a, b) => silence(b) - silence(a) || a.id - b.id,
      client: (a, b) => a.client.localeCompare(b.client, 'fr')
    };
    listeConversations.afficher(donnees.conversations
      .filter(c => (!statut || c.statut === statut) && contient(recherche, c.client, c.profil, c.message))
      .sort(ordres[tri]), options);
  };

  const dessinerStatuts = () => {
    const compter = valeur => donnees.conversations.filter(c => !valeur || c.statut === valeur).length;
    tous('label', un('#statuts')).forEach(label => label.remove());
    un('#statuts').append(...[['', 'Toutes'], ['active', 'Actives'], ['en_attente', 'En attente'], ['terminee', 'Terminées']].map(([valeur, nom]) =>
      creer('label', {}, creer('input', { type: 'radio', name: 'statut', value: valeur, checked: valeur === statut }), creer('span', {}, `${nom} (${compter(valeur)})`))));
  };

  un('#statuts').addEventListener('change', evenement => {
    statut = evenement.target.value;
    dessinerConversations();
  });
  un('#chercher-conversation').addEventListener('input', () => dessinerConversations());
  un('#tri-conversation').addEventListener('change', () => dessinerConversations());

  // ── Nouvelle conversation ──────────────────────────────────
  const nouvelle = un('#ecran-nouvelle');
  const lettreNouvelle = un('#lettre-nouvelle');
  const clientsChoisis = new Set();
  let profilChoisi = null;

  const creerAnnuaire = (racine, type, personnes, estChoisie, changer) => {
    const liste = un('ul', racine);
    const dessiner = () => {
      const recherche = un('input[type=search]', racine).value;
      const filtres = tous('[data-filtre]', racine).filter(filtre => filtre.value);
      const trouvees = personnes().filter(p => contient(recherche, p.nom) && filtres.every(f => p[f.dataset.filtre] === f.value));
      liste.replaceChildren(...trouvees.slice(0, MAX_ANNUAIRE).map(personne => creer('li', {}, creer('label', {},
        creer('input', { type, name: racine.id, checked: estChoisie(personne.id), onchange: evenement => {
          changer(personne.id, evenement.target.checked);
          dessinerLettreNouvelle();
        } }),
        personne.nom,
        creer('small', {}, personne.sexe ?? '')
      ))));
      if (!trouvees.length) {
        liste.append(creer('li', { class: 'vide' }, 'Personne ne correspond.'));
      } else if (trouvees.length > MAX_ANNUAIRE) {
        liste.append(creer('li', { class: 'vide' }, `Encore ${trouvees.length - MAX_ANNUAIRE}. Précisez la recherche.`));
      }
    };
    racine.addEventListener('input', evenement => evenement.target.closest('li') || dessiner());
    return dessiner;
  };

  const dessinerClients = creerAnnuaire(un('#annuaire-clients'), 'checkbox', () => donnees.clients, id => clientsChoisis.has(id),
    (id, choisi) => (choisi ? clientsChoisis.add(id) : clientsChoisis.delete(id)));
  const dessinerProfils = creerAnnuaire(un('#annuaire-profils'), 'radio', () => donnees.profils, id => id === profilChoisi, id => (profilChoisi = id));

  const dessinerLettreNouvelle = () => {
    const noms = donnees.clients.filter(c => clientsChoisis.has(c.id)).map(c => c.nom);
    const nombre = noms.length;
    const reste = nombre - 2;
    un('h2', lettreNouvelle).textContent = !nombre ? 'À…' : `À ${reste > 1 ? `${noms.slice(0, 2).join(', ')} et ${reste} autres` : noms.join(', ')}`;
    un('.de-la-part', lettreNouvelle).textContent = `De la part de ${donnees.profils.find(p => p.id === profilChoisi)?.nom ?? '…'}`;
    un('.envoyer', lettreNouvelle).textContent = nombre > 1 ? `Envoyer à ${nombre} clients` : 'Envoyer le message';
    afficherMessage(lettreNouvelle, '');
  };

  lettreNouvelle.addEventListener('submit', async evenement => {
    evenement.preventDefault();
    const texte = un('textarea', lettreNouvelle);
    const bouton = un('.envoyer', lettreNouvelle);
    const manque = !clientsChoisis.size ? 'Choisissez au moins un client.'
      : profilChoisi === null ? 'Choisissez le profil fictif qui écrit.'
        : !texte.value.trim() ? 'Écrivez votre message.' : '';
    if (manque || bouton.disabled) {
      afficherMessage(lettreNouvelle, manque);
      return;
    }
    bouton.disabled = true;
    bouton.textContent = 'Envoi…';
    let resultat;
    let genre = 'succes';
    try {
      const { message, envois } = await demander('traitement_conversation.php', { 'client_id[]': [...clientsChoisis], profil_fictif_id: profilChoisi, contenu_message: texte.value });
      resultat = message;
      genre = envois ? 'succes' : 'erreur';
      if (envois) {
        texte.value = '';
        clientsChoisis.clear();
      }
      await rafraichir();
    } catch (erreur) {
      resultat = erreur.message;
      genre = 'erreur';
    }
    bouton.disabled = false;
    dessinerLettreNouvelle();
    afficherMessage(lettreNouvelle, resultat, genre);
  });

  // ── Blocages ───────────────────────────────────────────────
  const listeBlocages = creerListe({
    section: un('#ecran-blocages'),
    lignes: 'tbody',
    vide: () => 'Aucune adresse n\'a encore été bloquée.',
    rendre: b => creer('tr', {},
      creer('td', {}, b.adresse),
      creer('td', { class: 'date', 'data-nom': 'Bloquée le' }, b.debut),
      creer('td', { class: 'date', 'data-nom': 'Fin le' }, b.fin),
      creer('td', {}, creer('span', { class: `etat ${b.etat}` }, ETATS[b.etat])),
      creer('td', {}, b.etat === 'bloquee' ? creer('button', { type: 'button', class: 'ligne-action', 'aria-label': `Débloquer ${b.adresse}`, onclick: async evenement => {
        evenement.target.disabled = true;
        try {
          annoncer((await demander('blocked.php', { adresse: b.adresse })).message);
          await rafraichir();
        } catch (erreur) {
          evenement.target.disabled = false;
          annoncer(erreur.message);
        }
      } }, 'Débloquer') : '')
    )
  });

  // ── Page ───────────────────────────────────────────────────
  const toutDessiner = () => {
    const options = { garderPage: true };
    dessinerRelances(options);
    dessinerStatuts();
    dessinerConversations(options);
    dessinerClients();
    dessinerProfils();
    dessinerLettreNouvelle();
    listeBlocages.afficher(donnees.blocages, options);
  };

  const ouvrirOnglet = () => {
    const nom = ONGLETS.includes(location.hash.slice(1)) ? location.hash.slice(1) : 'relances';
    ONGLETS.forEach(onglet => (un(`#ecran-${onglet}`).hidden = onglet !== nom));
    tous('.onglets a').forEach(lien => (lien.hash === `#${nom}` ? lien.setAttribute('aria-current', 'page') : lien.removeAttribute('aria-current')));
    scrollTo(0, 0);
  };
  addEventListener('hashchange', () => {
    ouvrirOnglet();
    un('section:not([hidden]) h1').focus({ preventScroll: true });
    if (!envoiEnCours) {
      rafraichir();
    }
  });

  const theme = un('.theme');
  const nommerTheme = () => theme.setAttribute('aria-label', document.documentElement.dataset.theme === 'nuit' ? 'Passer au mode clair' : 'Passer au mode sombre');
  theme.addEventListener('click', () => {
    const nouveau = document.documentElement.dataset.theme === 'nuit' ? 'jour' : 'nuit';
    document.documentElement.dataset.theme = nouveau;
    localStorage.setItem('cer-relance-theme', nouveau);
    nommerTheme();
  });

  nommerTheme();
  toutDessiner();
  ouvrirOnglet();
})();
