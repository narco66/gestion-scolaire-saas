# Matrice RBAC (version courante)

## Permissions normalisées

- `utilisateurs.view`, `utilisateurs.create`, `utilisateurs.update`, `utilisateurs.delete`
- `roles.view`, `roles.assign`
- `eleves.view`, `eleves.create`, `eleves.update`, `eleves.delete`
- `classes.view`, `classes.create`, `classes.update`, `classes.delete`
- `familles.view`, `familles.create`, `familles.update`, `familles.delete`
- `evaluations.view`, `evaluations.create`, `evaluations.update`, `evaluations.delete`
- `bulletins.view`, `bulletins.create`, `bulletins.update`, `bulletins.delete`
- `absences.view`, `absences.create`, `absences.update`, `absences.delete`
- `factures.view`, `factures.create`, `factures.update`, `factures.delete`
- `paiements.view`, `paiements.create`, `paiements.update`, `paiements.delete`
- `messages.view`, `messages.create`, `messages.delete`
- `notifications.view`, `notifications.update`, `notifications.delete`
- `audit-logs.view`

## Affectation de référence (seeder)

- `admin`: toutes permissions
- `direction` et `directeur`: académique + finance + audit
- `secretaire`: élèves/familles/absences (lecture+édition), lecture bulletins/finance, messages/notifications
- `enseignant`: lecture élèves/classes/familles, édition évaluations/bulletins/absences, messages/notifications
- `comptable`: édition factures/paiements, messages/notifications
- `parent` / `eleve`: messages + notifications

## Règle d'implémentation

- Les policies appliquent `role OR permission` avec contrôle `tenant_id`.
- Les contrôleurs critiques appellent `authorize('viewAny'|'create'|...)` dès l'entrée d'action.
- Les routes très sensibles peuvent ajouter un middleware `role_or_permission`.

