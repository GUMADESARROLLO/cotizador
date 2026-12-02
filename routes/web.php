<?php

use App\Http\Controllers\AdjuntoController;
use App\Http\Controllers\ArticuloController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CotizacionController;
use App\Http\Controllers\ImagenController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\SoftlandController;
use App\Http\Middleware\NivelDelCliente;
use App\Http\Middleware\RequiereCliente;
use Illuminate\Support\Facades\Route;

// Inicio: los pedidos (cotizaciones) con el botón "Crear cotización".
Route::get('/', fn () => redirect()->route('pedidos.index'));

// Consulta libre (sin cotización en curso): clientes y artículos.
Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
Route::get('/clientes/buscar', [ClienteController::class, 'buscar'])->name('clientes.buscar');
// Elige el cliente de la cotización (desde el editor o con "Cotizar" en Clientes).
Route::post('/clientes/seleccionar', [ClienteController::class, 'seleccionar'])->name('clientes.seleccionar');

Route::middleware(NivelDelCliente::class)->group(function () {
    Route::get('/articulos', [ArticuloController::class, 'index'])->name('articulos.index');
    Route::get('/articulos/buscar', [ArticuloController::class, 'buscar'])->name('articulos.buscar');
    // Crear / continuar cotización: se elige el cliente y los artículos en la misma pantalla.
    Route::get('/pedido', [CarritoController::class, 'index'])->name('carrito.index');
});

// Cambios en la cotización: requieren cliente elegido.
Route::middleware(RequiereCliente::class)->group(function () {
    Route::post('/pedido/items', [CarritoController::class, 'fijar'])->name('carrito.fijar');
    Route::post('/pedido/items/lote', [CarritoController::class, 'lote'])->name('carrito.lote');
    Route::post('/pedido/items/precio', [CarritoController::class, 'precio'])->name('carrito.precio');
    Route::post('/pedido/items/editar', [CarritoController::class, 'editar'])->name('carrito.editar');
    Route::post('/pedido/fecha', [CarritoController::class, 'fecha'])->name('carrito.fecha');
    Route::post('/pedido/consecutivo', [CarritoController::class, 'consecutivo'])->name('carrito.consecutivo');
    Route::delete('/pedido', [CarritoController::class, 'vaciar'])->name('carrito.vaciar');
    // Vista previa (solo lectura) de lo que llevaría el pedido en Softland.
    Route::get('/pedido/softland', [SoftlandController::class, 'vistaPrevia'])->name('softland.vista-previa');

    Route::post('/pedidos', [PedidoController::class, 'store'])->name('pedidos.store');
});

Route::get('/img/{codigo}', [ImagenController::class, 'miniatura'])
    ->where('codigo', '[A-Za-z0-9._-]+')
    ->name('imagenes.miniatura');

// Historial
Route::get('/pedidos', [PedidoController::class, 'index'])->name('pedidos.index');
Route::get('/pedidos/{pedido}', [PedidoController::class, 'show'])->name('pedidos.show');
// Modificar un pedido guardado (solo si no se envió a Softland).
Route::post('/pedidos/{pedido}/editar', [PedidoController::class, 'editar'])->name('pedidos.editar');
// Cancelar cotización: la elimina por completo (solo si aún no está en Softland).
Route::delete('/pedidos/{pedido}', [PedidoController::class, 'destroy'])->name('pedidos.destroy');
// Cotización en Excel sobre la plantilla oficial (pide el N.º de licitación).
Route::post('/pedidos/{pedido}/cotizacion', [CotizacionController::class, 'descargar'])->name('pedidos.cotizacion');
Route::post('/pedido/cancelar-edicion', [PedidoController::class, 'cancelarEdicion'])->name('pedidos.cancelar-edicion');
// Envío manual a Softland (con confirmación SweetAlert2 en la pantalla).
Route::post('/pedidos/{pedido}/softland', [SoftlandController::class, 'enviar'])->name('pedidos.softland');
// Documentos adjuntos (solo pedidos ya ingresados en Softland): bucket, carpeta Cotizaciones/.
Route::get('/pedidos/{pedido}/adjuntos', [AdjuntoController::class, 'index'])->name('pedidos.adjuntos');
Route::post('/pedidos/{pedido}/adjuntos', [AdjuntoController::class, 'store'])->name('pedidos.adjuntos.subir');
Route::get('/pedidos/{pedido}/adjuntos/{adjunto}', [AdjuntoController::class, 'descargar'])->name('pedidos.adjuntos.descargar');
Route::delete('/pedidos/{pedido}/adjuntos/{adjunto}', [AdjuntoController::class, 'destroy'])->name('pedidos.adjuntos.eliminar');
