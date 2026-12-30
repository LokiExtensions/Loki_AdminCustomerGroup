<?php

declare(strict_types=1);

use Magento\Authorization\Model\Acl\Role\Group;
use Magento\Authorization\Model\RoleFactory;
use Magento\Authorization\Model\RulesFactory;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\State;
use Magento\User\Model\UserFactory;

if (getenv('LOKI_CUSTOMER_GROUP_DISPOSABLE') !== '1') {
    fwrite(STDERR, "This fixture requires an explicitly opted-in disposable Hersir shop.\n");
    exit(2);
}

[, $action, $username] = ($_SERVER['argv'] ?? []) + [null, null, null];
if (!in_array($action, ['seed', 'cleanup'], true) || !preg_match('/^lokiqa[0-9a-f]{24}$/D', (string)$username)) {
    fwrite(STDERR, "Usage: php limited-admin.php {seed|cleanup} fixture-username [password permissions]\n");
    exit(2);
}

require getcwd() . '/app/bootstrap.php';
$objectManager = Bootstrap::create(getcwd(), $_SERVER)->getObjectManager();
$objectManager->get(State::class)->setAreaCode('adminhtml');
$roleName = 'lokiqa role ' . $username;

if ($action === 'cleanup') {
    $connection = $objectManager->get(ResourceConnection::class)->getConnection();
    $user = $objectManager->get(UserFactory::class)->create()->loadByUsername($username);
    if ($user->getId()) {
        $connection->delete($connection->getTableName('ui_bookmark'), ['user_id = ?' => (int)$user->getId()]);
        $user->delete();
    }
    $connection->delete($connection->getTableName('authorization_role'), ['role_name = ?' => $roleName, 'role_type = ?' => 'G']);
    exit(0);
}

$password = (string)($argv[3] ?? '');
$permissions = array_filter(explode(',', (string)($argv[4] ?? '')));
$known = [
    'view' => 'Loki_AdminCustomerGroup::group_view',
    'save' => 'Loki_AdminCustomerGroup::group_save',
    'delete' => 'Loki_AdminCustomerGroup::group_delete',
    'customers' => 'Magento_Customer::manage',
    'components' => 'Loki_Components::index',
];
if ($password === '' || array_diff($permissions, array_keys($known))) {
    fwrite(STDERR, "Permissions must be a comma separated list of: " . implode(', ', array_keys($known)) . "\n");
    exit(2);
}

$role = $objectManager->get(RoleFactory::class)->create();
$role->setRoleName($roleName)
    ->setUserType(UserContextInterface::USER_TYPE_ADMIN)
    ->setUserId(0)
    ->setRoleType(Group::ROLE_TYPE)
    ->setPid(0)
    ->save();
$resources = ['Magento_Backend::admin', 'Magento_Customer::customer', 'Magento_Customer::group'];
foreach ($permissions as $permission) {
    $resources[] = $known[$permission];
}
$objectManager->get(RulesFactory::class)->create()
    ->setRoleId($role->getId())
    ->setResources($resources)
    ->saveRel();
$user = $objectManager->get(UserFactory::class)->create();
$user->setData([
    'username' => $username,
    'firstname' => 'Loki',
    'lastname' => 'Limited',
    'email' => $username . '@example.invalid',
    'password' => $password,
    'is_active' => 1,
    'role_id' => $role->getId(),
]);
$user->save();
