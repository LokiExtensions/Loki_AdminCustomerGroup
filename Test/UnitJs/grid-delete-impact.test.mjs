import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const template = new URL(
    '../../view/adminhtml/templates/script/component-extender/grid-delete-impact.phtml',
    import.meta.url
);

const texts = {
    none: 'None',
    one: 'One',
    many: '{count} customers',
};

function createGrid({counts, selected = [], all = false, excluded = [], url = '/admin/loki_customer_group/index/massDelete/key/abc/'}) {
    const source = readFileSync(template, 'utf8').match(/<script>([\s\S]*?)<\/script>/)[1];
    const calls = {parent: 0, attributes: {}};
    let register;
    vm.runInNewContext(source, {
        LokiComponentExtender: {
            extend(name, id, callback) {
                assert.equal(name, 'LokiAdminGridComponent');
                register = callback;
            },
        },
    });
    const parent = {
        massAction() {
            calls.parent++;
            calls.confirmAtParent = calls.attributes['data-confirm'];
        },
    };
    const grid = {
        ...register('LokiAdminGridComponent', {}, [], parent),
        deleteImpact: counts === null ? {counts: null, protectedIds: [0, 1], texts} : {counts, protectedIds: [0, 1], texts},
        isAllSelected: () => all,
        getSelectedIds: () => selected,
        excludedIds: new Set(excluded),
        $el: {
            getAttribute: name => (name === 'data-url' ? url : calls.attributes[name] ?? null),
            setAttribute: (name, value) => { calls.attributes[name] = value; },
        },
    };
    return {grid, calls};
}

test('sums the customers of the selected groups and skips protected groups', () => {
    const {grid} = createGrid({counts: {0: 0, 1: 40, 5: 3, 6: 4}, selected: ['1', '5', '6']});
    assert.equal(grid.countReassignedCustomers(), 7);
});

test('all selected subtracts the excluded groups across the whole filtered set', () => {
    const {grid} = createGrid({counts: {1: 40, 5: 3, 6: 4, 9: 10}, all: true, excluded: ['6']});
    assert.equal(grid.countReassignedCustomers(), 13);
});

test('unknown ids count as zero', () => {
    const {grid} = createGrid({counts: {5: 3}, selected: ['5', '77']});
    assert.equal(grid.countReassignedCustomers(), 3);
});

test('the mass delete confirmation is replaced before the original action runs', () => {
    const {grid, calls} = createGrid({counts: {5: 3, 6: 4}, selected: ['5', '6']});
    grid.massAction({});
    assert.equal(calls.parent, 1);
    assert.equal(calls.confirmAtParent, '7 customers');
});

test('singular, none and plural texts are chosen by the count', () => {
    assert.equal(createGrid({counts: {5: 1}, selected: ['5']}).grid.getDeleteConfirmation(), 'One');
    assert.equal(createGrid({counts: {5: 0}, selected: ['5']}).grid.getDeleteConfirmation(), 'None');
    assert.equal(createGrid({counts: {5: 2}, selected: ['5']}).grid.getDeleteConfirmation(), '2 customers');
});

test('without counts the static confirmation stays untouched', () => {
    const {grid, calls} = createGrid({counts: null, selected: ['5']});
    grid.massAction({});
    assert.equal(calls.parent, 1);
    assert.equal(calls.attributes['data-confirm'], undefined);
});

test('other mass actions are left untouched', () => {
    const {grid, calls} = createGrid({counts: {5: 3}, selected: ['5'], url: '/admin/loki_customer_group/index/massTaxClass/'});
    grid.massAction({});
    assert.equal(calls.parent, 1);
    assert.equal(calls.attributes['data-confirm'], undefined);
});
