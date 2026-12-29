# Scénarios d'adversaire CALDERA : déroulé et validation des alertes

**Projet CTI + SOC — 7aBaSLa — 23/12/2026**

Ce document conçoit **6 scénarios d'adversaire** (ADV-01 à ADV-06) pour tester notre infrastructure et nos alertes. Pour chacun : le profil CALDERA à créer, le déroulé pas à pas (qui fait quoi), les alertes Wazuh attendues, et la vérification dans TheHive. C'est la suite du test simple (whoami + création de compte) que nous avons déjà validé.

## Comment lire ce document

- **Attaquant = le camarade**, depuis sa Kali (PC3), avec le serveur CALDERA. **Défense = toi (Mossaab)** : Wazuh, TheHive, Cortex.
- Une **capacité** (ability) est une action prête dans la bibliothèque **Stockpile** de CALDERA. Un **adversaire** (adversary) est une liste ordonnée de capacités.
- Je donne le **nom exact** de chaque capacité. Dans CALDERA, le camarade la cherche par ce nom dans **Abilities**, puis l'ajoute au profil. Je n'invente pas les identifiants (UUID) : seuls deux sont confirmés (ADV-03), pour les autres il faut prendre l'ID affiché à côté du nom.
- Pour chaque alerte, je donne le **filtre Wazuh** à coller dans **Threat Hunting > Events**.

## Mots utiles

| Mot | Sens simple |
|---|---|
| C2 | Le serveur qui pilote l'agent posé sur la cible (ici CALDERA) |
| Sandcat | L'agent CALDERA posé sur la cible (WS-01) |
| Capacité | Une action toute prête dans CALDERA |
| Adversaire | Une suite de capacités à jouer |
| Beacon | L'agent qui rappelle le serveur à intervalle régulier |
| Observable | Un élément à analyser dans TheHive : IP, hash, machine, compte |

## Rappel : la chaîne de détection

```
Attaque (Kali/CALDERA) → action sur la cible → log (Sysmon, auditd, Apache, Suricata)
→ agent Wazuh → règle Wazuh → alerte → (F12) MISP → (lien) TheHive + playbook
```

## Les règles disponibles (rappel)

| Règle | Détecte | Ouvre TheHive ? |
|---|---|---|
| 100100 | Connexion SSH `webadmin` | non |
| 100101 | Nouveau compte Windows | PB3 |
| 100102 | `whoami` | PB3 |
| 100103 | 5 échecs SSH en 2 min | PB1 |
| 100104 | Attaque bloquée par l'IPS | PB2 |
| 100105 / 100106 | Échec(s) de connexion sur le site | 100106 → PB1 |
| 100149 | IP ou hash connu de MISP | PB2 |
| 100200–100202 | `systeminfo`, `ipconfig`, `tasklist` | non |
| 100210–100212 | SSH `fileadmin`, nouvel utilisateur Linux, `sudo` sur `/etc/shadow` | non |

**Important.** Le lien Wazuh → TheHive ne transmet que **6 règles** : 100101, 100102, 100103, 100104, 100106, 100149. Les autres alertes sont visibles seulement dans Wazuh. Je le signale à chaque scénario.

## Avant tout test (une seule fois)

1. **Allume les VM** sur Omarchy : OPNsense en premier, puis DC-01, FILE-01, WS-01, WEB-01. Sur Mint : Wazuh, TheHive, Cortex. Le camarade allume son PC3 et sa Kali.
   - Rappel RAM : PC1 a 16 Go. Pour les tests Windows (ADV-02, 03, 06), tu peux éteindre WEB-01. Pour ADV-01, tu peux éteindre DC-01.
2. **Vérifie l'agent Wazuh de WS-01**, depuis Omarchy :
   ```
   ssh -p 2223 admin-it@192.168.122.202
   ```
   puis sur WS-01 :
   ```
   cmd /c "C:\Program Files (x86)\ossec-agent\wazuh-agent.exe" --status
   ```
   Tu dois voir `wazuh-agent is running`.
