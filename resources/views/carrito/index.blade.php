@php
    $hayItems = count($items) > 0;
    $buscarIco = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>';
    $limpiarIco = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"></path></svg>';
    $flecha = '<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M4.3 8.3a1 1 0 0 1 1.4 0l6.3 6.29 6.3-6.3a1 1 0 1 1 1.4 1.42l-7 7a1 1 0 0 1-1.4 0l-7-7a1 1 0 0 1 0-1.42Z"/></svg>';
@endphp
<x-layouts.app :title="$editando ? 'Modificar pedido' : 'Cotización'"
               :sub="$cliente ? 'Agrega los artículos, revisa cantidades, lotes y precios y confírmala' : 'Primero elige el cliente de la cotización'"
               section="pedidos" :resumen="$resumen">
    <x-slot:actions>
        @if ($hayItems)
            <a href="{{ route('softland.vista-previa') }}" class="btn btn-line">Ver datos para Softland</a>
            {{-- Envía el formulario de observaciones (form="form-confirmar"); ver initConfirmForm en app.js. --}}
            <button form="form-confirmar" class="btn btn-solid ped-confirm-top">{{ $editando ? 'Guardar cambios' : 'Confirmar' }}</button>
        @endif
        @if ($editando)
            @if ($hayItems)
                <form method="POST" action="{{ route('carrito.vaciar') }}"
                      data-swal-confirm="¿Vaciar el pedido?" data-swal-texto="Se quitarán todos los artículos."
                      data-swal-boton="Sí, vaciar" data-swal-peligro>
                    @csrf @method('DELETE')
                    <button class="btn btn-line" style="color: var(--color-danger)">Vaciar</button>
                </form>
            @endif
        @elseif ($cliente || $hayItems)
            {{-- Cancelar cotización: quita cliente y artículos (aún no se ha guardado) y vuelve a Cotizaciones. --}}
            <form method="POST" action="{{ route('carrito.vaciar') }}"
                  data-swal-confirm="¿Cancelar la cotización?" data-swal-texto="Se quitan el cliente y todos los artículos."
                  data-swal-boton="Sí, cancelarla" data-swal-peligro>
                @csrf @method('DELETE')
                <button class="btn btn-line" style="color: var(--color-danger)" aria-label="Cancelar cotización">Cancelar</button>
            </form>
        @endif
    </x-slot:actions>

    @if ($editando)
        <div class="ped-edit">
            <p>
                <span class="eyebrow">Modificando pedido</span>
                <strong>Creado el <span class="num" style="font-size: 18px">{{ $editando->created_at->format('d/m/Y H:i') }}</span></strong>
            </p>
            <form method="POST" action="{{ route('pedidos.cancelar-edicion') }}">
                @csrf
                <button class="btn btn-line" style="color: var(--color-danger)">Cancelar edición</button>
            </form>
        </div>
    @endif

    {{-- Elegir cliente (modal y recientes): si ya hay artículos de otro cliente, pide confirmar. --}}
    @include('clientes._form-elegir', ['enCurso' => $cliente && $hayItems ? $cliente : null])

    {{-- Misma estructura que el detalle de un pedido guardado: resumen arriba
         (cliente · fecha · N.º Softland · total), observaciones y la tabla. --}}
    <div class="ped-pagina" data-cotizacion @if (! $cliente) data-abrir="cliente" @elseif (session('abrir') === 'articulos') data-abrir="articulos" @endif>
        <div class="ped-cabecera">
            @if ($cliente)
                @include('pedidos._cliente', ['cliente' => $cliente, 'total' => $resumen['total'], 'cambiar' => true])
            @else
                <button type="button" class="card ped-sin-cliente" data-cliente-abrir>
                    <span class="eyebrow">Cliente de la cotización</span>
                    <strong>Elige el cliente</strong>
                    <span>Busca por código, nombre o RUC: define el nivel de precio.</span>
                </button>
            @endif

            {{-- Fecha: hoy por defecto; se puede poner otra (p. ej. armarlo hoy con fecha del lunes). --}}
            @if ($cliente)
                <button type="button" data-fecha-trigger aria-haspopup="dialog" aria-label="Cambiar fecha del pedido"
                        data-fecha="{{ $fecha->format('Y-m-d') }}" data-hoy="{{ today()->format('Y-m-d') }}" data-min="{{ $fechaMin->format('Y-m-d') }}" data-max="{{ $fechaMax->format('Y-m-d') }}"
                        class="kpi kpi-btn">
                    <span class="kpi-label">Fecha del pedido</span>
                    <span class="kpi-value" style="font-size: 24px" data-fecha-texto>{{ fecha_corta($fecha) }}</span>
                    <span class="kpi-sub kpi-accion">Cambiar fecha {!! $flecha !!}</span>
                </button>

                {{-- Toca → elegir el consecutivo (DESP-A, DESP-B…); el número cambia según el elegido. --}}
                <button type="button" data-consecutivo-trigger aria-haspopup="dialog" aria-label="Pedido Softland: cambiar consecutivo"
                        class="kpi kpi-btn">
                    <span class="kpi-label">Pedido Softland</span>
                    <span class="kpi-value" style="font-size: 24px" data-numero-pedido>{{ $numeroPedido ? 'N.º '.$numeroPedido : '—' }}</span>
                    <span class="kpi-sub kpi-accion">Consecutivo <b data-consecutivo-texto>{{ $codigoConsecutivo }}</b> {!! $flecha !!}</span>
                </button>
            @else
                <div class="kpi">
                    <p class="kpi-label">Fecha del pedido</p>
                    <p class="kpi-value" style="font-size: 24px">{{ fecha_corta($fecha) }}</p>
                    <p class="kpi-sub">Se puede cambiar al elegir el cliente</p>
                </div>
                <div class="kpi">
                    <p class="kpi-label">Pedido Softland</p>
                    <p class="kpi-value" style="font-size: 24px; color: var(--color-ink-soft)">—</p>
                    <p class="kpi-sub">Consecutivo <b>{{ $codigoConsecutivo }}</b></p>
                </div>
            @endif

            <div class="kpi">
                <p class="kpi-label">Total</p>
                <p class="kpi-value" style="color: var(--color-royal)" data-cart-total>{{ dinero($resumen['total']) }}</p>
                <p class="kpi-sub"><span data-cart-lineas>{{ $resumen['lineas'] }}</span> artículo(s) · <span data-cart-piezas>{{ cantidad($resumen['piezas']) }}</span> pieza(s)</p>
            </div>
        </div>


        <section class="card" aria-label="Artículos de la cotización">
            <div class="card-head">
                <h2><span data-cart-lineas>{{ $resumen['lineas'] }}</span> artículo(s)</h2>
                @if ($hayItems)<small>Toca una fila para editar cantidad, precio o lote</small>@endif
                <button type="button" class="btn btn-solid ped-agregar" data-articulos-abrir @disabled(! $cliente)
                        @if (! $cliente) title="Primero elige el cliente" @endif>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Agregar artículos
                </button>
            </div>
            @if ($hayItems)
                <div class="tbl-box" data-cart-content>
                    <table class="tbl" data-orden-local>
                        <thead>
                            <tr>
                                <x-th-orden campo="articulo">Artículo</x-th-orden>
                                <x-th-orden campo="cantidad" class="th-num">Cantidad</x-th-orden>
                                <x-th-orden campo="precio" class="th-num">Precio</x-th-orden>
                                <x-th-orden campo="subtotal" class="th-num">Subtotal</x-th-orden>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody data-cart-lista>
                            @foreach ($items as $i)
                                @include('carrito._linea', [
                                    'i' => $i,
                                    'lotesArt' => $lotes[$i['codigo']] ?? [],
                                    'imagenes' => $imagenes ?? [],
                                    'ajustado' => in_array($i['codigo'], session('ajustados', [])),
                                ])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <div class="empty" data-cart-empty @if ($hayItems) hidden @endif>
                <strong>{{ $cliente ? 'La cotización no tiene artículos' : 'Aún no hay cliente' }}</strong>
                {{ $cliente ? 'Usa “Agregar artículos” para buscarlos y poner cantidades.' : 'Elige el cliente para poder agregar artículos.' }}
            </div>
        </section>

        {{-- Observaciones (van a Softland). El botón que envía está en el encabezado (form="form-confirmar"). --}}
        <form method="POST" action="{{ route('pedidos.store') }}" id="form-confirmar" data-confirm-form class="card ped-notas ped-confirmar">
            @csrf
            <div class="ped-confirmar-obs">
                <label for="notas" class="eyebrow">Observaciones</label>
                {{-- Editor minimalista de texto plano: Softland guarda las observaciones como texto simple. --}}
                <div class="obs-editor" data-obs-editor>
                    <div class="obs-barra" role="toolbar" aria-label="Formato de las observaciones">
                        <button type="button" class="obs-btn" data-obs="vineta" title="Viñeta al inicio de la línea">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4" cy="6" r="1.2" fill="currentColor"/><circle cx="4" cy="12" r="1.2" fill="currentColor"/><circle cx="4" cy="18" r="1.2" fill="currentColor"/></svg>
                            Viñeta
                        </button>
                        <button type="button" class="obs-btn" data-obs="mayusculas" title="Pasar a MAYÚSCULAS (la selección o todo)">
                            <span class="obs-aa" aria-hidden="true">AA</span>
                            Mayúsculas
                        </button>
                        <button type="button" class="obs-btn" data-obs="limpiar" title="Borrar las observaciones">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
                            Limpiar
                        </button>
                        <span class="obs-contador" data-obs-contador aria-live="polite">0 / 2000</span>
                    </div>
                    <textarea id="notas" name="notas" rows="3" maxlength="2000"
                              placeholder="Ej.: ORDEN DE COMPRA No. 121164">{{ old('notas', $observaciones) }}</textarea>
                </div>
                <p class="hint">Texto simple: va a Softland como observaciones del pedido.</p>
            </div>
        </form>
    </div>

    {{-- ===== Modal: elegir cliente (búsqueda en la cartera del vendedor) ===== --}}
    <dialog class="dlg dlg-ancho" data-dlg-cliente aria-labelledby="dlg-cliente-t">
        <div class="dlg-form">
            <div class="adj-head">
                <div>
                    <h2 id="dlg-cliente-t" class="dlg-title">Cliente de la cotización</h2>
                    <p class="dlg-sub">Toca un cliente para elegirlo: define el nivel de precio y la condición de pago.</p>
                </div>
                <button type="button" class="icon-btn" data-dlg-cerrar aria-label="Cerrar">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
            @if (count($recientes))
                <div class="cli-recientes" aria-label="Clientes recientes">
                    <span class="cli-recientes-t">Recientes</span>
                    @foreach ($recientes as $r)
                        <button type="submit" form="form-elegir-cliente" name="codigo" value="{{ $r['codigo'] }}" class="chip cli-reciente"
                                title="Último pedido {{ $r['fecha']->format('d/m/Y H:i') }}">
                            <span class="num">{{ $r['codigo'] }}</span>
                            <span class="cli-reciente-n">{{ $r['nombre'] }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
            <div class="dlg-lista" data-listado data-listado-manual data-listado-sin-url data-endpoint="{{ route('clientes.buscar', ['modo' => 'elegir']) }}">
                <form class="toolbar" role="search">
                    <div class="seg" role="group" aria-label="Segmento de clientes">
                        @foreach (['todos' => 'Todos', 'morosos' => 'Morosos', 'saldo' => 'Con saldo'] as $clave => $texto)
                            <button type="button" class="seg-btn {{ $clave === 'todos' ? 'on' : '' }}" data-filtro="{{ $clave }}" aria-pressed="{{ $clave === 'todos' ? 'true' : 'false' }}">{{ $texto }} <span class="seg-n" data-seg-n="{{ $clave }}">…</span></button>
                        @endforeach
                    </div>
                    <label class="search-box">
                        <span class="sr-only">Buscar cliente, código o RUC</span>
                        {!! $buscarIco !!}
                        <input type="search" name="q" autocomplete="off" spellcheck="false" enterkeyhint="search" placeholder="Buscar cliente, código o RUC…">
                        <button type="button" class="search-clear" data-clear hidden aria-label="Borrar búsqueda">{!! $limpiarIco !!}</button>
                    </label>
                    <label class="select-sm toolbar-grow">
                        <span class="sr-only">Filas por página</span>
                        <select name="per">
                            @foreach ([10, 25, 50] as $n)
                                <option value="{{ $n }}" @if ($n === 10) selected @endif>{{ $n }}</option>
                            @endforeach
                        </select>
                    </label>
                </form>
                <div data-results aria-live="polite" aria-busy="false"><p class="empty">Cargando clientes…</p></div>
            </div>
        </div>
    </dialog>

    {{-- ===== Modal: agregar artículos (catálogo con cantidades) ===== --}}
    @if ($cliente)
        <dialog class="dlg dlg-ancho" data-dlg-articulos aria-labelledby="dlg-articulos-t">
            <div class="dlg-form">
                <div class="adj-head">
                    <div>
                        <h2 id="dlg-articulos-t" class="dlg-title">Agregar artículos</h2>
                        <p class="dlg-sub">Precio {{ config('articulos.precio.nivel') }} · pon la cantidad con + / −; se agrega al momento.</p>
                    </div>
                    <div class="dlg-head-acc">
                        <span class="dlg-resumen"><b class="num" data-cart-lineas>{{ $resumen['lineas'] }}</b> art. · <b class="num" data-cart-total>{{ dinero($resumen['total']) }}</b></span>
                        <button type="button" class="btn btn-solid" data-dlg-cerrar>Listo</button>
                    </div>
                </div>
                <div class="dlg-lista" data-listado data-listado-manual data-listado-sin-url data-endpoint="{{ route('articulos.buscar', ['modo' => 'cotizar']) }}">
                    <form class="toolbar toolbar-busqueda" role="search">
                        {{-- Minimalista: buscador a lo ancho; filtros y filas por página a la derecha. --}}
                        <label class="search-box">
                            <span class="sr-only">Buscar artículo por código o descripción</span>
                            {!! $buscarIco !!}
                            <input type="search" name="q" autocomplete="off" spellcheck="false" enterkeyhint="search" placeholder="Buscar artículo o código…">
                            <button type="button" class="search-clear" data-clear hidden aria-label="Borrar búsqueda">{!! $limpiarIco !!}</button>
                        </label>
                        <div class="chips" role="group" aria-label="Filtrar artículos">
                            <button type="button" class="chip on" data-filtro="existencia" aria-pressed="true">Con existencia</button>
                            <button type="button" class="chip" data-filtro="todos" aria-pressed="false">Todos</button>
                            @if ($prioridadDisponible)
                                <button type="button" class="chip" data-filtro="prioridad" aria-pressed="false">Prioridad A</button>
                            @endif
                        </div>
                        <label class="select-sm toolbar-grow">
                            <span class="sr-only">Filas por página</span>
                            <select name="per">
                                @foreach ([10, 20, 50] as $n)
                                    <option value="{{ $n }}" @if ($n === 20) selected @endif>{{ $n }}</option>
                                @endforeach
                            </select>
                        </label>
                    </form>
                    <div data-results aria-live="polite" aria-busy="false"><p class="empty">Cargando artículos…</p></div>
                </div>
            </div>
        </dialog>
    @endif

    @if ($cliente)
    {{-- Consecutivo de Softland del pedido (bottom sheet): los que empiezan con DESP-. --}}
    <dialog data-consecutivo-sheet class="lote-sheet" aria-labelledby="consecutivo-sheet-titulo">
        <div class="sheet-panel" data-sheet-panel>
            <div class="flex cursor-grab touch-none flex-col items-center pt-2.5 pb-1" data-sheet-grab>
                <span class="bg-silver h-[5px] w-10 rounded-full" aria-hidden="true"></span>
            </div>
            <header class="px-5 pt-2 pb-3" data-sheet-grab>
                <p class="text-cyan-ink text-[11px] font-extrabold tracking-[0.14em] uppercase">Pedido Softland</p>
                <h2 id="consecutivo-sheet-titulo" class="text-ink mt-0.5 text-[17px] leading-snug font-bold">Consecutivo del pedido</h2>
                <p class="text-label-2 mt-1 text-[13px]">El número es tentativo: se asigna al enviar a Softland.</p>
            </header>
            <ul class="border-line border-t" role="radiogroup" aria-label="Consecutivo">
                @foreach ($consecutivos as $c)
                    @php $sel = $c['codigo'] === $codigoConsecutivo; @endphp
                    <li class="border-line border-b last:border-b-0">
                        <button type="button" role="radio" aria-checked="{{ $sel ? 'true' : 'false' }}" data-consecutivo="{{ $c['codigo'] }}"
                                class="lote-opcion pressable flex min-h-16 w-full items-center gap-3 px-5 py-3 text-left">
                            <span class="min-w-0 flex-1">
                                <span class="num text-ink block text-[19px] font-extrabold">{{ $c['codigo'] }}</span>
                                <span class="text-label-2 block text-[14px]">{{ $c['descripcion'] }}</span>
                            </span>
                            <span class="num text-ink shrink-0 text-[18px] font-bold">N.º {{ $c['siguiente'] }}</span>
                            <span class="grid size-6 shrink-0 place-items-center rounded-full {{ $sel ? 'bg-royal text-white' : 'ring-line ring-2' }}" data-check aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="size-4 {{ $sel ? '' : 'hidden' }}" fill="currentColor"><path d="M9.55 17.6a1 1 0 0 1-.7-.3l-4.2-4.2a1 1 0 1 1 1.4-1.4l3.5 3.5 8.3-8.3a1 1 0 1 1 1.4 1.4l-9 9a1 1 0 0 1-.7.3Z"/></svg>
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
            <div class="space-y-2 px-5 pt-3" style="padding-bottom: max(16px, env(safe-area-inset-bottom))">
                <a href="{{ route('softland.vista-previa') }}" class="pressable text-royal bg-cyan-soft block w-full rounded-[14px] py-3.5 text-center text-[15px] font-extrabold tracking-[0.06em] uppercase">Ver datos para Softland</a>
                <button type="button" data-sheet-cerrar class="pressable bg-mist text-royal w-full rounded-[14px] py-3.5 text-[15px] font-extrabold tracking-[0.06em] uppercase">Cancelar</button>
            </div>
        </div>
    </dialog>
    @endif

    {{-- Calendario de la fecha del pedido (bottom sheet). --}}
    <x-calendario marca="data-fecha-sheet" titulo="Fecha del pedido" />

    {{-- Editar artículo (bottom sheet): cantidad, precio y lote en un solo lugar. Lo llena app.js. --}}
    <dialog data-articulo-sheet class="lote-sheet" aria-labelledby="articulo-sheet-titulo">
        <form class="sheet-panel flex max-h-[92dvh] flex-col" data-sheet-panel data-articulo-form novalidate>
            <div class="flex cursor-grab touch-none flex-col items-center pt-2.5 pb-1" data-sheet-grab>
                <span class="bg-silver h-[5px] w-10 rounded-full" aria-hidden="true"></span>
            </div>
            <header class="border-line border-b px-5 pt-1 pb-3" data-sheet-grab>
                <p class="text-cyan-ink num text-[13px] font-extrabold tracking-[0.1em]" data-ed-codigo></p>
                <h2 id="articulo-sheet-titulo" class="text-ink line-clamp-2 text-[17px] leading-snug font-bold" data-ed-titulo></h2>
            </header>

            <div class="min-h-0 flex-1 space-y-5 overflow-y-auto overscroll-contain px-5 py-4">
                {{-- Cantidad: cajas y unidades enlazadas; se escribe en cualquiera. --}}
                <fieldset>
                    <legend class="text-label-2 mb-2 text-[12px] font-extrabold tracking-[0.12em] uppercase">Cantidad</legend>
                    <div class="grid grid-cols-2 gap-2" data-ed-cantidades>
                        <label class="ed-campo">
                            <input type="text" inputmode="decimal" autocomplete="off" data-ed-cajas aria-label="Cantidad en cajas">
                            <span data-ed-u-caja></span>
                        </label>
                        <label class="ed-campo" data-ed-solo-empaque>
                            <input type="text" inputmode="numeric" autocomplete="off" data-ed-unidades aria-label="Cantidad en unidades">
                            <span data-ed-u-interna></span>
                        </label>
                    </div>
                    <p class="text-label-2 mt-1.5 text-[13px]" data-ed-disponible aria-live="polite"></p>
                </fieldset>

                {{-- Precio: por caja (lo que va a Softland) o por unidad; enlazados. --}}
                <fieldset>
                    <legend class="text-label-2 mb-2 text-[12px] font-extrabold tracking-[0.12em] uppercase">Precio</legend>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="ed-campo">
                            <span class="ed-moneda">{{ config('articulos.currency') }}</span>
                            <input type="text" inputmode="decimal" autocomplete="off" data-ed-precio-caja aria-label="Precio por caja" placeholder="0.00">
                            <span data-ed-p-caja></span>
                        </label>
                        <label class="ed-campo" data-ed-solo-empaque>
                            <span class="ed-moneda">{{ config('articulos.currency') }}</span>
                            <input type="text" inputmode="decimal" autocomplete="off" data-ed-precio-unidad aria-label="Precio por unidad" placeholder="0.00">
                            <span data-ed-p-interna></span>
                        </label>
                    </div>
                    <p class="text-label-2 mt-1.5 flex flex-wrap items-center justify-between gap-2 text-[13px]">
                        <span data-ed-nivel-texto></span>
                        <button type="button" data-ed-usar-nivel class="pressable text-royal text-[12px] font-extrabold tracking-[0.06em] uppercase">Usar precio del nivel</button>
                    </p>
                </fieldset>

                {{-- Lote de despacho (bodega del pedido). Sugerido: el que vence primero. --}}
                <fieldset data-ed-lotes-grupo>
                    <legend class="text-label-2 mb-2 text-[12px] font-extrabold tracking-[0.12em] uppercase">Lote · bodega {{ config('softland.bodega') }}</legend>
                    <ul class="ring-line overflow-hidden rounded-[14px] ring-1" data-ed-lotes role="radiogroup" aria-label="Lote"></ul>
                </fieldset>

                <p class="bg-mist text-ink rounded-[14px] px-4 py-3 text-[15px]" aria-live="polite">
                    Subtotal <span class="num float-right text-[19px] font-extrabold" data-ed-subtotal></span>
                </p>
            </div>

            <div class="border-line space-y-2 border-t px-5 pt-3" style="padding-bottom: max(16px, env(safe-area-inset-bottom))">
                <button type="submit" class="btn-primary" data-ed-guardar>Guardar</button>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" data-ed-quitar class="pressable bg-danger-soft text-danger rounded-[14px] py-3.5 text-[14px] font-extrabold tracking-[0.06em] uppercase">Quitar</button>
                    <button type="button" data-sheet-cerrar class="pressable bg-mist text-royal rounded-[14px] py-3.5 text-[14px] font-extrabold tracking-[0.06em] uppercase">Cancelar</button>
                </div>
            </div>
        </form>
    </dialog>
</x-layouts.app>
