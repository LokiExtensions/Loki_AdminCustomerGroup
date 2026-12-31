#!/usr/bin/env bash
set -euo pipefail
export LC_ALL=C

# Extra fixtures for disposable shops, all owned by a groups.sh marker.
# Usage: LOKI_CUSTOMER_GROUP_DISPOSABLE=1 bash extras.sh ACTION fixture-marker [arguments]
#   customers-seed MARKER GROUP_ID COUNT   inserts COUNT customers (and their grid rows) into a group
#   customers-seed-bulk MARKER GROUP_ID COUNT   the same with one statement, for thousands of customers
#   groups-seed-bulk MARKER COUNT a|b     inserts COUNT groups named MARKER-bulk-NNNN into the marker's tax class a or b
#   customers-query MARKER                 prints "email<TAB>group_id" of the marker's customers
#   customers-cleanup MARKER               removes the marker's customers
#   formula-seed MARKER                    creates a customer tax class named like a spreadsheet formula and a group using it
#   formula-query MARKER                   prints "group_id<TAB>group name<TAB>tax class name"
#   formula-cleanup MARKER                 removes that group and tax class
#   groups-by-name MARKER PATTERN          prints "id<TAB>name<TAB>tax_class_id" of groups whose name starts with PATTERN
#   groups-cleanup-copies MARKER           removes every group whose name contains the marker (copies made through the UI)
#   cleanup-all MARKER                     removes the marker's customers, formula tax class and groups named after the marker
if [[ ${LOKI_CUSTOMER_GROUP_DISPOSABLE:-} != 1 ]]; then
    echo "This fixture requires an explicitly opted-in disposable Hersir shop." >&2
    exit 2
fi