3. **Snapshot propre de WS-01** (avant d'y poser un agent CALDERA) :
   ```
   sudo virsh snapshot-create-as win10 avant-caldera "Avant agent Sandcat"
   ```
4. **Déploie l'agent Sandcat sur WS-01** : le camarade ouvre, dans CALDERA, **Agents > Deploy an agent**, choisit `sandcat`, plateforme Windows, format `psh`. Il te donne **sa** commande (l'adresse de sa Kali change selon son installation, ne la devine pas). Si Windows Defender bloque le script (erreur « contenu malveillant »), coupe la **Protection en temps réel** à la main sur l'écran de WS-01 (Sécurité Windows > Protection contre les virus et menaces > Gérer les paramètres), le temps du test, puis remets-la.
5. Laisse la fenêtre de l'agent ouverte. Vérifie côté camarade que WS-01 apparaît dans **Agents**.

> **Note réseau.** Quand l'attaque vient de CALDERA (l'agent sort de WS-01 vers la Kali), l'adresse vue par Wazuh dépend du vrai chemin réseau. Relève-la dans l'alerte ou dans OPNsense au moment du test, et dis-la-moi : je ne l'invente pas. Quand l'attaque vient d'un scan ou d'une connexion **entrante** (ADV-01, ADV-02 SSH), WEB-01 et FILE-01 voient `192.168.122.1`, qui est déjà dans MISP comme « attaquant autorisé du lab ».

---

# ADV-01 — Menace web externe

**Cible :** WEB-01 · **Objectif défensif :** surveillance du serveur web.

**Histoire.** Une source externe envoie du trafic HTTP suspect vers le serveur web public.

**Qui joue quoi.** Cette attaque vient de l'**extérieur** (côté WAN). CALDERA pose un agent sur une cible interne, ce qui ne correspond pas à une menace web entrante. Le camarade joue donc ce scénario **à la main depuis sa Kali** (ou depuis Omarchy), avec `nmap`, `curl` et `hydra`. Je le garde dans la série pour la cohérence, mais ce n'est pas un adversaire CALDERA.

**Déroulé (camarade, depuis Kali/Omarchy) :**

1. **Scan du serveur web :**
   ```
   sudo nmap -sS -p 80 --script http-headers 192.168.122.202
   ```
2. **Force brute de la connexion du site**, dans le navigateur : 5 ou 6 mauvais mots de passe pour `alice` sur `http://192.168.122.202/login.php`, en moins de 2 minutes.
3. **Force brute SSH** (facultatif), depuis Omarchy :
   ```
   ssh -o PubkeyAuthentication=no -o NumberOfPasswordPrompts=6 -p 2222 webadmin@192.168.122.202
   ```

**Alertes Wazuh attendues :**

| Action | Règle | Filtre Wazuh |
|---|---|---|
| Scan bloqué par l'IPS | 100104 | `rule.id:100104` |
| IP connue de MISP | 100149 | `rule.id:100149` |
| Échecs sur le site | 100105 puis 100106 | `rule.id:(100105 or 100106)` |
| Échecs SSH | 100103 | `rule.id:100103` |

**Vérification TheHive.** Le scan ouvre **PB2 – Web scan** (100104 + 100149). La force brute ouvre **PB1 – Brute force** (100106 ou 100103). Dans chaque dossier :
- **Verify** : quelle signature, combien d'échecs, un succès ensuite ?
- **Analyse** : analyzer Cortex `MISP_2_1` sur l'IP source.
- **Contain** : ajoute l'IP à `blocked_ips`, vérifie avec `curl -m 5 http://192.168.122.202` (timeout attendu), puis retire-la.
- **Conclude** : techniques T1595 (scan) et T1110.001 (force brute).

**Limite honnête.** Une injection dans un formulaire (SQLi login, requête POST) ne se voit pas dans le log d'accès Apache et n'a pas de règle dédiée. Note-la dans le dossier si tu la montres.

---

# ADV-02 — Abus d'identifiants

**Cible :** DC-01, WS-01 · **Objectif défensif :** surveillance de l'authentification.

**Histoire.** Un compte employé montre une suite inhabituelle : plusieurs échecs, puis une réussite.

**Qui joue quoi.** L'authentification Windows (domaine) se teste à la main. Le côté SSH (Linux) peut se tester avec CALDERA ou à la main.

**Déroulé, partie Windows (camarade, sur WS-01 ou depuis Kali) :**

1. Tente plusieurs ouvertures de session avec un mauvais mot de passe pour `employe1`, puis une bonne. Chaque échec = événement Windows **4625**, la réussite = **4624**.

**Déroulé, partie Linux (camarade) :**

