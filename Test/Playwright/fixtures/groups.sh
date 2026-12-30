#!/usr/bin/env bash
set -euo pipefail
export LC_ALL=C

if [[ ${LOKI_CUSTOMER_GROUP_DISPOSABLE:-} != 1 ]]; then
    echo "This fixture requires an explicitly opted-in disposable Hersir shop." >&2
    exit 2
fi

if [[ $# != 2 || ! $1 =~ ^(seed|query|cleanup|websites|exclusions)$ || ! $2 =~ ^lokiqa[0-9a-f]{12}$ ]]; then
    echo "Usage: bash groups.sh {seed|query|cleanup|websites|exclusions} fixture-marker" >&2
    exit 2
fi

marker="$2"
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

groups="\`${prefix}customer_group\`"
taxes="\`${prefix}tax_class\`"
websites="\`${prefix}store_website\`"
exclusions="\`${prefix}customer_group_excluded_website\`"
owned="SELECT class_id FROM $taxes WHERE class_type='CUSTOMER' AND class_name IN ('$marker-tax-a','$marker-tax-b')"
query="SELECT g.customer_group_id,g.customer_group_code,g.tax_class_id,t.class_name
    FROM $groups g JOIN $taxes t ON g.tax_class_id=t.class_id
    WHERE g.tax_class_id IN ($owned) ORDER BY g.customer_group_id"

case "$1" in
    seed)
        statements="START TRANSACTION;
            INSERT INTO $taxes (class_name,class_type) VALUES ('$marker-tax-a','CUSTOMER');
            SET @tax_a=LAST_INSERT_ID();
            INSERT INTO $taxes (class_name,class_type) VALUES ('$marker-tax-b','CUSTOMER');
            SET @tax_b=LAST_INSERT_ID();"
        for i in $(seq 1 26); do
            printf -v suffix '%02d' "$i"
            tax='@tax_a'
            (( i % 2 == 0 )) && tax='@tax_b'
            statements+="INSERT INTO $groups (customer_group_code,tax_class_id) VALUES ('$marker-$suffix',$tax);"
        done
        for leading in '=' '+' '-' '@'; do
            statements+="INSERT INTO $groups (customer_group_code,tax_class_id) VALUES ('$leading$marker-formula',@tax_a);"
        done
        statements+="INSERT INTO $groups (customer_group_code,tax_class_id) VALUES ('$marker, \"quoted\"',@tax_b);
            COMMIT; $query;"
        magerun2 db:query --no-ansi "$statements" ;;
    query)
        magerun2 db:query --no-ansi "$query" ;;
    websites)
        magerun2 db:query --no-ansi "SELECT website_id,code,name FROM $websites WHERE website_id>0 ORDER BY website_id" ;;
    exclusions)
        magerun2 db:query --no-ansi "SELECT e.customer_group_id,e.website_id FROM $exclusions e
            JOIN $groups g ON g.customer_group_id=e.customer_group_id
            WHERE g.tax_class_id IN ($owned) ORDER BY e.customer_group_id,e.website_id" ;;
    cleanup)
        magerun2 db:query --no-ansi "START TRANSACTION;
            DELETE FROM $exclusions WHERE customer_group_id IN
                (SELECT customer_group_id FROM $groups WHERE tax_class_id IN ($owned));
            DELETE FROM $groups WHERE tax_class_id IN ($owned);
            DELETE FROM $taxes WHERE class_type='CUSTOMER' AND class_name IN ('$marker-tax-a','$marker-tax-b');
            COMMIT;" ;;
esac
