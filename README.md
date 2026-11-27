# Al Nassim — Location de logements au Maroc

Plateforme de location courte durée (riads, villas, appartements, studios) dans plusieurs villes du Maroc, construite avec **Ibexa DXP 4.6 OSS** (Symfony 5.4, PHP 8.2).

## Fonctionnalités

- **Recherche** par ville, dates, nombre de voyageurs ; filtres prix, type, chambres, équipements, réservation instantanée ; tri ; carte interactive des résultats.
- **Fiche logement** : galerie photo plein écran, équipements, règlement, carte du quartier, avis avec répartition des notes, logements similaires.
- **Réservation** : calendrier avec nuits déjà réservées bloquées, calcul du prix en direct (ménage, frais de service 10 %, réduction -10 % dès 7 nuits et -20 % dès 28 nuits), contrôle des chevauchements côté serveur, réservation instantanée ou demande à valider.
- **Comptes voyageurs** : inscription, connexion par e-mail ou identifiant, « Mes voyages » (annulation), favoris, avis après un séjour confirmé.
- **Back-office** : menu *Contenu › Réservations* dans l'admin Ibexa (confirmer, refuser, annuler, indicateurs). Villes et logements se gèrent comme du contenu Ibexa (types `ville` et `logement`).
- **Blog** « Guides de voyage » (type `actualite`).

## Installation (poste local)

```bash
composer install
php bin/console doctrine:migrations:migrate        # tables app_reservation, app_favori, app_avis
php bin/console app:location:install               # types de contenu, 6 villes, 21 logements, avis, compte démo
php -S localhost:8000 -t public
```

`app:location:install` télécharge les photos de démonstration (Unsplash) : une connexion internet est nécessaire. Option `--sans-demo` pour ne créer que les types de contenu et le groupe Voyageurs.

**Windows** : créer un fichier `.env.local` contenant `CACHE_POOL=cache.tagaware.windows`. Le cache par défaut d'Ibexa utilise des liens symboliques refusés par Windows, ce qui rend chaque page très lente.

## Accès

| | URL | Identifiants |
|---|---|---|
| Site | http://localhost:8000 | voyageur de démo : `voyageur@alnassim.test` / `Voyageur2026!` |
| Admin | http://localhost:8000/admin | `admin` / `publish` (à changer) |
| Réservations | http://localhost:8000/admin/gestion/reservations | compte admin |

## Organisation du code

- `src/Service/` : recherche (`LogementFinder`), mise en forme (`LogementPresenter`), tarifs (`TarifCalculator`), réservations (`ReservationManager`), listes de référence (`Catalogue`).
- `src/Controller/` : pages du site, réservation, favoris, inscription, admin.
- `src/Entity/` : `Reservation`, `Favori`, `Avis` (Doctrine).
- `src/Command/InstallLocationCommand.php` + `src/Demo/DemoData.php` : installation et données de démo.
- `templates/themes/standard/` : templates du site ; `public/css/app.css` et `public/js/app.js` : design et interactions (Bootstrap 5, Flatpickr, Leaflet/OpenStreetMap via CDN).

## Limites connues / prochaines étapes

- Pas de paiement en ligne : le règlement se fait à l'arrivée.
- Pas d'e-mail de confirmation (le mailer est sur `null://`).
- Les filtres sont appliqués en PHP sur les logements : adapté à quelques centaines d'annonces ; au-delà, passer sur Solr.
