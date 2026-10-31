<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    {{-- Réplica del Formulario TE-01-2027 del MEP (carta, una página). --}}
    <style>
        @page { margin: 0; }
        * { margin: 0; padding: 0; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 7pt; color: #1f2933; background: #fff; }
        table { border-collapse: collapse; }
        td { vertical-align: top; }

        /* Encabezado */
        .encabezado { background: #16365c; height: 57pt; padding: 9pt 32pt 0 32pt; position: relative; }
        .franja { background: #2a9d8f; height: 3pt; }
        .ministerio { color: #7fd1c6; font-size: 6.3pt; font-weight: bold; letter-spacing: 0.2pt; }
        .titulo { color: #fff; font-size: 18.5pt; font-weight: bold; margin-top: 2pt; }
        .subtitulo { color: #fff; font-size: 7.6pt; margin-top: 1pt; }
        .curso { position: absolute; right: 32pt; top: 25pt; background: #2a9d8f; color: #fff; font-weight: bold;
                 font-size: 8.5pt; padding: 4.5pt 9pt; border-radius: 10pt; }

        .contenido { margin: 0 32pt; }

        /* Campos */
        .etq { font-size: 5.4pt; font-weight: bold; color: #4a5560; height: 7pt; padding-bottom: 1pt; white-space: nowrap; }
        .caja { width: 100%; border: 0.8pt solid #e2c29b; background: #fff; height: 13pt; text-indent: 3pt; border-radius: 1.5pt;
                font-size: 7.8pt; line-height: 13pt; color: #111; white-space: nowrap; overflow: hidden; }
        .chico { font-size: 6.3pt; }
        .marca { display: inline-block; width: 8pt; height: 8pt; border: 0.8pt solid #c9a983; background: #fff;
                 text-align: center; font-size: 7.5pt; line-height: 8pt; font-weight: bold; color: #111; vertical-align: middle; }
        .opcion { font-size: 7.3pt; color: #1f2933; vertical-align: middle; }

        /* Secciones */
        .barra { background: #16365c; color: #fff; font-weight: bold; font-size: 8.2pt; height: 15pt; line-height: 15pt;
                 padding: 0 7pt; border-radius: 4pt 4pt 0 0; margin-top: 4pt; }
        .num { display: inline-block; width: 10pt; height: 10pt; line-height: 10pt; border-radius: 5pt; background: #2a9d8f;
               color: #fff; text-align: center; font-size: 6.3pt; margin-right: 5pt; vertical-align: middle; }
        .panel { background: #f2f6f9; border: 0.8pt solid #d5dee6; border-top: none; border-radius: 0 0 4pt 4pt; padding: 3pt 10pt 5pt 10pt; }

        .aviso { background: #fff8e7; border: 0.8pt solid #f3d391; border-left: 3pt solid #f0b443; padding: 7pt 8pt 0 10pt;
                 padding-bottom: 7pt; font-size: 7.1pt; text-align: justify; line-height: 9pt; border-radius: 3pt; }

        .declaracion { border: 0.8pt solid #16365c; border-radius: 4pt; padding: 5pt 9pt 3pt 9pt; margin-top: 4pt; }
        .declaracion .tit { color: #16365c; font-weight: bold; font-size: 7.4pt; }
        .declaracion .txt { font-size: 6.9pt; text-align: justify; line-height: 8.4pt; margin-top: 1.5pt; }
        .firma-linea { border-top: 0.7pt solid #1f2933; }
        .firma-etq { font-size: 5.4pt; font-weight: bold; color: #4a5560; padding-top: 2pt; }

        .colegio { border: 0.8pt solid #2a9d8f; border-radius: 4pt; margin-top: 4pt; background: #eef7f5; }
        .colegio-tit { background: #2a9d8f; color: #fff; font-weight: bold; font-size: 8.2pt; height: 15pt; line-height: 15pt;
                       padding: 0 10pt; border-radius: 3.5pt 3.5pt 0 0; }
        .verde { color: #23877b; font-weight: bold; }
        .colegio .txt { font-size: 6.7pt; text-align: justify; line-height: 8.2pt; }
        .sello { border: 1pt dashed #2a9d8f; border-radius: 5pt; height: 138pt; text-align: center; color: #23877b;
                 font-weight: bold; font-size: 6.8pt; }

        .pie { margin: 6pt 32pt 0 32pt; border-top: 0.6pt solid #c4ccd4; padding-top: 5pt; color: #6b7480; font-size: 5.9pt; }
    </style>
</head>
<body>
@php
    $d = $solicitud->datos;
    $anio = $periodo->anio;
    $x = fn (bool $marcado) => $marcado ? 'X' : '';
    $fecha = fn ($valor) => filled($valor) ? \Illuminate\Support\Carbon::parse($valor)->format('d/m/Y') : '';
    // Achica la letra cuando el texto no cabe en la casilla.
    $ajuste = fn ($texto, int $cabe) => mb_strlen((string) $texto) > $cabe ? 'chico' : '';
    $medio = $d['medio_transporte'] ?? null;
    $medios = \App\Models\SolicitudBeca::MEDIOS_TRANSPORTE;
    $cedulaEncargado = $esMayor ? $estudiante->cedula : $tutor?->cedula;
    $tieneEspecialidad = ($d['tiene_especialidad'] ?? null) === 'si';
    $costo = filled($d['costo_diario'] ?? null) ? number_format((float) $d['costo_diario'], 0, ',', '.') : '';
@endphp

<div class="encabezado">
    <div class="ministerio">MINISTERIO DE EDUCACIÓN PÚBLICA &nbsp;|&nbsp; DIRECCIÓN DE PROGRAMAS DE EQUIDAD &nbsp;|&nbsp; DEPARTAMENTO DE TRANSPORTE ESTUDIANTIL</div>
    <div class="titulo">FORMULARIO TE-01-{{ $anio }}</div>
    <div class="subtitulo">Solicitud del estudiante para optar por el subsidio de Transporte Estudiantil (regular y discapacidad)</div>
    <div class="curso">CURSO LECTIVO {{ $anio }}</div>
</div>
<div class="franja"></div>

<div class="contenido">

    {{-- Fecha y aviso --}}
    <table style="width: 548pt; margin-top: 6pt;">
        <tr>
            <td style="width: 92pt; padding-top: 12pt;">
                <div class="etq">FECHA (DD/MM/AAAA)</div>
                <div class="caja">{{ $fecha($d['fecha_solicitud'] ?? null) }}</div>
            </td>
            <td style="width: 15pt;"></td>
            <td style="width: 441pt;">
                <div class="aviso">
                    Este formulario debe ser llenado por el solicitante del beneficio y entregado en el centro educativo donde se encuentre
                    matriculado, en la fecha que éste indique. Estudiantes con discapacidad: adjuntar copia del dictamen médico.
                </div>
            </td>
        </tr>
    </table>

    {{-- 1. Solicitante --}}
    <div class="barra" style="margin-top: 7pt;"><span class="num">1</span>DATOS DEL SOLICITANTE</div>
    <div class="panel">
        <table style="width: 528pt;">
            <tr>
                <td style="width: 135pt;"><div class="etq">PRIMER APELLIDO</div><div class="caja {{ $ajuste($d['est_primer_apellido'] ?? '', 30) }}">{{ $d['est_primer_apellido'] ?? '' }}</div></td>
                <td style="width: 7pt;"></td>
                <td style="width: 135pt;"><div class="etq">SEGUNDO APELLIDO</div><div class="caja {{ $ajuste($d['est_segundo_apellido'] ?? '', 30) }}">{{ $d['est_segundo_apellido'] ?? '' }}</div></td>
                <td style="width: 7pt;"></td>
                <td style="width: 177pt;"><div class="etq">NOMBRE</div><div class="caja {{ $ajuste($d['est_nombre'] ?? '', 38) }}">{{ $d['est_nombre'] ?? '' }}</div></td>
                <td style="width: 7pt;"></td>
                <td style="width: 58pt;"><div class="etq">GRADO</div><div class="caja {{ $ajuste($grado, 11) }}">{{ $grado }}</div></td>
            </tr>
        </table>
        <table style="width: 528pt; margin-top: 2pt;">
            <tr>
                <td style="width: 122pt;"><div class="etq">N° DE CÉDULA O IDENTIFICACIÓN</div><div class="caja">{{ $estudiante->cedula }}</div></td>
                <td style="width: 7pt;"></td>
                <td style="width: 101pt;"><div class="etq">NACIONALIDAD</div><div class="caja {{ $ajuste($estudiante->nacionalidad, 20) }}">{{ $estudiante->nacionalidad }}</div></td>
                <td style="width: 7pt;"></td>
                <td style="width: 101pt;"><div class="etq">FECHA DE NACIMIENTO</div><div class="caja">{{ $fecha($estudiante->fecha_nacimiento) }}</div></td>
                <td style="width: 14pt;"></td>
                <td style="width: 176pt;">
                    <div class="etq">GÉNERO (MARQUE CON X)</div>
                    <div style="height: 13pt; line-height: 13pt;">
                        <span class="marca">{{ $x($estudiante->genero === 'Masculino') }}</span> <span class="opcion">Masculino</span>
                        &nbsp;&nbsp;&nbsp;&nbsp;
                        <span class="marca">{{ $x($estudiante->genero === 'Femenino') }}</span> <span class="opcion">Femenino</span>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- 2. Encargado --}}
    <div class="barra"><span class="num">2</span>DATOS DE LA MADRE, PADRE O ENCARGADO DEL SOLICITANTE</div>
    <div class="panel">
        <table style="width: 528pt;">
            <tr>
                <td style="width: 119pt;"><div class="etq">PRIMER APELLIDO</div><div class="caja {{ $ajuste($d['enc_primer_apellido'] ?? '', 26) }}">{{ $d['enc_primer_apellido'] ?? '' }}</div></td>
                <td style="width: 7pt;"></td>
                <td style="width: 119pt;"><div class="etq">SEGUNDO APELLIDO</div><div class="caja {{ $ajuste($d['enc_segundo_apellido'] ?? '', 26) }}">{{ $d['enc_segundo_apellido'] ?? '' }}</div></td>
                <td style="width: 7pt;"></td>
                <td style="width: 166pt;"><div class="etq">NOMBRE</div><div class="caja {{ $ajuste($d['enc_nombre'] ?? '', 36) }}">{{ $d['enc_nombre'] ?? '' }}</div></td>
                <td style="width: 7pt;"></td>
                <td style="width: 101pt;"><div class="etq">TELÉFONO</div><div class="caja {{ $ajuste($d['enc_telefono'] ?? '', 20) }}">{{ $d['enc_telefono'] ?? '' }}</div></td>
            </tr>
        </table>
        <table style="width: 528pt; margin-top: 2pt;">
            <tr>
                <td style="width: 112pt;"><div class="etq">N° DE CÉDULA O IDENTIFICACIÓN</div><div class="caja">{{ $cedulaEncargado }}</div></td>
                <td style="width: 7pt;"></td>
                <td style="width: 91pt;"><div class="etq">NACIONALIDAD</div><div class="caja {{ $ajuste($encargado['nacionalidad'], 18) }}">{{ $encargado['nacionalidad'] }}</div></td>
                <td style="width: 12pt;"></td>
                <td style="width: 136pt;">
                    <div class="etq">GÉNERO (MARQUE CON X)</div>
                    <div style="height: 13pt; line-height: 13pt;">
                        <span class="marca">{{ $x($encargado['genero'] === 'Masculino') }}</span> <span class="opcion">Masculino</span>
                        &nbsp;&nbsp;&nbsp;
                        <span class="marca">{{ $x($encargado['genero'] === 'Femenino') }}</span> <span class="opcion">Femenino</span>
                    </div>
                </td>
                <td style="width: 10pt;"></td>
                <td style="width: 158pt;"><div class="etq">CORREO ELECTRÓNICO</div><div class="caja {{ $ajuste($d['enc_correo'] ?? '', 34) }}">{{ $d['enc_correo'] ?? '' }}</div></td>
            </tr>
        </table>
    </div>

    {{-- 3. Dirección --}}
    <div class="barra"><span class="num">3</span>DIRECCIÓN DE LA RESIDENCIA DEL ESTUDIANTE</div>
    <div class="panel">
        <table style="width: 528pt;">
            <tr>
                @foreach (['dir_provincia' => 'PROVINCIA', 'dir_canton' => 'CANTÓN', 'dir_distrito' => 'DISTRITO', 'dir_poblado' => 'POBLADO'] as $campo => $etiqueta)
                    @if (!$loop->first)<td style="width: 8pt;"></td>@endif
                    <td style="width: 125pt;"><div class="etq">{{ $etiqueta }}</div><div class="caja {{ $ajuste($d[$campo] ?? '', 28) }}">{{ $d[$campo] ?? '' }}</div></td>
                @endforeach
            </tr>
        </table>
    </div>

    {{-- 4. Acceso --}}
    <div class="barra"><span class="num">4</span>DATOS SOBRE EL ACCESO AL CENTRO EDUCATIVO</div>
    <div class="panel">
        <table style="width: 528pt;">
            <tr>
                <td style="width: 62pt;"><div class="etq">DISTANCIA (KM)</div><div class="caja">{{ $d['distancia_km'] ?? '' }}</div></td>
                <td style="width: 10pt;"></td>
                <td style="width: 456pt; padding-top: 7pt; font-size: 7.1pt; line-height: 8.6pt;">
                    Distancia en Km (un solo sentido) del lugar de residencia al centro educativo matriculado.<br>
                    Debe ser el centro educativo más cercano a su lugar de residencia.
                </td>
            </tr>
        </table>
        <table style="width: 528pt; margin-top: 6pt;">
            <tr>
                <td style="width: 196pt;" class="opcion">Hay transporte público adecuado a los horarios:</td>
                <td style="width: 76pt;">
                    <span class="marca">{{ $x(($d['transporte_publico'] ?? null) === 'si') }}</span> <span class="opcion">SI</span>
                    &nbsp;&nbsp;&nbsp;
                    <span class="marca">{{ $x(($d['transporte_publico'] ?? null) === 'no') }}</span> <span class="opcion">NO</span>
                </td>
                <td style="width: 162pt; text-align: right; padding-right: 10pt;" class="opcion">Hay otro centro educativo más cercano:</td>
                <td style="width: 94pt;">
                    <span class="marca">{{ $x(($d['otro_centro_cercano'] ?? null) === 'si') }}</span> <span class="opcion">SI</span>
                    &nbsp;&nbsp;&nbsp;
                    <span class="marca">{{ $x(($d['otro_centro_cercano'] ?? null) === 'no') }}</span> <span class="opcion">NO</span>
                </td>
            </tr>
        </table>
    </div>

    {{-- 5. Especialidad --}}
    <div class="barra"><span class="num">5</span>DATOS ESPECIALIDAD TÉCNICA PROFESIONAL</div>
    <div class="panel">
        <table style="width: 528pt;">
            <tr>
                <td style="width: 190pt; padding-top: 11pt;" class="opcion">¿Está matriculado en una especialidad técnica?</td>
                <td style="width: 100pt; padding-top: 10pt;">
                    <span class="marca">{{ $x($tieneEspecialidad) }}</span> <span class="opcion">SI</span>
                    &nbsp;&nbsp;&nbsp;
                    <span class="marca">{{ $x(($d['tiene_especialidad'] ?? null) === 'no') }}</span> <span class="opcion">NO</span>
                </td>
                <td style="width: 236pt;"><div class="etq">EN CUÁL ESPECIALIDAD</div><div class="caja {{ $ajuste($d['especialidad'] ?? '', 52) }}">{{ $tieneEspecialidad ? ($d['especialidad'] ?? '') : '' }}</div></td>
            </tr>
        </table>
    </div>

    {{-- 6. Medio de transporte --}}
    <div class="barra"><span class="num">6</span>MEDIO DE TRANSPORTE QUE REQUIERE</div>
    <div class="panel">
        <table style="width: 528pt;">
            <tr>
                <td style="width: 200pt; padding-top: 4pt; font-style: italic; color: #5b6570;" class="opcion">Seleccione una opción (marque con X)</td>
                <td style="width: 216pt; padding-top: 6pt; padding-right: 7pt; text-align: right; font-style: italic; color: #5b6570; font-size: 5.6pt; line-height: 7pt;">
                    Costo diario transporte público (ARESEP), ida y regreso.<br>No indicar si es acuático ni 4x4.
                </td>
                <td style="width: 103pt;"><div class="etq">COSTO DIARIO (CRC)</div><div class="caja">{{ $costo }}</div></td>
            </tr>
        </table>
        <table style="width: 528pt; margin-top: 3pt;">
            @foreach (array_chunk(array_keys($medios), 2) as [$izquierda, $derecha])
                <tr>
                    @foreach ([$izquierda, $derecha] as $clave)
                        <td style="width: {{ $loop->first ? 264 : 264 }}pt; height: 13pt;">
                            <span class="marca">{{ $x($medio === $clave) }}</span> <span class="opcion">{{ $medios[$clave][0] }}</span>
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </table>
    </div>

    {{-- Declaración jurada --}}
    <div class="declaracion">
        <div class="tit">DECLARACIÓN JURADA</div>
        <div class="txt">
            Declaro bajo juramento que toda la información contenida en este formulario es veraz y que cualquier falsedad me hará acreedor de la pérdida del beneficio
            solicitado, sin perjuicio de las responsabilidades legales que procedan. Así mismo, me comprometo a cumplir con los lineamientos de Programas de Equidad y
            el Reglamento de Transporte Estudiantil. En caso de incumplir la normativa, Programas de Equidad podrá suspender el beneficio.
        </div>
        <table style="width: 290pt; margin-top: 11pt;">
            <tr><td class="firma-linea"></td></tr>
            <tr><td class="firma-etq">FIRMA DEL ESTUDIANTE MAYOR DE EDAD O DEL ENCARGADO LEGAL DEL ESTUDIANTE MENOR DE EDAD</td></tr>
        </table>
    </div>

    {{-- Para uso del centro educativo --}}
    <div class="colegio">
        <div class="colegio-tit">PARA USO DEL CENTRO EDUCATIVO</div>
        <table style="width: 546pt;">
            <tr>
                <td style="width: 430pt; padding: 4pt 0 6pt 10pt;">
                    <table style="width: 426pt;">
                        <tr>
                            <td style="width: 52pt; padding-top: 5pt;" class="verde">RECIBIDO</td>
                            <td style="width: 82pt;"><div class="etq">FECHA DE RECIBIDO</div><div class="caja">{{ $fecha($d['recibido_fecha'] ?? null) }}</div></td>
                            <td style="width: 9pt;"></td>
                            <td style="width: 150pt;"><div class="etq">NOMBRE DE QUIEN RECIBE</div><div class="caja {{ $ajuste($d['recibido_nombre'] ?? '', 33) }}">{{ $d['recibido_nombre'] ?? '' }}</div></td>
                            <td style="width: 18pt;"></td>
                            <td style="width: 115pt; padding-top: 18pt;">
                                <div class="firma-linea"></div>
                                <div class="firma-etq">FIRMA DE QUIEN RECIBE</div>
                            </td>
                        </tr>
                    </table>

                    <div style="border-top: 0.8pt dashed #2a9d8f; margin: 5pt 0 4pt 0;"></div>

                    <div class="verde" style="font-size: 6.8pt; margin-bottom: 2pt;">REVISIÓN DEL CENTRO EDUCATIVO:</div>
                    <div class="txt">
                        Se procedió a verificar la información contenida en este Formulario, con la finalidad de determinar si el estudiante cumple o no con los
                        requisitos establecidos en los Artículos 1 y 6 incisos b), del Reglamento del Programa de Transporte Estudiantil, Decreto Ejecutivo Nº
                        42907-MEP, para optar por el beneficio de Transporte Estudiantil:
                        &nbsp;&nbsp;<span class="marca">{{ $x(($d['revision_resultado'] ?? null) === 'cumple') }}</span> Cumple
                        &nbsp;&nbsp;&nbsp;&nbsp;<span class="marca">{{ $x(($d['revision_resultado'] ?? null) === 'no_cumple') }}</span> No cumple
                    </div>
                    <div class="txt" style="margin-top: 3pt;">
                        <strong>Si cumple:</strong> se procederá a realizar las gestiones correspondientes ante el Depto. de Transporte Estudiantil, en las fechas dispuestas para
                        dichos efectos, indicando abajo el N° de ruta donde se tramitará (escriba NUEVA si no cuenta con una).
                    </div>
                    <div class="txt" style="margin-top: 3pt;">
                        <strong>Si no cumple:</strong> se notificará de manera formal al estudiante y/o encargado legal y se procederá con el archivo en el expediente del
                        estudiante.
                    </div>

                    <table style="width: 426pt; margin-top: 4pt;">
                        <tr>
                            <td style="width: 76pt;"><div class="etq">FECHA DE REVISIÓN</div><div class="caja">{{ $fecha($d['revision_fecha'] ?? null) }}</div></td>
                            <td style="width: 7pt;"></td>
                            <td style="width: 77pt;"><div class="etq">N° DE RUTA (SI CUMPLE)</div><div class="caja {{ $ajuste($d['ruta'] ?? '', 14) }}">{{ $d['ruta'] ?? '' }}</div></td>
                            <td style="width: 7pt;"></td>
                            <td style="width: 100pt;">
                                <div class="etq">OBSERVACIONES</div>
                                @php $obs = $d['observaciones'] ?? ''; @endphp
                                <div class="caja" @if (mb_strlen($obs) > 20) style="font-size: 5pt; line-height: 6pt; white-space: normal; padding-top: 0.5pt;" @endif>{{ $obs }}</div>
                            </td>
                            <td style="width: 34pt;"></td>
                            <td style="width: 125pt; padding-top: 18pt;">
                                <div class="firma-linea"></div>
                                <div class="firma-etq">NOMBRE Y FIRMA DEL DIRECTOR(A)</div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="width: 91pt; padding: 6pt 10pt 6pt 5pt;">
                    <div class="sello">
                        <div style="padding-top: 60pt;">SELLO DEL<br>CENTRO EDUCATIVO</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</div>

<div class="pie">Formulario TE-01-{{ $anio }} &nbsp;|&nbsp; Reglamento del Programa de Transporte Estudiantil, Decreto Ejecutivo N° 42907-MEP</div>
</body>
</html>
