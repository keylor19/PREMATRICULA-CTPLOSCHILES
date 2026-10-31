<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        @page { margin: 28px 45px; }
        body { font-family: 'DejaVu Serif', serif; font-size: 10.5px; color: #000; }

        .encabezado-inst { text-align: center; margin-bottom: 14px; }
        .encabezado-inst img { width: 100%; }

        table.marco { width: 100%; border-collapse: collapse; }
        table.marco > tr > td, table.marco > tbody > tr > td { border: 1px solid #000; padding: 5px 7px; }
        .titulo-seccion { padding: 2px 7px 2px 22px !important; }
        .cuerpo { padding: 14px 7px 8px 7px !important; }

        /* Línea de llenado: el dato va en negrita sobre la raya, como si se hubiera escrito a mano. */
        .linea { display: inline-block; border-bottom: 1px solid #000; font-weight: bold; text-align: left; padding: 0 3px; line-height: 12px; vertical-align: bottom; }
        .renglon { margin-bottom: 6px; white-space: nowrap; }

    </style>
</head>
<body>
@php
    $d = $solicitud->datos;
    $x = fn (bool $marcado) => $marcado ? 'X' : '&nbsp;&nbsp;';
    $fecha = $solicitud->created_at;
    $estNac = $estudiante->fecha_nacimiento;
    $encNac = $encargado['fecha_nacimiento'];
    $nombreCompleto = fn (string $p, ?string $respaldo) => trim(implode(' ', array_filter([
        $d[$p . '_nombre'] ?? null, $d[$p . '_primer_apellido'] ?? null, $d[$p . '_segundo_apellido'] ?? null,
    ]))) ?: $respaldo;
    $estNombre = $nombreCompleto('est', $estudiante->nombre . ' ' . $estudiante->apellido);
    $encNombre = $nombreCompleto('enc', $esMayor ? $estudiante->nombre . ' ' . $estudiante->apellido : $tutor?->nombre_completo);
    $encCedula = $esMayor ? $estudiante->cedula : $tutor?->cedula;
    $encTelefono = $esMayor ? $estudiante->telefono : $tutor?->telefono_principal;
    $becas = $d['becas'] ?? [];
    // "ninguna", "no", "n/a"... no cuentan como beca de otra entidad.
    $otraBeca = $d['otra_beca'] ?? null;
    $tieneOtraBeca = filled($otraBeca) && !preg_match('/^\s*(ningun[ao]?|no|n\/?a|-+)\s*\.?\s*$/iu', $otraBeca);
@endphp

<div class="encabezado-inst">
    <img src="{{ public_path('images/encabezado-completo.jpg') }}" alt="Encabezado institucional">
</div>

<table class="marco">
    <tr>
        <td style="text-align: center; padding: 6px 7px;">
            <div>Formulario CTP Los Chiles</div>
            <div style="margin-top: 6px;">Solicitud del ESTUDIANTE para optar por el beneficio de <strong>Comedor Estudiantil</strong></div>
        </td>
    </tr>
    <tr>
        <td>
            Este formulario debe ser llenado por el estudiante del beneficio y debe ser entregado en la institución donde se encuentre
            matriculado en la fecha que le indique el centro educativo
            <table style="width: 100%; margin-top: 16px;">
                <tr>
                    <td style="border: none;">
                        Fecha: <span class="linea" style="width: 40px; text-align: center;">{{ $fecha->format('d') }}</span> /
                        <span class="linea" style="width: 40px; text-align: center;">{{ $fecha->format('m') }}</span> /
                        <strong>{{ $fecha->format('Y') }}</strong>
                    </td>
                    <td style="border: none; text-align: right; padding-right: 110px;">
                        Ratificación ( <u>{!! $x($solicitud->ratificacion) !!}</u> )
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- 1. Solicitante --}}
    <tr><td class="titulo-seccion">1. DATOS DEL SOLICITANTE</td></tr>
    <tr>
        <td class="cuerpo">
            <div class="renglon">
                Nombre y apellidos: <span class="linea" style="width: 280px;">{{ $estNombre }}</span>
                género: Masculino ( {!! $x($estudiante->genero === 'Masculino') !!} ) Femenino ( {!! $x($estudiante->genero === 'Femenino') !!} )
            </div>
            <div class="renglon">
                Número de cédula o identidad: <span class="linea" style="width: 215px;">{{ $estudiante->cedula }}</span>
                Nacionalidad: <span class="linea" style="width: 150px;">{{ $estudiante->nacionalidad }}</span>
            </div>
            <div class="renglon">
                Fecha de nacimiento: <span class="linea" style="width: 55px; text-align: center;">{{ $estNac?->format('d') }}</span> /
                <span class="linea" style="width: 75px; text-align: center;">{{ $estNac?->format('m') }}</span> /
                <span class="linea" style="width: 60px; text-align: center;">{{ $estNac?->format('Y') }}</span>
                &nbsp; Teléfono: <span class="linea" style="width: 150px;">{{ $estudiante->telefono }}</span>
            </div>
        </td>
    </tr>

    {{-- 2. Encargado --}}
    <tr><td class="titulo-seccion">2. DATOS DEL ENCARGADO LEGAL DEL ESTUDIANTE</td></tr>
    <tr>
        <td class="cuerpo">
            <div class="renglon">
                Nombre y apellidos: <span class="linea" style="width: 280px;">{{ $encNombre }}</span>
                género: Masculino ( {!! $x($encargado['genero'] === 'Masculino') !!} ) Femenino ( {!! $x($encargado['genero'] === 'Femenino') !!} )
            </div>
            <div class="renglon">
                Número de cédula o identidad: <span class="linea" style="width: 215px;">{{ $encCedula }}</span>
                Nacionalidad: <span class="linea" style="width: 150px;">{{ $encargado['nacionalidad'] }}</span>
            </div>
            <div class="renglon">
                Fecha de nacimiento: <span class="linea" style="width: 55px; text-align: center;">{{ $encNac?->format('d') }}</span> /
                <span class="linea" style="width: 75px; text-align: center;">{{ $encNac?->format('m') }}</span> /
                <span class="linea" style="width: 60px; text-align: center;">{{ $encNac?->format('Y') }}</span>
                &nbsp; Teléfono: <span class="linea" style="width: 150px;">{{ $encTelefono }}</span>
            </div>
        </td>
    </tr>

    {{-- 3. Grupo familiar --}}
    <tr><td class="titulo-seccion">3. INTEGRANTES DEL GRUPO FAMILIAR</td></tr>
    <tr>
        <td class="cuerpo">
            <div class="renglon" style="margin-bottom: 18px;">
                Indique con cuántos integrantes vive: <span class="linea" style="width: 100px; text-align: center;">{{ $d['integrantes'] ?? '' }}</span>
            </div>
            <div class="renglon">
                ¿Cuál es el monto mensual de ingreso en su familia?:
                <span class="linea" style="width: 170px; text-align: center;">@if (isset($d['ingreso_mensual']))<span style="font-family: 'DejaVu Sans', sans-serif;">₡</span>{{ number_format((float) $d['ingreso_mensual'], 0, ',', '.') }}@endif</span>
            </div>
        </td>
    </tr>

    {{-- 4. Becas --}}
    <tr><td class="titulo-seccion">4. INFORMACIÓN SOBRE BECAS RECIBIDAS</td></tr>
    <tr>
        <td class="cuerpo">
            <div class="renglon" style="margin-bottom: 14px;">Marque con una X si recibe las becas:</div>
            <div class="renglon" style="margin-bottom: 14px;">
                @foreach (\App\Models\SolicitudBeca::BECAS_COMEDOR as $clave => $etiqueta)
                    ( {!! $x(in_array($clave, $becas, true)) !!} ) {{ $etiqueta }} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                @endforeach
            </div>
            <div class="renglon" style="margin-bottom: 0;">
                ( {!! $x($tieneOtraBeca) !!} ) Recibe alguna beca de otra entidad, especifique:
                <span class="linea" style="width: 250px;">{{ $tieneOtraBeca ? $otraBeca : '' }}</span>
            </div>
        </td>
    </tr>

    <tr>
        <td>
            Declaro bajo juramento que toda la información contenida en este formulario es veraz y que cualquier falsedad me hará
            acreedor de la pérdida del beneficio solicitado, sin prejuicio de las responsabilidades legales que procedan. Asimismo, me
            comprometo a cumplir con los lineamientos de Equidad, Reglamento de PANEA. En caso de incumplir la normativa.
            Programas de Equidad podrá suspender el beneficio.
        </td>
    </tr>
    <tr>
        <td style="text-align: center; padding-top: 28px;">
            <div style="width: 62%; margin: 0 auto; border-top: 1px solid #000;"></div>
            FIRMA DEL ENCARGADO O ESTUDIANTE MAYOR DE EDAD
        </td>
    </tr>
    <tr><td style="text-align: center; padding: 3px;">PARA USO EXCLUSIVO DEL CENTRO EDUCATIVO</td></tr>
    <tr>
        <td style="padding-top: 30px; padding-bottom: 12px;">
            <table style="width: 100%;">
                <tr>
                    <td style="border: none; text-align: center;">
                        <div style="width: 55%; margin: 0 auto; border-top: 1px solid #000;"></div>
                        <div style="margin-top: 14px;">Firma Director del Centro Educativo</div>
                    </td>
                    <td style="border: none; width: 120px; text-align: center; vertical-align: top;">Sello</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
