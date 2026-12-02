<?php

namespace App\Http\Middleware;

use App\Pedidos\Carrito;
use Closure;
use Illuminate\Http\Request;

/**
 * Cambiar la cotización (artículos, fecha, confirmar…) exige un cliente elegido.
 * Sin cliente, se vuelve al editor de la cotización, donde se elige.
 * El nivel de precio y la moneda los aplica NivelDelCliente.
 */
class RequiereCliente
{
    public function __construct(private Carrito $carrito) {}

    public function handle(Request $request, Closure $next)
    {
        if ($this->carrito->cliente()) {
            return (new NivelDelCliente($this->carrito))->handle($request, $next);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Primero elige el cliente de la cotización.'], 409);
        }

        if ($request->ajax()) {
            return response('', 409, ['X-Redirect' => route('carrito.index')]);
        }

        return redirect()->route('carrito.index')->with('aviso', 'Primero elige el cliente de la cotización.');
    }
}
