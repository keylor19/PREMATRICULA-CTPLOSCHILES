<?php

namespace Tests\Feature\Becas;

use App\Exports\BecasExport;
use App\Models\Estudiante;
use App\Models\Modalidad;
use App\Models\Nivel;
use App\Models\Periodo;
use App\Models\Prematricula;
use App\Models\Seccion;
use App\Models\SolicitudBeca;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Excel as ExcelTipo;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/** Excel de becas por modalidad y tipo (lista de transporte y de comedor). */
class ExcelBecasTest extends TestCase
{
    use RefreshDatabase;

    private function escenario(): array
    {
        $periodo = Periodo::create([
            'anio' => now()->year, 'nombre' => 'Matrícula ' . now()->year, 'activo' => true,
            'fecha_inicio' => now()->subDay()->toDateString(), 'fecha_fin' => now()->addDay()->toDateString(),
        ]);
        $usuario = User::factory()->docente()->create(['name' => 'Fabiola García', 'acceso_becas' => true]);
        $diurna = Modalidad::create(['nombre' => 'Diurna', 'activa' => true]);
        $plan = Modalidad::create(['nombre' => 'Plan Nacional', 'activa' => true]);

        $n = 0;
        $crear = function (Modalidad $modalidad, string $nombre, string $apellido, array $tipos) use ($periodo, $usuario, &$n) {
            $n++;
            $nivel = Nivel::firstOrCreate(
                ['modalidad_id' => $modalidad->id, 'numero' => '7'],
                ['nombre' => 'Sétimo', 'seccion_inicio' => 1, 'seccion_fin' => 1, 'activo' => true]
            );
            $seccion = Seccion::firstOrCreate(['nivel_id' => $nivel->id, 'numero' => 1], ['nombre' => '7-1', 'activa' => true]);
            $est = Estudiante::create([
                'nombre' => $nombre, 'apellido' => $apellido, 'cedula' => "20000000$n",
                'fecha_nacimiento' => '2012-01-01', 'direccion' => 'Alajuela, Los Chiles, Los Chiles, Centro',
            ]);
            $tutor = Tutor::create([
                'user_id' => $usuario->id, 'nombre_completo' => "Madre de $nombre", 'relacion' => 'Madre',
                'cedula' => "30000000$n", 'telefono_principal' => '88880000', 'email' => "m$n@example.test",
            ]);
            $p = Prematricula::create([
                'codigo' => Prematricula::generarCodigo(), 'user_id' => $usuario->id, 'periodo_id' => $periodo->id,
                'estudiante_id' => $est->id, 'tutor_id' => $tutor->id, 'nivel_id' => $nivel->id, 'seccion_id' => $seccion->id,
                'modalidad_id' => $modalidad->id, 'colegio_procedencia' => 'Escuela', 'anio_cursado_anterior' => '2025',
            ]);
            foreach ($tipos as $tipo) {
                SolicitudBeca::create([
                    'estudiante_id' => $est->id, 'periodo_id' => $periodo->id, 'prematricula_id' => $p->id,
                    'user_id' => $usuario->id, 'tipo' => $tipo,
                    'datos' => $tipo === 'transporte'
                        ? ['medios_transporte' => ['autobus_contratado', 'taxi'], 'costo_diario' => '1500', 'distancia_km' => '10',
                           'enc_telefono' => '61112222', 'dir_poblado' => 'Barrio Camboya']
                        : ['integrantes' => 5, 'ingreso_mensual' => '120000', 'becas' => ['avancemos']],
                ]);
            }
        };

        $crear($diurna, 'Zoe', 'Vargas', ['transporte', 'comedor']);
        $crear($diurna, 'Ana', 'Alvarado', ['comedor']);
        $crear($plan, 'Luis', 'Mora', ['transporte']);
        // Costo 0 debe salir como 0, no vacío.
        SolicitudBeca::where('tipo', 'transporte')->whereHas('prematricula', fn ($q) => $q->where('modalidad_id', $plan->id))
            ->first()->update(['datos' => ['medios_transporte' => ['autobus_contratado'], 'costo_diario' => '0']]);

        return compact('periodo', 'usuario', 'diurna', 'plan');
    }

    private function leer(BecasExport $export): array
    {
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($ruta, Excel::raw($export, ExcelTipo::XLSX));
        $hojas = [];
        foreach (IOFactory::load($ruta)->getAllSheets() as $hoja) {
            $filas = $hoja->toArray();
            $hojas[$hoja->getTitle()] = array_map(fn ($f) => array_combine($filas[0], $f), array_slice($filas, 1));
        }
        unlink($ruta);
        return $hojas;
    }

    public function test_por_modalidad_y_tipo(): void
    {
        $e = $this->escenario();

        $todo = $this->leer(new BecasExport($e['periodo']->id, $e['diurna']->id));
        $this->assertSame(['Transporte', 'Comedor'], array_keys($todo));
        $this->assertSame(['Vargas Zoe'], array_column($todo['Transporte'], 'Estudiante'));
        // Ordenado por apellido.
        $this->assertSame(['Alvarado Ana', 'Vargas Zoe'], array_column($todo['Comedor'], 'Estudiante'));

        $t = $todo['Transporte'][0];
        $this->assertSame('Autobús o microbús contratado; Taxi formal (en casos especiales)', $t['Medio de transporte']);
        $this->assertEquals(1500, $t['Costo diario (₡)']);
        $this->assertSame('61112222', (string) $t['Teléfono']);
        $this->assertSame('7-1', $t['Sección']);
        $this->assertSame('Fabiola García', $t['Registrada por']);
        $this->assertSame('IMAS Avancemos', $todo['Comedor'][0]['Becas que recibe']);

        $plan = $this->leer(new BecasExport($e['periodo']->id, $e['plan']->id, 'transporte'));
        $this->assertSame(['Transporte'], array_keys($plan));
        $this->assertSame(['Mora Luis'], array_column($plan['Transporte'], 'Estudiante'));
        $this->assertEquals(0, $plan['Transporte'][0]['Costo diario (₡)']);
        $this->assertNotNull($plan['Transporte'][0]['Costo diario (₡)']);

        $todas = $this->leer(new BecasExport($e['periodo']->id, null, 'transporte'));
        $this->assertCount(2, $todas['Transporte']);
    }

    public function test_la_ruta_descarga_y_avisa_si_no_hay(): void
    {
        $e = $this->escenario();

        $this->actingAs($e['usuario'], 'becas')->get('/becas')->assertOk()->assertSee('Descargar Excel');
        $this->actingAs($e['usuario'], 'becas')
            ->get(route('becas.exportar', ['modalidad_id' => $e['diurna']->id, 'tipo' => 'comedor']))
            ->assertOk()->assertDownload('Becas-comedor-diurna-' . str($e['periodo']->nombre)->slug() . '.xlsx');

        $this->actingAs($e['usuario'], 'becas')->from('/becas')
            ->get(route('becas.exportar', ['modalidad_id' => $e['plan']->id, 'tipo' => 'comedor']))
            ->assertRedirect('/becas')->assertSessionHas('error');

        $this->actingAs(User::factory()->docente()->create(), 'becas')
            ->get(route('becas.exportar'))->assertForbidden();
    }
}
