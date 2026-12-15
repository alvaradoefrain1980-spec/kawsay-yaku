@extends('layouts.admin')

@section('title', 'Socios y Medidores - JAAP Kawsay Yaku')

@section('admin_content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-0">Socios y Medidores</h1>
            <small class="text-muted">Padrón de usuarios de San Juan de Muyuna y medidores asignados.</small>
        </div>
        <a href="{{ route('admin.socios.create') }}" class="btn btn-ky btn-sm">
            <i class="bi bi-person-plus me-1"></i>Nuevo Socio
        </a>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.socios.index') }}" class="row g-2 align-items-center">
                <div class="col-md-9">
                    <input type="text" name="q" class="form-control form-control-sm" value="{{ $busqueda }}" placeholder="Buscar por nombre, cédula, sector o código de medidor...">
                </div>
                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Filtrar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nombre</th>
                        <th>Cédula</th>
                        <th>Sector / Teléfono</th>
                        <th>Medidores</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($socios as $socio)
                        <tr>
                            <td>
                                <div class="fw-semibold small">{{ $socio->name }}</div>
                                <div class="text-muted" style="font-size: 0.78rem;">{{ $socio->email ?? 'Sin correo registrado' }}</div>
                            </td>
                            <td class="small font-monospace">{{ $socio->cedula }}</td>
                            <td class="small">
                                <div>{{ $socio->direccion_sector }}</div>
                                <div class="text-muted">{{ $socio->telefono }}</div>
                            </td>
                            <td>
                                @forelse ($socio->medidores as $medidor)
                                    <span class="badge bg-light text-dark border me-1">
                                        {{ $medidor->codigo_medidor }}
                                        <span class="{{ $medidor->estado === 'activo' ? 'text-success' : 'text-danger' }}">
                                            ({{ $medidor->estado }})
                                        </span>
                                    </span>
                                @empty
                                    <span class="text-muted small">Sin medidor</span>
                                @endforelse
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.socios.edit', $socio) }}" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-pencil-square me-1"></i>Editar / Medidores
                                    </a>
                                    <form method="POST" action="{{ route('admin.socios.destroy', $socio) }}" class="m-0" onsubmit="return confirm('¿Eliminar al socio {{ $socio->name }} y sus registros asociados?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No se encontraron socios.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($socios->hasPages())
            <div class="card-footer bg-white">{{ $socios->links() }}</div>
        @endif
    </div>
@endsection
