<?php

use Cachet\Plugin\Page;
use Cachet\Plugin\UI\Column;
use Cachet\Plugin\UI\Field;
use Cachet\Plugin\UI\Form;
use Cachet\Plugin\UI\Table;
use Cachet\Plugin\UI\Tone;

beforeEach(function () {
    request()->setLaravelSession(session()->driver());
    $this->editor = new Form('rule', 'save', 'Save', [
        Field::text('title', 'Title', required: true, help: 'Choose a title'),
        Field::select('component', 'Component'),
        Field::toggle('enabled', 'Enabled'),
    ]);
    $this->preview = new Form('payload', 'preview', 'Run', [Field::textarea('json', 'Payload')], transient: true);
    $this->table = new Table('rules', [
        Column::text('title', 'Title'),
        Column::tags('labels', 'Labels'),
        Column::badge('impact', 'Impact'),
        Column::toggle('enabled', 'Enabled', 'toggle', 'Change status?'),
    ], editForm: 'rule', reorderAction: 'reorder');
    $actions = ['save', 'preview', 'toggle', 'reorder'];
    request()->attributes->set('cachet.plugin.page', new Page(
        'rules', 'Rules', 'integrations', 'rules', 'manage',
        array_fill_keys($actions, stdClass::class), [$this->editor, $this->preview], [$this->table],
    ));
    request()->attributes->set('cachet.plugin.actions', array_combine($actions, ['/save', '/preview', '/toggle', '/reorder']));
});

it('restores input and validation only for the submitted persistent form and record', function (string $form, ?string $record, bool $restore) {
    session()->flashInput(['form' => $form, 'record' => $record, 'values' => ['title' => '<draft>']]);
    $this->withViewErrors(['values.title' => ['Invalid title']]);

    $view = $this->blade('<x-cachet::dashboard.form :definition="$editor" :values="$values" :options="$options" record="0" />', [
        'editor' => $this->editor,
        'values' => ['title' => 'Saved', 'component' => '01', 'enabled' => true],
        'options' => ['component' => [['value' => '01', 'label' => '<Database>']]],
    ]);

    $view->assertSeeHtml('action="/save"')->assertSeeHtml('name="_token"')->assertSeeHtml('name="record" value="0"')
        ->assertSee('Choose a title')->assertSee('<Database>')->assertSeeHtml('selected')->assertSeeHtml('checked');
    if ($restore) {
        $view->assertSee('<draft>')->assertDontSeeHtml('<draft>')->assertSee('Invalid title');
    } else {
        $view->assertSee('Saved')->assertDontSee('<draft>')->assertDontSee('Invalid title');
    }
})->with([['rule', '0', true], ['rule', '1', false], ['rule', null, false], ['other', '0', false]]);

it('never restores transient input and requires JavaScript for a JSON submission', function () {
    session()->flashInput(['form' => 'payload', 'values' => ['json' => 'sensitive']]);

    $this->blade('<x-cachet::dashboard.form :definition="$preview" />', ['preview' => $this->preview])
        ->assertDontSee('sensitive')->assertSeeHtml('action="/preview"')->assertSeeHtml('application/json')
        ->assertSeeHtml('autocomplete="off"')->assertSeeHtml('disabled')->assertDontSeeHtml('name="record"');
});

it('escapes cells and prompts and submits the desired toggle state and complete ordered keys', function () {
    $row = ['title' => '<script>', 'labels' => ['<tag>'], 'impact' => ['tone' => Tone::Neutral, 'label' => '<Low>']];

    $this->blade('<x-cachet::dashboard.table :definition="$table" :rows="$rows" :confirmations="$confirmations" />', [
        'table' => $this->table,
        'rows' => [['id' => 'a&b', 'enabled' => true] + $row, ['id' => '0', 'enabled' => false] + $row],
        'confirmations' => ['a&b' => ['enabled' => '<Check>']],
    ])->assertSee('<script>')->assertDontSeeHtml('<script>')->assertSee('<tag>')->assertSee('<Low>')
        ->assertSee('Change status?')->assertSee('<Check>')->assertSee('form=rule&record=a%26b')
        ->assertSeeHtmlInOrder(['action="/reorder"', 'name="values[order][]" value="a&amp;b"', 'name="values[order][]" value="0"'])
        ->assertSeeHtmlInOrder(['action="/toggle"', 'name="values[enabled]" value="0"', 'action="/toggle"', 'name="values[enabled]" value="1"']);
});

it('does not offer mutations on an empty table', function () {
    $this->blade('<x-cachet::dashboard.table :definition="$table" />', ['table' => $this->table])
        ->assertSee('No records found.')->assertDontSeeHtml('<form');
});

it('rejects ambiguous row keys before rendering reorder controls', function () {
    $this->blade('<x-cachet::dashboard.table :definition="$table" :rows="$rows" />', [
        'table' => $this->table,
        'rows' => [['id' => '1'], ['id' => '1']],
    ]);
})->throws('Plugin rows require unique string IDs.');

it('rejects a form that changes the registered privacy policy', function () {
    $this->blade('<x-cachet::dashboard.form :definition="$preview" />', [
        'preview' => new Form('payload', 'preview', 'Run', $this->preview->fields),
    ]);
})->throws('Unknown plugin form.');
