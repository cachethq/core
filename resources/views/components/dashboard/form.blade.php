<form method="POST" action="{{ $action }}" {{ $attributes->class(["grid gap-4"]) }} @if ($definition->transient)
    autocomplete="off"
    data-failure="{{ __("cachet::plugin-controls.failed") }}"
    x-data="{
        busy: false,
        result: '',
        failure: '',
        async preview(element) {
            if (this.busy) {
                return
            }
            const data = new FormData(element)
            const body = { form: data.get('form'), values: {} }
            if (data.has('record')) {
                body.record = data.get('record')
            }
            for (const [key, value] of data) {
                if (key.startsWith('values[')) {
                    body.values[key.slice(7, -1)] = value
                }
            }
            this.busy = true
            this.failure = this.result = ''
            try {
                const response = await fetch(element.action, {
                    method: 'POST',
                    redirect: 'error',
                    cache: 'no-store',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': data.get('_token'),
                    },
                    body: JSON.stringify(body),
                })
                const json = await response.json()
                if (response.ok) {
                    this.result =
                        typeof json === 'string'
                            ? json
                            : JSON.stringify(json, null, 2)
                } else {
                    this.failure =
                        Object.values(json.errors ?? {})
                            .flat()
                            .join('\n') ||
                        json.message ||
                        element.dataset.failure
                }
            } catch {
                this.failure = element.dataset.failure
            } finally {
                this.busy = false
            }
        },
    }"
    x-on:submit.prevent="preview($el)"
@endif>
    @csrf
    <input type="hidden" name="form" value="{{ $definition->id }}" />
    @if ($record !== null)
        <input type="hidden" name="record" value="{{ $record }}" />
    @endif

    <fieldset class="grid min-w-0 gap-5" @if ($definition->transient) disabled x-bind:disabled="busy" @endif>
        @foreach ($definition->fields as $field)
            @php
                $id = "{$definition->id}-{$field->name}";
                $name = "values[{$field->name}]";
                $key = "values.{$field->name}";
                $value = $fieldValues[$field->name] ?? "";
                $value = $restore ? old($key, $value) : $value;
                $value = is_scalar($value) ? (string) $value : "";
                $error = $restore && isset($errors) ? $errors->first($key) : null;
            @endphp

            <div class="grid gap-2 text-sm">
                <label for="{{ $id }}" class="flex items-center gap-2 font-medium text-gray-950 dark:text-white">
                    @if ($field->type === "toggle")
                        <input type="hidden" name="{{ $name }}" value="0" />
                        <x-filament::input.checkbox :id="$id" :name="$name" value="1" :checked="$value === '1'" :required="$field->required" />
                    @endif

                    {{ __($field->label) }}
                    @if ($field->required)
                        <span class="text-danger-600 dark:text-danger-400" aria-hidden="true">*</span>
                    @endif
                </label>
                @if ($field->type !== "toggle")
                    <x-filament::input.wrapper :valid="! $error">
                        @if ($field->type === "select")
                            <x-filament::input.select :id="$id" :name="$name" :required="$field->required">
                                <option value=""></option>
                                @foreach ($fieldOptions[$field->name] ?? [] as $option)
                                    <option value="{{ $option["value"] }}" @selected($option["value"] === $value)>{{ $option["label"] }}</option>
                                @endforeach
                            </x-filament::input.select>
                        @elseif ($field->type === "textarea")
                            <textarea class="fi-input w-full" id="{{ $id }}" name="{{ $name }}" rows="5" @required($field->required)>{{ $value }}</textarea>
                        @elseif ($field->type === "number")
                            <x-filament::input :id="$id" :name="$name" type="number" step="any" :min="$field->min" :max="$field->max" :value="$value" :required="$field->required" />
                        @elseif ($field->url)
                            <x-filament::input :id="$id" :name="$name" type="url" pattern="[Hh][Tt][Tt][Pp][Ss]?://[^\/\s?#]+.*" :value="$value" :required="$field->required" />
                        @else
                            <x-filament::input :id="$id" :name="$name" :value="$value" :required="$field->required" />
                        @endif
                    </x-filament::input.wrapper>
                @endif

                @if ($field->help !== null)
                    <p class="text-gray-600 dark:text-gray-400">{{ __($field->help) }}</p>
                @endif

                @if ($error)
                    <p role="alert" class="text-danger-600 dark:text-danger-400">{{ $error }}</p>
                @endif
            </div>
        @endforeach

        <div>
            <x-filament::button type="submit">{{ __($definition->submit) }}</x-filament::button>
        </div>
    </fieldset>

    @if ($definition->transient)
        <p role="alert" class="text-danger-600 dark:text-danger-400 whitespace-pre-line" x-text="failure"></p>
        <pre aria-live="polite" class="text-sm break-all whitespace-pre-wrap" x-text="result"></pre>
    @endif
</form>
