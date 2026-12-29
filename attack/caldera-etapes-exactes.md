# Créer les profils d'attaque dans CALDERA : étapes exactes

**Projet CTI + SOC — 7aBaSLa — 24/12/2026**

Ce guide donne les étapes **cliquables**, écran par écran, pour construire dans CALDERA les profils d'adversaire des scénarios ADV-01 à ADV-06. Il complète le fichier [caldera-scenarios-adversaires.md](caldera-scenarios-adversaires.md), qui explique le but de chaque scénario et les alertes à vérifier.

## Qui fait quoi

- **CALDERA tourne sur la Kali du PC3.** C'est le **camarade** qui clique dans CALDERA.
- **Toi (Mossaab)** tu valides côté SOC (Wazuh, TheHive). Les deux parties travaillent en même temps.
- Dans CALDERA, un **profil d'adversaire** (menu *Adversaries*) est une liste ordonnée de **capacités** (menu *Abilities*). Une capacité est une action toute prête.

## Mots utiles

| Mot | Sens simple |
|---|---|
| Ability | Une action prête dans la bibliothèque de CALDERA |
| Adversary / profile | Une suite d'actions à jouer, que l'on construit |
| Agent (Sandcat) | Le programme posé sur la cible, qui exécute les actions |
| Operation | Le fait de lancer un profil contre un ou plusieurs agents |
| Fact | Une donnée que CALDERA remplit, par exemple un nom d'utilisateur |

> **Rappel honnête.** Un seul scénario est un vrai profil CALDERA : **ADV-03** (poste de travail). Les autres se jouent à la main, car CALDERA pose un agent sur une cible interne, ce qui ne colle pas avec une attaque web entrante (ADV-01), une authentification de domaine (ADV-02) ou un accès à un partage (ADV-04). Pour ceux-là, ce guide dit quoi faire à la place. ADV-05 et ADV-06 réutilisent les mêmes briques.

---

# Étape 0 — Préparer (une seule fois)

**Côté Mossaab (Omarchy et Mint) :**

1. Allume les VM dans l'ordre : OPNsense, puis DC-01, FILE-01, WS-01. (Pour ADV-03 tu peux laisser WEB-01 éteinte.) Sur Mint : Wazuh, TheHive.
2. Vérifie l'agent Wazuh de WS-01, depuis Omarchy :
   ```
   ssh -p 2223 admin-it@192.168.122.202
   ```
   puis sur WS-01 :
   ```
   cmd /c "C:\Program Files (x86)\ossec-agent\wazuh-agent.exe" --status
   ```
   Tu dois lire `wazuh-agent is running`.
3. Fais un snapshot propre de WS-01 (pour revenir en arrière après le test) :
   ```
   sudo virsh snapshot-create-as win10 avant-caldera "Avant agent Sandcat"
   ```

**Côté camarade (CALDERA) :**

