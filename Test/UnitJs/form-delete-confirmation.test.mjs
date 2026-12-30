import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const template = new URL('../../view/adminhtml/templates/script/component/group-form.phtml', import.meta.url);

function createComponent(confirmed) {
    const source = readFileSync(template, 'utf8').match(/<script>([\s\S]*?)<\/script>/)[1];
    const calls = {messages: [], deleted: [], focused: 0};
    let factory;
    vm.runInNewContext(source, {
        document: {
            addEventListener(name, callback) {
                assert.equal(name, 'alpine:init');
                callback();
            },
        },
        Alpine: {
            data(name, callback) {
                assert.equal(name, 'LokiAdminCustomerGroupForm');
                factory = callback;
            },
        },
        window: {
            confirm(message) {
                calls.messages.push(message);
                return confirmed;
            },
        },
        LokiAdminFormComponentType: {
            deleteAction() {
                calls.deleted.push(this.item.id);
            },
        },
    });
    const component = factory();
    component.item = {id: 42, code: 'Unsaved replacement name'};
    component.deleteConfirmationMessage =
        'Delete customer group "Wholesale <West>" (ID 42)? Customers in this group will be reassigned to their default group.';
    component.$el = {focus() { calls.focused++; }};
    return {component, calls};
}

test('cancellation never invokes deletion and returns focus to the initiating button', () => {
    const {component, calls} = createComponent(false);
    component.deleteAction();
    assert.deepEqual(calls.deleted, []);
    assert.equal(calls.focused, 1);
    assert.deepEqual(calls.messages, [component.deleteConfirmationMessage]);
});

test('confirmation invokes the existing action once with the intended group', () => {
    const {component, calls} = createComponent(true);
    component.deleteAction();
    assert.deepEqual(calls.deleted, [42]);
    assert.equal(calls.focused, 0);
    assert.deepEqual(calls.messages, [component.deleteConfirmationMessage]);
});

test('confirmation uses the server-supplied persisted identity, not unsaved name input', () => {
    const {component, calls} = createComponent(false);
    component.deleteAction();
    assert.match(calls.messages[0], /Wholesale <West>.*ID 42/);
    assert.doesNotMatch(calls.messages[0], /Unsaved replacement/);
});
