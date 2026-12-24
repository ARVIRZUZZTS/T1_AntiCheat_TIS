{{--
    @file    busqueda-estudiante.blade.php
    @author  Alisson D. Alvarado <alvaradoalissondalet@gmail.com>
    Estado Alpine reutilizable para buscar estudiantes, incluido dentro de `x-data`.
    Las reglas se interpolan desde BusquedaEstudianteService para evitar duplicarlas.

    @changelog
    - [Alisson D. Alvarado] Buscador compartido de estudiantes.
--}}

@php
    use App\Services\Examen\BusquedaEstudianteService;
@endphp
busqueda: '',
modoBusqueda: '{{ BusquedaEstudianteService::MODO_SIS }}',
// El primer caracter del termino declara el modo y, con el, el unico tipo de
// dato que se acepta: cifra => codigo SIS, letra => nombre del estudiante.
modoDe(valor) {
    if (valor === '') {
        return '';
    }

    return /^[0-9]/.test(valor) ? this.modoBusqueda : '{{ BusquedaEstudianteService::MODO_NOMBRE }}';
},
// En modo nombre el largo no lo acota el navegador: se deja el atributo
// ausente para poder escribir nombres compuestos completos.
maximoBusqueda() {
    return this.modoDe(this.busqueda) === this.modoBusqueda
        ? {{ BusquedaEstudianteService::LARGO_COD_SIS }}
        : false;
},
// Se aplica en cada tecla: el valor del input se reescribe con lo que el modo
// activo permite y se guarda en `busqueda`, que es la fuente para filtrar.
sanitizarBusqueda(valor) {
    if (this.modoDe(valor) === '{{ BusquedaEstudianteService::MODO_NOMBRE }}') {
        return valor.replace({{ \Illuminate\Support\Js::from(BusquedaEstudianteService::DESCARTE_NOMBRE) }}, '');
    }

    return valor
        .replace({{ \Illuminate\Support\Js::from(BusquedaEstudianteService::DESCARTE_COD_SIS) }}, '')
        .slice(0, {{ BusquedaEstudianteService::LARGO_COD_SIS }});
},
// Solo la vista mock filtra en el navegador; en el componente Livewire el
// filtrado lo hace el Service contra la base, asi que alcanza con `busqueda`.
coincideEstudiante(nombre, sis) {
    const modo = this.modoDe(this.busqueda);

    if (modo === '') {
        return true;
    }

    const termino = this.busqueda.trim().toLowerCase();

    return (modo === this.modoBusqueda ? sis : nombre).toLowerCase().includes(termino);
},
// Requiere que la vista declare `estudiantesBusqueda` con la lista de
// { nombre, sis } que hay en pantalla; si no la declara, no hay con que contar.
sinResultados() {
    if (this.busqueda.trim() === '' || ! Array.isArray(this.estudiantesBusqueda)) {
        return false;
    }

    return ! this.estudiantesBusqueda.some((estudiante) =>
        this.coincideEstudiante(estudiante.nombre, estudiante.sis)
    );
},
