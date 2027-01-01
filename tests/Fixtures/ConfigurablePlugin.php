<?php

namespace Cachet\Tests\Fixtures;

use Cachet\Plugin\HasSettings;
use Cachet\Plugin\UI\Field;
use Cachet\Plugin\UI\Form;

final class ConfigurablePlugin implements HasSettings
{
    public function id(): string
    {
        return 'acme';
    }

    public function settings(): Form
    {
        return new Form('connection', 'save', 'acme.save', [
            Field::text('endpoint', 'acme.endpoint', required: true, help: 'acme.help', url: true),
            Field::secret('token', 'API token'),
            Field::number('timeout', 'Timeout (seconds)', min: 1, max: 60),
            Field::select('method', 'Method'),
            Field::toggle('alerts', 'Send alerts'),
            Field::toggle('digest', 'Daily digest'),
        ], defaults: ['timeout' => config('acme.timeout', 10), 'method' => 'GET', 'alerts' => false], options: ['method' => ['GET' => 'acme.get', 'POST' => 'POST']]);
    }
}
