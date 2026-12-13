# Deleting the display settings of a user

If the `setPersistentSettings` option is enabled, the display settings (columns, sort, number of results per page) of each
user are saved in the `user_crud_settings` table. This table has no foreign key to your users.

When a user is deleted by Doctrine (`$entityManager->remove($user)`, `cascade: ['remove']`, `orphanRemoval`), their
settings are automatically deleted by the flush, with the user (in the same transaction, if the settings use the same
database connection). Before the flush, they are kept: the removal can still be cancelled.

In the other cases (`DELETE` query in DQL or SQL, `onDelete: 'CASCADE'`), call `deleteForUser` before deleting the user:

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
        //Deletion of the user in DQL or SQL
    }
}
```
