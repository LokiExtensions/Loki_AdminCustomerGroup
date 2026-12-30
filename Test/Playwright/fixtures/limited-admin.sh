#!/usr/bin/env bash
set -euo pipefail
export LC_ALL=C

# Seeds (or removes) an administrator whose role holds only the chosen customer-group permissions.
# Usage: LOKI_CUSTOMER_GROUP_DISPOSABLE=1 bash limited-admin.sh seed|cleanup fixture-username [password permissions]
# permissions: comma separated subset of view,save,delete,customers,components
#   customers = Magento_Customer::manage, components = Loki_Components::index (needed by every Loki grid/form refresh)
if [[ ${LOKI_CUSTOMER_GROUP_DISPOSABLE:-} != 1 ]]; then
    echo "This fixture requires an explicitly opted-in disposable Hersir shop." >&2
    exit 2
fi

exec php "$(dirname "${BASH_SOURCE[0]}")/limited-admin.php" "$@"
