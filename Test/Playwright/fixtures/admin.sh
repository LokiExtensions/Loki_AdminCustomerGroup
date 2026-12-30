#!/usr/bin/env bash
set -euo pipefail
export LC_ALL=C

if [[ ${LOKI_CUSTOMER_GROUP_DISPOSABLE:-} != 1 ]]; then
    echo "This fixture requires an explicitly opted-in disposable Hersir shop." >&2
    exit 2
fi

if [[ $# -lt 2 || ! $1 =~ ^(seed|cleanup)$ || ! $2 =~ ^lokiqa[0-9a-f]{24}$ ]]; then
    echo "Usage: bash admin.sh {seed|cleanup} fixture-username [password]" >&2
    exit 2
fi

username="$2"
email="$username@example.invalid"

if [[ $1 == seed ]]; then
    [[ $# == 3 ]] || exit 2
    php bin/magento admin:user:create --admin-user="$username" --admin-password="$3" \
        --admin-email="$email" --admin-firstname=Loki --admin-lastname=Fixture --no-interaction
    exit
fi

if prefix=$(magerun2 config:env:show --no-ansi db.table_prefix 2>&1 && printf ':'); then
    prefix=${prefix%$'\n:'}
    prefix=${prefix##*$'\n'}
elif [[ $prefix == *'Unknown key: db.table_prefix'* ]]; then
    prefix=''
else
    echo "$prefix" >&2
    exit 1
fi
[[ $prefix =~ ^[A-Za-z0-9_]*$ ]] || exit 1

users="\`${prefix}admin_user\`"
bookmarks="\`${prefix}ui_bookmark\`"
roles="\`${prefix}authorization_role\`"
owner="SELECT user_id FROM $users WHERE username='$username' AND email='$email'"
magerun2 db:query --no-ansi "
START TRANSACTION;
DELETE FROM $bookmarks WHERE user_id IN ($owner);
DELETE FROM $roles WHERE role_type='U' AND user_id IN ($owner);
DELETE FROM $users WHERE username='$username' AND email='$email';
COMMIT;"
