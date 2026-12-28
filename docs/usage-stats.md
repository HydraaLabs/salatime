# Statistiques d'usage dans l'administration

La page **App Usage** (`/usage-stats`, permission `view_setting`) montre les
fonctionnalités ouvertes dans l'app : lecture et écoute du Coran, douas, dhikr,
hadiths, mosquées, Qibla, etc., sur 7, 28 ou 90 jours complets, comparés à la
période précédente.

Les chiffres viennent de la propriété Google Analytics qui reçoit déjà les vues
d'écran de l'app (Firebase Analytics). Le site n'enregistre rien de plus et l'app
n'a pas besoin de mise à jour. Seuls des totaux par écran, jour et pays sont
demandés ; le résultat est gardé 30 minutes en cache.

Limites : on sait combien de fois une doua ou le lecteur du Coran a été ouvert,
pas laquelle ni quelle sourate, car l'app ne l'envoie pas. Les utilisateurs qui
ont coupé les statistiques ne sont pas comptés.

## Configuration

1. Créer un compte de service Google **dédié**, sans aucun rôle Google Cloud, et
   activer l'API « Google Analytics Data » dans son projet. Ne pas réutiliser le
   compte qui publie sur Google Play : sa clé donnerait bien plus que les stats.
2. Dans Google Analytics, Administration > Gestion des accès à la propriété,
   ajouter son adresse e-mail avec le rôle **Lecteur**.
3. Déposer la clé JSON hors de `public/`, en `chmod 600`, puis dans `.env` :

   ```
   GA4_PROPERTY_ID=557880725
   GA4_CREDENTIALS_PATH=/chemin/absolu/ga4-lecture.json
   ```
4. Reconstruire le cache de routes s'il est utilisé (`php artisan route:cache`).

Sans configuration, la page l'indique et le reste de l'administration fonctionne.
Les groupes d'écrans et les actions affichés se règlent dans
`config/usage_stats.php` ; les libellés sont dans `resources/js/lang/modules/usage.*.json`.
