<?php

namespace Tests\Feature;

use App\Models\Estudiante;
use App\Models\Modalidad;
use App\Models\Nivel;
use App\Models\Periodo;
use App\Models\Prematricula;
use App\Models\Seccion;
use App\Models\SeccionTaller;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Recorre todas las pantallas del sistema con datos cargados para
 * detectar errores de renderizado (500) en vistas que no tienen una
 * prueba propia.
 */
class PantallasTest extends TestCase
{
    use RefreshDatabase;

    private function escenario(): array
    {
        $diurna = Modalidad::create(['nombre' => 'Diurna', 'activa' => true]);
        Modalidad::create(['nombre' => 'Nocturna', 'activa' => true]);
        Modalidad::create(['nombre' => 'Plan Nacional', 'activa' => true]);

        $periodo = Periodo::create([
            'anio' => now()->year, 'nombre' => 'Matrícula ' . now()->year,
            'fecha_inicio' => now()->subDay()->toDateString(),
            'fecha_fin' => now()->addDay()->toDateString(), 'activo' => true,
        ]);
        $nivel = Nivel::create([
            'numero' => '10', 'nombre' => '10° año', 'seccion_inicio' => 1, 'seccion_fin' => 1,
            'activo' => true, 'modalidad_id' => $diurna->id, 'periodo_id' => $periodo->id,
        ]);
        $seccion = Seccion::create(['nivel_id' => $nivel->id, 'nombre' => '10-1', 'numero' => 1, 'activa' => true]);
        SeccionTaller::create(['seccion_id' => $seccion->id, 'grupo' => 'A', 'nombre' => 'Contabilidad', 'capacidad' => 30]);

        $docente = User::factory()->docente()->create();
        $docente->modalidades()->attach($diurna->id);
        $docente->acceso_becas = true;
        $docente->save();

        $estudiante = Estudiante::create([
            'nombre' => 'Juan', 'apellido' => 'Pérez Rojas', 'cedula' => '111111111', 'genero' => 'Masculino',
            'nacionalidad' => 'Costarricense', 'telefono' => '87777777',
            'fecha_nacimiento' => '2010-01-01', 'direccion' => 'Alajuela, Los Chiles, Los Chiles, Centro',
        ]);
        $tutor = Tutor::create([
            'user_id' => $docente->id, 'nombre_completo' => 'María Rojas Solís', 'relacion' => 'Madre',
            'cedula' => '222222222', 'telefono_principal' => '88888888', 'email' => 'madre@example.test',
        ]);
        $prematricula = Prematricula::create([
            'codigo' => Prematricula::generarCodigo(), 'user_id' => $docente->id, 'periodo_id' => $periodo->id,
            'estudiante_id' => $estudiante->id, 'tutor_id' => $tutor->id, 'nivel_id' => $nivel->id,
            'seccion_id' => $seccion->id, 'grupo_taller' => 'A', 'modalidad_id' => $diurna->id,
            'colegio_procedencia' => 'Escuela X', 'anio_cursado_anterior' => '2025',
        ]);
        $prematricula->tutores()->attach($tutor->id, ['principal' => true, 'orden' => 1]);

        return compact('diurna', 'periodo', 'docente', 'estudiante', 'prematricula');
    }

    public function test_pantallas_publicas(): void
    {
        foreach (['/', '/login', '/becas/login', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_pantallas_del_admin(): void
    {
        $e = $this->escenario();
        $admin = User::factory()->admin()->create();
        $p = $e['prematricula'];

        $urls = [
            '/admin/dashboard',
            '/admin/dashboard?periodo_id=' . $e['periodo']->id . '&modalidad_id=' . $e['diurna']->id,
            '/admin/prematriculas',
            '/admin/prematriculas?buscar=Juan&modalidad_id=' . $e['diurna']->id,
            '/admin/prematriculas/' . $p->id,
            '/admin/prematriculas/' . $p->id . '/editar',
            '/admin/configuracion',
            '/admin/configuracion?modalidad_id=' . $e['diurna']->id,
            '/admin/periodos',
            '/admin/modalidades',
            '/admin/docentes',
            '/prematricula',
            '/profile',
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($admin)
            ->get('/admin/prematriculas/exportar/excel?periodo_id=' . $e['periodo']->id . '&modalidad_id=' . $e['diurna']->id)
            ->assertOk()
            ->assertDownload();
    }

    public function test_pantallas_del_docente(): void
    {
        $e = $this->escenario();

        foreach (['/prematricula', '/prematricula/crear', '/prematricula/crear?modalidad_id=' . $e['diurna']->id, '/profile'] as $url) {
            $this->actingAs($e['docente'])->get($url)->assertOk();
        }

        $this->actingAs($e['docente'])->get('/prematricula/' . $e['prematricula']->id . '/pdf')->assertOk();
    }

    public function test_pantallas_de_becas(): void
    {
        $e = $this->escenario();
        $this->actingAs($e['docente'], 'becas')->get('/becas')->assertOk();
        $this->actingAs(User::factory()->admin()->create(), 'becas')->get('/becas')->assertOk();

        foreach (['transporte', 'comedor'] as $tipo) {
            $this->actingAs($e['docente'], 'becas')
                ->get(route('becas.formulario', [$tipo, $e['estudiante']]))
                ->assertOk();
        }
    }
}
