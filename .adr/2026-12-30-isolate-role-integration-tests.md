# Isolate the role integration tests in a transaction

- Date: 2026-12-30
- Status: Accepted

## Context

The role tests of the permission split (`Test/Integration/Controller/Adminhtml/Index/*RoleTest`) create an admin role, its rules and a user for every test. The `#[DbIsolation(true)]` and `#[AppArea]` attributes sat on the abstract `RoleControllerTestCase`. Magento's attribute parsers read `ReflectionClass::getAttributes()` of the concrete test class only, so the attributes were not inherited and the tests ran without a transaction. Every test committed a role, a user and about 236 rules to the test database. In a reused sandbox these rows survived the run and piled up from run to run (265 roles and 62,777 rules after a few runs).

Every admin login of a controller test builds the ACL of all roles, so the memory per test grew with the number of leaked roles. One process needed 2.2 GB on the first run and more than 4 GB on later ones, which is why the suite only passed with several workers or a raised memory limit.

## Decision

- Put `#[AppArea('adminhtml')]` and `#[DbIsolation(true)]` on each concrete role test class and remove them from the abstract base class.
- `RoleControllerTestCase::_getAdminCredentials()` asserts that a transaction is open before it creates the role, so a class without isolation fails loudly instead of polluting the database.

## Consequences

- The suite leaves the database as it found it, and the number of ACL roles stays constant between tests and runs.
- A new role test class has to repeat the attributes.
- Peak memory of the 176 integration tests in one process dropped from 2.2 GB (first run, more after) to 1.2 GB, so the default limit of 2 GB of the integration runner suffices.
