# 7aBaSLa Store : application web du lab (F26)

Petite boutique en ligne **fictive**, hébergée sur WEB-01 (DMZ, 192.168.20.10).
Elle sert de cible aux attaques du projet CTI et produit des logs pour Wazuh.

> Règles : l'application reste dans la DMZ du lab, jamais sur Internet.
> Toutes les données (clients, commandes, mots de passe) sont fausses.

## Technique

- PHP 8 sans framework, base SQLite dans `data/app.db` (créée avec `init.sql`).
- Apache, vhost `webapp.conf`, logs `/var/log/apache2/webapp_access.log` et `webapp_error.log`.
- Paquets sur WEB-01 : `php libapache2-mod-php php-sqlite3 sqlite3`.

## Pages

| Page | Rôle | Accès |
|---|---|---|
| `index.php` | Liste des produits, recherche (`q`) et filtre par catégorie | Tout le monde |
| `product.php?id=` | Fiche produit et avis des clients, ajout d'un avis | Tout le monde (avis : connecté) |
| `login.php` / `logout.php` | Connexion / déconnexion | Tout le monde |
| `account.php` | Mes commandes | Connecté |
| `invoice.php?id=` | Facture d'une commande (nom, adresse, téléphone) | Propriétaire ou admin |
| `profile.php` | Profil et envoi d'une photo (JPG/PNG) dans `uploads/` | Connecté |
| `contact.php` | Formulaire de contact, lu par l'admin | Tout le monde |
| `admin.php` | Comptes, commandes, messages de contact | Admin |

## Comptes de test (faux)

| Utilisateur | Mot de passe | Rôle |
|---|---|---|
| `admin` | `Admin@2026` | admin |
| `alice` | `alice123` | client |
| `bob` | `password1` | client |
| `charlie` | `Summer2026!` | client |

Les mots de passe sont faibles exprès : `password1` et `alice123` sont dans `rockyou.txt` (force brute avec hydra).
Ils sont stockés hachés (bcrypt) dans la base.

## Logs pour Wazuh

En plus du log d'accès Apache, l'application écrit des lignes dans `webapp_error.log` :

```
webapp: event=login_failed ip=192.168.122.1 user=alice
webapp: event=login_success ip=192.168.122.1 user=alice
webapp: event=access_denied ip=... user=alice page=invoice.php order=2
webapp: event=upload_rejected ip=... user=alice name=shell.php mime=text/x-php
webapp: event=upload_ok ip=... user=alice file=3f9c....png
webapp: event=csrf_failed ip=... page=contact.php
webapp: event=logout ip=... user=alice
```

Elles serviront aux règles Wazuh perso (décodeur `webapp`, groupe `cti_lab`).

## Failles

**Version actuelle : base sans faille volontaire** (requêtes préparées, échappement HTML, jeton CSRF,
contrôle d'accès, envoi de fichiers limité). Seule faiblesse voulue dès maintenant : **pas de limite
d'essais de connexion** et des mots de passe faibles (force brute possible).

Les failles seront ajoutées quand la liste des attaques sera choisie avec le camarade.
Chaque endroit prévu est marqué dans le code par `[FAILLE-POSSIBLE]` (`grep -rn FAILLE-POSSIBLE .`).

| # | Faille | Page | Technique ATT&CK | État |
|---|---|---|---|---|
| 1 | Force brute de la connexion (pas de limite d'essais, mots de passe faibles) | `login.php` | T1110.001 Password Guessing | **active** |
| 2 | Injection SQL dans la recherche | `index.php` (`q`) | T1190 Exploit Public-Facing Application | prévue |
| 3 | Contournement de la connexion par injection SQL | `login.php` | T1190 | prévue |
| 4 | XSS réfléchi dans la recherche | `index.php` (`q`) | T1189 Drive-by Compromise | prévue |
| 5 | XSS stocké dans les avis / messages (vol de session admin) | `product.php`, `admin.php` | T1189, T1539 Steal Web Session Cookie | prévue |
| 6 | IDOR : facture d'un autre client | `invoice.php?id=` | T1190 | prévue |
| 7 | Envoi d'un web shell PHP | `profile.php` → `uploads/` | T1505.003 Web Shell | prévue |

Quand une faille est activée : changer son état ici, noter la date et la commande d'attaque utilisée.

## Remettre à zéro

```
sudo sqlite3 /var/www/webapp/data/app.db < /var/www/webapp/init.sql
sudo rm -f /var/www/webapp/uploads/*.png /var/www/webapp/uploads/*.jpg
```