4. Ouvre CALDERA dans le navigateur de la Kali : `http://127.0.0.1:8888` (ou le port de ton installation). Connecte-toi (champ **Red** pour l'attaquant).
5. Vérifie le dépôt de capacités : menu de gauche **Abilities**. Tu dois voir une longue liste. Si elle est vide, il manque le dépôt `stockpile` dans la configuration de CALDERA.

---

# Étape 1 — Poser l'agent Sandcat sur WS-01

C'est l'agent qui exécutera les actions sur le poste Windows.

**Côté camarade :**

1. Menu **Agents**, en haut à droite **Deploy an agent**.
2. Choisis l'agent **Sandcat (54ndc47)**.
3. Dans **Select platform**, choisis **windows**.
4. Dans **Select a command**, choisis la variante **psh** (PowerShell).
5. CALDERA affiche une commande. **Vérifie le champ de l'adresse du serveur** dedans : il doit être l'adresse que WS-01 peut joindre (l'adresse Tailscale de ta Kali, `100.100.105.105`, ou l'adresse selon ta route). Copie la commande entière.

**Côté Mossaab :**

6. Sur WS-01 (fenêtre SSH ouverte à l'étape 0, qui est déjà dans PowerShell), colle la commande.
7. Si Windows Defender bloque le script (« contenu malveillant »), coupe à la main la **Protection en temps réel** sur l'écran de WS-01 : *Sécurité Windows > Protection contre les virus et menaces > Gérer les paramètres > Protection en temps réel sur Désactivé*. Relance la commande. Remets la protection après le test.

**Côté camarade :**

8. Retourne dans **Agents**. WS-01 doit apparaître dans la liste, en vert (il « rappelle » le serveur). Note son nom de **paw** (l'identifiant court que CALDERA lui donne).

> Si l'agent n'apparaît pas : l'adresse du serveur dans la commande est fausse, ou WS-01 ne joint pas la Kali. Teste depuis WS-01 : `cmd /c "ping 100.100.105.105"`.

---

# Étape 2 — Construire le profil ADV-03 (le vrai scénario CALDERA)

C'est l'extension de ton test simple (whoami + création de compte). On ajoute 3 actions de découverte au milieu.

**Côté camarade, menu *Abilities* : trouver les 5 capacités.**

Pour chaque ligne du tableau, tape le nom dans la barre de recherche des *Abilities*, ouvre la capacité, et vérifie en bas la commande exacte (colonne **Command**). Tu veux bien la commande indiquée.

| Ordre | Chercher dans *Abilities* | Commande attendue | Technique | Règle Wazuh |
|---|---|---|---|---|
| 1 | **Current User** | `whoami` | T1033 | 100102 |
| 2 | **System Information Discovery** | `systeminfo` | T1082 | 100200 |
| 3 | Technique **T1016** (configuration réseau) | `ipconfig` | T1016 | 100201 |
| 4 | Technique **T1057** (liste des processus) | `tasklist` | T1057 | 100202 |
| 5 | **Create A New Local User Account** | `net user ... /add` | T1136.001 | 100101 |

> Les identifiants des capacités 1 et 5 sont connus : `bd527b63-9f9e-46e0-9816-b8434d2b8989` (Current User) et `4d925c07-2193-44da-be23-9fbc79e3a76e` (Create A New Local User Account). Pour 2, 3 et 4, prends celle dont la commande est **exactement** `systeminfo`, `ipconfig`, `tasklist`. Si aucune capacité ne fait un simple `tasklist`, crée-la toi-même : voir l'encadré plus bas.

**Créer le profil :**

1. Menu **Adversaries**.
2. En haut, bouton **+** (ou **Create a Profile** / l'icône de page blanche). 
3. Donne un nom : `ADV-03-workstation`. Mets une description courte : « Lab test, Windows endpoint ».
4. Bouton **Add Ability**. Une fenêtre de recherche s'ouvre.
5. Cherche **Current User**, clique dessus pour l'ajouter. Elle apparaît comme première étape (ordinal 1).
6. Refais **Add Ability** pour les quatre autres, **dans l'ordre** du tableau. Vérifie que la colonne de gauche numérote bien 1, 2, 3, 4, 5.
7. Le profil s'enregistre tout seul. Il est prêt.

**Encadré — créer une capacité `tasklist` si elle manque :**

1. Menu **Abilities**, bouton **+** (créer).
2. Name : `Lab - list processes`. Tactic : `discovery`. Technique ID : `T1057`. Technique name : `Process Discovery`.
3. Dans **Executors**, choisis platform **windows**, executor **psh** (ou **cmd**).
4. Command : `tasklist`
5. Enregistre. Elle apparaît ensuite dans la recherche *Add Ability*.

---

# Étape 3 — Lancer l'opération ADV-03

**Côté camarade :**

1. Menu **Operations**, bouton **+** / **Create Operation**.
2. Name : `ADV-03 test`.
3. **Adversary** : choisis `ADV-03-workstation`.
4. **Group** : choisis le groupe qui contient **seulement** l'agent de WS-01. Si tes agents sont tous dans `red`, laisse `red` mais assure-toi que WS-01 est le seul agent vert, sinon les actions tomberaient sur d'autres machines.
5. Laisse les autres réglages par défaut (planner `atomic`, autonomous). 
6. Bouton **Start**.
7. Regarde l'opération se dérouler : les 5 étoiles passent une à une au vert (succès). Si une passe au rouge, clique dessus pour voir la sortie (souvent Defender a bloqué, ou l'agent a perdu la connexion).

**Côté Mossaab, en même temps (Wazuh > Threat Hunting > Events) :**

8. Filtre :
   ```
   rule.id:(100101 or 100102 or 100200 or 100201 or 100202)
   ```
   Période « Last 15 minutes ». Tu dois voir les 5 numéros apparaître.
9. Dans TheHive, la **100101** et la **100102** ouvrent le dossier **PB3 – Windows account**. Déroule les 5 tâches (Verify, Analyse, Contain, Clean up, Conclude) comme d'habitude. Les 100200–100202 restent dans Wazuh : cite-les dans la tâche **Analyse** comme « découverte avant la création du compte ».

---

# Étape 4 — Nettoyer après ADV-03

**Côté Mossaab :** supprime le compte de test créé par CALDERA :
```
cmd /c "net user <compte> /delete"
```
(le nom du compte est dans l'alerte 100101, champ `targetUserName`.)

**Côté camarade :** arrête l'agent (dans **Agents**, bouton de suppression de la ligne WS-01) et efface `sandcat.exe` du poste.

**Ou, plus simple, reviens au snapshot (Mossaab) :**
```
sudo virsh snapshot-revert win10 avant-caldera
```
Puis remets la Protection en temps réel de Defender sur **Activé**.

---

# Les autres scénarios : à jouer à la main

CALDERA n'est pas adapté à ADV-01, 02 et 04. Voici le remplacement court. Les alertes à vérifier sont dans [caldera-scenarios-adversaires.md](caldera-scenarios-adversaires.md).

## ADV-01 (menace web) — camarade, depuis la Kali

```
sudo nmap -sS -p 80 --script http-headers 192.168.122.202
```
Puis, dans le navigateur, 5 ou 6 mauvais mots de passe sur `http://192.168.122.202/login.php`. → Alertes **100104**, **100149**, **100105/100106**.

## ADV-02 (abus d'identifiants) — camarade

Côté Windows : plusieurs mauvais mots de passe pour `employe1`, puis un bon (événements **4625** puis **4624**). Côté Linux, depuis Omarchy :
```
ssh -o PubkeyAuthentication=no -o NumberOfPasswordPrompts=6 -p 2224 fileadmin@192.168.122.202
```
→ Alerte **100103** et **100210**.

## ADV-04 (initié) — Mossaab

Sur WS-01, ouvre `\\file-01.7abasla.lab\partage` et crée des fichiers. Sur FILE-01 (`ssh -p 2224 fileadmin@192.168.122.202`) :
```
sudo useradd testuser
sudo cat /etc/shadow > /dev/null
sudo userdel testuser
```
→ auditd clé `partage`, **100211**, **100212**.

## ADV-05 (indicateur connu de MISP) — pour montrer la CTI

Le camarade prépare dans MISP une IP de test (type `ip-dst`, case IDS, distribution « Your organisation only »). Puis, sur WEB-01 ou WS-01, crée une ligne de log qui contient cette IP, par exemple :
```
logger -t sshd "Failed password for invalid user test from <IP-de-test> from 50.16.16.211 port 4444 ssh2"
```
Le script F12 retrouve l'IP dans MISP → alerte **100149**, qui ouvre **PB2**.

> Tu peux aussi le faire avec CALDERA : une capacité qui ouvre une connexion vers l'IP de test. Mais l'adresse doit se retrouver dans un log que Wazuh lit. À tester avec le camarade avant de compter dessus.

## ADV-06 (incident multi-actifs) — l'exercice final

Rejoue, dans l'ordre, un extrait des scénarios : ADV-01 (scan + force brute) → ADV-03 (opération CALDERA) → ADV-05 (indicateur MISP) → ADV-04 (accès fichiers). Puis, dans Wazuh :
```
rule.groups:cti_lab or rule.id:100149
```
sur la fenêtre de ton test, et dans TheHive relie les dossiers (PB1, PB2, PB3) en un seul incident.

---

# Si ça bloque

- **L'agent ne rappelle pas :** adresse du serveur fausse dans la commande, ou WS-01 ne joint pas la Kali (`ping`).
- **Une capacité reste rouge :** clique dessus dans l'opération pour lire la sortie. Souvent Defender, ou l'agent déconnecté.
- **Les alertes ne sortent pas côté Wazuh :** vérifie d'abord l'état de l'agent Wazuh de WS-01 (étape 0). Si l'agent est tombé, supprime le verrou puis redémarre, comme on l'a fait pour FILE-01.

Dis-moi par quel scénario tu commences, je reste avec toi pour la validation côté SOC.