if [[ $# -lt 2 || ! $1 =~ ^(customers-seed|customers-seed-bulk|groups-seed-bulk|customers-query|customers-cleanup|formula-seed|formula-query|formula-cleanup|groups-by-name|groups-cleanup-copies|cleanup-all)$ || ! $2 =~ ^lokiqa[0-9a-f]{12}$ ]]; then
    echo "Usage: bash extras.sh ACTION fixture-marker [arguments]" >&2
    exit 2
fi

action="$1"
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
exclusions="\`${prefix}customer_group_excluded_website\`"
customers="\`${prefix}customer_entity\`"
grid="\`${prefix}customer_grid_flat\`"
mail="$marker-%@example.invalid"
digit="SELECT 0 d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9"
numbers="SELECT a.d + 10 * b.d + 100 * c.d + 1000 * e.d + 10000 * f.d + 1 AS n
    FROM ($digit) a, ($digit) b, ($digit) c, ($digit) e, ($digit) f"
formula_tax="=HYPERLINK(\"https://example.invalid/$marker\",\"tax\")"
formula_group="$marker-formula-group"

case "$action" in
    customers-seed)
        [[ $# == 4 && $3 =~ ^[0-9]+$ && $4 =~ ^[0-9]+$ ]] || { echo "customers-seed needs GROUP_ID and COUNT" >&2; exit 2; }
        statements="START TRANSACTION;"
        for i in $(seq 1 "$4"); do
            email="$marker-g$3-$i@example.invalid"
            statements+="INSERT INTO $customers (website_id,email,group_id,store_id,created_at,updated_at,is_active,disable_auto_group_change,firstname,lastname,created_in)
                VALUES (1,'$email',$3,1,NOW(),NOW(),1,0,'Loki','Fixture $i','Default Store View');
                INSERT INTO $grid (entity_id,name,email,group_id,created_at,website_id,created_in)
                VALUES (LAST_INSERT_ID(),'Loki Fixture $i','$email',$3,NOW(),1,'Default Store View');"
        done
        statements+="COMMIT;"
        magerun2 db:query --no-ansi "$statements" ;;
    customers-seed-bulk)
        [[ $# == 4 && $3 =~ ^[0-9]+$ && $4 =~ ^[0-9]{1,5}$ ]] || { echo "customers-seed-bulk needs GROUP_ID and COUNT" >&2; exit 2; }
        magerun2 db:query --no-ansi "START TRANSACTION;
            INSERT INTO $customers (website_id,email,group_id,store_id,created_at,updated_at,is_active,disable_auto_group_change,firstname,lastname,created_in)
                SELECT 1,CONCAT('$marker-g$3-',n,'@example.invalid'),$3,1,NOW(),NOW(),1,0,'Loki',CONCAT('Fixture ',n),'Default Store View'
                FROM ($numbers) numbers WHERE n <= $4;
            INSERT INTO $grid (entity_id,name,email,group_id,created_at,website_id,created_in)
                SELECT entity_id,CONCAT('Loki ',lastname),email,group_id,NOW(),1,'Default Store View'
                FROM $customers WHERE email LIKE '$marker-g$3-%@example.invalid';
            COMMIT;" ;;
    groups-seed-bulk)
        [[ $# == 4 && $3 =~ ^[0-9]{1,5}$ && $4 =~ ^[ab]$ ]] || { echo "groups-seed-bulk needs COUNT and a|b" >&2; exit 2; }
        magerun2 db:query --no-ansi "START TRANSACTION;
            INSERT INTO $groups (customer_group_code,tax_class_id)
                SELECT CONCAT('$marker-bulk-',LPAD(n,4,'0')),(SELECT class_id FROM $taxes WHERE class_type='CUSTOMER' AND class_name='$marker-tax-$4')
                FROM ($numbers) numbers WHERE n <= $3;
            COMMIT;" ;;
    customers-query)
        magerun2 db:query --no-ansi "SELECT email,group_id FROM $customers WHERE email LIKE '$mail' ORDER BY entity_id" ;;
    customers-cleanup)
        magerun2 db:query --no-ansi "START TRANSACTION;
            DELETE FROM $grid WHERE email LIKE '$mail';
            DELETE FROM $customers WHERE email LIKE '$mail';
            COMMIT;" ;;
    formula-seed)
        magerun2 db:query --no-ansi "START TRANSACTION;
            INSERT INTO $taxes (class_name,class_type) VALUES ('$formula_tax','CUSTOMER');
            INSERT INTO $groups (customer_group_code,tax_class_id) VALUES ('$formula_group',LAST_INSERT_ID());
            COMMIT;" ;;
    formula-query)
        magerun2 db:query --no-ansi "SELECT g.customer_group_id,g.customer_group_code,t.class_name
            FROM $groups g JOIN $taxes t ON t.class_id=g.tax_class_id
            WHERE g.customer_group_code='$formula_group'" ;;
    formula-cleanup)
        magerun2 db:query --no-ansi "START TRANSACTION;
            DELETE FROM $exclusions WHERE customer_group_id IN
                (SELECT customer_group_id FROM $groups WHERE customer_group_code='$formula_group');
            DELETE FROM $groups WHERE customer_group_code='$formula_group';
            DELETE FROM $taxes WHERE class_type='CUSTOMER' AND class_name='$formula_tax';
            COMMIT;" ;;
    groups-by-name)
        [[ $# == 3 && $3 =~ ^[A-Za-z0-9\ \(\)_-]+$ ]] || { echo "groups-by-name needs a plain PATTERN" >&2; exit 2; }
        magerun2 db:query --no-ansi "SELECT customer_group_id,customer_group_code,tax_class_id FROM $groups
            WHERE customer_group_code LIKE '$3%' ORDER BY customer_group_id" ;;
    groups-cleanup-copies)
        magerun2 db:query --no-ansi "START TRANSACTION;
            DELETE FROM $exclusions WHERE customer_group_id IN
                (SELECT customer_group_id FROM $groups WHERE customer_group_code LIKE '%$marker%');
            DELETE FROM $groups WHERE customer_group_code LIKE '%$marker%';
            COMMIT;" ;;
    cleanup-all)
        magerun2 db:query --no-ansi "START TRANSACTION;
            DELETE FROM $grid WHERE email LIKE '$mail';
            DELETE FROM $customers WHERE email LIKE '$mail';
            DELETE FROM $exclusions WHERE customer_group_id IN
                (SELECT customer_group_id FROM $groups WHERE customer_group_code LIKE '%$marker%');
            DELETE FROM $groups WHERE customer_group_code LIKE '%$marker%';
            DELETE FROM $taxes WHERE class_type='CUSTOMER' AND class_name='$formula_tax';
            COMMIT;" ;;
esac