1. 5 échecs SSH sur WEB-01 ou FILE-01, puis une réussite :
   ```
   ssh -o PubkeyAuthentication=no -o NumberOfPasswordPrompts=6 -p 2224 fileadmin@192.168.122.202
   ```

**Alertes Wazuh attendues :**

| Action | Règle | Filtre Wazuh |
|---|---|---|
| Échecs SSH, 5 en 2 min | 100103 | `rule.id:100103` |
| Connexion SSH `fileadmin` | 100210 | `rule.id:100210` |
| Échecs de session Windows | règle de base 60122 (event 4625) | `data.win.system.eventID:4625` |
| Connexion Windows réussie | event 4624 sur DC-01 | `agent.name:DC-01 and data.win.system.eventID:4624` |

**Reconstruction de la chronologie.** Dans Wazuh, filtre sur l'IP ou le compte, trie par heure, et montre la suite « échecs → réussite ». C'est l'exigence « timeline » du scénario.

**Vérification TheHive.** Seule la **100103** ouvre un dossier (PB1). Les événements Windows 4625/4624 **n'ouvrent pas** de dossier : nous n'avons pas de règle personnalisée pour la force brute Windows. Montre-les dans Wazuh, et ajoute une note dans le dossier PB1.

> **Amélioration possible.** Je peux écrire une règle « 5 événements 4625 en 2 min sur le même compte » et la brancher sur TheHive. Dis-moi si tu la veux.

---

# ADV-03 — Poste de travail compromis

**Cible :** WS-01 · **Objectif défensif :** détection sur le poste (endpoint).

**Histoire.** Un poste montre une activité de processus inhabituelle, typique d'un pirate qui vient d'arriver.

**C'est le vrai adversaire CALDERA.** C'est l'extension de notre test simple (whoami + création de compte).

**Profil CALDERA à créer** (nom proposé : `ADV-03-workstation`). Ajoute ces capacités, dans cet ordre :

| Ordre | Capacité (nom exact dans Stockpile) | Technique | Règle Wazuh |
|---|---|---|---|
| 1 | **Current User** (UUID confirmé `bd527b63-9f9e-46e0-9816-b8434d2b8989`) | T1033 | 100102 |
| 2 | **System Information Discovery** (lance `systeminfo`) | T1082 | 100200 |
| 3 | **Find System Network Configuration** (lance `ipconfig`) | T1016 | 100201 |
| 4 | **Identify local users** / liste des processus (`tasklist`) | T1057 | 100202 |
| 5 | **Create A New Local User Account** (UUID confirmé `4d925c07-2193-44da-be23-9fbc79e3a76e`) | T1136.001 | 100101 |

> Les noms des capacités 2 à 4 peuvent varier selon la version de Stockpile. Cherche par la technique (T1082, T1016, T1057) et choisis celle qui lance exactement `systeminfo`, `ipconfig`, `tasklist`. Si tu n'en trouves pas une pour `tasklist`, le camarade peut créer une capacité d'une ligne : commande `tasklist`.

**Déroulé :**

1. Camarade : **Operations > Create Operation**, adversaire `ADV-03-workstation`, groupe = **seulement** l'agent de WS-01, Autonomous = oui, **Start**.
2. Les 5 actions passent en vert l'une après l'autre.

**Alertes Wazuh attendues :**

```
rule.id:(100101 or 100102 or 100200 or 100201 or 100202)
```

Période « Last 15 minutes ». Tu dois voir les 5 numéros.

