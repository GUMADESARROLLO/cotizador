<?php

namespace App\Http\Middleware;

use App\Pedidos\Carrito;
use Closure;
use Illuminate\Http\Request;

/**
 * Precios con el nivel y la moneda del cliente de la cotización en curso (como el
 * NIVEL_PRECIO del pedido en Softland). Sin cotización en curso: el nivel por defecto.
 * No obliga a tener cliente: Artículos y el editor de la cotización se abren igual.
 */
class NivelDelCliente
{
    public function __construct(private Carrito $carrito) {}

    public function handle(Request $request, Closure $next)
    {
        if ($cliente = $this->carrito->cliente()) {
            if ($cliente->nivelPrecio !== '') {
                config(['articulos.precio.nivel' => $cliente->nivelPrecio]);
            }
            config(['articulos.currency' => config("softland.monedas.{$cliente->monedaNivel}", 'C$')]);
        }

        return $next($request);
    }
}
