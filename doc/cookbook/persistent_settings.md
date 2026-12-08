# Suppression des propriétés d'affichage d'un utilisateur

Si l'option `setPersistentSettings` est activée, les propriétés d'affichage (colonnes, tri, nombre de résultats par page) de chaque
utilisateur sont enregistrées dans la table `user_crud_settings`. Cette table n'a pas de clé étrangère vers vos utilisateurs.

Lors de la suppression d'un utilisateur par Doctrine (`$entityManager->remove($user)`, `cascade: ['remove']`, `orphanRemoval`), ses
propriétés sont automatiquement supprimées.

Dans les autres cas (requête `DELETE` en DQL ou SQL, `onDelete: 'CASCADE'`), appeler `deleteForUser` avant de supprimer l'utilisateur :

```php
<?php
//src/Service/UserRemover
namespace App\Service;

use App\Entity\User;
use Ecommit\CrudBundle\Crud\UserSettingsManager;

class UserRemover
{
    public function __construct(private UserSettingsManager $userSettingsManager)
    {
    }

    public function remove(User $user): void
    {
        $this->userSettingsManager->deleteForUser($user);
        //Suppression de l'utilisateur en DQL ou SQL
    }
}
```
