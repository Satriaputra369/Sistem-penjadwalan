@props([
    'formAction' => null,
    'formId' => null,
    'formAttributes' => [],
    'bodyAttributes' => [],
    'formClass' => '',
    'bodyClass' => '',
    'headerClass' => '',
    'footerClass' => '',
    'spoofMethod' => null,
])

<aside {{ $attributes->class(['card', 'side-panel']) }}>
    <header class="side-panel__header {{ $headerClass }}">
        {{ $header }}
    </header>
    @if ($formAction)
        <form method="POST" action="{{ $formAction }}" @if ($formId) id="{{ $formId }}" @endif class="side-panel__form {{ $formClass }}" @foreach ($formAttributes as $name => $value) {{ $name }}="{{ $value }}" @endforeach>
            @csrf
            @if ($spoofMethod)
                @method($spoofMethod)
            @endif
    @endif
    <div class="side-panel__body {{ $bodyClass }}" @foreach ($bodyAttributes as $name => $value) {{ $name }}="{{ $value }}" @endforeach>
        {{ $body }}
    </div>
    <footer class="side-panel__footer {{ $footerClass }}">
        {{ $footer }}
    </footer>
    @if ($formAction)
        </form>
    @endif
</aside>