**Vérification TheHive.** La **100101** et la **100102** ouvrent le dossier **PB3 – Windows account**. Les 100200–100202 restent dans Wazuh (pas de dossier), mais tu les cites dans la tâche **Analyse** comme « activité de découverte avant la création du compte ». Déroule les 5 tâches :
- **Verify** : qui a créé le compte (`subjectUserName`), quel nouveau compte (`targetUserName`).
- **Analyse** : regarde les 30 min avant, sur la même machine (c'est là que tu vois les 100200–100202).
- **Contain** : `net user <compte> /active:no`.
- **Clean up** : `net user <compte> /delete`, vérifie `net localgroup Administrators`.
- **Conclude** : T1136.001 (compte) et T1033 (whoami).

**Nettoyage.** Supprime le compte de test, arrête l'agent (Ctrl+C), supprime `sandcat.exe`, ou reviens au snapshot :
```
sudo virsh snapshot-revert win10 avant-caldera
```

---

# ADV-04 — Initié malveillant

**Cible :** FILE-01 · **Objectif défensif :** surveillance des fichiers sensibles.

**Histoire.** Un compte employé légitime accède à beaucoup de fichiers du partage, et touche à des fichiers sensibles.

**Qui joue quoi.** Le partage s'ouvre depuis **WS-01** avec le compte `employe1`. Les actions sensibles sur le serveur Linux se font sur **FILE-01**. CALDERA n'est pas adapté ici (pas d'agent sur FILE-01) : jeu à la main.

**Déroulé :**

1. Sur **WS-01**, ouvre le partage `\\file-01.7abasla.lab\partage`, crée et renomme plusieurs fichiers. (auditd, clé `partage`.)
2. Sur **FILE-01** (depuis Omarchy, `ssh -p 2224 fileadmin@192.168.122.202`), joue les actions sensibles :
   ```
   sudo useradd testuser
   sudo cat /etc/shadow > /dev/null
   sudo userdel testuser
   ```

**Alertes Wazuh attendues :**

| Action | Règle | Filtre Wazuh |
|---|---|---|
| Écritures dans le partage | base 80700+ (clé auditd) | `agent.name:FILE-01 and data.audit.key:partage` |
| Connexion SSH `fileadmin` | 100210 | `rule.id:100210` |
| Nouvel utilisateur Linux | 100211 | `rule.id:100211` |
| `sudo` sur `/etc/shadow` | 100212 | `rule.id:100212` |

**Corrélation demandée par le scénario.** Montre le lien **WS-01 → FILE-01 → DC-01** : l'adresse du poste (192.168.10.149) dans l'alerte `partage`, le compte `employe1` authentifié par DC-01 (event 4624), et l'accès au serveur de fichiers. C'est la « correlation between WS-01, FILE-01 and DC-01 ».

**Vérification TheHive.** Aucune de ces règles n'est dans le lien Wazuh → TheHive : **pas de dossier automatique**. Deux choix :
- montrer l'enquête dans Wazuh seulement, ou
- créer un dossier TheHive **à la main** (Create case) et y mettre les observables : le compte `employe1`, la machine FILE-01, les fichiers touchés.

> **Amélioration possible.** Je peux ajouter 100211/100212 au lien TheHive, pour qu'un accès sensible sur un serveur ouvre un dossier. Dis-moi.

**Impact métier.** Note dans la conclusion que `/etc/shadow` contient les mots de passe chiffrés : sa lecture est une tentative de vol d'identifiants (T1003.008).

---

# ADV-05 — Communication liée à un malware

**Cible :** WS-01, FW-01 · **Objectif défensif :** détection réseau et corrélation MISP.

**Histoire.** Un poste génère une connexion réseau qui correspond à un indicateur présent dans MISP. **C'est le scénario qui met en valeur la partie CTI.**

**Préparation (camarade, côté MISP).** Choisir une **IP publique de test** et l'ajouter dans un événement MISP, distribution « Your organisation only », type `ip-dst`, avec la case **IDS** cochée, et un tag `lab-test`. Cette IP joue le rôle du « serveur de malware ». (Exemple déjà connu de votre MISP : `50.16.16.211`.)

**Déroulé.** Le but est de produire, dans un log lu par Wazuh, une connexion de WS-01 (ou une alerte Suricata) **vers cette IP**, pour que le script F12 la retrouve dans MISP.

- **Option simple et sûre (recommandée pour la démo) :** sur WEB-01 ou WS-01, écris une ligne de log qui contient l'IP de test, par exemple un faux échec SSH :
  ```
  logger -t sshd "Failed password for invalid user test from 50.16.16.211 port 4444 ssh2"
  ```
  La règle de base 5710 se déclenche, le script `custom-misp` voit l'IP, MISP la connaît, et la **100149** sort.
- **Option CALDERA :** une capacité qui ouvre une connexion réseau sortante vers l'IP de test (par exemple une capacité de téléchargement HTTP vers cette IP). L'adresse doit apparaître dans un log que Wazuh lit. À tester avec le camarade : toutes les capacités réseau ne laissent pas forcément une trace exploitable par le script. Relève ce que Wazuh reçoit avant de conclure.

**Alertes Wazuh attendues :**

| Étape | Règle | Filtre Wazuh |
|---|---|---|
| Événement réseau de départ | base (5710, Suricata…) | selon le log choisi |
| MISP connaît l'IP | 100149 | `rule.id:100149` |

Regarde dans l'alerte 100149 : `data.indicator` (l'IP), `data.original_rule` (l'alerte de départ), `data.misp_attribute_ids` (le numéro de l'IOC dans MISP).

**Vérification TheHive.** La **100149** ouvre **PB2 – Web scan**. Dans le dossier :
- **Analyse** : analyzer Cortex `MISP_2_1` sur l'IP → le rapport montre l'événement MISP. C'est la **provenance** de l'indicateur.
- Côté camarade, cette observation peut devenir un **sighting** dans MISP et être reliée dans OpenCTI (voir son document).
- **Conclude** : technique T1071 (communication C2) ou T1095, et la décision.

**C'est la démonstration la plus forte de la chaîne SOC ↔ CTI** : une simple connexion réseau devient une alerte grave parce que MISP connaît la destination.

---

# ADV-06 — Incident multi-actifs

**Cible :** plusieurs machines · **Objectif défensif :** enquête inter-plateformes.

**Histoire.** Plusieurs observations liées arrivent, sur des machines différentes, dans une même fenêtre de temps. L'analyste doit décider si c'est **un seul incident**.

**C'est l'exercice final.** On rejoue, dans l'ordre, un extrait des scénarios précédents, comme une vraie intrusion.

**Déroulé proposé (une « kill chain ») :**

1. **Reconnaissance** (ADV-01) : scan du serveur web → 100104 + 100149.
2. **Accès initial** (ADV-01) : force brute puis connexion → 100103 / 100106.
3. **Exécution sur le poste** (ADV-03) : opération CALDERA sur WS-01 → 100102, 100200–100202, 100101.
4. **Communication C2** (ADV-05) : connexion vers l'IP connue de MISP → 100149.
5. **Mouvement vers les données** (ADV-04) : accès au partage et `/etc/shadow` → auditd `partage`, 100211, 100212.

**Alertes à rassembler :**

```
rule.groups:cti_lab or rule.id:100149
```

Période = la fenêtre de ton test (par exemple « Last 1 hour »).

**Vérification TheHive.** Plusieurs dossiers vont s'ouvrir (PB1, PB2, PB3). Le travail de l'analyste :

1. Compare les **heures** et les **observables** (même IP, même machine).
2. Décide si c'est **un seul incident**. Si oui, tu peux relier les dossiers dans TheHive (onglet **Related cases**) ou tout regrouper dans un seul dossier « enquête ».
3. Reconstitue l'histoire complète : entrée par le web → poste compromis → appel au C2 → vol de fichiers.
4. **Conclude** : la liste des techniques MITRE dans l'ordre de la kill chain, et une décision globale.

**C'est l'exercice à montrer en dernier au jury** : il prouve que le SOC relie des alertes séparées en une seule histoire, avec le contexte CTI.

---

# Récapitulatif : adversaires et dossiers

| Scénario | Outil | Alertes clés | Dossier TheHive |
|---|---|---|---|
| ADV-01 Web | à la main | 100104, 100149, 100105/106, 100103 | PB2, PB1 |
| ADV-02 Identifiants | à la main | 100103, 100210, 4625/4624 | PB1 (SSH seulement) |
| ADV-03 Poste | **CALDERA** `ADV-03-workstation` | 100101, 100102, 100200–100202 | PB3 |
| ADV-04 Initié | à la main | auditd `partage`, 100210–100212 | manuel |
| ADV-05 Malware | à la main (ou CALDERA) | 100149 | PB2 |
| ADV-06 Multi-actifs | tout | toutes | PB1 + PB2 + PB3 |

**Ce qui ouvre un dossier automatiquement :** 100101, 100102, 100103, 100104, 100106, 100149. Le reste se voit dans Wazuh, ou se met dans un dossier à la main.

**Améliorations que je peux ajouter si tu veux** (chacune = une règle + un branchement sur TheHive) :
- force brute Windows (5 événements 4625) ;
- accès sensible sur un serveur Linux (100211 / 100212) ;
- dépôt d'un fichier `.php` sur le site (web shell).

Dis-moi lesquelles, et par quel scénario tu veux commencer la démo : je suis le déroulé avec toi.
