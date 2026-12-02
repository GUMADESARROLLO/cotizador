<x-layouts.app title="Clientes" :sub="'Cartera de '.config('clientes.vendedor_nombre').' ('.config('clientes.vendedor').') con crédito, saldo y contacto'" section="clientes" :resumen="$resumen">
    {{-- Consulta libre. "Cotizar" en una fila crea (o continúa) la cotización con ese cliente. --}}
    <x-slot:actions>
        <a href="{{ route('carrito.index') }}" class="btn btn-solid">{{ $resumen['lineas'] || $actual ? 'Continuar cotización' : 'Crear cotización' }}</a>
    </x-slot:actions>

    @include('clientes._form-elegir', ['enCurso' => $actual && $resumen['lineas'] ? $actual : null])

    <div class="card" data-listado data-endpoint="{{ route('clientes.buscar') }}">
        <form class="toolbar" role="search" action="{{ route('clientes.index') }}">
            <div class="seg" role="group" aria-label="Segmento de clientes">
                @foreach (['todos' => 'Todos', 'morosos' => 'Morosos', 'saldo' => 'Con saldo'] as $clave => $texto)
                    <button type="button" class="seg-btn {{ $listado['f'] === $clave ? 'on' : '' }}" data-filtro="{{ $clave }}" aria-pressed="{{ $listado['f'] === $clave ? 'true' : 'false' }}">{{ $texto }} <span class="seg-n" data-seg-n="{{ $clave }}">{{ number_format($listado['contadores'][$clave] ?? 0) }}</span></button>
                @endforeach
            </div>

            <label class="search-box">
                <span class="sr-only">Buscar cliente, código o RUC</span>
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="{{ $listado['q'] }}" autocomplete="off" spellcheck="false" enterkeyhint="search"
                       @unless ($actual) autofocus @endunless placeholder="Buscar cliente, código o RUC…">
                <button type="button" class="search-clear" data-clear @if ($listado['q'] === '') hidden @endif aria-label="Borrar búsqueda">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </label>

            {{-- La opción "selected" es el valor por defecto de initListado(); el valor de la URL lo aplica el JS. --}}
            <label class="select-sm toolbar-grow">
                <span class="sr-only">Filas por página</span>
                <select name="per">
                    @foreach ([10, 25, 50] as $n)
                        <option value="{{ $n }}" @if ($n === 25) selected @endif>{{ $n }}</option>
                    @endforeach
                </select>
            </label>
        </form>

        <div data-results aria-live="polite" aria-busy="false">
            @include('clientes._resultados', $listado + ['actual' => $actual?->codigo, 'modo' => 'consulta', 'enCurso' => $actual && $resumen['lineas'] ? $actual : null])
        </div>
    </div>
</x-layouts.app>
