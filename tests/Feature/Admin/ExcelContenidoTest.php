<?php

namespace Tests\Feature\Admin;

use App\Exports\PrematriculasExport;
use App\Models\Carrera;
use App\Models\Modalidad;
use App\Models\Nivel;
use App\Models\Periodo;
use App\Models\Prematricula;
use App\Models\Seccion;
use App\Models\SeccionTaller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Excel as ExcelTipo;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * El Excel debe traer todo lo que lleva la boleta: estudiante, padre y
 * madre, los encargados con todos sus datos, documentos y quién registró.
 */
class ExcelContenidoTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array<int, array<int, mixed>>> hojas => filas */
    private function leerExcel(int $periodoId, int $modalidadId): array
    {
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($ruta, Excel::raw(new PrematriculasExport($periodoId, $modalidadId), ExcelTipo::XLSX));
        $libro = IOFactory::load($ruta);
        unlink($ruta);

        $hojas = [];
        foreach ($libro->getAllSheets() as $hoja) {
            $hojas[$hoja->getTitle()] = $hoja->toArray();
        }
        return $hojas;
    }

    /** Fila del estudiante como ['Encabezado' => valor]. */
    private function filaComoMapa(array $filas, int $n = 1): array
    {
        return array_combine($filas[0], $filas[$n]);
    }

    private function datos(array $extra): array
    {
        return array_merge([
            'est_nombre' => 'Ana', 'est_apellido' => 'Solís', 'est_cedula' => '208880777',
            'est_nacimiento' => '2012-03-04', 'est_genero' => 'Femenino', 'est_nacionalidad' => 'Costarricense',
            'est_provincia' => 'Alajuela', 'est_canton' => 'Los Chiles', 'est_distrito' => 'Los Chiles', 'est_poblado' => 'Barrio Norte',
            'est_adecuacion' => 'No aplica', 'est_email_mep' => 'ana.solis@est.mep.go.cr',
            'colegio_procedencia' => 'Escuela Central', 'anio_cursado_anterior' => '2025',
            'padre_nombre' => 'Carlos Solís', 'padre_cedula' => '201110111', 'padre_telefono' => '81110000',
            'padre_telefono2' => '81110001', 'padre_email' => 'carlos@example.test', 'padre_ocupacion' => 'Agricultor',
            'padre_direccion' => 'Medio Queso',
            'madre_nombre' => 'Laura Mora', 'madre_cedula' => '202220222', 'madre_telefono' => '82220000',
            'madre_email' => 'laura@example.test', 'madre_ocupacion' => 'Docente',
            'tut_nombre' => 'Laura Mora', 'tut_relacion' => 'Madre', 'tut_cedula' => '202220222',
            'tut_telefono' => '82220000', 'tut_telefono2' => '82220009', 'tut_email' => 'laura@example.test',
            'tut_ocupacion' => 'Docente', 'tut_provincia' => 'Alajuela', 'tut_canton' => 'Los Chiles',
            'tut_distrito' => 'Los Chiles', 'tut_poblado' => 'Barrio Norte', 'principal' => '1',
            'tut2_nombre' => 'Rosa Mora', 'tut2_relacion' => 'Abuela', 'tut2_cedula' => '203330333',
            'tut2_telefono' => '83330000', 'tut2_email' => 'rosa@example.test', 'tut2_ocupacion' => 'Comerciante',
            'fisico_cedula' => '1', 'fisico_notas' => '1', 'fisico_cedula_encargado' => '1',
        ], $extra);
    }

    public function test_el_excel_trae_todo_lo_de_la_boleta(): void
    {
        Mail::fake();
        $diurna = Modalidad::create(['nombre' => 'Diurna', 'activa' => true]);
        $periodo = Periodo::create([
            'anio' => now()->year, 'nombre' => 'Matrícula', 'activo' => true,
            'fecha_inicio' => now()->subDay()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(),
        ]);
        $nivel7 = Nivel::create(['modalidad_id' => $diurna->id, 'numero' => '7', 'nombre' => 'Sétimo', 'seccion_inicio' => 1, 'seccion_fin' => 1, 'activo' => true]);
        $seccion = Seccion::create(['nivel_id' => $nivel7->id, 'nombre' => '7-1', 'numero' => 1, 'activa' => true]);
        SeccionTaller::create(['seccion_id' => $seccion->id, 'grupo' => 'A', 'nombre' => 'Turismo', 'capacidad' => 10]);
        $nivel10 = Nivel::create(['modalidad_id' => $diurna->id, 'numero' => '10', 'nombre' => 'Décimo', 'seccion_inicio' => 1, 'seccion_fin' => 1, 'usa_especialidad' => true, 'activo' => true]);
        $carrera = Carrera::create(['modalidad_id' => $diurna->id, 'nivel_id' => $nivel10->id, 'nombre' => 'Contabilidad', 'capacidad' => 10, 'activa' => true]);

        $docente = User::factory()->docente()->create(['name' => 'Profe Rojas']);
        $docente->modalidades()->attach($diurna->id);

        $this->actingAs($docente)->post('/prematricula', $this->datos([
            'modalidad_id' => $diurna->id, 'nivel_id' => $nivel7->id, 'seccion_id' => $seccion->id, 'grupo_taller' => 'A',
        ]))->assertSessionHasNoErrors();
        $this->actingAs($docente)->post('/prematricula', $this->datos([
            'est_nombre' => 'Luis', 'est_cedula' => '209990999', 'tut_cedula' => '204440444', 'tut2_cedula' => '205550555',
            'modalidad_id' => $diurna->id, 'nivel_id' => $nivel10->id, 'carrera_id' => $carrera->id,
        ]))->assertSessionHasNoErrors();
        $this->assertSame(2, Prematricula::count());

        $hojas = $this->leerExcel($periodo->id, $diurna->id);
        $this->assertArrayHasKey('7-1', $hojas);
        $this->assertArrayHasKey('Décimo - Contabilidad', $hojas);
        $this->assertArrayNotHasKey('Sin sección', $hojas, 'el de especialidad no debe caer en "Sin sección"');

        $fila = $this->filaComoMapa($hojas['7-1']);
        $esperado = [
            'Nombre del estudiante' => 'Ana Solís', 'Cédula' => '208880777', 'Nacionalidad' => 'Costarricense',
            'Género' => 'Femenino', 'Dirección del estudiante' => 'Alajuela, Los Chiles, Los Chiles, Barrio Norte',
            'Correo MEP' => 'ana.solis@est.mep.go.cr', 'Nivel' => 'Sétimo', 'Sección' => '7-1', 'Grupo' => 'Grupo A',
            'Taller' => 'Turismo', 'Centro educativo de procedencia' => 'Escuela Central', 'Año cursado anteriormente' => '2025',
            'Padre: nombre' => 'Carlos Solís', 'Padre: cédula' => '201110111', 'Padre: teléfono 2' => '81110001',
            'Padre: ocupación' => 'Agricultor', 'Padre: dirección' => 'Medio Queso',
            'Madre: nombre' => 'Laura Mora', 'Madre: correo' => 'laura@example.test',
            'Encargado principal: nombre' => 'Laura Mora', 'Encargado principal: cédula' => '202220222',
            'Encargado principal: teléfono 2' => '82220009', 'Encargado principal: ocupación' => 'Docente',
            'Encargado 2: nombre' => 'Rosa Mora', 'Encargado 2: relación' => 'Abuela', 'Encargado 2: cédula' => '203330333',
            'Encargado 2: correo' => 'rosa@example.test', 'Encargado 3: nombre' => '—',
            'Registrado por' => 'Profe Rojas',
        ];
        foreach ($esperado as $columna => $valor) {
            $this->assertArrayHasKey($columna, $fila, "falta la columna «{$columna}»");
            $this->assertEquals($valor, $fila[$columna], "columna «{$columna}»");
        }
        $this->assertStringContainsString('Certificado de notas (en físico)', $fila['Documentos']);

        $filaEsp = $this->filaComoMapa($hojas['Décimo - Contabilidad']);
        $this->assertSame('Contabilidad', $filaEsp['Carrera / especialidad técnica']);
        $this->assertSame('Por asignar', $filaEsp['Sección asignada']);
        $this->assertSame('Luis Solís', $filaEsp['Nombre del estudiante']);
    }
}
