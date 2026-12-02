@php $enCurso ??= null; @endphp
{{-- Un solo formulario: cada fila / reciente trae un botón con form="form-elegir-cliente" name="codigo". --}}
<form id="form-elegir-cliente" method="POST" action="{{ route('clientes.seleccionar') }}" hidden
      @if ($enCurso)
          data-swal-confirm="¿Usar este cliente en la cotización en curso?"
          data-swal-texto="La cotización de {{ $enCurso->nombre }} tiene artículos: pasarán al cliente que elijas."
          data-swal-boton="Sí, cambiar cliente"
      @endif>@csrf</form>
